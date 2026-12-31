<?php

declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

use QMenuFy\Core\Auth;
use QMenuFy\Core\Csrf;
use QMenuFy\Core\LoginRateLimiter;

if (Auth::check()) {
    header('Location: /');
    exit;
}

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Csrf::verify($_POST['_csrf_token'] ?? null)) {
        $error = 'Your session expired. Please try again.';
    } else {
        $email = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
        $rateLimitKey = LoginRateLimiter::key($email, $ip);
        $ipRateLimitKey = LoginRateLimiter::ipKey($ip);

        if (
            !filter_var($email, FILTER_VALIDATE_EMAIL) ||
            $password === '' ||
            strlen($email) > 190
        ) {
            $error = 'Invalid email or password.';
        } else {
            $reserved = false;

            try {
                $wait = LoginRateLimiter::beginAttempt(
                    $rateLimitKey,
                    $ipRateLimitKey
                );

                if ($wait > 0) {
                    $error = 'Too many failed attempts. Try again later.';
                } else {
                    $reserved = true;

                    if (Auth::attempt($email, $password)) {
                        $reserved = false;

                        try {
                            LoginRateLimiter::finishAttempt(
                                $rateLimitKey,
                                $ipRateLimitKey,
                                true
                            );
                        } catch (Throwable $exception) {
                            // Rate-limit cleanup must not undo a successful login.
                            error_log($exception->getMessage());
                        }

                        header('Location: /');
                        exit;
                    }

                    LoginRateLimiter::finishAttempt(
                        $rateLimitKey,
                        $ipRateLimitKey,
                        false
                    );

                    $reserved = false;
                    $error = 'Invalid email or password.';
                }
            } catch (Throwable $exception) {
                if ($reserved) {
                    try {
                        LoginRateLimiter::finishAttempt(
                            $rateLimitKey,
                            $ipRateLimitKey,
                            null
                        );
                    } catch (Throwable $releaseException) {
                        error_log($releaseException->getMessage());
                    }
                }

                error_log($exception->getMessage());
                $error = 'Unable to sign in. Please try again later.';
            }
        }
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign in - QMenuFy</title>
    <link rel="stylesheet" href="/assets/css/app.css">
    <style>
        .login-card {
            width: 100%;
            max-width: 420px;
            margin: auto;
            padding: 30px;
            border: 1px solid #29253a;
            border-radius: 16px;
            background: #11101a;
        }
        .login-card h1 {
            font-size: 30px;
            letter-spacing: -1px;
        }
        .field {
            display: block;
            width: 100%;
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
            padding: 13px;
            border: 1px solid #383349;
            border-radius: 8px;
            background: #09090f;
            color: white;
            font-size: 15px;
        }
        .submit {
            width: 100%;
            padding: 14px;
            border: 0;
            border-radius: 8px;
            background: #8b5cf6;
            color: white;
            font-weight: 700;
            font-size: 15px;
            cursor: pointer;
        }
        .error {
            padding: 12px;
            border: 1px solid #713b48;
            border-radius: 8px;
            color: #fca5a5;
            font-size: 13px;
        }
        .back {
            display: block;
            margin-top: 20px;
            color: #a78bfa;
            text-align: center;
            text-decoration: none;
        }
    </style>
</head>
<body>
    <main class="container">
        <a class="brand" href="/" aria-label="QMenuFy homepage">QMenuFy</a>

        <section class="login-card">
            <p class="eyebrow">ACCOUNT ACCESS</p>
            <h1>Sign in</h1>
            <p class="description">
                Access your QMenuFy account.
            </p>

            <?php if ($error !== null): ?>
                <div class="error">
                    <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="/login.php">
                <input
                    type="hidden"
                    name="_csrf_token"
                    value="<?= htmlspecialchars(Csrf::token(), ENT_QUOTES, 'UTF-8') ?>"
                >

                <div class="field">
                    <label for="email">Email address</label>
                    <input
                        id="email"
                        name="email"
                        type="email"
                        maxlength="190"
                        autocomplete="username"
                        required
                    >
                </div>

                <div class="field">
                    <label for="password">Password</label>
                    <input
                        id="password"
                        name="password"
                        type="password"
                        autocomplete="current-password"
                        required
                    >
                </div>

                <button class="submit" type="submit">
                    Sign in
                </button>
            </form>

            <a class="back" href="/">Back to homepage</a>
        </section>
    </main>
</body>
</html>
