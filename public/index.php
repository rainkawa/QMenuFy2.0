<?php

declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

use QMenuFy\Core\Auth;

$user = Auth::user();
$app = require dirname(__DIR__) . '/config/app.php';

$version = (string) ($app['version'] ?? '2.4.4.10');
$baseUrl = rtrim((string) ($app['public_base_url'] ?? ''), '/');
$canonicalUrl = $baseUrl !== '' ? $baseUrl . '/' : '';

$description = 'QMenuFy helps restaurants publish digital menus in four languages with QR code access.';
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
<html lang="sq">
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

    <meta property="og:locale" content="sq_AL">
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
    <script src="/assets/js/marketing.js" defer></script>
</head>
<body class="marketing-body">

<header class="site-header">
    <div class="site-header-inner">
        <a class="site-logo" href="/" aria-label="QMenuFy homepage">
            QMenuFy<span>.</span>
        </a>

        <nav class="site-nav" aria-label="Main navigation">
            <a href="#features" data-i18n="nav_features">Veçoritë</a>
            <a href="#how-it-works" data-i18n="nav_how">Si funksionon</a>
            <a href="#pricing" data-i18n="nav_pricing">Çmimet</a>
            <a href="#contact" data-i18n="nav_contact">Kontakt</a>
        </nav>

        <div class="header-actions">
            <details class="language-picker" id="language-picker">
                <summary aria-label="Choose language" title="Choose language">
                    <span id="current-language-flag">🇦🇱</span>
                </summary>
                <div class="language-menu">
                    <button type="button" data-language="sq"><span>🇦🇱</span> Shqip</button>
                    <button type="button" data-language="en"><span>🇬🇧</span> English</button>
                    <button type="button" data-language="tr"><span>🇹🇷</span> Türkçe</button>
                    <button type="button" data-language="de"><span>🇩🇪</span> Deutsch</button>
                </div>
            </details>

            <a class="header-login" href="<?= home_e($dashboardUrl) ?>">
                <span data-i18n="<?= $user !== null ? 'nav_dashboard' : 'nav_login' ?>"><?= $user !== null ? 'Paneli' : 'Hyr' ?></span>
                <span aria-hidden="true">→</span>
            </a>
        </div>
    </div>
</header>

<main>
    <section class="hero-section">
        <div class="hero-glow"></div>

        <div class="hero-content">
            <div class="hero-label">
                <span class="hero-label-dot"></span>
                <span data-i18n="hero_label">MENY DIGJITALE PËR RESTORANTE</span>
            </div>

            <h1 data-i18n="hero_title">
                Menuja e restorantit tuaj.
                <span>Më e zgjuar. Më e thjeshtë.</span>
            </h1>

            <p class="hero-description" data-i18n="hero_description">
                Krijoni një menu digjitale moderne, organizoni produktet tuaja
                dhe bëjini të qasshme për klientët me një skanim të thjeshtë QR.
            </p>

            <div class="hero-actions">
                <a class="button-primary" href="<?= home_e($dashboardUrl) ?>">
                    <span data-i18n="<?= $user !== null ? 'hero_dashboard' : 'hero_login' ?>"><?= $user !== null ? 'Hap panelin' : 'Hyni në llogarinë tuaj' ?></span>
                    <span aria-hidden="true">→</span>
                </a>
                <a class="button-secondary" href="#pricing" data-i18n="hero_pricing">Shikoni paketat</a>
            </div>

            <div class="hero-note">
                <span class="note-check">✓</span>
                <span data-i18n="hero_note">Klientët nuk kanë nevojë të instalojnë aplikacion.</span>
            </div>
        </div>

        <div class="hero-visual" aria-hidden="true">
            <div class="visual-orbit orbit-one"></div>
            <div class="visual-orbit orbit-two"></div>

            <div class="visual-card">
                <div class="visual-card-top">
                    <div class="visual-brand-mark">Q</div>
                    <div>
                        <div class="visual-small">QMENUFY</div>
                        <div class="visual-heading" data-i18n="visual_menu">Menuja juaj</div>
                    </div>
                    <div class="visual-menu-dots">•••</div>
                </div>

                <div class="visual-line"></div>

                <div class="visual-item">
                    <div class="visual-item-icon icon-one">01</div>
                    <div class="visual-item-text">
                        <strong data-i18n="visual_products">Produktet dhe kategoritë</strong>
                        <span data-i18n="visual_products_sub">Menu e organizuar</span>
                    </div>
                    <span class="visual-arrow">↗</span>
                </div>

                <div class="visual-item">
                    <div class="visual-item-icon icon-two">02</div>
                    <div class="visual-item-text">
                        <strong data-i18n="visual_languages">Katër gjuhë</strong>
                        <span data-i18n="visual_languages_sub">Për më shumë klientë</span>
                    </div>
                    <span class="visual-arrow">↗</span>
                </div>

                <div class="visual-item">
                    <div class="visual-item-icon icon-three">03</div>
                    <div class="visual-item-text">
                        <strong data-i18n="visual_qr">Qasje me QR</strong>
                        <span data-i18n="visual_qr_sub">Skano dhe shiko menunë</span>
                    </div>
                    <span class="visual-arrow">↗</span>
                </div>

                <div class="visual-card-bottom">
                    <span class="visual-status-dot"></span>
                    QMENUFY DIGITAL MENU
                </div>
            </div>

            <div class="floating-tag tag-top">
                <span>✓</span><span data-i18n="visual_tag_manage">Menaxhim i thjeshtë</span>
            </div>
            <div class="floating-tag tag-bottom">
                <span>⌘</span><span data-i18n="visual_tag_qr">Gati për QR</span>
            </div>
        </div>
    </section>

    <section class="trust-strip">
        <div class="trust-item">
            <strong>QR</strong>
            <span data-i18n="trust_qr">Qasje e shpejtë</span>
        </div>
        <div class="trust-divider"></div>
        <div class="trust-item">
            <strong>4</strong>
            <span data-i18n="trust_languages">Gjuhë të disponueshme</span>
        </div>
        <div class="trust-divider"></div>
        <div class="trust-item">
            <strong>24/7</strong>
            <span data-i18n="trust_access">Menu online</span>
        </div>
    </section>

    <section class="features-section section-container" id="features">
        <div class="section-heading">
            <span class="section-eyebrow" data-i18n="features_eyebrow">VEÇORITË E PLATFORMËS</span>
            <h2 data-i18n="features_title">Gjithçka që ju nevojitet për menunë tuaj.</h2>
            <p data-i18n="features_intro">Mjete praktike për restorante, në një platformë të thjeshtë për përdorim.</p>
        </div>

        <div class="feature-grid">
            <article class="feature-card">
                <div class="feature-icon">▦</div>
                <h3 data-i18n="feature_qr_title">Menu me QR</h3>
                <p data-i18n="feature_qr_text">Klientët hapin menunë tuaj publike duke skanuar kodin QR të restorantit.</p>
            </article>

            <article class="feature-card">
                <div class="feature-icon">☷</div>
                <h3 data-i18n="feature_products_title">Menaxhimi i produkteve</h3>
                <p data-i18n="feature_products_text">Shtoni dhe përditësoni emrat, përshkrimet, çmimet dhe fotografitë e produkteve.</p>
            </article>

            <article class="feature-card">
                <div class="feature-icon">▤</div>
                <h3 data-i18n="feature_categories_title">Kategoritë</h3>
                <p data-i18n="feature_categories_text">Organizoni produktet në kategori për një menu të qartë dhe të strukturuar.</p>
            </article>

            <article class="feature-card">
                <div class="feature-icon">文</div>
                <h3 data-i18n="feature_languages_title">Katër gjuhë</h3>
                <p data-i18n="feature_languages_text">Paraqitni menunë në shqip, anglisht, turqisht dhe gjermanisht.</p>
            </article>

            <article class="feature-card">
                <div class="feature-icon">◈</div>
                <h3 data-i18n="feature_brand_title">Identiteti i restorantit</h3>
                <p data-i18n="feature_brand_text">Përdorni logon dhe cilësimet e restorantit për ta personalizuar menunë.</p>
            </article>

            <article class="feature-card">
                <div class="feature-icon">⚙</div>
                <h3 data-i18n="feature_dashboard_title">Panel i thjeshtë</h3>
                <p data-i18n="feature_dashboard_text">Menaxhoni produktet, kategoritë dhe cilësimet nga një panel i organizuar.</p>
            </article>

            <article class="feature-card">
                <div class="feature-icon">◎</div>
                <h3 data-i18n="feature_diet_title">Informacion për produktet</h3>
                <p data-i18n="feature_diet_text">Shfaqni informacionet për alergjenët dhe veçoritë dietike të produkteve.</p>
            </article>

            <article class="feature-card">
                <div class="feature-icon">↗</div>
                <h3 data-i18n="feature_link_title">Link unik i menusë</h3>
                <p data-i18n="feature_link_text">Çdo restorant ka adresën e vet publike për ndarjen e menusë online.</p>
            </article>

            <article class="feature-card">
                <div class="feature-icon">▧</div>
                <h3 data-i18n="feature_mobile_title">E përshtatshme për telefona</h3>
                <p data-i18n="feature_mobile_text">Menuja hapet në shfletuesin e telefonit, pa instaluar aplikacion shtesë.</p>
            </article>
        </div>
    </section>

    <section class="workflow-section" id="how-it-works">
        <div class="section-container workflow-inner">
            <div class="section-heading">
                <span class="section-eyebrow" data-i18n="workflow_eyebrow">SI FUNKSIONON</span>
                <h2 data-i18n="workflow_title">Nga restoranti juaj te menuja digjitale.</h2>
                <p data-i18n="workflow_intro">Një proces i qartë, pa hapa të panevojshëm.</p>
            </div>

            <div class="workflow-grid">
                <article class="workflow-step">
                    <span class="step-number">01</span>
                    <h3 data-i18n="step1_title">Krijohet llogaria</h3>
                    <p data-i18n="step1_text">Ekipi i QMenuFy krijon llogarinë e restorantit tuaj.</p>
                </article>
                <article class="workflow-step">
                    <span class="step-number">02</span>
                    <h3 data-i18n="step2_title">Përgatitet menuja</h3>
                    <p data-i18n="step2_text">Shtoni ose na lini ne t'i vendosim produktet, kategoritë dhe përkthimet.</p>
                </article>
                <article class="workflow-step">
                    <span class="step-number">03</span>
                    <h3 data-i18n="step3_title">Publikohet QR</h3>
                    <p data-i18n="step3_text">Merrni kodin QR të restorantit dhe vendoseni aty ku klientët mund ta skanojnë.</p>
                </article>
            </div>
        </div>
    </section>

    <section class="pricing-section section-container" id="pricing">
        <div class="section-heading">
            <span class="section-eyebrow" data-i18n="pricing_eyebrow">PAKETAT DHE ÇMIMET</span>
            <h2 data-i18n="pricing_title">Zgjidhni mënyrën që ju përshtatet.</h2>
            <p data-i18n="pricing_intro">Dy paketa të qarta për të nisur me menunë tuaj digjitale.</p>
        </div>

        <div class="pricing-grid">
            <article class="pricing-card">
                <div class="pricing-top">
                    <span class="pricing-name" data-i18n="basic_name">Basic</span>
                    <p data-i18n="basic_subtitle">Ju e përgatitni menunë</p>
                    <div class="pricing-price">€39</div>
                    <p class="pricing-price-note" data-i18n="price_note">Çmimi i paketës</p>
                </div>
                <ul class="pricing-list">
                    <li data-i18n="basic_1">Menu digjitale në 4 gjuhë</li>
                    <li data-i18n="basic_2">Kategori dhe produkte</li>
                    <li data-i18n="basic_3">Përshkrime, çmime dhe fotografi</li>
                    <li data-i18n="basic_4">Link unik dhe kod QR</li>
                    <li data-i18n="basic_5">Panel për menaxhimin e menusë</li>
                    <li data-i18n="basic_6">Ju i shtoni vetë produktet dhe kategoritë</li>
                    <li class="pricing-excluded" data-i18n="basic_7">Sticker-at QR nuk përfshihen</li>
                </ul>
                <div class="pricing-footnote" data-i18n="basic_note">Sticker-at QR mund t'i porosisni veçmas nga QMenuFy. Porosia minimale: 10 copë.</div>
                <a class="button-secondary pricing-button" href="<?= home_e($whatsappUrl) ?>" target="_blank" rel="noopener noreferrer" data-i18n="pricing_contact">Kontaktoni për porosi</a>
            </article>

            <article class="pricing-card pricing-card-featured">
                <div class="pricing-badge" data-i18n="popular_badge">Më e kërkuara</div>
                <div class="pricing-top">
                    <span class="pricing-name">Professional</span>
                    <p data-i18n="pro_subtitle">Ne e përgatisim menunë për ju</p>
                    <div class="pricing-price">€59</div>
                    <p class="pricing-price-note" data-i18n="price_note">Çmimi i paketës</p>
                </div>
                <ul class="pricing-list">
                    <li data-i18n="pro_1">Të gjitha veçoritë e paketës Basic</li>
                    <li data-i18n="pro_2">Ne i vendosim produktet dhe kategoritë</li>
                    <li data-i18n="pro_3">Ne e përgatisim përmbajtjen e menusë</li>
                    <li data-i18n="pro_4">Menu në 4 gjuhë</li>
                    <li data-i18n="pro_5">Sticker-at QR të përfshirë</li>
                    <li data-i18n="pro_6">Minimumi 10 sticker-a QR</li>
                </ul>
                <div class="pricing-footnote" data-i18n="pro_note">Ju na dërgoni informacionet e menusë; ekipi ynë e vendos atë në platformë.</div>
                <a class="button-primary pricing-button" href="<?= home_e($whatsappUrl) ?>" target="_blank" rel="noopener noreferrer" data-i18n="pricing_contact">Kontaktoni për porosi</a>
            </article>
        </div>
        <p class="pricing-disclaimer" data-i18n="pricing_disclaimer">Për detajet e porosisë dhe përgatitjes së menusë, kontaktoni ekipin e QMenuFy.</p>
    </section>

    <section class="contact-section section-container" id="contact">
        <div class="contact-card">
            <div class="contact-content">
                <span class="section-eyebrow" data-i18n="contact_eyebrow">NA KONTAKTONI</span>
                <h2 data-i18n="contact_title">Gati për menunë tuaj digjitale?</h2>
                <p data-i18n="contact_text">Na shkruani për paketat, porositë dhe krijimin e llogarisë së restorantit tuaj.</p>

                <div class="contact-actions">
                    <a class="button-primary" href="<?= home_e($whatsappUrl) ?>" target="_blank" rel="noopener noreferrer">
                        WhatsApp <span aria-hidden="true">↗</span>
                    </a>
                    <a class="button-secondary" href="<?= home_e($emailUrl) ?>" data-i18n="contact_email">Dërgoni email</a>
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
            <p data-i18n="footer_tagline">Menu digjitale, pa komplikime.</p>
        </div>

        <div class="footer-links">
            <a href="/privacy.php" data-i18n="footer_privacy">Politika e privatësisë</a>
            <a href="/terms.php" data-i18n="footer_terms">Kushtet e shërbimit</a>
            <a href="<?= home_e($emailUrl) ?>" data-i18n="nav_contact">Kontakt</a>
        </div>

        <div class="footer-bottom">
            <span>© <?= date('Y') ?> QMenuFy. <span data-i18n="footer_rights">Të gjitha të drejtat e rezervuara.</span></span>
            <span>Version <?= home_e($version) ?></span>
        </div>
    </div>
</footer>

</body>
</html>
