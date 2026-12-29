<?php

declare(strict_types=1);

date_default_timezone_set('Europe/Belgrade');

ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
ini_set('session.cookie_httponly', '1');

session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => !empty($_SERVER['HTTPS']) &&
        $_SERVER['HTTPS'] !== 'off',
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
require_once __DIR__ . '/Core/ProductImage.php';

return require dirname(__DIR__) . '/config/app.php';
