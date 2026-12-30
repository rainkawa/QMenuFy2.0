<?php

declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

use QMenuFy\Core\Database;

echo "======================================\n";
echo " QMenuFy 2.0.1 AUTH DATABASE TEST\n";
echo "======================================\n";

$authSource = file_get_contents(
    dirname(__DIR__) . '/app/Core/Auth.php'
);

$loginSource = file_get_contents(
    dirname(__DIR__) . '/public/login.php'
);

$successStart = is_string($loginSource)
    ? strpos($loginSource, 'if (Auth::attempt($email, $password)) {')
    : false;

$cleanupTry = $successStart !== false
    ? strpos($loginSource, 'try {', $successStart)
    : false;

$cleanupCall = $successStart !== false
    ? strpos($loginSource, 'LoginRateLimiter::finishAttempt(', $successStart)
    : false;

$cleanupCatch = $successStart !== false
    ? strpos($loginSource, 'catch (Throwable $exception)', $successStart)
    : false;

$successRedirect = $successStart !== false
    ? strpos($loginSource, "header('Location: /');", $successStart)
    : false;


$integrityChecks = [
    'Login timestamp update is isolated from authentication success' =>
        is_string($authSource) &&
        str_contains($authSource, 'catch (\\Throwable $exception)') &&
        str_contains($authSource, 'Login success must not depend on this optional timestamp.') &&
        str_contains($authSource, 'return true;'),

    'Login timestamp failure is recorded in server error log' =>
        is_string($authSource) &&
        str_contains($authSource, 'error_log($exception->getMessage());'),

    'Login timestamp update remains present' =>
        is_string($authSource) &&
        str_contains($authSource, 'SET last_login_at = CURRENT_TIMESTAMP'),

    'Successful login is independent of rate-limit cleanup' =>
        is_string($loginSource) &&
        $successStart !== false &&
        $cleanupTry !== false &&
        $cleanupCall !== false &&
        $cleanupCatch !== false &&
        $successRedirect !== false &&
        $successStart < $cleanupTry &&
        $cleanupTry < $cleanupCall &&
        $cleanupCall < $cleanupCatch &&
        $cleanupCatch < $successRedirect,
];

$integrityFailed = false;

foreach ($integrityChecks as $name => $passed) {
    echo ($passed ? '[PASS] ' : '[FAIL] ') . $name . PHP_EOL;

    if (!$passed) {
        $integrityFailed = true;
    }
}

if ($integrityFailed) {
    fwrite(STDERR, "[FAIL] Authentication integrity checks failed.\n");
    exit(1);
}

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
