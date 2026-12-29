<?php

declare(strict_types=1);

require dirname(__DIR__, 2) . '/app/bootstrap.php';

use QMenuFy\Core\Auth;
use QMenuFy\Core\Csrf;
use QMenuFy\Core\Database;
use QMenuFy\Core\RestaurantLogo;

if (!Auth::check()) {
    header('Location: /login.php');
    exit;
}

if (!Auth::hasRole('restaurant')) {
    http_response_code(403);
    exit('Access denied.');
}

$user = Auth::user();

if (!$user || empty($user['restaurant_id'])) {
    http_response_code(403);
    exit('Invalid restaurant account.');
}

$restaurantId = (int) $user['restaurant_id'];
$pdo = Database::connection();

function settings_e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

$error = null;
$success = null;

$statement = $pdo->prepare(
    'SELECT
        id,
        name,
        slug,
        description,
        logo_path,
        phone,
        address,
        default_language,
        status,
        created_at
     FROM restaurants
     WHERE id = :restaurant_id
     LIMIT 1'
);

$statement->execute([
    'restaurant_id' => $restaurantId,
]);

$restaurant = $statement->fetch();

if (!$restaurant || $restaurant['status'] !== 'active') {
    Auth::logout();
    header('Location: /login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Csrf::verify($_POST['_csrf_token'] ?? null)) {
        http_response_code(403);
        exit('Invalid CSRF token.');
    }

    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'upload_logo') {
        $newLogoPath = null;

        try {
            $newLogoPath = RestaurantLogo::store(
                $_FILES['logo'] ?? [],
                $restaurantId
            );

            $oldLogoPath = $restaurant['logo_path'] ?? null;

            $updateLogo = $pdo->prepare(
                'UPDATE restaurants
                 SET logo_path = :logo_path
                 WHERE id = :restaurant_id
                   AND status = "active"'
            );

            $updateLogo->execute([
                'logo_path' => $newLogoPath,
                'restaurant_id' => $restaurantId,
            ]);

            RestaurantLogo::delete(
                is_string($oldLogoPath) ? $oldLogoPath : null,
                $restaurantId
            );

            header('Location: /admin/settings.php?logo=uploaded');
            exit;
        } catch (Throwable $exception) {
            if ($newLogoPath !== null) {
                RestaurantLogo::delete($newLogoPath, $restaurantId);
            }

            if ($exception instanceof PDOException) {
                error_log($exception->getMessage());
                $error = 'Unable to save restaurant logo.';
            } else {
                $error = $exception->getMessage();
            }

            header('Location: /admin/settings.php?logo_error=1');
            exit;
        }
    } elseif ($action === 'remove_logo') {
        try {
            $oldLogoPath = $restaurant['logo_path'] ?? null;

            $removeLogo = $pdo->prepare(
                'UPDATE restaurants
                 SET logo_path = NULL
                 WHERE id = :restaurant_id
                   AND status = "active"'
            );

            $removeLogo->execute([
                'restaurant_id' => $restaurantId,
            ]);

            RestaurantLogo::delete(
                is_string($oldLogoPath) ? $oldLogoPath : null,
                $restaurantId
            );

            header('Location: /admin/settings.php?logo=removed');
            exit;
        } catch (Throwable $exception) {
            error_log($exception->getMessage());
            header('Location: /admin/settings.php?logo_error=1');
            exit;
        }
    } elseif ($action !== 'update_settings') {
        http_response_code(400);
        exit('Unknown action.');
    }

    $name = trim((string) ($_POST['name'] ?? ''));
    $description = trim((string) ($_POST['description'] ?? ''));
    $phone = trim((string) ($_POST['phone'] ?? ''));
    $address = trim((string) ($_POST['address'] ?? ''));
    $language = (string) ($_POST['default_language'] ?? '');

    try {
        if ($name === '' || mb_strlen($name) > 150) {
            throw new RuntimeException(
                'Restaurant name is required and must be under 150 characters.'
            );
        }

        if (mb_strlen($description) > 10000) {
            throw new RuntimeException('Description is too long.');
        }

        if (mb_strlen($phone) > 30) {
            throw new RuntimeException('Phone number is too long.');
        }

        if (mb_strlen($address) > 255) {
            throw new RuntimeException('Address is too long.');
        }

        if (!in_array($language, ['sq', 'en', 'tr', 'de'], true)) {
            throw new RuntimeException('Invalid language selection.');
        }

        $update = $pdo->prepare(
            'UPDATE restaurants
             SET name = :name,
                 description = :description,
                 phone = :phone,
                 address = :address,
                 default_language = :language
             WHERE id = :restaurant_id
               AND status = "active"'
        );

        $update->execute([
            'name' => $name,
            'description' => $description !== '' ? $description : null,
            'phone' => $phone !== '' ? $phone : null,
            'address' => $address !== '' ? $address : null,
            'language' => $language,
            'restaurant_id' => $restaurantId,
        ]);

        header('Location: /admin/settings.php?saved=1');
        exit;
    } catch (Throwable $exception) {
        if ($exception instanceof PDOException) {
            error_log($exception->getMessage());
            $error = 'Unable to save restaurant settings.';
        } else {
            $error = $exception->getMessage();
        }

        $restaurant['name'] = $name;
        $restaurant['description'] = $description;
        $restaurant['phone'] = $phone;
        $restaurant['address'] = $address;
        $restaurant['default_language'] = $language;
    }
}

if (isset($_GET['saved'])) {
    $success = 'Restaurant settings updated successfully.';
} elseif (($_GET['logo'] ?? '') === 'uploaded') {
    $success = 'Restaurant logo uploaded successfully.';
} elseif (($_GET['logo'] ?? '') === 'removed') {
    $success = 'Restaurant logo removed successfully.';
} elseif (isset($_GET['logo_error'])) {
    $error = 'Logo operation failed. Check the image format, file size and server permissions.';
}

$csrfToken = Csrf::token();
$publicMenuPath = '/' . $restaurant['slug'];

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Restaurant Settings - QMenuFy</title>
    <link rel="stylesheet" href="/assets/css/app.css">
    <style>
        .panel { padding: 25px 0 50px; }
        .header {
            display:flex;
            justify-content:space-between;
            align-items:center;
            flex-wrap:wrap;
            gap:15px;
        }
        .header h1 { font-size:29px; }
        .muted {
            color:#9999aa;
            font-size:13px;
            line-height:1.6;
        }
        .section {
            margin-top:20px;
            padding:21px;
            border:1px solid #29253a;
            border-radius:12px;
            background:#11101a;
        }
        .section h2 { margin-top:0; font-size:20px; }
        .field { margin:15px 0; }
        .field label {
            display:block;
            margin-bottom:7px;
            color:#c4b5fd;
            font-size:13px;
        }
        .field input,
        .field textarea,
        .field select {
            width:100%;
            padding:12px;
            border:1px solid #383349;
            border-radius:8px;
            background:#09090f;
            color:white;
            font:inherit;
        }
        .field textarea { min-height:100px; resize:vertical; }
        .logo-preview {
            display:block;
            width:150px;
            height:150px;
            max-width:100%;
            margin:12px 0;
            padding:10px;
            object-fit:contain;
            border:1px solid #383349;
            border-radius:10px;
            background:#09090f;
        }
        .logo-actions {
            display:flex;
            flex-wrap:wrap;
            align-items:center;
            gap:10px;
        }
        .readonly {
            opacity:.75;
            cursor:not-allowed;
        }
        button,.back {
            display:inline-block;
            padding:11px 16px;
            border:1px solid #51436e;
            border-radius:8px;
            background:#211a32;
            color:#ddd6fe;
            font:inherit;
            font-size:13px;
            cursor:pointer;
            text-decoration:none;
        }
        .primary {
            background:#8b5cf6;
            border-color:#8b5cf6;
            color:white;
            font-weight:700;
        }
        .success,.error {
            margin-top:16px;
            padding:12px;
            border-radius:8px;
            font-size:13px;
        }
        .success { border:1px solid #286044; color:#86efac; }
        .error { border:1px solid #713b48; color:#fca5a5; }
        .notice {
            padding:13px;
            border:1px solid #51436e;
            border-radius:8px;
            color:#c4b5fd;
            font-size:13px;
            line-height:1.6;
        }
        @media(max-width:500px) {
            .section { padding:16px; }
        }
    </style>
</head>
<body>
<main class="container">
    <div class="brand">QMenuFy<span>2.0</span></div>

    <section class="panel">
        <div class="header">
            <div>
                <p class="eyebrow">RESTAURANT MANAGEMENT</p>
                <h1>Restaurant Settings</h1>
                <p class="muted">Manage your restaurant information.</p>
            </div>
            <a class="back" href="/admin/">Dashboard</a>
        </div>

        <?php if ($success !== null): ?>
            <div class="success"><?= settings_e($success) ?></div>
        <?php endif; ?>

        <?php if ($error !== null): ?>
            <div class="error"><?= settings_e($error) ?></div>
        <?php endif; ?>

        <section class="section">
            <h2>Restaurant logo</h2>
            <p class="muted">
                Upload a JPG, PNG or WebP image. Maximum file size: 2 MB.
                Maximum dimensions: 3000 × 3000 pixels.
            </p>

            <?php if (!empty($restaurant['logo_path'])): ?>
                <img
                    class="logo-preview"
                    src="<?= settings_e($restaurant['logo_path']) ?>"
                    alt="<?= settings_e($restaurant['name']) ?> logo"
                >
            <?php else: ?>
                <p class="muted">No restaurant logo has been uploaded.</p>
            <?php endif; ?>

            <form method="POST"
                  action="/admin/settings.php"
                  enctype="multipart/form-data">
                <input type="hidden" name="_csrf_token"
                       value="<?= settings_e($csrfToken) ?>">
                <input type="hidden" name="action" value="upload_logo">

                <div class="field">
                    <label for="logo">Choose logo</label>
                    <input
                        id="logo"
                        name="logo"
                        type="file"
                        accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                        required
                    >
                </div>

                <div class="logo-actions">
                    <button class="primary" type="submit">
                        <?= !empty($restaurant['logo_path']) ? 'Replace logo' : 'Upload logo' ?>
                    </button>
                </div>
            </form>

            <?php if (!empty($restaurant['logo_path'])): ?>
                <form method="POST"
                      action="/admin/settings.php"
                      onsubmit="return confirm('Remove the restaurant logo?');">
                    <input type="hidden" name="_csrf_token"
                           value="<?= settings_e($csrfToken) ?>">
                    <input type="hidden" name="action" value="remove_logo">
                    <button type="submit">Remove logo</button>
                </form>
            <?php endif; ?>
        </section>

        <section class="section">
            <h2>Restaurant information</h2>

            <form method="POST" action="/admin/settings.php">
                <input type="hidden" name="_csrf_token"
                       value="<?= settings_e($csrfToken) ?>">
                <input type="hidden" name="action" value="update_settings">

                <div class="field">
                    <label for="name">Restaurant name</label>
                    <input id="name" name="name" maxlength="150"
                           value="<?= settings_e($restaurant['name']) ?>"
                           required>
                </div>

                <div class="field">
                    <label for="description">Description</label>
                    <textarea id="description" name="description"
                              maxlength="10000"><?= settings_e($restaurant['description']) ?></textarea>
                </div>

                <div class="field">
                    <label for="phone">Phone</label>
                    <input id="phone" name="phone" maxlength="30"
                           value="<?= settings_e($restaurant['phone']) ?>">
                </div>

                <div class="field">
                    <label for="address">Address</label>
                    <input id="address" name="address" maxlength="255"
                           value="<?= settings_e($restaurant['address']) ?>">
                </div>

                <div class="field">
                    <label for="default_language">Default menu language</label>
                    <select id="default_language" name="default_language">
                        <option value="sq" <?= $restaurant['default_language'] === 'sq' ? 'selected' : '' ?>>Albanian</option>
                        <option value="en" <?= $restaurant['default_language'] === 'en' ? 'selected' : '' ?>>English</option>
                        <option value="tr" <?= $restaurant['default_language'] === 'tr' ? 'selected' : '' ?>>Turkish</option>
                        <option value="de" <?= $restaurant['default_language'] === 'de' ? 'selected' : '' ?>>German</option>
                    </select>
                </div>

                <button class="primary" type="submit">Save settings</button>
            </form>
        </section>

        <section class="section">
            <h2>Public menu address</h2>

            <div class="field">
                <label for="slug">Restaurant slug</label>
                <input id="slug" class="readonly"
                       value="<?= settings_e($restaurant['slug']) ?>"
                       readonly>
            </div>

            <div class="field">
                <label for="public-url">Public menu path</label>
                <input id="public-url" class="readonly"
                       value="<?= settings_e($publicMenuPath) ?>"
                       readonly>
            </div>

            <p class="notice">
                Your restaurant address is read-only. Changing it could
                invalidate QR codes that have already been printed.
                Contact the platform administrator if an address change
                is necessary.
            </p>

            <p>
                <a class="back" href="<?= settings_e($publicMenuPath) ?>"
                   target="_blank" rel="noopener">Open public menu</a>
            </p>
        </section>

        <section class="section">
            <h2>Account information</h2>
            <p class="muted">
                Restaurant ID: <?= (int) $restaurant['id'] ?>
            </p>
            <p class="muted">
                Account status: <?= settings_e($restaurant['status']) ?>
            </p>
            <p class="muted">
                Created: <?= settings_e($restaurant['created_at']) ?>
            </p>
        </section>
    </section>

    <footer>QMenuFy 2.2.2 · Restaurant settings</footer>
</main>
</body>
</html>
