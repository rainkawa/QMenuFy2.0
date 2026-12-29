<?php

declare(strict_types=1);

require dirname(__DIR__, 2) . '/app/bootstrap.php';

use QMenuFy\Core\Auth;
use QMenuFy\Core\Csrf;
use QMenuFy\Core\Database;

if (!Auth::hasRole('platform_admin')) {
    http_response_code(Auth::check() ? 403 : 401);
    exit('Access denied.');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Method not allowed.');
}

if (!Csrf::verify($_POST['_csrf_token'] ?? null)) {
    http_response_code(403);
    exit('Invalid security token.');
}

$restaurantId = filter_var(
    $_POST['restaurant_id'] ?? null,
    FILTER_VALIDATE_INT
);

if (!$restaurantId || $restaurantId < 1) {
    http_response_code(400);
    exit('Invalid restaurant ID.');
}

try {
    $pdo = Database::connection();

    $query = $pdo->prepare(
        'SELECT id, slug, status
         FROM restaurants
         WHERE id = :id
         LIMIT 1'
    );
    $query->execute(['id' => $restaurantId]);
    $restaurant = $query->fetch();

    if (!$restaurant) {
        http_response_code(404);
        exit('Restaurant not found.');
    }

    if ($restaurant['status'] !== 'active') {
        http_response_code(409);
        exit('Suspended restaurants cannot receive a QR code.');
    }

    $host = (string) ($_SERVER['HTTP_HOST'] ?? '');

    if (
        $host === '' ||
        !preg_match('/^[a-zA-Z0-9.-]+(?::[0-9]{1,5})?$/', $host)
    ) {
        throw new RuntimeException('Invalid application host.');
    }

    $https = (
        !empty($_SERVER['HTTPS']) &&
        strtolower((string) $_SERVER['HTTPS']) !== 'off'
    );

    $scheme = $https ? 'https' : 'http';

    $menuUrl = $scheme . '://' . $host .
        '/menu.php?slug=' . rawurlencode($restaurant['slug']);

    $apiUrl = 'https://api.qrserver.com/v1/create-qr-code/' .
        '?size=1200x1200&format=png&ecc=H&data=' .
        rawurlencode($menuUrl);

    $context = stream_context_create([
        'http' => [
            'method' => 'GET',
            'timeout' => 25,
            'follow_location' => 0,
            'header' => "User-Agent: QMenuFy/2.0.7\r\n",
        ],
        'ssl' => [
            'verify_peer' => true,
            'verify_peer_name' => true,
        ],
    ]);

    $image = @file_get_contents($apiUrl, false, $context);

    if ($image === false || strlen($image) < 100) {
        throw new RuntimeException('QR image service is unavailable.');
    }

    $imageInfo = @getimagesizefromstring($image);

    if (
        $imageInfo === false ||
        ($imageInfo['mime'] ?? '') !== 'image/png' ||
        ($imageInfo[0] ?? 0) !== 1200 ||
        ($imageInfo[1] ?? 0) !== 1200
    ) {
        throw new RuntimeException('QR service returned an invalid image.');
    }

    $directory = dirname(__DIR__) . '/uploads/qr';

    if (
        !is_dir($directory) &&
        !mkdir($directory, 0755, true) &&
        !is_dir($directory)
    ) {
        throw new RuntimeException('Cannot create QR storage directory.');
    }

    $target = $directory . '/restaurant-' .
        (int) $restaurantId . '.png';

    $temporary = $target . '.new';

    if (file_put_contents($temporary, $image, LOCK_EX) === false) {
        throw new RuntimeException('Cannot save QR image.');
    }

    if (!rename($temporary, $target)) {
        @unlink($temporary);
        throw new RuntimeException('Cannot activate QR image.');
    }

    header('Location: /platform/?qr=generated');
    exit;
} catch (Throwable $exception) {
    error_log('QMenuFy QR generation: ' . $exception->getMessage());
    http_response_code(500);
    exit('QR generation failed. Check server logs and try again.');
}
