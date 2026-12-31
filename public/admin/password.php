<?php

declare(strict_types=1);

require dirname(__DIR__, 2) . '/app/bootstrap.php';

use QMenuFy\Core\Auth;
use QMenuFy\Core\Csrf;
use QMenuFy\Core\Database;

if (!Auth::hasRole('restaurant')) {
    if (Auth::check()) {
        http_response_code(403);
        exit('Access denied.');
    }

    header('Location: /login.php');
    exit;
}

$user = Auth::user();

if (!$user || empty($user['restaurant_id'])) {
    http_response_code(403);
    exit('Invalid restaurant account.');
}

$userId = (int) $user['id'];
$restaurantId = (int) $user['restaurant_id'];
$pdo = Database::connection();

$error = null;
$success = isset($_GET['changed'])
    ? 'Your password was changed successfully.'
    : null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Csrf::verify($_POST['_csrf_token'] ?? null)) {
        http_response_code(403);
        exit('Invalid security token.');
    }

    $currentPassword = (string) ($_POST['current_password'] ?? '');
    $newPassword = (string) ($_POST['new_password'] ?? '');
    $confirmPassword = (string) ($_POST['confirm_password'] ?? '');

    try {
        if (
            $currentPassword === '' ||
            $newPassword === '' ||
            $confirmPassword === ''
        ) {
            throw new RuntimeException('All password fields are required.');
        }

        if (strlen($newPassword) < 12) {
            throw new RuntimeException(
                'New password must contain at least 12 characters.'
            );
        }

        if (strlen($newPassword) > 72) {
            throw new RuntimeException(
                'New password must not exceed 72 bytes.'
            );
        }

        if (!hash_equals($newPassword, $confirmPassword)) {
            throw new RuntimeException('New passwords do not match.');
        }

        $statement = $pdo->prepare(
            'SELECT password_hash
             FROM users
             WHERE id = :user_id
               AND restaurant_id = :restaurant_id
               AND role = "restaurant"
               AND status = "active"
             LIMIT 1'
        );

        $statement->execute([
            'user_id' => $userId,
            'restaurant_id' => $restaurantId,
        ]);

        $account = $statement->fetch();

        if (
            !$account ||
            !password_verify($currentPassword, $account['password_hash'])
        ) {
            throw new RuntimeException('Current password is incorrect.');
        }

        if (password_verify($newPassword, $account['password_hash'])) {
            throw new RuntimeException(
                'New password must be different from the current password.'
            );
        }

        $newHash = password_hash($newPassword, PASSWORD_DEFAULT);

        if ($newHash === false) {
            throw new RuntimeException('Unable to secure the new password.');
        }

        $update = $pdo->prepare(
            'UPDATE users
             SET password_hash = :new_hash,
                 session_version = session_version + 1
             WHERE id = :user_id
               AND restaurant_id = :restaurant_id
               AND role = "restaurant"
               AND status = "active"
               AND password_hash = :current_hash'
        );

        $update->execute([
            'new_hash' => $newHash,
            'user_id' => $userId,
            'restaurant_id' => $restaurantId,
            'current_hash' => $account['password_hash'],
        ]);

        if ($update->rowCount() !== 1) {
            throw new RuntimeException(
                'Password could not be changed. Please sign in again.'
            );
        }

        $_SESSION['user']['session_version'] =
            (int) ($_SESSION['user']['session_version'] ?? 1) + 1;

        session_regenerate_id(true);
        Csrf::regenerate();

        header('Location: /admin/password.php?changed=1');
        exit;
    } catch (Throwable $exception) {
        if ($exception instanceof PDOException) {
            error_log($exception->getMessage());
            $error = 'Unable to update your password.';
        } else {
            $error = $exception->getMessage();
        }
    }
}

$csrfToken = Csrf::token();

function password_page_e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Change Password - QMenuFy</title>
    <link rel="stylesheet" href="/assets/css/app.css">
    <style>
        .panel {
            width: 100%;
            max-width: 560px;
            margin: 35px auto;
        }
        .section {
            padding: 22px;
            border: 1px solid #29253a;
            border-radius: 12px;
            background: #11101a;
        }
        .muted {
            color: #9999aa;
            font-size: 13px;
            line-height: 1.6;
        }
        .field {
            margin: 18px 0;
        }
        .field label {
            display: block;
            margin-bottom: 8px;
            color: #c4b5fd;
            font-size: 13px;
        }
        .field input {
            width: 100%;
            padding: 12px;
            border: 1px solid #383349;
            border-radius: 8px;
            background: #09090f;
            color: white;
            font: inherit;
        }
        button, .back {
            display: inline-block;
            padding: 12px 16px;
            border: 1px solid #51436e;
            border-radius: 8px;
            background: #211a32;
            color: #ddd6fe;
            font: inherit;
            text-decoration: none;
            cursor: pointer;
        }
        .primary {
            background: #8b5cf6;
            border-color: #8b5cf6;
            color: white;
            font-weight: 700;
        }
        .success, .error {
            margin: 16px 0;
            padding: 12px;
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
        .actions {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 22px;
        }
        @media(max-width: 500px) {
            .section { padding: 16px; }
        }
    </style>
</head>
<body>
<main class="container">
    <a class="brand" href="/" aria-label="QMenuFy homepage">QMenuFy</a>

    <section class="panel">
        <div class="section">
            <p class="eyebrow">ACCOUNT SECURITY</p>
            <h1>Change Password</h1>
            <p class="muted">
                Update the password used to access your restaurant account.
            </p>

            <?php if ($success !== null): ?>
                <div class="success"><?= password_page_e($success) ?></div>
            <?php endif; ?>

            <?php if ($error !== null): ?>
                <div class="error"><?= password_page_e($error) ?></div>
            <?php endif; ?>

            <form method="POST" action="/admin/password.php">
                <input
                    type="hidden"
                    name="_csrf_token"
                    value="<?= password_page_e($csrfToken) ?>"
                >

                <div class="field">
                    <label for="current_password">Current password</label>
                    <input
                        id="current_password"
                        name="current_password"
                        type="password"
                        autocomplete="current-password"
                        required
                    >
                </div>

                <div class="field">
                    <label for="new_password">New password</label>
                    <input
                        id="new_password"
                        name="new_password"
                        type="password"
                        minlength="12"
                        maxlength="72"
                        autocomplete="new-password"
                        required
                    >
                    <p class="muted">Minimum 12 characters.</p>
                </div>

                <div class="field">
                    <label for="confirm_password">Confirm new password</label>
                    <input
                        id="confirm_password"
                        name="confirm_password"
                        type="password"
                        minlength="12"
                        maxlength="72"
                        autocomplete="new-password"
                        required
                    >
                </div>

                <div class="actions">
                    <button class="primary" type="submit">
                        Update password
                    </button>
                    <a class="back" href="/admin/">Back to dashboard</a>
                </div>
            </form>
        </div>
    </section>

    <footer>QMenuFy · Account security</footer>
</main>
</body>
</html>
