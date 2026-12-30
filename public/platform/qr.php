<?php

declare(strict_types=1);

require dirname(__DIR__, 2) . '/app/bootstrap.php';

use QMenuFy\Core\Auth;
use QMenuFy\Core\Csrf;
use QMenuFy\Core\Database;
use QMenuFy\Core\PublicUrl;
use QMenuFy\Core\QrCode;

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
    $appConfig = require dirname(__DIR__, 2) . '/config/app.php';

    $pdo = Database::connection();

    $query = $pdo->prepare(
        'SELECT id, slug, status
         FROM restaurants
         WHERE id = :id
         LIMIT 1'
    );

    $query->execute([
        'id' => $restaurantId,
    ]);

    $restaurant = $query->fetch();

    if (!$restaurant) {
        http_response_code(404);
        exit('Restaurant not found.');
    }

    if ($restaurant['status'] !== 'active') {
        http_response_code(409);
        exit('Suspended restaurants cannot receive a QR code.');
    }

    $qrAction = (string) ($_POST['qr_action'] ?? '');

    if (!in_array($qrAction, ['generate', 'regenerate'], true)) {
        http_response_code(400);
        exit('Invalid QR action.');
    }

    $directory = dirname(__DIR__) . '/uploads/qr';
    $target = $directory .
        '/restaurant-' . (int) $restaurantId . '.png';

    if (is_link($target)) {
        http_response_code(409);
        exit('Invalid QR target.');
    }

    $qrExists = is_file($target);

    if ($qrAction === 'generate' && $qrExists) {
        http_response_code(409);
        exit('QR code already exists. Use the regenerate action.');
    }

    if ($qrAction === 'regenerate' && !$qrExists) {
        http_response_code(409);
        exit('QR code does not exist. Generate it first.');
    }

    $menuUrl = PublicUrl::menuUrl(
        (string) $restaurant['slug'],
        (string) ($appConfig['public_base_url'] ?? '')
    );

    if (
        !is_dir($directory) &&
        !mkdir($directory, 0755, true) &&
        !is_dir($directory)
    ) {
        throw new RuntimeException('Cannot create QR storage directory.');
    }

    QrCode::generate($menuUrl, $target);

    header('Location: /platform/?qr=generated');
    exit;
} catch (Throwable $exception) {
    error_log(
        'QMenuFy local QR generation: ' .
        $exception->getMessage()
    );

    http_response_code(500);
    exit(
        'QR generation failed. Check server logs and public URL configuration.'
    );
}
