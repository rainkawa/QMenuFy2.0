<?php

declare(strict_types=1);

echo "========================================\n";
echo " QMenuFy 2.3.25 SYSTEM HEALTH TEST\n";
echo "========================================\n";

$root = dirname(__DIR__);

$health = file_get_contents($root . '/public/platform/health.php');
$platform = file_get_contents($root . '/public/platform/index.php');
$check = file_get_contents($root . '/bin/check.php');

$checks = [
    'System health page exists' =>
        is_file($root . '/public/platform/health.php'),

    'Health page loads application bootstrap' =>
        str_contains($health, "app/bootstrap.php"),

    'Health page requires platform administrator role' =>
        str_contains($health, "Auth::hasRole('platform_admin')"),

    'Unauthenticated users are redirected to login' =>
        str_contains($health, "header('Location: /login.php')"),

    'Health page checks PHP version' =>
        str_contains($health, "version_compare(PHP_VERSION, '8.1.0', '>=')"),

    'Health page checks PDO extension' =>
        str_contains($health, "'PDO' => 'pdo'"),

    'Health page checks PDO MySQL extension' =>
        str_contains($health, "'PDO MySQL' => 'pdo_mysql'"),

    'Health page checks Fileinfo extension' =>
        str_contains($health, "'Fileinfo' => 'fileinfo'"),

    'Health page checks Mbstring extension' =>
        str_contains($health, "'Mbstring' => 'mbstring'"),

    'Health page checks Zlib extension' =>
        str_contains($health, "'Zlib' => 'zlib'"),

    'GD support is reported as optional' =>
        str_contains($health, 'GD image support') &&
        str_contains($health, "'WARN'"),

    'Application configuration is checked' =>
        str_contains($health, 'Application configuration'),

    'Database configuration presence is checked' =>
        str_contains($health, 'Local database configuration'),

    'Database connection is checked' =>
        str_contains($health, 'Database::connection()'),

    'Database connection errors are logged' =>
        str_contains($health, 'error_log('),

    'Migration directory is checked' =>
        str_contains($health, 'Database migrations directory'),

    'Uploads directory permissions are checked' =>
        str_contains($health, 'is_writable($uploadsPath)'),

    'Application bootstrap file is checked' =>
        str_contains($health, "'Application bootstrap' => 'app/bootstrap.php'"),

    'Database schema file is checked' =>
        str_contains($health, "'Database schema' => 'database/schema.sql'"),

    'Public menu file is checked' =>
        str_contains($health, "'Public menu' => 'public/menu.php'"),

    'Platform dashboard file is checked' =>
        str_contains($health, "'Platform dashboard' => 'public/platform/index.php'"),

    'Product management file is checked' =>
        str_contains($health, "'Product management' => 'public/admin/products.php'"),

    'PASS WARN and FAIL totals are calculated' =>
        str_contains($health, "\$passes = count(") &&
        str_contains($health, "\$warnings = count(") &&
        str_contains($health, "\$failures = count("),

    'Diagnostic output is HTML escaped' =>
        str_contains($health, 'health_e($check[\'name\'])') &&
        str_contains($health, 'health_e($check[\'details\'])'),

    'Sensitive database credentials are not displayed' =>
        !str_contains($health, "\$databaseConfig['password']") &&
        !str_contains($health, "\$databaseConfig['username']"),

    'Health report is explicitly read-only' =>
        str_contains($health, 'does not modify application files or database records'),

    'Platform dashboard links to system health' =>
        str_contains($platform, 'href="/platform/health.php"'),

    'Health page links back to platform dashboard' =>
        str_contains($health, 'href="/platform/"'),

    'System health test is registered in system check' =>
        str_contains($check, "'System health test' => 'bin/test-system-health.php'"),
];

$passed = 0;
$failed = 0;

foreach ($checks as $name => $result) {
    echo ($result ? '[PASS] ' : '[FAIL] ') . $name . PHP_EOL;
    $result ? $passed++ : $failed++;
}

echo "----------------------------------------\n";
echo "Passed: {$passed}\n";
echo "Failed: {$failed}\n";

if ($failed > 0) {
    echo "SYSTEM HEALTH TEST FAILED.\n";
    exit(1);
}

echo "ALL SYSTEM HEALTH TESTS PASSED.\n";
