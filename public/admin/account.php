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

function account_page_e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

$statement = $pdo->prepare(
    'SELECT id, name, email, password_hash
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

if (!$account) {
    Auth::logout();
    header('Location: /login.php');
    exit;
}

$name = (string) $account['name'];
$email = (string) $account['email'];
$error = null;
$success = isset($_GET['saved'])
    ? 'Your account details were updated successfully.'
    : null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Csrf::verify($_POST['_csrf_token'] ?? null)) {
        http_response_code(403);
        exit('Invalid security token.');
    }

    $name = trim((string) ($_POST['name'] ?? ''));
    $email = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
    $currentPassword = (string) ($_POST['current_password'] ?? '');

    try {
        if ($name === '' || mb_strlen($name) > 120) {
            throw new RuntimeException(
                'Name is required and must not exceed 120 characters.'
            );
        }

        if (
            !filter_var($email, FILTER_VALIDATE_EMAIL) ||
            strlen($email) > 190
        ) {
            throw new RuntimeException('Enter a valid email address.');
        }

        if ($currentPassword === '') {
            throw new RuntimeException(
                'Your current password is required to save account changes.'
            );
        }

        if (!password_verify(
            $currentPassword,
            (string) $account['password_hash']
        )) {
            throw new RuntimeException('Current password is incorrect.');
        }

        if (
            $name === (string) $account['name'] &&
            $email === (string) $account['email']
        ) {
            throw new RuntimeException('No account details have changed.');
        }

        $duplicate = $pdo->prepare(
            'SELECT id
             FROM users
             WHERE email = :email
               AND id <> :user_id
             LIMIT 1'
        );

        $duplicate->execute([
            'email' => $email,
            'user_id' => $userId,
        ]);

        if ($duplicate->fetch()) {
            throw new RuntimeException(
                'This email address is already used by another account.'
            );
        }

        $update = $pdo->prepare(
            'UPDATE users
             SET name = :name,
                 email = :email
             WHERE id = :user_id
               AND restaurant_id = :restaurant_id
               AND role = "restaurant"
               AND status = "active"
               AND password_hash = :current_hash
               AND name = :current_name
               AND email = :current_email'
        );

        $update->execute([
            'name' => $name,
            'email' => $email,
            'user_id' => $userId,
            'restaurant_id' => $restaurantId,
            'current_hash' => $account['password_hash'],
            'current_name' => $account['name'],
            'current_email' => $account['email'],
        ]);

        if ($update->rowCount() !== 1) {
            throw new RuntimeException(
                'Account details could not be updated. Reload the page and try again.'
            );
        }

        session_regenerate_id(true);
        Csrf::regenerate();

        header('Location: /admin/account.php?saved=1');
        exit;
    } catch (Throwable $exception) {
        if ($exception instanceof PDOException) {
            error_log($exception->getMessage());
            $error = 'Unable to update account details. Check whether the email is already in use.';
        } else {
            $error = $exception->getMessage();
        }
    }
}

$csrfToken = Csrf::token();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Account - QMenuFy</title>
    <link rel="stylesheet" href="/assets/css/app.css">
    <style>
        .panel {
            width: 100%;
            max-width: 600px;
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
        .success, .error, .notice {
            margin: 16px 0;
            padding: 12px;
            border-radius: 8px;
            font-size: 13px;
            line-height: 1.6;
        }
        .success {
            border: 1px solid #286044;
            color: #86efac;
        }
        .error {
            border: 1px solid #713b48;
            color: #fca5a5;
        }
        .notice {
            border: 1px solid #51436e;
            color: #c4b5fd;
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
            <p class="eyebrow">ACCOUNT MANAGEMENT</p>
            <h1>My Account</h1>
            <p class="muted">
                Manage the personal details used to access your restaurant account.
            </p>

            <?php if ($success !== null): ?>
                <div class="success"><?= account_page_e($success) ?></div>
            <?php endif; ?>

            <?php if ($error !== null): ?>
                <div class="error"><?= account_page_e($error) ?></div>
            <?php endif; ?>

            <form method="POST" action="/admin/account.php">
                <input
                    type="hidden"
                    name="_csrf_token"
                    value="<?= account_page_e($csrfToken) ?>"
                >

                <div class="field">
                    <label for="name">Account name</label>
                    <input
                        id="name"
                        name="name"
                        type="text"
                        maxlength="120"
                        autocomplete="name"
                        value="<?= account_page_e($name) ?>"
                        required
                    >
                </div>

                <div class="field">
                    <label for="email">Email address</label>
                    <input
                        id="email"
                        name="email"
                        type="email"
                        maxlength="190"
                        autocomplete="email"
                        value="<?= account_page_e($email) ?>"
                        required
                    >
                    <p class="muted">
                        Make sure the new email address is correct.
                        It will be used for your next login.
                    </p>
                </div>

                <div class="notice">
                    Confirm your identity with your current password before saving.
                    Password changes are managed separately.
                </div>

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

                <div class="actions">
                    <button class="primary" type="submit">
                        Save account details
                    </button>
                    <a class="back" href="/admin/">Back to dashboard</a>
                </div>
            </form>
        </div>
    </section>

    <footer>QMenuFy · Account management</footer>
</main>
</body>
</html>
