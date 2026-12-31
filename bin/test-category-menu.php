<?php

declare(strict_types=1);

echo "========================================\n";
echo " QMenuFy 2.4.4 CATEGORY MENU REGRESSION TEST\n";
echo "========================================\n";

$root = dirname(__DIR__);

$menuPath = $root . '/public/menu.php';
$schemaPath = $root . '/database/schema.sql';
$configPath = $root . '/config/app.php';

foreach ([$menuPath, $schemaPath, $configPath] as $file) {
    if (!is_file($file)) {
        fwrite(STDERR, "[FAIL] Missing file: {$file}\n");
        exit(1);
    }
}

$menu = file_get_contents($menuPath);
$schema = file_get_contents($schemaPath);
$config = file_get_contents($configPath);

$checks = [
    'Categories are queried independently' =>
        str_contains($menu, 'FROM categories c'),

    'Categories are restaurant-scoped' =>
        str_contains($menu, 'c.restaurant_id = :restaurant_id'),

    'Inactive categories are hidden' =>
        str_contains($menu, 'c.is_active = 1'),

    'Categories are sorted' =>
        str_contains($menu, 'c.sort_order ASC'),

    'Category translations are loaded' =>
        str_contains($menu, 'LEFT JOIN category_translations ct'),

    'Category name fallback exists' =>
        str_contains($menu, 'COALESCE(NULLIF(ct.name'),

    'Category description fallback exists' =>
        str_contains($menu, 'COALESCE(NULLIF(ct.description'),

    'Empty categories are initialized' =>
        str_contains($menu, "'products' => [],"),

    'Products are assigned to category groups' =>
        str_contains($menu, '$groups[$key]' . "['products'][]"),

    'Uncategorized products are supported' =>
        str_contains($menu, "'uncategorized'"),

    'Empty category message is rendered' =>
        str_contains($menu, 'category-empty') && str_contains($menu, 'No products in this category yet.'),

    'Category description is rendered' =>
        str_contains($menu, 'category-description'),

    'Product translations remain enabled' =>
        str_contains($menu, 'LEFT JOIN product_translations pt'),

    'Unavailable products remain hidden' =>
        str_contains($menu, 'p.is_available = 1'),

    'Albanian empty category text exists' =>
        str_contains($menu, 'Nuk ka produkte në këtë kategori.'),

    'English empty category text exists' =>
        str_contains($menu, 'No products in this category yet.'),

    'Turkish empty category text exists' =>
        str_contains($menu, 'Bu kategoride henüz ürün yok.'),

    'German empty category text exists' =>
        str_contains($menu, 'Noch keine Produkte in dieser Kategorie.'),

    'HTML output remains escaped' =>
        str_contains($menu, 'htmlspecialchars'),

    'Application version is 2.4.4.10' =>
        str_contains($config, "'version' => '2.4.4.10'"),

    'Category database table remains present' =>
        str_contains($schema, 'CREATE TABLE IF NOT EXISTS categories'),

    'Category translation table remains present' =>
        str_contains($schema, 'CREATE TABLE IF NOT EXISTS category_translations'),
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
    echo "CATEGORY MENU TEST FAILED.\n";
    exit(1);
}

echo "ALL CATEGORY MENU TESTS PASSED.\n";
