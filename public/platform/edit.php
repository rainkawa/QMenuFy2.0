<?php

declare(strict_types=1);

require dirname(__DIR__, 2) . '/app/bootstrap.php';

use QMenuFy\Core\Auth;
use QMenuFy\Core\Csrf;
use QMenuFy\Core\Database;
use QMenuFy\Core\PublicUrl;

if (!Auth::hasRole('platform_admin')) {
    if (Auth::check()) {
        http_response_code(403);
        exit('Access denied.');
    }

    header('Location: /login.php');
    exit;
}

function management_e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

$pdo = Database::connection();

$restaurantId = filter_var(
    $_GET['id'] ?? null,
    FILTER_VALIDATE_INT
);

if (!$restaurantId || $restaurantId < 1) {
    http_response_code(400);
    exit('Invalid restaurant ID.');
}

$statement = $pdo->prepare(
    'SELECT
        r.id,
        r.name,
        r.slug,
        r.description,
        r.phone,
        r.address,
        r.default_language,
        r.status,
        r.created_at AS restaurant_created_at,
        r.updated_at AS restaurant_updated_at,
        u.id AS manager_id,
        u.name AS manager_name,
        u.email AS manager_email,
        u.status AS manager_status,
        u.created_at AS manager_created_at,
        u.updated_at AS manager_updated_at,
        u.last_login_at AS manager_last_login_at
     FROM restaurants r
     LEFT JOIN users u
        ON u.restaurant_id = r.id
        AND u.role = "restaurant"
     WHERE r.id = :id
     ORDER BY u.id ASC
     LIMIT 1'
);

$statement->execute(['id' => $restaurantId]);
$restaurant = $statement->fetch();

if (!$restaurant) {
    http_response_code(404);
    exit('Restaurant not found.');
}

$error = null;
$success = isset($_GET['saved'])
    ? 'Restaurant and manager information updated successfully.'
    : (isset($_GET['password_reset'])
        ? 'Restaurant manager password was reset successfully.'
        : null);

$passwordResetErrors = [
    'invalid' => 'Enter a valid new password and confirmation.',
    'length' => 'New password must contain at least 12 characters.',
    'mismatch' => 'The new password and confirmation do not match.',
    'no_manager' => 'This restaurant has no manager account.',
    'failed' => 'Password reset failed. Please try again.',
];

$passwordResetError = $passwordResetErrors[
    (string) ($_GET['password_error'] ?? '')
] ?? null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Csrf::verify($_POST['_csrf_token'] ?? null)) {
        http_response_code(403);
        exit('Invalid security token.');
    }

    try {
        if ($restaurant['manager_id'] === null) {
            throw new RuntimeException(
                'This restaurant has no manager account.'
            );
        }

        $name = trim((string) ($_POST['name'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        $phone = trim((string) ($_POST['phone'] ?? ''));
        $address = trim((string) ($_POST['address'] ?? ''));
        $language = (string) ($_POST['default_language'] ?? '');
        $managerName = trim((string) ($_POST['manager_name'] ?? ''));
        $email = mb_strtolower(trim((string) ($_POST['manager_email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');

        if ($name === '' || mb_strlen($name) > 150) {
            throw new RuntimeException('Invalid restaurant name.');
        }

        if (mb_strlen($description) > 10000) {
            throw new RuntimeException('Description is too long.');
        }

        if (strlen($phone) > 30 || strlen($address) > 255) {
            throw new RuntimeException('Phone or address is too long.');
        }

        if (!in_array($language, ['sq', 'en', 'tr', 'de'], true)) {
            throw new RuntimeException('Invalid default language.');
        }

        if ($managerName === '' || mb_strlen($managerName) > 120) {
            throw new RuntimeException('Invalid manager name.');
        }

        if (
            !filter_var($email, FILTER_VALIDATE_EMAIL) ||
            strlen($email) > 190
        ) {
            throw new RuntimeException('Invalid manager email.');
        }

        if (
            $password !== '' &&
            (
                strlen($password) < 12 ||
                (
                    PASSWORD_DEFAULT === PASSWORD_BCRYPT &&
                    strlen($password) > 72
                )
            )
        ) {
            throw new RuntimeException(
                'New password must contain at least 12 characters and must not exceed 72 bytes when using bcrypt.'
            );
        }

        $duplicate = $pdo->prepare(
            'SELECT id
             FROM users
             WHERE email = :email
               AND id <> :manager_id
             LIMIT 1'
        );

        $duplicate->execute([
            'email' => $email,
            'manager_id' => (int) $restaurant['manager_id'],
        ]);

        if ($duplicate->fetch()) {
            throw new RuntimeException(
                'This email address is already used by another account.'
            );
        }

        $pdo->beginTransaction();

        $updateRestaurant = $pdo->prepare(
            'UPDATE restaurants
             SET name = :name,
                 description = :description,
                 phone = :phone,
                 address = :address,
                 default_language = :language
             WHERE id = :id'
        );

        $updateRestaurant->execute([
            'name' => $name,
            'description' => $description !== '' ? $description : null,
            'phone' => $phone !== '' ? $phone : null,
            'address' => $address !== '' ? $address : null,
            'language' => $language,
            'id' => $restaurantId,
        ]);

        if ($password !== '') {
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);

            if ($passwordHash === false) {
                throw new RuntimeException('Unable to secure the new password.');
            }

            $updateManager = $pdo->prepare(
                'UPDATE users
                 SET name = :name,
                     email = :email,
                     password_hash = :password_hash,
                     session_version = session_version + 1
                 WHERE id = :id
                   AND restaurant_id = :restaurant_id
                   AND role = "restaurant"'
            );

            $updateManager->execute([
                'name' => $managerName,
                'email' => $email,
                'password_hash' => $passwordHash,
                'id' => (int) $restaurant['manager_id'],
                'restaurant_id' => $restaurantId,
            ]);
        } else {
            $updateManager = $pdo->prepare(
                'UPDATE users
                 SET name = :name,
                     email = :email
                 WHERE id = :id
                   AND restaurant_id = :restaurant_id
                   AND role = "restaurant"'
            );

            $updateManager->execute([
                'name' => $managerName,
                'email' => $email,
                'id' => (int) $restaurant['manager_id'],
                'restaurant_id' => $restaurantId,
            ]);
        }

        if ($updateManager->rowCount() === 0) {
            $verifyManager = $pdo->prepare(
                'SELECT id FROM users
                 WHERE id = :id
                   AND restaurant_id = :restaurant_id
                   AND role = "restaurant"
                 LIMIT 1'
            );

            $verifyManager->execute([
                'id' => (int) $restaurant['manager_id'],
                'restaurant_id' => $restaurantId,
            ]);

            if (!$verifyManager->fetch()) {
                throw new RuntimeException('Manager account not found.');
            }
        }

        $pdo->commit();

        header(
            'Location: /platform/edit.php?id=' .
            $restaurantId . '&saved=1'
        );
        exit;
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        if ($exception instanceof PDOException) {
            error_log($exception->getMessage());
            $error = 'Database operation failed.';
        } else {
            $error = $exception->getMessage();
        }
    }

    $restaurant['name'] = $name ?? $restaurant['name'];
    $restaurant['description'] = $description ?? $restaurant['description'];
    $restaurant['phone'] = $phone ?? $restaurant['phone'];
    $restaurant['address'] = $address ?? $restaurant['address'];
    $restaurant['default_language'] = $language ?? $restaurant['default_language'];
    $restaurant['manager_name'] = $managerName ?? $restaurant['manager_name'];
    $restaurant['manager_email'] = $email ?? $restaurant['manager_email'];
}

$csrfToken = Csrf::token();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Restaurant - QMenuFy</title>
    <link rel="stylesheet" href="/assets/css/app.css">
    <style>
        .panel { padding: 28px 0 50px; }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
        }
        .header h1 { font-size: 30px; }
        .muted { color: #9999aa; font-size: 13px; line-height: 1.6; }
        .section {
            margin-top: 20px;
            padding: 21px;
            border: 1px solid #29253a;
            border-radius: 12px;
            background: #11101a;
        }
        .section h2 { margin-top: 0; font-size: 20px; }
        .field { margin: 15px 0; }
        .field label {
            display: block;
            margin-bottom: 7px;
            color: #c4b5fd;
            font-size: 13px;
        }
        .field input, .field textarea, .field select {
            width: 100%;
            padding: 12px;
            border: 1px solid #383349;
            border-radius: 8px;
            background: #09090f;
            color: white;
            font: inherit;
        }
        .field textarea { min-height: 100px; resize: vertical; }
        .grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 0 14px;
        }
        .readonly { opacity: .7; cursor: not-allowed; }
        .button {
            display: inline-block;
            padding: 11px 16px;
            border: 1px solid #51436e;
            border-radius: 8px;
            background: #211a32;
            color: #ddd6fe;
            text-decoration: none;
            font: inherit;
            cursor: pointer;
        }
        .primary {
            background: #8b5cf6;
            border-color: #8b5cf6;
            color: white;
            font-weight: 700;
        }
        .success, .error, .notice {
            margin-top: 16px;
            padding: 13px;
            border-radius: 8px;
            font-size: 13px;
            line-height: 1.6;
        }
        .success { border: 1px solid #286044; color: #86efac; }
        .error { border: 1px solid #713b48; color: #fca5a5; }
        .notice { border: 1px solid #51436e; color: #c4b5fd; }
        @media(max-width: 550px) {
            .grid { grid-template-columns: 1fr; }
            .section { padding: 16px; }
        }
    </style>
</head>
<body>
<main class="container">
    <a class="brand" href="/" aria-label="QMenuFy homepage">QMenuFy</a>

    <section class="panel">
        <div class="header">
            <div>
                <p class="eyebrow">PLATFORM MANAGEMENT</p>
                <h1>Edit Restaurant</h1>
                <p class="muted">
                    Restaurant ID: <?= (int) $restaurant['id'] ?>
                </p>
            </div>
            <a class="button" href="/platform/">Back to dashboard</a>
        </div>

        <?php if ($success !== null): ?>
            <div class="success"><?= management_e($success) ?></div>
        <?php endif; ?>

        <?php if ($error !== null): ?>
            <div class="error"><?= management_e($error) ?></div>
        <?php endif; ?>

        <?php if ($passwordResetError !== null): ?>
            <div class="error"><?= management_e($passwordResetError) ?></div>
        <?php endif; ?>

        <form method="POST"
              action="/platform/edit.php?id=<?= (int) $restaurantId ?>">

            <input type="hidden" name="_csrf_token"
                   value="<?= management_e($csrfToken) ?>">

            <section class="section">
                <h2>Account overview</h2>

                <div class="grid">
                    <div class="field">
                        <label>Restaurant status</label>
                        <p class="muted">
                            <?= management_e($restaurant['status']) ?>
                        </p>
                    </div>

                    <div class="field">
                        <label>Manager account status</label>
                        <p class="muted">
                            <?= management_e($restaurant['manager_status'] ?? 'Not assigned') ?>
                        </p>
                    </div>

                    <div class="field">
                        <label>Restaurant created</label>
                        <p class="muted">
                            <?= management_e(date('Y-m-d H:i', strtotime((string) $restaurant['restaurant_created_at']))) ?>
                        </p>
                    </div>

                    <div class="field">
                        <label>Restaurant last updated</label>
                        <p class="muted">
                            <?= management_e(date('Y-m-d H:i', strtotime((string) $restaurant['restaurant_updated_at']))) ?>
                        </p>
                    </div>

                    <div class="field">
                        <label>Manager account created</label>
                        <p class="muted">
                            <?php if (!empty($restaurant['manager_created_at'])): ?>
                                <?= management_e(date('Y-m-d H:i', strtotime((string) $restaurant['manager_created_at']))) ?>
                            <?php else: ?>
                                Not available
                            <?php endif; ?>
                        </p>
                    </div>

                    <div class="field">
                        <label>Manager account last updated</label>
                        <p class="muted">
                            <?php if (!empty($restaurant['manager_updated_at'])): ?>
                                <?= management_e(date('Y-m-d H:i', strtotime((string) $restaurant['manager_updated_at']))) ?>
                            <?php else: ?>
                                Not available
                            <?php endif; ?>
                        </p>
                    </div>

                    <div class="field">
                        <label>Manager last login</label>
                        <p class="muted">
                            <?php if (!empty($restaurant['manager_last_login_at'])): ?>
                                <?= management_e(date('Y-m-d H:i', strtotime((string) $restaurant['manager_last_login_at']))) ?>
                            <?php else: ?>
                                Never
                            <?php endif; ?>
                        </p>
                    </div>
                </div>
            </section>

            <section class="section">
                <h2>Restaurant information</h2>

                <div class="field">
                    <label for="name">Restaurant name *</label>
                    <input id="name" name="name" maxlength="150"
                           value="<?= management_e($restaurant['name']) ?>"
                           required>
                </div>

                <div class="field">
                    <label for="slug">Public menu slug</label>
                    <input id="slug" class="readonly"
                           value="<?= management_e($restaurant['slug']) ?>"
                           readonly>
                </div>

                <div class="field">
                    <label for="description">Description</label>
                    <textarea id="description" name="description"
                              maxlength="10000"><?= management_e($restaurant['description']) ?></textarea>
                </div>

                <div class="grid">
                    <div class="field">
                        <label for="phone">Phone</label>
                        <input id="phone" name="phone" maxlength="30"
                               value="<?= management_e($restaurant['phone']) ?>">
                    </div>

                    <div class="field">
                        <label for="address">Address</label>
                        <input id="address" name="address" maxlength="255"
                               value="<?= management_e($restaurant['address']) ?>">
                    </div>
                </div>

                <div class="field">
                    <label for="default_language">Default language</label>
                    <select id="default_language" name="default_language">
                        <option value="sq" <?= $restaurant['default_language'] === 'sq' ? 'selected' : '' ?>>Albanian</option>
                        <option value="en" <?= $restaurant['default_language'] === 'en' ? 'selected' : '' ?>>English</option>
                        <option value="tr" <?= $restaurant['default_language'] === 'tr' ? 'selected' : '' ?>>Turkish</option>
                        <option value="de" <?= $restaurant['default_language'] === 'de' ? 'selected' : '' ?>>German</option>
                    </select>
                </div>

                <p class="notice">
                    The public slug cannot be changed here because existing
                    printed QR codes depend on the current menu address.
                </p>
            </section>

            <section class="section">
                <h2>Restaurant manager account</h2>

                <div class="field">
                    <label for="manager_name">Manager name *</label>
                    <input id="manager_name" name="manager_name"
                           maxlength="120"
                           value="<?= management_e($restaurant['manager_name']) ?>"
                           required>
                </div>

                <div class="field">
                    <label for="manager_email">Manager email *</label>
                    <input id="manager_email" name="manager_email"
                           type="email" maxlength="190"
                           value="<?= management_e($restaurant['manager_email']) ?>"
                           required>
                </div>

                <div class="field">
                    <label for="password">New password (optional)</label>
                    <input id="password" name="password" type="password"
                           minlength="12" maxlength="72"
                           autocomplete="new-password">
                    <p class="muted">
                        Leave empty to keep the current password.
                        If entered, it must contain at least 12 characters and must not exceed 72 bytes when using bcrypt.
                    </p>
                </div>
            </section>

            <section class="section">
                <button class="button primary" type="submit">
                    Save changes
                </button>
                <a class="button" href="/platform/">Cancel</a>
            </section>
        </form>

        <?php if ($restaurant['manager_id'] !== null): ?>
            <section class="section">
                <h2>Reset manager password</h2>
                <p class="muted">
                    Set a new password for this restaurant manager.
                    The password is saved securely and is never displayed.
                </p>

                <form method="POST" action="/platform/reset-password.php">
                    <input type="hidden" name="_csrf_token"
                           value="<?= management_e($csrfToken) ?>">
                    <input type="hidden" name="restaurant_id"
                           value="<?= (int) $restaurantId ?>">

                    <div class="field">
                        <label for="reset_new_password">New password *</label>
                        <input id="reset_new_password" name="new_password"
                               type="password" minlength="12" maxlength="72"
                               autocomplete="new-password" required>
                    </div>

                    <div class="field">
                        <label for="reset_confirm_password">Confirm new password *</label>
                        <input id="reset_confirm_password" name="confirm_password"
                               type="password" minlength="12" maxlength="72"
                               autocomplete="new-password" required>
                    </div>

                    <button class="button primary" type="submit"
                            onclick="return confirm('Reset this restaurant manager password?');">
                        Reset manager password
                    </button>
                </form>
            </section>
        <?php endif; ?>
    </section>

    <footer>QMenuFy · Platform management</footer>
</main>
</body>
</html>
