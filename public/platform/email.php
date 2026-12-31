<?php

declare(strict_types=1);

require dirname(__DIR__, 2) . '/app/bootstrap.php';

use QMenuFy\Core\Auth;
use QMenuFy\Core\Csrf;
use QMenuFy\Core\SmtpMailer;

if (!Auth::hasRole('platform_admin')) {
    if (Auth::check()) {
        http_response_code(403);
        exit('Access denied.');
    }

    header('Location: /login.php');
    exit;
}

function smtp_page_e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

$configPath = dirname(__DIR__, 2) . '/config/mail.php';
$configExists = is_file($configPath) && is_readable($configPath);
$mailConfig = [];

if ($configExists) {
    try {
        $loaded = require $configPath;
        $mailConfig = is_array($loaded) ? $loaded : [];
    } catch (Throwable) {
        $mailConfig = [];
    }
}

$error = null;
$success = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Csrf::verify($_POST['_csrf_token'] ?? null)) {
        http_response_code(403);
        exit('Invalid security token.');
    }

    $recipient = trim((string) ($_POST['recipient'] ?? ''));

    if (!filter_var($recipient, FILTER_VALIDATE_EMAIL) || strlen($recipient) > 190) {
        $error = 'Enter a valid recipient email address.';
    } elseif (!$configExists || empty($mailConfig['enabled'])) {
        $error = 'SMTP is not configured or is disabled.';
    } else {
        $sent = SmtpMailer::notify(
            $recipient,
            'QMenuFy SMTP test',
            "This is a test email from QMenuFy.\n\nYour SMTP configuration is working."
        );

        if ($sent) {
            $success = 'Test email sent successfully.';
        } else {
            $error = 'Email could not be sent. Check SMTP settings and the PHP error log.';
        }
    }
}

$user = Auth::user();
$csrfToken = Csrf::token();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SMTP settings - QMenuFy</title>
    <link rel="stylesheet" href="/assets/css/app.css">
    <style>
        .smtp-page { max-width:760px; margin:0 auto; padding:28px 16px 50px; }
        .smtp-card { margin-top:20px; padding:22px; border:1px solid #29253a; border-radius:12px; background:#11101a; }
        .muted { color:#9999aa; font-size:13px; line-height:1.6; }
        .field { margin:16px 0; }
        .field label { display:block; margin-bottom:7px; color:#c4b5fd; font-size:13px; }
        .field input { width:100%; padding:12px; border:1px solid #383349; border-radius:8px; background:#09090f; color:white; font:inherit; }
        .success,.error { margin:15px 0; padding:12px; border-radius:8px; font-size:13px; }
        .success { border:1px solid #286044; color:#86efac; }
        .error { border:1px solid #713b48; color:#fca5a5; }
        .primary { padding:12px 17px; border:0; border-radius:8px; background:#8b5cf6; color:white; font-weight:700; cursor:pointer; }
        .status { display:inline-block; padding:5px 9px; border-radius:20px; border:1px solid #51436e; color:#c4b5fd; font-size:12px; }
        .back { display:inline-block; margin-top:18px; color:#c4b5fd; }
    </style>
</head>
<body>
<main class="smtp-page">
    <p class="eyebrow">PLATFORM CONTROL</p>
    <h1>SMTP email</h1>
    <p class="muted">
        Configure SMTP in the private config/mail.php file.
        This page sends a test email and displays no SMTP password.
    </p>

    <section class="smtp-card">
        <h2>Configuration status</h2>
        <p>
            <span class="status">
                <?= !empty($mailConfig['enabled']) ? 'Enabled' : 'Disabled' ?>
            </span>
        </p>
        <p class="muted">
            Configuration file:
            <?= $configExists ? 'Found' : 'Missing — copy config/mail.example.php to config/mail.php' ?>
        </p>
        <p class="muted">
            Server: <?= smtp_page_e($mailConfig['host'] ?? 'Not configured') ?>
            · Port: <?= (int) ($mailConfig['port'] ?? 0) ?>
            · Encryption: <?= smtp_page_e($mailConfig['encryption'] ?? 'Not configured') ?>
        </p>
        <p class="muted">
            Sender:
            <?= smtp_page_e($mailConfig['from_name'] ?? 'Not configured') ?>
            &lt;<?= smtp_page_e($mailConfig['from_email'] ?? 'Not configured') ?>&gt;
        </p>
        <p class="muted">
            Official sender identity: QMenuFy &lt;info@qmenufy.com&gt;
        </p>

        <?php if ($success !== null): ?>
            <div class="success"><?= smtp_page_e($success) ?></div>
        <?php endif; ?>

        <?php if ($error !== null): ?>
            <div class="error"><?= smtp_page_e($error) ?></div>
        <?php endif; ?>

        <h2>Send test email</h2>
        <form method="POST" action="/platform/email.php">
            <input type="hidden" name="_csrf_token"
                   value="<?= smtp_page_e($csrfToken) ?>">

            <div class="field">
                <label for="recipient">Recipient email address</label>
                <input id="recipient" name="recipient" type="email"
                       maxlength="190" required>
            </div>

            <button class="primary" type="submit">Send test email</button>
        </form>
    </section>

    <a class="back" href="/platform/">Back to platform</a>
</main>
</body>
</html>
