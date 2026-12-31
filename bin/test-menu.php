<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$menuPath = $root . '/public/menu.php';
$configPath = $root . '/config/app.php';

if (!is_file($menuPath) || !is_file($configPath)) {
    fwrite(STDERR, "[FAIL] Required files are missing.\n");
    exit(1);
}

$menu = file_get_contents($menuPath);
$config = require $configPath;

$checks = [
    'Public menu page exists' =>
        is_string($menu),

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

    'Products remain restaurant-scoped' =>
        str_contains($menu, 'p.restaurant_id = :restaurant_id'),

    'Unavailable products remain hidden' =>
        str_contains($menu, 'p.is_available = 1'),

    'Inactive categories remain hidden' =>
        str_contains($menu, 'c.is_active = 1'),

    'Product search input exists' =>
        str_contains($menu, 'id="menu-search"'),

    'Live product filtering exists' =>
        str_contains($menu, "search.addEventListener('input', filterProducts)"),

    'Search includes product descriptions' =>
        str_contains($menu, "description'] ?? ''"),

    'Search result counter exists' =>
        str_contains($menu, 'id="product-count"'),

    'Empty search message exists' =>
        str_contains($menu, 'id="search-empty"'),

    'New category navigation exists' =>
        str_contains($menu, 'class="category-overview"'),

    'Category navigation uses data attributes' =>
        str_contains($menu, 'data-category-link'),

    'Category sections use data attributes' =>
        str_contains($menu, 'data-category'),

    'Category sections have stable IDs' =>
        str_contains($menu, 'id="<?= menu_e($group[\'id\']) ?>"'),

    'Uncategorized products remain supported' =>
        str_contains($menu, "'uncategorized'"),

    'Empty categories remain visible' =>
        str_contains($menu, "'products' => [],"),

    'Product media uses current design class' =>
        str_contains($menu, 'class="product-media"'),

    'Product images respect restaurant setting' =>
        str_contains($menu, "show_product_images"),

    'Product prices remain visible' =>
        str_contains($menu, 'number_format('),

    'Product detail dialog exists' =>
        str_contains($menu, 'id="product-dialog"'),

    'Product allergen details remain available' =>
        str_contains($menu, 'product-dialog-allergens'),

    'Product diet labels remain available' =>
        str_contains($menu, 'product-dialog-diet-labels'),

    'Phone contact link exists' =>
        str_contains($menu, 'href="tel:'),

    'Responsive mobile layout exists' =>
        str_contains($menu, '@media'),

    'HTML output is escaped' =>
        str_contains($menu, 'htmlspecialchars'),

    'Prepared statements are used' =>
        str_contains($menu, '$pdo->prepare('),

    'No ordering endpoint is introduced' =>
        !str_contains($menu, 'INSERT INTO orders'),

    'No database migration is required' =>
        !str_contains($menu, 'ALTER TABLE'),

    'Albanian menu labels are translated' =>
        str_contains($menu, "'categories' => 'Kategoritë'") &&
        str_contains($menu, "'restaurant_menu' => 'MENU E RESTORANTIT'"),

    'English menu labels are translated' =>
        str_contains($menu, "'categories' => 'Categories'") &&
        str_contains($menu, "'restaurant_menu' => 'RESTAURANT MENU'"),

    'Turkish menu labels are translated' =>
        str_contains($menu, "'categories' => 'Kategoriler'") &&
        str_contains($menu, "'restaurant_menu' => 'RESTORAN MENÜSÜ'"),

    'German menu labels are translated' =>
        str_contains($menu, "'categories' => 'Kategorien'") &&
        str_contains($menu, "'restaurant_menu' => 'RESTAURANTMENÜ'"),

    'Category aria label is translated' =>
        str_contains($menu, "category_aria"),

    'Application version remains 2.4.4.10' =>
        ($config['version'] ?? null) === '2.4.4.10',
];

$failed = 0;

echo "========================================\n";
echo " QMenuFy PUBLIC MENU TEST\n";
echo "========================================\n";

foreach ($checks as $name => $passed) {
    echo ($passed ? '[PASS] ' : '[FAIL] ') . $name . PHP_EOL;
    if (!$passed) {
        $failed++;
    }
}

echo "----------------------------------------\n";
echo 'PASS: ' . (count($checks) - $failed)
    . ' | FAIL: ' . $failed . PHP_EOL;

if ($failed > 0) {
    exit(1);
}

echo "ALL PUBLIC MENU TESTS PASSED.\n";
