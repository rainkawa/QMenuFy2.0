<?php

declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

use QMenuFy\Core\Auth;

$user = Auth::user();
$app = require dirname(__DIR__) . '/config/app.php';

$version = (string) ($app['version'] ?? '2.4.4.10');
$baseUrl = rtrim((string) ($app['public_base_url'] ?? ''), '/');

$canonicalUrl = $baseUrl !== '' ? $baseUrl . '/' : '';
$description = 'QMenuFy helps restaurants manage and publish modern digital menus with QR codes, product management and multiple languages.';

$whatsapp = (string) ($app['support']['whatsapp'] ?? '38349317381');
$email = (string) ($app['support']['email'] ?? 'info@qmenufy.com');

$whatsappUrl = 'https://wa.me/' . $whatsapp;
$emailUrl = 'mailto:' . $email;

$dashboardUrl = '/login.php';

if ($user !== null) {
    $dashboardUrl = ($user['role'] ?? '') === 'platform_admin'
        ? '/platform/'
        : '/admin/';
}

function home_e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta name="description" content="<?= home_e($description) ?>">
    <meta name="robots" content="index,follow">

    <?php if ($canonicalUrl !== ''): ?>
        <link rel="canonical" href="<?= home_e($canonicalUrl) ?>">
    <?php endif; ?>

    <meta property="og:type" content="website">
    <meta property="og:site_name" content="QMenuFy">
    <meta property="og:title" content="QMenuFy - Digital Menus for Restaurants">
    <meta property="og:description" content="<?= home_e($description) ?>">
    <?php if ($canonicalUrl !== ''): ?>
        <meta property="og:url" content="<?= home_e($canonicalUrl) ?>">
        <meta property="og:image" content="<?= home_e($baseUrl . '/assets/images/og-image.svg') ?>">
        <meta property="og:image:alt" content="QMenuFy digital QR menu platform">
    <?php endif; ?>

    <meta property="og:locale" content="en_US">

    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="QMenuFy - Digital Menus for Restaurants">
    <meta name="twitter:description" content="<?= home_e($description) ?>">
    <?php if ($baseUrl !== ''): ?>
        <meta name="twitter:image" content="<?= home_e($baseUrl . '/assets/images/og-image.svg') ?>">
        <meta name="twitter:image:alt" content="QMenuFy digital QR menu platform">
    <?php endif; ?>

    <title>QMenuFy - Digital Menus for Restaurants</title>

    <link rel="stylesheet" href="/assets/css/app.css">
    <link rel="stylesheet" href="/assets/css/marketing.css">
</head>
<body class="marketing-body">

<header class="site-header">
    <div class="site-header-inner">
        <a class="site-logo" href="/" aria-label="QMenuFy homepage">
            QMenuFy<span>.</span>
        </a>

        <nav class="site-nav" aria-label="Main navigation">
            <a href="#features">Features</a>
            <a href="#how-it-works">How it works</a>
            <a href="#contact">Contact</a>
        </nav>

        <a class="header-login" href="<?= home_e($dashboardUrl) ?>">
            <?= $user !== null ? 'Dashboard' : 'Sign in' ?>
            <span aria-hidden="true">→</span>
        </a>
    </div>
</header>

<main>

    <section class="hero-section">
        <div class="hero-glow"></div>

        <div class="hero-content">
            <div class="hero-label">
                <span class="hero-label-dot"></span>
                DIGITAL MENU PLATFORM
            </div>

            <h1>
                Your restaurant menu.
                <span>Smarter and simpler.</span>
            </h1>

            <p class="hero-description">
                Create, manage and publish your restaurant's digital menu.
                Give your customers a simple way to explore your products
                with QR code access.
            </p>

            <div class="hero-actions">
                <a class="button-primary" href="<?= home_e($dashboardUrl) ?>">
                    <?= $user !== null ? 'Open dashboard' : 'Sign in to your account' ?>
                    <span aria-hidden="true">→</span>
                </a>

                <a class="button-secondary" href="#features">
                    Explore features
                </a>
            </div>

            <div class="hero-note">
                <span class="note-check">✓</span>
                No customer app installation required
            </div>
        </div>

        <div class="hero-visual" aria-hidden="true">
            <div class="visual-orbit orbit-one"></div>
            <div class="visual-orbit orbit-two"></div>

            <div class="visual-card">
                <div class="visual-card-top">
                    <div class="visual-brand-mark">Q</div>
                    <div>
                        <div class="visual-small">DIGITAL MENU</div>
                        <div class="visual-heading">Your menu</div>
                    </div>
                    <div class="visual-menu-dots">•••</div>
                </div>

                <div class="visual-line"></div>

                <div class="visual-item">
                    <div class="visual-item-icon icon-one">01</div>
                    <div class="visual-item-text">
                        <strong>Menu management</strong>
                        <span>Products and categories</span>
                    </div>
                    <span class="visual-arrow">↗</span>
                </div>

                <div class="visual-item">
                    <div class="visual-item-icon icon-two">02</div>
                    <div class="visual-item-text">
                        <strong>Multiple languages</strong>
                        <span>Reach more customers</span>
                    </div>
                    <span class="visual-arrow">↗</span>
                </div>

                <div class="visual-item">
                    <div class="visual-item-icon icon-three">03</div>
                    <div class="visual-item-text">
                        <strong>QR code access</strong>
                        <span>Scan and view the menu</span>
                    </div>
                    <span class="visual-arrow">↗</span>
                </div>

                <div class="visual-card-bottom">
                    <span class="visual-status-dot"></span>
                    DIGITAL MENU PLATFORM
                </div>
            </div>

            <div class="floating-tag tag-top">
                <span>✓</span> Simple management
            </div>

            <div class="floating-tag tag-bottom">
                <span>⌘</span> QR ready
            </div>
        </div>
    </section>

    <section class="trust-strip">
        <div class="trust-item">
            <strong>QR</strong>
            <span>Code access</span>
        </div>
        <div class="trust-divider"></div>
        <div class="trust-item">
            <strong>4</strong>
            <span>Supported languages</span>
        </div>
        <div class="trust-divider"></div>
        <div class="trust-item">
            <strong>1</strong>
            <span>Simple dashboard</span>
        </div>
    </section>

    <section class="features-section section-container" id="features">
        <div class="section-heading">
            <span class="section-eyebrow">PLATFORM FEATURES</span>
            <h2>Everything you need to manage your menu.</h2>
            <p>
                Practical tools for restaurants. A clean workflow
                without unnecessary complexity.
            </p>
        </div>

        <div class="feature-grid">

            <article class="feature-card">
                <div class="feature-icon">▦</div>
                <h3>QR Code Menus</h3>
                <p>
                    Give customers direct access to your restaurant's
                    digital menu through a restaurant-specific QR code.
                </p>
            </article>

            <article class="feature-card">
                <div class="feature-icon">☷</div>
                <h3>Product Management</h3>
                <p>
                    Manage products, descriptions, prices and product
                    images from your restaurant dashboard.
                </p>
            </article>

            <article class="feature-card">
                <div class="feature-icon">▤</div>
                <h3>Category Management</h3>
                <p>
                    Organize your menu into categories and keep
                    your products structured.
                </p>
            </article>

            <article class="feature-card">
                <div class="feature-icon">文</div>
                <h3>Multiple Languages</h3>
                <p>
                    Manage menu translations in Albanian, English,
                    Turkish and German.
                </p>
            </article>

            <article class="feature-card">
                <div class="feature-icon">◈</div>
                <h3>Restaurant Branding</h3>
                <p>
                    Add your restaurant logo and configure how
                    your digital menu is displayed.
                </p>
            </article>

            <article class="feature-card">
                <div class="feature-icon">⚙</div>
                <h3>Simple Dashboard</h3>
                <p>
                    Manage your restaurant's menu, settings and
                    account from one organized panel.
                </p>
            </article>

        </div>
    </section>

    <section class="workflow-section" id="how-it-works">
        <div class="section-container workflow-inner">
            <div class="section-heading">
                <span class="section-eyebrow">HOW IT WORKS</span>
                <h2>A straightforward way to publish your menu.</h2>
                <p>
                    QMenuFy keeps the process simple and
                    restaurant management under control.
                </p>
            </div>

            <div class="workflow-grid">
                <article class="workflow-step">
                    <span class="step-number">01</span>
                    <h3>Your account is created</h3>
                    <p>
                        A QMenuFy platform administrator creates
                        your restaurant account.
                    </p>
                </article>

                <article class="workflow-step">
                    <span class="step-number">02</span>
                    <h3>Manage your menu</h3>
                    <p>
                        Add categories, products, prices,
                        descriptions and translations.
                    </p>
                </article>

                <article class="workflow-step">
                    <span class="step-number">03</span>
                    <h3>Share your QR code</h3>
                    <p>
                        A QMenuFy platform administrator generates
                        your restaurant's QR code. Share it with customers
                        to open your public menu.
                    </p>
                </article>
            </div>
        </div>
    </section>

    <section class="contact-section section-container" id="contact">
        <div class="contact-card">
            <div class="contact-content">
                <span class="section-eyebrow">GET IN TOUCH</span>
                <h2>Let's talk about your restaurant.</h2>
                <p>
                    Contact the QMenuFy team for information
                    about the platform and restaurant accounts.
                </p>

                <div class="contact-actions">
                    <a
                        class="button-primary"
                        href="<?= home_e($whatsappUrl) ?>"
                        target="_blank"
                        rel="noopener noreferrer"
                    >
                        WhatsApp
                        <span aria-hidden="true">↗</span>
                    </a>

                    <a class="button-secondary" href="<?= home_e($emailUrl) ?>">
                        Send an email
                    </a>
                </div>
            </div>

            <div class="contact-decoration" aria-hidden="true">
                <div class="contact-decoration-inner">
                    <span>Q</span>
                    <small>QMENUFY</small>
                </div>
            </div>
        </div>
    </section>

</main>

<footer class="site-footer">
    <div class="footer-inner">
        <div class="footer-brand">
            <a class="site-logo" href="/">QMenuFy<span>.</span></a>
            <p>Digital menus, made simple.</p>
        </div>

        <div class="footer-links">
            <a href="/privacy.php">Privacy Policy</a>
            <a href="/terms.php">Terms of Service</a>
            <a href="<?= home_e($emailUrl) ?>">Contact</a>
        </div>

        <div class="footer-bottom">
            <span>© <?= date('Y') ?> QMenuFy. All rights reserved.</span>
            <span>Version <?= home_e($version) ?></span>
        </div>
    </div>
</footer>

</body>
</html>
