<?php

declare(strict_types=1);

$appConfig = require dirname(__DIR__) . '/config/app.php';

$timezone = $appConfig['timezone'] ?? 'UTC';

if (!is_string($timezone) || trim($timezone) === '') {
    throw new RuntimeException('Invalid application timezone configuration.');
}

try {
    $timezoneObject = new DateTimeZone($timezone);
} catch (Throwable $exception) {
    throw new RuntimeException(
        'Invalid application timezone configuration.',
        0,
        $exception
    );
}

date_default_timezone_set($timezoneObject->getName());

$isProduction = ($appConfig['environment'] ?? 'production') === 'production';

if ($isProduction) {
    ini_set('display_errors', '0');
    ini_set('display_startup_errors', '0');
    ini_set('log_errors', '1');
}

$isHttps = isset($_SERVER['HTTPS']) &&
    $_SERVER['HTTPS'] !== '' &&
    strtolower((string) $_SERVER['HTTPS']) !== 'off';

if (!headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    header('X-Permitted-Cross-Domain-Policies: none');
    header(
        "Content-Security-Policy: default-src 'self'; "
        . "script-src 'self' 'unsafe-inline'; "
        . "style-src 'self' 'unsafe-inline'; "
        . "img-src 'self' data: https:; "
        . "font-src 'self' data: https:; "
        . "connect-src 'self'; "
        . "frame-ancestors 'none'; object-src 'none'; "
        . "base-uri 'self'; form-action 'self'"
    );

    if ($isHttps) {
        header('Strict-Transport-Security: max-age=31536000');
    }
}

ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
ini_set('session.use_trans_sid', '0');
ini_set('session.cookie_httponly', '1');

session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => $isHttps,
    'httponly' => true,
    'samesite' => 'Lax',
]);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/Core/Database.php';
require_once __DIR__ . '/Core/Auth.php';
require_once __DIR__ . '/Core/Csrf.php';
require_once __DIR__ . '/Core/PublicUrl.php';
require_once __DIR__ . '/Core/UploadStorage.php';
require_once __DIR__ . '/Core/ProductImage.php';
require_once __DIR__ . '/Core/RestaurantLogo.php';
require_once __DIR__ . '/Core/LoginRateLimiter.php';
require_once __DIR__ . '/Core/QrCode.php';
require_once __DIR__ . '/Core/SmtpMailer.php';

return $appConfig;
