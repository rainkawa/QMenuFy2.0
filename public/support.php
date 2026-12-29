<?php

declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

use QMenuFy\Core\Auth;
use QMenuFy\Core\Database;

if (!Auth::check()) {
    header('Location: /login.php');
    exit;
}

$user = Auth::user();

if (!$user || !in_array($user['role'] ?? '', ['restaurant', 'platform_admin'], true)) {
    http_response_code(403);
    exit('Access denied.');
}

$appConfig = require dirname(__DIR__) . '/config/app.php';

$whatsapp = (string) ($appConfig['support']['whatsapp'] ?? '');
$email = (string) ($appConfig['support']['email'] ?? '');

if (
    !preg_match('/^[1-9][0-9]{7,14}$/', $whatsapp) ||
    !filter_var($email, FILTER_VALIDATE_EMAIL)
) {
    http_response_code(500);
    exit('Support contact configuration is invalid.');
}

$role = (string) $user['role'];
$accountName = (string) ($user['name'] ?? 'QMenuFy user');
$restaurantName = '';

if ($role === 'restaurant') {
    $restaurantId = (int) ($user['restaurant_id'] ?? 0);

    if ($restaurantId < 1) {
        http_response_code(403);
        exit('Invalid restaurant account.');
    }

    $statement = Database::connection()->prepare(
        'SELECT name FROM restaurants
         WHERE id = :id AND status = "active"
         LIMIT 1'
    );

    $statement->execute(['id' => $restaurantId]);
    $restaurantName = (string) ($statement->fetchColumn() ?: '');

    if ($restaurantName === '') {
        http_response_code(403);
        exit('Restaurant account is unavailable.');
    }
}

function support_e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

$accountDetails = $role === 'restaurant'
    ? "Restaurant: {$restaurantName}\nAccount: {$accountName}"
    : "Platform administrator: {$accountName}";

$message = "Hello QMenuFy Support,\n\nI need assistance with my account.\n{$accountDetails}\n\nMessage:\n";

$subject = $role === 'restaurant'
    ? 'QMenuFy Support - ' . $restaurantName
    : 'QMenuFy Platform Support';

$whatsappUrl = 'https://wa.me/' . $whatsapp .
    '?text=' . rawurlencode($message);

$emailUrl = 'mailto:' . $email .
    '?subject=' . rawurlencode($subject) .
    '&body=' . rawurlencode($message);

$dashboardUrl = $role === 'restaurant' ? '/admin/' : '/platform/';

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Support - QMenuFy</title>
    <link rel="stylesheet" href="/assets/css/app.css">
    <style>
        .support-panel {
            max-width: 650px;
            margin: 35px auto 55px;
        }
        .support-card {
            margin-top: 20px;
            padding: 24px;
            border: 1px solid #29253a;
            border-radius: 12px;
            background: #11101a;
        }
        .support-card h1 {
            margin-top: 0;
            font-size: 30px;
        }
        .muted {
            color: #9999aa;
            font-size: 13px;
            line-height: 1.7;
        }
        .contact {
            display: block;
            margin-top: 15px;
            padding: 15px 18px;
            border: 1px solid #51436e;
            border-radius: 9px;
            color: #fff;
            text-decoration: none;
            font-weight: 700;
            text-align: center;
        }
        .whatsapp {
            background: #176b42;
            border-color: #176b42;
        }
        .email {
            background: #211a32;
        }
        .contact small {
            display: block;
            margin-top: 5px;
            font-weight: 400;
            opacity: .85;
        }
        .back {
            display: inline-block;
            margin-top: 20px;
            color: #c4b5fd;
            text-decoration: none;
        }
        @media(max-width: 500px) {
            .support-card { padding: 18px; }
        }
    </style>
</head>
<body>
<main class="container">
    <div class="brand">QMenuFy<span>2.0</span></div>

    <section class="support-panel">
        <div class="support-card">
            <p class="eyebrow">QMENUFY SUPPORT</p>
            <h1>How can we help?</h1>
            <p class="muted">
                Contact our support team using WhatsApp or email.
                Your account information will be included in the prepared message.
            </p>

            <a class="contact whatsapp"
               href="<?= support_e($whatsappUrl) ?>"
               target="_blank"
               rel="noopener noreferrer">
                Contact via WhatsApp
                <small>+<?= support_e($whatsapp) ?></small>
            </a>

            <a class="contact email"
               href="<?= support_e($emailUrl) ?>">
                Contact via Email
                <small><?= support_e($email) ?></small>
            </a>

            <a class="back" href="<?= support_e($dashboardUrl) ?>">
                Back to dashboard
            </a>
        </div>
    </section>

    <footer>QMenuFy 2.2.4.1 · Support</footer>
</main>
</body>
</html>
