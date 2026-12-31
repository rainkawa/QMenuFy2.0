<?php

declare(strict_types=1);

require dirname(__DIR__, 2) . '/app/bootstrap.php';

use QMenuFy\Core\Auth;
use QMenuFy\Core\Csrf;
use QMenuFy\Core\Database;

if (!Auth::check()) {
    header('Location: /login.php');
    exit;
}

if (!Auth::hasRole('restaurant')) {
    http_response_code(403);
    exit('Access denied.');
}

$user = Auth::user();

if (!$user || !$user['restaurant_id']) {
    http_response_code(403);
    exit('Restaurant account is not correctly configured.');
}

$restaurantId = (int) $user['restaurant_id'];
$pdo = Database::connection();

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

$error = null;
$success = null;

$error = null;
$success = null;

if (isset($_GET['saved'])) {
    $success = 'Restaurant information updated successfully.';
}

$statement = $pdo->prepare(
    'SELECT
        id,
        name,
        slug,
        description,
        phone,
        address,
        default_language,
        status,
        created_at
     FROM restaurants
     WHERE id = :restaurant_id
     LIMIT 1'
);

$statement->execute([
    'restaurant_id' => $restaurantId,
]);

$restaurant = $statement->fetch();

if (!$restaurant || $restaurant['status'] !== 'active') {
    Auth::logout();
    header('Location: /login.php');
    exit;
}

$categoryCount = $pdo->prepare(
    'SELECT COUNT(*) FROM categories WHERE restaurant_id = :id'
);
$categoryCount->execute(['id' => $restaurantId]);

$productCount = $pdo->prepare(
    'SELECT COUNT(*) FROM products WHERE restaurant_id = :id'
);
$productCount->execute(['id' => $restaurantId]);

$csrfToken = Csrf::token();

$qrFile = dirname(__DIR__) .
    '/uploads/qr/restaurant-' . $restaurantId . '.png';

$qrExists = is_file($qrFile);

$appConfig = require dirname(__DIR__, 2) . '/config/app.php';
$publicBaseUrl = trim((string) ($appConfig['public_base_url'] ?? ''));
$menuPath = '/' . rawurlencode((string) $restaurant['slug']);
$menuUrl = $menuPath;

if ($publicBaseUrl !== '') {
    try {
        $menuUrl = \QMenuFy\Core\PublicUrl::menuUrl(
            (string) $restaurant['slug'],
            $publicBaseUrl
        );
    } catch (Throwable) {
        $menuUrl = $menuPath;
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Restaurant Dashboard - QMenuFy</title>
    <link rel="stylesheet" href="/assets/css/app.css">
    <style>
        .panel {
            padding: 25px 0 50px;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
        }

        .header h1 {
            font-size: 31px;
            letter-spacing: -1px;
        }

        .muted {
            color: #9999aa;
            font-size: 13px;
            line-height: 1.6;
        }

        .section {
            margin-top: 20px;
            padding: 21px;
            border: 1px solid #29253a;
            border-radius: 12px;
            background: #11101a;
        }

        .section h2 {
            margin-top: 0;
            font-size: 20px;
        }

        .stats {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px;
            margin-top: 22px;
        }

        .stat {
            padding: 18px;
            border: 1px solid #29253a;
            border-radius: 12px;
            background: #11101a;
        }

        .stat strong {
            display: block;
            margin-top: 8px;
            font-size: 27px;
        }

        .field {
            margin: 15px 0;
        }

        .field label {
            display: block;
            margin-bottom: 7px;
            color: #c4b5fd;
            font-size: 13px;
        }

        .field input,
        .field textarea,
        .field select {
            width: 100%;
            padding: 12px;
            border: 1px solid #383349;
            border-radius: 8px;
            background: #09090f;
            color: white;
            font: inherit;
        }

        .field textarea {
            min-height: 100px;
            resize: vertical;
        }

        .primary,
        .logout {
            padding: 12px 17px;
            border: 0;
            border-radius: 8px;
            background: #8b5cf6;
            color: white;
            font-weight: 700;
            cursor: pointer;
        }

        .logout {
            border: 1px solid #51436e;
            background: transparent;
            color: #c4b5fd;
        }

        .success,
        .error {
            margin-top: 18px;
            padding: 13px;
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

        .info-row {
            padding: 11px 0;
            border-bottom: 1px solid #29253a;
        }

        .info-row:last-child {
            border-bottom: 0;
        }

        .copy-link-row {
            display: flex;
            gap: 9px;
            align-items: stretch;
            margin-top: 14px;
        }

        .copy-link-row input {
            flex: 1;
            min-width: 0;
            padding: 12px;
            border: 1px solid #383349;
            border-radius: 8px;
            background: #09090f;
            color: #ddd6fe;
            font: inherit;
            font-size: 13px;
        }

        .copy-link-button,
        .share-menu-button {
            flex: 0 0 auto;
            padding: 12px 15px;
            border: 0;
            border-radius: 8px;
            background: #8b5cf6;
            color: white;
            font-weight: 700;
            cursor: pointer;
        }

        .copy-link-status {
            min-height: 20px;
            margin: 9px 0 0;
            color: #86efac;
            font-size: 12px;
        }

        .info-row strong {
            display: block;
            margin-top: 5px;
            overflow-wrap: anywhere;
        }

        @media(max-width: 500px) {
            .copy-link-row {
                flex-wrap: wrap;
            }

            .copy-link-row input {
                flex-basis: 100%;
            }

            .copy-link-button,
            .share-menu-button {
                flex: 1;
            }

            .section {
                padding: 16px;
            }
        }
    </style>
</head>
<body>
<main class="container">
    <a class="brand" href="/" aria-label="QMenuFy homepage">QMenuFy</a>

    <section class="panel">
        <div class="header">
            <div>
                <p class="eyebrow">RESTAURANT MANAGEMENT</p>
                <h1>Dashboard</h1>
                <p class="muted">
                    Welcome, <?= e($user['name']) ?>
                </p>
            </div>

            <form method="POST" action="/logout.php">
                <input type="hidden" name="_csrf_token" value="<?= e($csrfToken) ?>">
                <button class="logout" type="submit">Sign out</button>
            </form>
        </div>

        <?php if ($success !== null): ?>
            <div class="success"><?= e($success) ?></div>
        <?php endif; ?>

        <?php if ($error !== null): ?>
            <div class="error"><?= e($error) ?></div>
        <?php endif; ?>

        <div class="stats">
            <div class="stat">
                <span class="muted">Categories</span>
                <strong><?= (int) $categoryCount->fetchColumn() ?></strong>
            </div>

            <div class="stat">
                <span class="muted">Products</span>
                <strong><?= (int) $productCount->fetchColumn() ?></strong>
            </div>
        </div>

        <section class="section">
            <h2>Menu management</h2>
            <p class="muted">Manage categories and products or open your public menu.</p>
            <p><a href="/admin/categories.php">Manage categories</a></p>
            <p><a href="/admin/products.php">Manage products</a></p>
            <p><a href="/admin/translations.php">Manage translations</a></p>
            <p><a href="/admin/settings.php">Restaurant settings</a></p>
            <p><a href="/admin/password.php">Change account password</a></p>
            <p><a href="/admin/account.php">Manage account details</a></p>
            <p><a href="/<?= rawurlencode($restaurant['slug']) ?>" target="_blank" rel="noopener">Open public menu</a></p>
        </section>

        <section class="section">
            <h2>Public menu link</h2>
            <p class="muted">
                Copy and share your restaurant's public menu address with customers.
            </p>

            <div class="copy-link-row">
                <input
                    type="text"
                    id="public-menu-link"
                    value="<?= e($menuUrl) ?>"
                    readonly
                    aria-label="Public menu link"
                >
                <button
                    class="copy-link-button"
                    type="button"
                    id="copy-menu-link"
                    data-copy-url="<?= e($menuUrl) ?>"
                >Copy link</button>
                <button
                    class="share-menu-button"
                    type="button"
                    id="share-menu-link"
                    data-share-title="<?= e($restaurant['name']) ?>"
                >Share menu</button>
            </div>

            <p class="copy-link-status" id="copy-menu-link-status" role="status" aria-live="polite"></p>
        </section>

        <section class="section">
            <h2>Restaurant information</h2>

            <div class="info-row">
                <span class="muted">Restaurant ID</span>
                <strong><?= (int) $restaurant['id'] ?></strong>
            </div>

            <div class="info-row">
                <span class="muted">Public menu address</span>
                <strong>/<?= e($restaurant['slug']) ?></strong>
            </div>

            <div class="info-row">
                <span class="muted">Account status</span>
                <strong><?= e($restaurant['status']) ?></strong>
            </div>

            <div class="info-row">
                <span class="muted">Created at</span>
                <strong><?= e($restaurant['created_at']) ?></strong>
            </div>
        </section>

        <section class="section">
            <h2>Restaurant QR code</h2>
            <p class="muted">
                Your QR code is managed by the QMenuFy platform administrator.
                You can download the existing code, but cannot create or replace it.
            </p>

            <?php if ($qrExists): ?>
                <p class="muted">Your QR code is ready.</p>
                <a class="primary" href="/admin/qr.php">
                    Download QR code (PNG)
                </a>
            <?php else: ?>
                <p class="muted">
                    Your QR code has not been created yet.
                    Please contact the platform administrator.
                </p>
            <?php endif; ?>
        </section>

        <section class="section">
            <h2>Restaurant settings</h2>
            <p class="muted">
                Update your restaurant name, contact information,
                address and default menu language.
            </p>
            <p><a href="/admin/settings.php">Open restaurant settings</a></p>
            <p><a href="/support.php">Contact support</a></p>
        </section>
    </section>

    <footer>QMenuFy · Restaurant administration · <a href="/privacy.php">Privacy</a> · <a href="/terms.php">Terms</a></footer>
</main>

<script>
(function () {
    'use strict';

    const button = document.getElementById('copy-menu-link');
    const field = document.getElementById('public-menu-link');
    const status = document.getElementById('copy-menu-link-status');

    if (!button || !field || !status) {
        return;
    }

    const copyFallback = function (value) {
        const temporary = document.createElement('textarea');
        temporary.value = value;
        temporary.setAttribute('readonly', '');
        temporary.style.position = 'fixed';
        temporary.style.opacity = '0';
        document.body.appendChild(temporary);
        temporary.select();
        temporary.setSelectionRange(0, temporary.value.length);

        let copied = false;

        try {
            copied = document.execCommand('copy');
        } catch (error) {
            copied = false;
        }

        temporary.remove();
        return copied;
    };

    button.addEventListener('click', async function () {
        const address = button.getAttribute('data-copy-url') || '';

        if (!address) {
            status.textContent = 'The menu link is unavailable.';
            return;
        }

        const absoluteUrl = new URL(address, window.location.origin).href;
        field.value = absoluteUrl;

        let copied = false;

        if (navigator.clipboard && window.isSecureContext) {
            try {
                await navigator.clipboard.writeText(absoluteUrl);
                copied = true;
            } catch (error) {
                copied = copyFallback(absoluteUrl);
            }
        } else {
            copied = copyFallback(absoluteUrl);
        }

        status.textContent = copied
            ? 'Menu link copied successfully.'
            : 'Could not copy automatically. Select and copy the link manually.';

        button.textContent = copied ? 'Copied' : 'Copy link';

        if (!copied) {
            field.focus();
            field.select();
        }
    });
})();
</script>

<script>
(function () {
    'use strict';

    const button = document.getElementById('share-menu-link');
    const copyButton = document.getElementById('copy-menu-link');
    const status = document.getElementById('copy-menu-link-status');

    if (!button || !copyButton || !status) {
        return;
    }

    button.addEventListener('click', async function () {
        const address = copyButton.getAttribute('data-copy-url') || '';
        const restaurantName = button.getAttribute('data-share-title') || 'Restaurant';

        if (!address) {
            status.textContent = 'The menu link is unavailable.';
            return;
        }

        const menuUrl = new URL(address, window.location.origin).href;
        const shareTitle = restaurantName + ' menu';
        const shareText = 'Take a look at ' + restaurantName + '\'s menu:';

        if (typeof navigator.share === 'function') {
            try {
                await navigator.share({
                    title: shareTitle,
                    text: shareText,
                    url: menuUrl
                });

                status.textContent = 'Menu shared successfully.';
                return;
            } catch (error) {
                if (error && error.name === 'AbortError') {
                    return;
                }
            }
        }

        const whatsappText = shareText + ' ' + menuUrl;
        const whatsappUrl = 'https://wa.me/?text=' +
            encodeURIComponent(whatsappText);

        window.location.assign(whatsappUrl);
    });
})();
</script>

</body>
</html>
