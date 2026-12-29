<?php

declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

use QMenuFy\Core\Database;

echo "======================================\n";
echo " QMenuFy 2.0.1 AUTH DATABASE TEST\n";
echo "======================================\n";

try {
    $pdo = Database::connection();

    $tables = ['users', 'restaurants', 'categories', 'products'];

    foreach ($tables as $table) {
        $statement = $pdo->query("SHOW TABLES LIKE " . $pdo->quote($table));

        if (!$statement->fetchColumn()) {
            throw new RuntimeException("Missing database table: " . $table);
        }

        echo "[PASS] Table exists: {$table}\n";
    }

    $columns = $pdo->query('SHOW COLUMNS FROM users')->fetchAll();

    $columnNames = array_column($columns, 'Field');

    foreach (['email', 'password_hash', 'role', 'status', 'last_login_at'] as $column) {
        if (!in_array($column, $columnNames, true)) {
            throw new RuntimeException("Missing users column: " . $column);
        }

        echo "[PASS] Users column exists: {$column}\n";
    }

    $hash = password_hash('QMenuFy-Test-Password-2026', PASSWORD_DEFAULT);

    if (!password_verify('QMenuFy-Test-Password-2026', $hash)) {
        throw new RuntimeException('Password hashing test failed.');
    }

    if (password_verify('Wrong-Password', $hash)) {
        throw new RuntimeException('Incorrect password was accepted.');
    }

    echo "[PASS] Password hashing and verification\n";
    echo "[PASS] Incorrect password rejection\n";

    echo "--------------------------------------\n";
    echo "ALL AUTH DATABASE TESTS PASSED\n";
} catch (Throwable $exception) {
    fwrite(STDERR, "[FAIL] " . $exception->getMessage() . "\n");
    exit(1);
}
