<?php

declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

use QMenuFy\Core\Database;

echo "======================================\n";
echo " QMenuFy 2.0.2 PLATFORM TEST\n";
echo "======================================\n";

try {
    $pdo = Database::connection();

    $requiredTables = [
        'users',
        'restaurants',
        'categories',
        'products',
    ];

    foreach ($requiredTables as $table) {
        $statement = $pdo->query(
            'SHOW TABLES LIKE ' . $pdo->quote($table)
        );

        if (!$statement->fetchColumn()) {
            throw new RuntimeException("Missing table: {$table}");
        }

        echo "[PASS] Table: {$table}\n";
    }

    $restaurantColumns = $pdo->query(
        'SHOW COLUMNS FROM restaurants'
    )->fetchAll();

    $restaurantNames = array_column($restaurantColumns, 'Field');

    foreach (['name', 'slug', 'status', 'default_language'] as $column) {
        if (!in_array($column, $restaurantNames, true)) {
            throw new RuntimeException("Missing restaurant column: {$column}");
        }

        echo "[PASS] Restaurant column: {$column}\n";
    }

    $userColumns = $pdo->query(
        'SHOW COLUMNS FROM users'
    )->fetchAll();

    $userNames = array_column($userColumns, 'Field');

    foreach (['restaurant_id', 'email', 'password_hash', 'role', 'status'] as $column) {
        if (!in_array($column, $userNames, true)) {
            throw new RuntimeException("Missing user column: {$column}");
        }

        echo "[PASS] User column: {$column}\n";
    }

    $page = dirname(__DIR__) . '/public/platform/index.php';

    if (!is_file($page)) {
        throw new RuntimeException('Platform page is missing.');
    }

    echo "[PASS] Platform dashboard exists\n";

    $cli = dirname(__DIR__) . '/bin/create-admin.php';

    if (!is_file($cli)) {
        throw new RuntimeException('Admin creation CLI is missing.');
    }

    echo "[PASS] Admin creation CLI exists\n";

    echo "--------------------------------------\n";
    echo "ALL PLATFORM TESTS PASSED\n";
} catch (Throwable $exception) {
    fwrite(STDERR, "[FAIL] " . $exception->getMessage() . "\n");
    exit(1);
}
