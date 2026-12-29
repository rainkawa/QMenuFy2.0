<?php

declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

use QMenuFy\Core\Database;

echo "==========================================\n";
echo " QMenuFy 2.0.3 RESTAURANT PANEL TEST\n";
echo "==========================================\n";

try {
    $pdo = Database::connection();

    $page = dirname(__DIR__) . '/public/admin/index.php';

    if (!is_file($page)) {
        throw new RuntimeException('Restaurant panel is missing.');
    }

    echo "[PASS] Restaurant dashboard exists\n";

    $auth = file_get_contents(dirname(__DIR__) . '/app/Core/Auth.php');

    foreach ([
        'restaurant_status',
        'user_status',
        'restaurant_id',
        'session_regenerate_id',
    ] as $required) {
        if (strpos($auth, $required) === false) {
            throw new RuntimeException("Missing authentication protection: {$required}");
        }

        echo "[PASS] Authentication protection: {$required}\n";
    }

    $panel = file_get_contents($page);

    foreach ([
        'Auth::hasRole',
        'restaurant_id',
        'update_profile',
        'Csrf::verify',
        'default_language',
    ] as $required) {
        if (strpos($panel, $required) === false) {
            throw new RuntimeException("Missing panel feature: {$required}");
        }

        echo "[PASS] Panel feature: {$required}\n";
    }

    $statement = $pdo->query(
        'SELECT COUNT(*) FROM restaurants'
    );

    echo "[PASS] Restaurant database accessible\n";
    echo "[INFO] Existing restaurants: " . $statement->fetchColumn() . "\n";

    echo "------------------------------------------\n";
    echo "ALL RESTAURANT PANEL TESTS PASSED\n";
} catch (Throwable $exception) {
    fwrite(STDERR, "[FAIL] " . $exception->getMessage() . "\n");
    exit(1);
}
