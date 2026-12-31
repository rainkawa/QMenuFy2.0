<?php

declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

$app = require dirname(__DIR__) . '/config/app.php';
$baseUrl = rtrim((string) ($app['public_base_url'] ?? ''), '/');
$canonicalUrl = $baseUrl !== '' ? $baseUrl . '/terms.php' : '';
$ogImageUrl = $baseUrl !== '' ? $baseUrl . '/assets/images/og-image.svg' : '';

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="<?= htmlspecialchars('Read the QMenuFy Terms of Service for using the digital restaurant menu platform.', ENT_QUOTES, 'UTF-8') ?>">
    <meta name="robots" content="index,follow">

    <?php if ($canonicalUrl !== ''): ?>
        <link rel="canonical" href="<?= htmlspecialchars($canonicalUrl, ENT_QUOTES, 'UTF-8') ?>">
    <?php endif; ?>

    <meta property="og:type" content="website">
    <meta property="og:site_name" content="QMenuFy">
    <meta property="og:title" content="Terms of Service - QMenuFy">
    <meta property="og:description" content="<?= htmlspecialchars('Read the QMenuFy Terms of Service for using the digital restaurant menu platform.', ENT_QUOTES, 'UTF-8') ?>">
    <?php if ($canonicalUrl !== ''): ?>
        <meta property="og:url" content="<?= htmlspecialchars($canonicalUrl, ENT_QUOTES, 'UTF-8') ?>">
        <meta property="og:image" content="<?= htmlspecialchars($ogImageUrl, ENT_QUOTES, 'UTF-8') ?>">
        <meta property="og:image:alt" content="QMenuFy digital QR menu platform">
    <?php endif; ?>
    <meta property="og:locale" content="en_US">

    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="Terms of Service - QMenuFy">
    <meta name="twitter:description" content="<?= htmlspecialchars('Read the QMenuFy Terms of Service for using the digital restaurant menu platform.', ENT_QUOTES, 'UTF-8') ?>">
    <?php if ($ogImageUrl !== ''): ?>
        <meta name="twitter:image" content="<?= htmlspecialchars($ogImageUrl, ENT_QUOTES, 'UTF-8') ?>">
        <meta name="twitter:image:alt" content="QMenuFy digital QR menu platform">
    <?php endif; ?>

    <title>Terms of Service - QMenuFy</title>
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
        <h1>Terms of Service</h1>
        <p>Last updated: December 29, 2026</p>

        <p>
            These Terms of Service describe the basic conditions for using
            QMenuFy, a platform for creating and displaying digital
            restaurant menus.
        </p>

        <h2>1. The Service</h2>
        <p>
            QMenuFy provides restaurant account management and public
            digital menu functionality, including categories, products,
            translations and QR-code access.
        </p>
        <p>
            QMenuFy is a digital menu platform. It does not itself provide
            restaurant food preparation, delivery, table reservations,
            payment processing or online ordering through the menu.
        </p>

        <h2>2. Accounts</h2>
        <p>
            Restaurant accounts are created by a QMenuFy platform
            administrator. Public self-registration is not provided.
            Account holders must provide accurate information and keep
            their login credentials secure.
        </p>

        <h2>3. Restaurant Responsibilities</h2>
        <ul>
            <li>Provide accurate restaurant and menu information.</li>
            <li>Ensure they have the right to use uploaded text and images.</li>
            <li>Keep account credentials confidential.</li>
            <li>Ensure public menu content is lawful and appropriate.</li>
            <li>Update outdated prices, descriptions and contact details.</li>
        </ul>

        <h2>4. Public Menus and QR Codes</h2>
        <p>
            Public menus are accessible through restaurant-specific links
            and QR codes. Restaurant account holders may download an
            assigned QR code but cannot create or replace platform QR codes
            through the restaurant dashboard.
        </p>
        <p>
            Restaurant account holders are responsible for checking that
            their published menu information is correct.
        </p>

        <h2>5. Acceptable Use</h2>
        <p>
            Users must not attempt to access another restaurant's account
            or data, interfere with platform security, upload unlawful
            content, or use the service in a way that disrupts its operation.
        </p>

        <h2>6. Availability and Changes</h2>
        <p>
            QMenuFy may update, maintain, modify or temporarily restrict
            parts of the service when reasonably necessary for security,
            maintenance or operational reasons. Continuous uninterrupted
            availability is not guaranteed.
        </p>

        <h2>7. Suspension and Termination</h2>
        <p>
            Restaurant access may be suspended or terminated where
            necessary to protect the platform, address misuse, respond
            to security concerns or comply with applicable legal
            requirements.
        </p>

        <h2>8. Content and Responsibility</h2>
        <p>
            Restaurant account holders remain responsible for the content
            and information they submit. QMenuFy does not guarantee the
            accuracy of restaurant-provided prices, descriptions,
            availability or other menu information.
        </p>

        <h2>9. Limitation</h2>
        <p>
            To the extent permitted by applicable law, QMenuFy is not
            responsible for losses arising from inaccurate restaurant
            content, unavailable third-party infrastructure, or misuse
            of account credentials by the account holder.
        </p>
        <p>
            Nothing in these terms excludes rights or responsibilities
            that cannot legally be excluded under applicable law.
        </p>

        <h2>10. Changes to These Terms</h2>
        <p>
            These terms may be updated as the service changes. The latest
            version will be published on this page with an updated
            revision date.
        </p>

        <h2>11. Contact</h2>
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
            <a href="/privacy.php">Privacy Policy</a>
            <a href="/support.php">Support</a>
        </nav>
    </article>

    <footer>QMenuFy</footer>
</main>
</body>
</html>
