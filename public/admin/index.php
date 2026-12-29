<?php

declare(strict_types=1);

require dirname(__DIR__, 2) . '/app/bootstrap.php';

use QMenuFy\Core\Auth;
use QMenuFy\Core\Csrf;
use QMenuFy\Core\Database;

if (!Auth::check()) {
    header('Location: /login.php');
    exit;
}

if (!Auth::hasRole('restaurant')) {
    http_response_code(403);
    exit('Access denied.');
}

$user = Auth::user();

if (!$user || !$user['restaurant_id']) {
    http_response_code(403);
    exit('Restaurant account is not correctly configured.');
}

$restaurantId = (int) $user['restaurant_id'];
$pdo = Database::connection();

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

$error = null;
$success = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Csrf::verify($_POST['_csrf_token'] ?? null)) {
        http_response_code(403);
        exit('Invalid security token.');
    }

    if (($_POST['action'] ?? '') !== 'update_profile') {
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
            throw new RuntimeException('Restaurant name is required and must be under 150 characters.');
        }

        if (strlen($description) > 10000) {
            throw new RuntimeException('Description is too long.');
        }

        if (strlen($phone) > 30) {
            throw new RuntimeException('Phone number is too long.');
        }

        if (strlen($address) > 255) {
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

        header('Location: /admin/?saved=1');
        exit;
    } catch (Throwable $exception) {
        if ($exception instanceof PDOException) {
            error_log($exception->getMessage());
            $error = 'Unable to save restaurant information.';
        } else {
            $error = $exception->getMessage();
        }
    }
}

if (isset($_GET['saved'])) {
    $success = 'Restaurant information updated successfully.';
}

$statement = $pdo->prepare(
    'SELECT
        id,
        name,
        slug,
        description,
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

$categoryCount = $pdo->prepare(
    'SELECT COUNT(*) FROM categories WHERE restaurant_id = :id'
);
$categoryCount->execute(['id' => $restaurantId]);

$productCount = $pdo->prepare(
    'SELECT COUNT(*) FROM products WHERE restaurant_id = :id'
);
$productCount->execute(['id' => $restaurantId]);

$csrfToken = Csrf::token();

$qrFile = dirname(__DIR__) .
    '/uploads/qr/restaurant-' . $restaurantId . '.png';

$qrExists = is_file($qrFile);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Restaurant Dashboard - QMenuFy</title>
    <link rel="stylesheet" href="/assets/css/app.css">
    <style>
        .panel {
            padding: 25px 0 50px;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
        }

        .header h1 {
            font-size: 31px;
            letter-spacing: -1px;
        }

        .muted {
            color: #9999aa;
            font-size: 13px;
            line-height: 1.6;
        }

        .section {
            margin-top: 20px;
            padding: 21px;
            border: 1px solid #29253a;
            border-radius: 12px;
            background: #11101a;
        }

        .section h2 {
            margin-top: 0;
            font-size: 20px;
        }

        .stats {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px;
            margin-top: 22px;
        }

        .stat {
            padding: 18px;
            border: 1px solid #29253a;
            border-radius: 12px;
            background: #11101a;
        }

        .stat strong {
            display: block;
            margin-top: 8px;
            font-size: 27px;
        }

        .field {
            margin: 15px 0;
        }

        .field label {
            display: block;
            margin-bottom: 7px;
            color: #c4b5fd;
            font-size: 13px;
        }

        .field input,
        .field textarea,
        .field select {
            width: 100%;
            padding: 12px;
            border: 1px solid #383349;
            border-radius: 8px;
            background: #09090f;
            color: white;
            font: inherit;
        }

        .field textarea {
            min-height: 100px;
            resize: vertical;
        }

        .primary,
        .logout {
            padding: 12px 17px;
            border: 0;
            border-radius: 8px;
            background: #8b5cf6;
            color: white;
            font-weight: 700;
            cursor: pointer;
        }

        .logout {
            border: 1px solid #51436e;
            background: transparent;
            color: #c4b5fd;
        }

        .success,
        .error {
            margin-top: 18px;
            padding: 13px;
            border-radius: 8px;
            font-size: 13px;
        }

        .success {
            border: 1px solid #286044;
            color: #86efac;
        }

        .error {
            border: 1px solid #713b48;
            color: #fca5a5;
        }

        .info-row {
            padding: 11px 0;
            border-bottom: 1px solid #29253a;
        }

        .info-row:last-child {
            border-bottom: 0;
        }

        .info-row strong {
            display: block;
            margin-top: 5px;
            overflow-wrap: anywhere;
        }

        @media(max-width: 500px) {
            .section {
                padding: 16px;
            }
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
                <h1>Dashboard</h1>
                <p class="muted">
                    Welcome, <?= e($user['name']) ?>
                </p>
            </div>

            <form method="POST" action="/logout.php">
                <input type="hidden" name="_csrf_token" value="<?= e($csrfToken) ?>">
                <button class="logout" type="submit">Sign out</button>
            </form>
        </div>

        <?php if ($success !== null): ?>
            <div class="success"><?= e($success) ?></div>
        <?php endif; ?>

        <?php if ($error !== null): ?>
            <div class="error"><?= e($error) ?></div>
        <?php endif; ?>

        <div class="stats">
            <div class="stat">
                <span class="muted">Categories</span>
                <strong><?= (int) $categoryCount->fetchColumn() ?></strong>
            </div>

            <div class="stat">
                <span class="muted">Products</span>
                <strong><?= (int) $productCount->fetchColumn() ?></strong>
            </div>
        </div>

        <section class="section">
            <h2>Menu management</h2>
            <p class="muted">Manage categories and products or open your public menu.</p>
            <p><a href="/admin/categories.php">Manage categories</a></p>
            <p><a href="/admin/products.php">Manage products</a></p>
            <p><a href="/admin/translations.php">Manage translations</a></p>
            <p><a href="/menu.php?slug=<?= rawurlencode($restaurant['slug']) ?>" target="_blank" rel="noopener">Open public menu</a></p>
        </section>

        <section class="section">
            <h2>Restaurant information</h2>

            <div class="info-row">
                <span class="muted">Restaurant ID</span>
                <strong><?= (int) $restaurant['id'] ?></strong>
            </div>

            <div class="info-row">
                <span class="muted">Public menu address</span>
                <strong>/menu.php?slug=<?= e($restaurant['slug']) ?></strong>
            </div>

            <div class="info-row">
                <span class="muted">Account status</span>
                <strong><?= e($restaurant['status']) ?></strong>
            </div>

            <div class="info-row">
                <span class="muted">Created at</span>
                <strong><?= e($restaurant['created_at']) ?></strong>
            </div>
        </section>

        <section class="section">
            <h2>Restaurant QR code</h2>
            <p class="muted">
                Your QR code is managed by the QMenuFy platform administrator.
                You can download the existing code, but cannot create or replace it.
            </p>

            <?php if ($qrExists): ?>
                <p class="muted">Your QR code is ready.</p>
                <a class="primary" href="/admin/qr.php">
                    Download QR code (PNG)
                </a>
            <?php else: ?>
                <p class="muted">
                    Your QR code has not been created yet.
                    Please contact the platform administrator.
                </p>
            <?php endif; ?>
        </section>

        <section class="section">
            <h2>Edit restaurant profile</h2>
            <p class="muted">
                Changes apply only to your restaurant.
            </p>

            <form method="POST" action="/admin/">
                <input type="hidden" name="_csrf_token" value="<?= e($csrfToken) ?>">
                <input type="hidden" name="action" value="update_profile">

                <div class="field">
                    <label for="name">Restaurant name</label>
                    <input id="name" name="name" maxlength="150"
                           value="<?= e($restaurant['name']) ?>" required>
                </div>

                <div class="field">
                    <label for="description">Description</label>
                    <textarea id="description" name="description"
                              maxlength="10000"><?= e($restaurant['description']) ?></textarea>
                </div>

                <div class="field">
                    <label for="phone">Phone</label>
                    <input id="phone" name="phone" maxlength="30"
                           value="<?= e($restaurant['phone']) ?>">
                </div>

                <div class="field">
                    <label for="address">Address</label>
                    <input id="address" name="address" maxlength="255"
                           value="<?= e($restaurant['address']) ?>">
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

                <button class="primary" type="submit">
                    Save changes
                </button>
            </form>
        </section>
    </section>

    <footer>QMenuFy 2.0.7 · Restaurant administration</footer>
</main>
</body>
</html>
