<?php

declare(strict_types=1);

echo "========================================\n";
echo " QMenuFy 2.1.4 MENU EXPERIENCE TEST\n";
echo "========================================\n";

$root = dirname(__DIR__);

$menuPath = $root . '/public/menu.php';
$configPath = $root . '/config/app.php';
$schemaPath = $root . '/database/schema.sql';

foreach ([$menuPath, $configPath, $schemaPath] as $file) {
    if (!is_file($file)) {
        fwrite(STDERR, "[FAIL] Missing file: {$file}\n");
        exit(1);
    }
}

$menu = file_get_contents($menuPath);
$config = file_get_contents($configPath);
$schema = file_get_contents($schemaPath);

$checks = [
    'Public menu page exists' =>
        is_file($menuPath),

    'Restaurant lookup is slug-scoped' =>
        str_contains($menu, 'WHERE slug = :slug'),

    'Suspended restaurants remain hidden' =>
        str_contains($menu, 'status = "active"'),

    'Only supported languages are accepted' =>
        str_contains($menu, "['sq', 'en', 'tr', 'de']"),

    'Product translations remain enabled' =>
        str_contains($menu, 'LEFT JOIN product_translations pt'),

    'Category translations remain enabled' =>
        str_contains($menu, 'LEFT JOIN category_translations ct'),

    'Original product names remain fallback' =>
        str_contains($menu, "COALESCE(NULLIF(pt.name, \\'\\'), p.name)"),

    'Original category names remain fallback' =>
        str_contains($menu, "COALESCE(NULLIF(ct.name, \\'\\'), c.name)"),

    'Products are restaurant-scoped' =>
        str_contains($menu, 'p.restaurant_id = :restaurant_id'),

    'Unavailable products remain hidden' =>
        str_contains($menu, 'p.is_available = 1'),

    'Inactive categories remain hidden' =>
        str_contains($menu, 'c.is_active = 1'),

    'Product search input exists' =>
        str_contains($menu, 'id="menu-search"'),

    'Live product filtering exists' =>
        str_contains($menu, "search.addEventListener('input'"),

    'Product search includes descriptions' =>
        str_contains($menu, "'description'] ?? ''"),

    'Search result counter exists' =>
        str_contains($menu, 'id="product-count"'),

    'No search result message exists' =>
        str_contains($menu, 'id="search-empty"'),

    'Category navigation exists' =>
        str_contains($menu, 'class="category-nav"'),

    'Category navigation uses anchors' =>
        str_contains($menu, 'href="#<?= menu_e($group[\'id\']) ?>"'),

    'Category sections have stable IDs' =>
        str_contains($menu, 'id="<?= menu_e($group[\'id\']) ?>"'),

    'Uncategorized products remain supported' =>
        str_contains($menu, "'uncategorized'"),

    'Empty categories remain visible' =>
        str_contains($menu, "'products' => [],"),

    'Product images remain available' =>
        str_contains($menu, 'class="product-image"'),

    'Product prices remain visible' =>
        str_contains($menu, 'number_format('),

    'Phone contact link exists' =>
        str_contains($menu, 'href="tel:'),

    'Mobile responsive layout exists' =>
        str_contains($menu, '@media(max-width: 480px)'),

    'Sticky category navigation exists' =>
        str_contains($menu, 'position: sticky'),

    'HTML output is escaped' =>
        str_contains($menu, 'htmlspecialchars'),

    'Prepared statements are used' =>
        str_contains($menu, '$pdo->prepare('),

    'No ordering endpoint is introduced' =>
        !str_contains($menu, 'INSERT INTO orders'),

    'No database migration is required' =>
        !str_contains($menu, 'ALTER TABLE'),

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
    echo "MENU EXPERIENCE TEST FAILED.\n";
    exit(1);
}

echo "ALL MENU EXPERIENCE TESTS PASSED.\n";
