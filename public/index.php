<?php

declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

use QMenuFy\Core\Auth;
use QMenuFy\Core\Csrf;

$user = Auth::user();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="QMenuFy digital QR menu platform.">
    <title>QMenuFy 2.0</title>
    <link rel="stylesheet" href="/assets/css/app.css">
    <style>
        .account {
            margin-top: 24px;
            padding: 18px;
            border: 1px solid #29253a;
            border-radius: 12px;
            color: #c4b5fd;
        }
        .account a {
            color: #a78bfa;
            text-decoration: none;
        }
        .logout-button {
            margin-top: 14px;
            padding: 10px 16px;
            border: 1px solid #51436e;
            border-radius: 8px;
            background: transparent;
            color: #ddd6fe;
            cursor: pointer;
        }
    </style>
</head>
<body>
    <main class="container">
        <div class="brand">QMenuFy<span>2.0</span></div>

        <section class="welcome">
            <p class="eyebrow">DIGITAL MENU PLATFORM</p>
            <h1>Welcome to QMenuFy.</h1>
            <p class="description">
                A simple and modern digital menu platform.
            </p>

            <?php if ($user === null): ?>
                <div class="status">
                    <span class="status-dot"></span>
                    Application is running
                </div>

                <div class="account">
                    <a href="/login.php">Sign in to your account</a>
                </div>
            <?php else: ?>
                <div class="account">
                    Signed in as
                    <strong>
                        <?= htmlspecialchars($user['name'], ENT_QUOTES, 'UTF-8') ?>
                    </strong>
                    <br>
                    <?= htmlspecialchars($user['email'], ENT_QUOTES, 'UTF-8') ?>
                    <br>
                    Role:
                    <?= htmlspecialchars($user['role'], ENT_QUOTES, 'UTF-8') ?>

                    <form method="POST" action="/logout.php">
                        <input
                            type="hidden"
                            name="_csrf_token"
                            value="<?= htmlspecialchars(Csrf::token(), ENT_QUOTES, 'UTF-8') ?>"
                        >
                        <button class="logout-button" type="submit">
                            Sign out
                        </button>
                    </form>
                </div>
            <?php endif; ?>
        </section>

        <footer>QMenuFy 2.1.8 · <a href="/privacy.php">Privacy</a> · <a href="/terms.php">Terms</a></footer>
    </main>
</body>
</html>
