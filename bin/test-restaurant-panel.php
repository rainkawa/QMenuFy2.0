<?php

declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

use QMenuFy\Core\Database;

echo "==========================================\n";
echo " QMenuFy 2.1.6 RESTAURANT PANEL TEST\n";
echo "==========================================\n";

try {
    $root = dirname(__DIR__);
    $panelPath = $root . '/public/admin/index.php';
    $settingsPath = $root . '/public/admin/settings.php';
    $authPath = $root . '/app/Core/Auth.php';

    foreach ([$panelPath, $settingsPath, $authPath] as $file) {
        if (!is_file($file)) {
            throw new RuntimeException('Missing file: ' . basename($file));
        }
    }

    echo "[PASS] Restaurant dashboard exists\n";
    echo "[PASS] Restaurant settings page exists\n";

    $auth = file_get_contents($authPath);

    foreach ([
        'restaurant_status',
        'user_status',
        'restaurant_id',
        'session_regenerate_id',
    ] as $required) {
        if (!str_contains($auth, $required)) {
            throw new RuntimeException("Missing authentication protection: {$required}");
        }

        echo "[PASS] Authentication protection: {$required}\n";
    }

    $panel = file_get_contents($panelPath);
    $settings = file_get_contents($settingsPath);

    foreach ([
        "Auth::hasRole('restaurant')",
        'restaurant_id',
        'Csrf::token',
        '/admin/settings.php',
    ] as $required) {
        if (!str_contains($panel, $required)) {
            throw new RuntimeException("Missing dashboard feature: {$required}");
        }

        echo "[PASS] Dashboard feature: {$required}\n";
    }

    foreach ([
        "Auth::hasRole('restaurant')",
        'Csrf::verify',
        'default_language',
        'WHERE id = :restaurant_id',
        'SET name = :name',
        'readonly',
    ] as $required) {
        if (!str_contains($settings, $required)) {
            throw new RuntimeException("Missing settings feature: {$required}");
        }

        echo "[PASS] Settings feature: {$required}\n";
    }

    if (str_contains($panel, 'action="update_profile"')) {
        throw new RuntimeException('Old dashboard profile form still exists.');
    }

    echo "[PASS] Old profile form removed\n";

    $pdo = Database::connection();
    $statement = $pdo->query('SELECT COUNT(*) FROM restaurants');

    echo "[PASS] Restaurant database accessible\n";
    echo "[INFO] Existing restaurants: " . $statement->fetchColumn() . "\n";

    echo "------------------------------------------\n";
    echo "ALL RESTAURANT PANEL TESTS PASSED\n";
} catch (Throwable $exception) {
    fwrite(STDERR, "[FAIL] " . $exception->getMessage() . "\n");
    exit(1);
}
