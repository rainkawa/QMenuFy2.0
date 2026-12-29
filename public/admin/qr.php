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

$file = dirname(__DIR__) .
    '/uploads/qr/restaurant-' . $restaurantId . '.png';

if (!is_file($file)) {
    http_response_code(404);
    exit('QR code has not been created by the platform administrator yet.');
}

header('Content-Type: image/png');
header('Content-Disposition: attachment; filename="qmenufy-qr-1200px-' . $restaurantId . '.png"');
header('Content-Length: ' . (string) filesize($file));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store, max-age=0');

readfile($file);
exit;
