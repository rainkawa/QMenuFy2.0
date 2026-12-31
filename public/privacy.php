<?php

declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

$app = require dirname(__DIR__) . '/config/app.php';
$baseUrl = rtrim((string) ($app['public_base_url'] ?? ''), '/');
$canonicalUrl = $baseUrl !== '' ? $baseUrl . '/privacy.php' : '';
$ogImageUrl = $baseUrl !== '' ? $baseUrl . '/assets/images/og-image.svg' : '';

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="<?= htmlspecialchars('Read the QMenuFy Privacy Policy and learn how account and restaurant information is handled.', ENT_QUOTES, 'UTF-8') ?>">
    <meta name="robots" content="index,follow">

    <?php if ($canonicalUrl !== ''): ?>
        <link rel="canonical" href="<?= htmlspecialchars($canonicalUrl, ENT_QUOTES, 'UTF-8') ?>">
    <?php endif; ?>

    <meta property="og:type" content="website">
    <meta property="og:site_name" content="QMenuFy">
    <meta property="og:title" content="Privacy Policy - QMenuFy">
    <meta property="og:description" content="<?= htmlspecialchars('Read the QMenuFy Privacy Policy and learn how account and restaurant information is handled.', ENT_QUOTES, 'UTF-8') ?>">
    <?php if ($canonicalUrl !== ''): ?>
        <meta property="og:url" content="<?= htmlspecialchars($canonicalUrl, ENT_QUOTES, 'UTF-8') ?>">
        <meta property="og:image" content="<?= htmlspecialchars($ogImageUrl, ENT_QUOTES, 'UTF-8') ?>">
        <meta property="og:image:alt" content="QMenuFy digital QR menu platform">
    <?php endif; ?>
    <meta property="og:locale" content="en_US">

    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="Privacy Policy - QMenuFy">
    <meta name="twitter:description" content="<?= htmlspecialchars('Read the QMenuFy Privacy Policy and learn how account and restaurant information is handled.', ENT_QUOTES, 'UTF-8') ?>">
    <?php if ($ogImageUrl !== ''): ?>
        <meta name="twitter:image" content="<?= htmlspecialchars($ogImageUrl, ENT_QUOTES, 'UTF-8') ?>">
        <meta name="twitter:image:alt" content="QMenuFy digital QR menu platform">
    <?php endif; ?>

    <title>Privacy Policy - QMenuFy</title>
    <link rel="stylesheet" href="/assets/css/app.css">
    <style>
        .legal { padding: 35px 0 60px; flex: 1; }
        .legal h1 { font-size: clamp(32px, 7vw, 48px); }
        .legal h2 { margin-top: 30px; font-size: 20px; }
        .legal p, .legal li {
            color: #b8b5c5;
            line-height: 1.8;
            font-size: 14px;
        }
        .legal a { color: #c4b5fd; }
        .legal-nav { display: flex; gap: 18px; flex-wrap: wrap; margin-top: 25px; }
    </style>
</head>
<body>
<main class="container">
    <div class="brand">QMenuFy<span>2.0</span></div>

    <article class="legal">
        <p class="eyebrow">LEGAL INFORMATION</p>
        <h1>Privacy Policy</h1>
        <p>Last updated: December 29, 2026</p>

        <p>
            This Privacy Policy explains how QMenuFy handles information
            when restaurant representatives use the platform and when
            visitors view public digital menus.
        </p>

        <h2>1. Information We Handle</h2>
        <p>
            Depending on how the platform is used, information may include
            account names, email addresses, password hashes, restaurant
            names, menu descriptions, contact details, addresses, product
            information and language preferences.
        </p>
        <p>
            Technical information necessary to operate and protect the
            platform may also be processed, such as session data,
            security-related events and server logs.
        </p>

        <h2>2. How Information Is Used</h2>
        <ul>
            <li>To provide restaurant accounts and dashboard access.</li>
            <li>To display restaurant menus and their translations.</li>
            <li>To maintain platform security and prevent unauthorized access.</li>
            <li>To respond to support requests.</li>
            <li>To maintain and improve platform functionality.</li>
        </ul>

        <h2>3. Passwords and Account Security</h2>
        <p>
            Account passwords are stored as password hashes rather than
            readable passwords. Users must keep their login credentials
            confidential and notify support if they suspect unauthorized
            account access.
        </p>

        <h2>4. Public Restaurant Information</h2>
        <p>
            Restaurant names, descriptions, addresses, contact details,
            categories and products may be visible to visitors through
            public digital menus. Restaurant account holders are responsible
            for ensuring that information they submit is accurate and
            appropriate for public display.
        </p>

        <h2>5. Sharing of Information</h2>
        <p>
            QMenuFy does not make restaurant account information publicly
            available through the menu interface unless that information
            is intended for public display. Information may be handled by
            hosting or infrastructure providers where necessary to operate
            the service, or disclosed when required by applicable law.
        </p>

        <h2>6. Data Retention</h2>
        <p>
            Information may be retained for as long as necessary to provide
            the service, maintain account records, protect platform security
            and meet applicable legal obligations. Retention periods may
            depend on the type of information and operational requirements.
        </p>

        <h2>7. Your Requests</h2>
        <p>
            For questions or requests concerning account information,
            contact QMenuFy support. Requests may require verification
            before action is taken.
        </p>

        <h2>8. Policy Changes</h2>
        <p>
            This policy may be updated when the platform or its data
            practices change. The latest version will be published on
            this page with an updated revision date.
        </p>

        <h2>9. Contact</h2>
        <p>
            Email:
            <a href="mailto:info@qmenufy.com">info@qmenufy.com</a>
        </p>
        <p>
            WhatsApp:
            <a href="https://wa.me/38349317381"
               target="_blank" rel="noopener noreferrer">+383 49 317 381</a>
        </p>

        <nav class="legal-nav">
            <a href="/">Home</a>
            <a href="/terms.php">Terms of Service</a>
            <a href="/support.php">Support</a>
        </nav>
    </article>

    <footer>QMenuFy</footer>
</main>
</body>
</html>
