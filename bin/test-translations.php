<?php

declare(strict_types=1);

echo "========================================\n";
echo " QMenuFy 2.1.2 TRANSLATION TEST\n";
echo "========================================\n";

$root = dirname(__DIR__);

$adminPath = $root . '/public/admin/translations.php';
$menuPath = $root . '/public/menu.php';
$migrationPath = $root . '/bin/migrate-2.1.1.php';
$schemaPath = $root . '/database/schema.sql';
$dashboardPath = $root . '/public/admin/index.php';
$configPath = $root . '/config/app.php';

$required = [
    $adminPath,
    $menuPath,
    $migrationPath,
    $schemaPath,
    $dashboardPath,
    $configPath,
];

foreach ($required as $file) {
    if (!is_file($file)) {
        fwrite(STDERR, '[FAIL] Missing file: ' . $file . PHP_EOL);
        exit(1);
    }
}

$admin = file_get_contents($adminPath);
$menu = file_get_contents($menuPath);
$migration = file_get_contents($migrationPath);
$schema = file_get_contents($schemaPath);
$dashboard = file_get_contents($dashboardPath);
$config = file_get_contents($configPath);

$checks = [
    'Product translation table exists' =>
        str_contains($migration, 'CREATE TABLE IF NOT EXISTS product_translations') &&
        str_contains($schema, 'CREATE TABLE IF NOT EXISTS product_translations'),

    'Category translation table exists' =>
        str_contains($migration, 'CREATE TABLE IF NOT EXISTS category_translations') &&
        str_contains($schema, 'CREATE TABLE IF NOT EXISTS category_translations'),

    'Product translations have unique language keys' =>
        str_contains($migration, 'uq_product_language'),

    'Category translations have unique language keys' =>
        str_contains($migration, 'uq_category_language'),

    'Product translations cascade on deletion' =>
        str_contains($migration, 'REFERENCES products(id)') &&
        str_contains($migration, 'ON DELETE CASCADE'),

    'Category translations cascade on deletion' =>
        str_contains($migration, 'REFERENCES categories(id)'),

    'Translation page requires restaurant role' =>
        str_contains($admin, "Auth::hasRole('restaurant')"),

    'Translation page verifies CSRF' =>
        str_contains($admin, 'Csrf::verify'),

    'Product ownership is checked' =>
        str_contains($admin, 'FROM products') &&
        str_contains($admin, 'AND restaurant_id = :restaurant_id'),

    'Category ownership is checked' =>
        str_contains($admin, 'FROM categories') &&
        str_contains($admin, 'AND restaurant_id = :restaurant_id'),

    'Product translations use upsert' =>
        str_contains($admin, 'INSERT INTO {$table}') &&
        str_contains($admin, 'ON DUPLICATE KEY UPDATE'),

    'Translation deletion is supported' =>
        str_contains($admin, 'DELETE FROM {$table}'),

    'Albanian language is supported' =>
        str_contains($admin, "'sq' => 'Albanian'"),

    'English language is supported' =>
        str_contains($admin, "'en' => 'English'"),

    'Turkish language is supported' =>
        str_contains($admin, "'tr' => 'Turkish'"),

    'German language is supported' =>
        str_contains($admin, "'de' => 'German'"),

    'Public menu loads product translations' =>
        str_contains($menu, 'LEFT JOIN product_translations pt'),

    'Public menu loads category translations' =>
        str_contains($menu, 'LEFT JOIN category_translations ct'),

    'Public menu falls back to original product name' =>
        stripos($menu, 'NULLIF(pt.name') !== false &&
        stripos($menu, 'p.name) AS name') !== false,

    'Public menu falls back to original category name' =>
        stripos($menu, 'NULLIF(ct.name') !== false &&
        stripos($menu, 'c.name) AS category_name') !== false,

    'Dashboard links to translation management' =>
        str_contains($dashboard, '/admin/translations.php'),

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
    echo "TRANSLATION TEST FAILED.\n";
    exit(1);
}

echo "ALL TRANSLATION TESTS PASSED.\n";
