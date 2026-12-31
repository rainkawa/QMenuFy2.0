<?php

declare(strict_types=1);

echo "========================================\n";
echo " QMenuFy 2.1.3 RESTAURANT SETTINGS TEST\n";
echo "========================================\n";

$root = dirname(__DIR__);

$settingsPath = $root . '/public/admin/settings.php';
$dashboardPath = $root . '/public/admin/index.php';
$configPath = $root . '/config/app.php';
$schemaPath = $root . '/database/schema.sql';

foreach ([$settingsPath, $dashboardPath, $configPath, $schemaPath] as $file) {
    if (!is_file($file)) {
        fwrite(STDERR, "[FAIL] Missing file: {$file}\n");
        exit(1);
    }
}

$settings = file_get_contents($settingsPath);
$dashboard = file_get_contents($dashboardPath);
$config = file_get_contents($configPath);
$schema = file_get_contents($schemaPath);

$checks = [
    'Settings page exists' =>
        str_contains($settings, 'Restaurant Settings'),

    'Restaurant authentication is required' =>
        str_contains($settings, "Auth::check()"),

    'Restaurant role is enforced' =>
        str_contains($settings, "Auth::hasRole('restaurant')"),

    'Authenticated restaurant ID is used' =>
        str_contains($settings, '$user[\'restaurant_id\']'),

    'Settings query is restaurant-scoped' =>
        str_contains($settings, 'WHERE id = :restaurant_id'),

    'Settings update is restaurant-scoped' =>
        str_contains($settings, 'WHERE id = :restaurant_id'),

    'CSRF verification exists' =>
        str_contains($settings, 'Csrf::verify'),

    'Restaurant name can be updated' =>
        str_contains($settings, 'SET name = :name'),

    'Description can be updated' =>
        str_contains($settings, 'description = :description'),

    'Phone can be updated' =>
        str_contains($settings, 'phone = :phone'),

    'Address can be updated' =>
        str_contains($settings, 'address = :address'),

    'Default language can be updated' =>
        str_contains($settings, 'default_language = :language'),

    'Supported languages are validated' =>
        str_contains($settings, "['sq', 'en', 'tr', 'de']"),

    'Restaurant slug is read-only' =>
        str_contains($settings, 'id="slug"') &&
        str_contains($settings, 'readonly'),

    'Slug is not updated by settings' =>
        !str_contains($settings, 'SET slug ='),

    'Public menu path is displayed' =>
        str_contains($settings, '$publicMenuPath'),

    'HTML output is escaped' =>
        str_contains($settings, 'htmlspecialchars'),

    'Dashboard links to settings' =>
        str_contains($dashboard, '/admin/settings.php'),

    'Old dashboard profile form is removed' =>
        !str_contains($dashboard, 'action="update_profile"'),

    'Restaurant table remains present' =>
        str_contains($schema, 'CREATE TABLE IF NOT EXISTS restaurants'),

    'Application version is 2.4.4.10' =>
        str_contains($config, "'version' => '2.4.4.10'"),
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
    echo "RESTAURANT SETTINGS TEST FAILED.\n";
    exit(1);
}

echo "ALL RESTAURANT SETTINGS TESTS PASSED.\n";
