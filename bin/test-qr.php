<?php

declare(strict_types=1);

echo "========================================\n";
echo " QMenuFy v2.0.10 QR MANAGEMENT TEST\n";
echo "========================================\n";

$root = dirname(__DIR__);

$platformQr = $root . '/public/platform/qr.php';
$restaurantQr = $root . '/public/admin/qr.php';
$platform = $root . '/public/platform/index.php';
$admin = $root . '/public/admin/index.php';
$config = $root . '/config/app.php';
$storage = $root . '/public/uploads/qr/.htaccess';
$urlClass = $root . '/app/Core/PublicUrl.php';

$platformQrCode = is_file($platformQr) ? file_get_contents($platformQr) : '';
$restaurantQrCode = is_file($restaurantQr) ? file_get_contents($restaurantQr) : '';
$platformCode = is_file($platform) ? file_get_contents($platform) : '';
$adminCode = is_file($admin) ? file_get_contents($admin) : '';
$configCode = is_file($config) ? file_get_contents($config) : '';
$urlCode = is_file($urlClass) ? file_get_contents($urlClass) : '';

$checks = [
    'Platform QR endpoint exists' => is_file($platformQr),
    'Restaurant QR download endpoint exists' => is_file($restaurantQr),
    'QR storage protection exists' => is_file($storage),
    'Public URL class exists' => is_file($urlClass),
    'Platform QR endpoint requires platform_admin' =>
        str_contains($platformQrCode, "Auth::hasRole('platform_admin')"),
    'Platform QR endpoint requires POST' =>
        str_contains($platformQrCode, "\$_SERVER['REQUEST_METHOD'] !== 'POST'"),
    'Platform QR endpoint verifies CSRF' =>
        str_contains($platformQrCode, 'Csrf::verify'),
    'Platform QR endpoint validates restaurant' =>
        str_contains($platformQrCode, 'WHERE id = :id'),
    'QR image is PNG' => str_contains($platformQrCode, "'image/png'"),
    'QR image is stored on server' => str_contains($platformQrCode, 'restaurant-'),
    'QR endpoint uses configured public URL' =>
        str_contains($platformQrCode, "['public_base_url']") &&
        str_contains($platformQrCode, 'PublicUrl::menuUrl'),
    'QR endpoint does not trust HTTP_HOST' =>
        !str_contains($platformQrCode, "\$_SERVER['HTTP_HOST']"),
    'Public URL requires HTTPS' =>
        str_contains($urlCode, "!== 'https'"),
    'Public URL rejects local IP addresses' =>
        str_contains($urlCode, 'FILTER_VALIDATE_IP'),
    'Restaurant endpoint requires restaurant role' =>
        str_contains($restaurantQrCode, "Auth::hasRole('restaurant')"),
    'Restaurant download uses own restaurant ID' =>
        str_contains($restaurantQrCode, "\$user['restaurant_id']"),
    'Restaurant endpoint cannot generate QR' =>
        !str_contains($restaurantQrCode, 'api.qrserver.com'),
    'Restaurant panel has download link' =>
        str_contains($adminCode, '/admin/qr.php'),
    'Restaurant panel has no QR generation form' =>
        !str_contains($adminCode, '/platform/qr.php'),
    'Platform panel has QR generation form' =>
        str_contains($platformCode, '/platform/qr.php'),
    'Application version is 2.0.10' =>
        str_contains($configCode, "'version' => '2.0.10'"),
    'Public base URL configuration exists' =>
        str_contains($configCode, "'public_base_url'"),
];

$failed = false;

foreach ($checks as $name => $passed) {
    echo ($passed ? '[PASS] ' : '[FAIL] ') . $name . PHP_EOL;

    if (!$passed) {
        $failed = true;
    }
}

echo "----------------------------------------\n";

if ($failed) {
    echo "QR management tests failed.\n";
    exit(1);
}

echo "All QR management tests passed.\n";
