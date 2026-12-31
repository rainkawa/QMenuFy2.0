<?php

declare(strict_types=1);

require dirname(__DIR__, 2) . '/app/bootstrap.php';

use QMenuFy\Core\Auth;

if (!Auth::hasRole('restaurant')) {
    http_response_code(Auth::check() ? 403 : 401);
    exit('Access denied.');
}

$user = Auth::user();

if (!$user || empty($user['restaurant_id'])) {
    http_response_code(403);
    exit('Invalid restaurant account.');
}

$restaurantId = (int) $user['restaurant_id'];

$publicRoot = dirname(__DIR__);
$uploadsRoot = $publicRoot . '/uploads';
$qrDirectory = $uploadsRoot . '/qr';
$file = $qrDirectory . '/restaurant-' . $restaurantId . '.png';

if (
    is_link($publicRoot) ||
    is_link($uploadsRoot) ||
    is_link($qrDirectory) ||
    is_link($file)
) {
    http_response_code(404);
    exit('QR code is unavailable.');
}

$publicReal = realpath($publicRoot);
$uploadsReal = realpath($uploadsRoot);
$qrReal = realpath($qrDirectory);
$fileReal = realpath($file);
$expectedFile = $qrReal === false
    ? false
    : $qrReal . '/restaurant-' . $restaurantId . '.png';

if (
    $publicReal === false ||
    $uploadsReal !== $publicReal . '/uploads' ||
    $qrReal !== $uploadsReal . '/qr' ||
    $fileReal === false ||
    $fileReal !== $expectedFile ||
    !is_file($fileReal) ||
    !is_readable($fileReal)
) {
    http_response_code(404);
    exit('QR code has not been created by the platform administrator yet.');
}

$signature = file_get_contents($fileReal, false, null, 0, 8);

if ($signature !== "\x89PNG\r\n\x1a\n") {
    http_response_code(404);
    exit('QR code file is invalid.');
}

$file = $fileReal;

header('Content-Type: image/png');
header('Content-Disposition: attachment; filename="qmenufy-qr-1200px-' . $restaurantId . '.png"');
header('Content-Length: ' . (string) filesize($file));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store, max-age=0');

readfile($file);
exit;
