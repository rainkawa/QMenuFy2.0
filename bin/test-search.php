<?php

declare(strict_types=1);

echo "========================================\n";
echo " QMenuFy 2.4.4 PRODUCT AND CATEGORY SEARCH TEST\n";
echo "========================================\n";

$root = dirname(__DIR__);

$productPath = $root . '/public/admin/products.php';
$categoryPath = $root . '/public/admin/categories.php';
$configPath = $root . '/config/app.php';

foreach ([$productPath, $categoryPath, $configPath] as $file) {
    if (!is_file($file)) {
        fwrite(STDERR, "[FAIL] Missing file: {$file}\n");
        exit(1);
    }
}

$product = file_get_contents($productPath);
$category = file_get_contents($categoryPath);
$config = file_get_contents($configPath);

$checks = [
    'Application version is 2.4.4.10' =>
        str_contains($config, "'version' => '2.4.4.10'"),

    'Product search input exists' =>
        str_contains($product, 'id="product-search"'),

    'Product search includes product names' =>
        str_contains($product, "\$product['name']"),

    'Product search includes descriptions' =>
        str_contains($product, "\$product['description']"),

    'Product search includes category names' =>
        str_contains($product, "\$product['category_name']"),

    'Product search uses escaped search data' =>
        str_contains($product, 'data-search='),

    'Product search filters without page reload' =>
        str_contains($product, "input.addEventListener('input', filterProducts)"),

    'Product search result counter exists' =>
        str_contains($product, 'id="product-search-count"'),

    'Product empty search state exists' =>
        str_contains($product, 'id="product-search-empty"'),

    'Product search preserves existing product forms' =>
        str_contains($product, 'name="action" value="save"') &&
        str_contains($product, 'name="action" value="delete"'),

    'Category search input exists' =>
        str_contains($category, 'id="category-search"'),

    'Category search includes category names' =>
        str_contains($category, "\$category['name']"),

    'Category search includes descriptions' =>
        str_contains($category, "\$category['description']"),

    'Category search uses escaped search data' =>
        str_contains($category, 'data-search='),

    'Category search filters without page reload' =>
        str_contains($category, "input.addEventListener('input', filterCategories)"),

    'Category search result counter exists' =>
        str_contains($category, 'id="category-search-count"'),

    'Category empty search state exists' =>
        str_contains($category, 'id="category-search-empty"'),

    'Category search preserves existing category forms' =>
        str_contains($category, 'name="action" value="save"') &&
        str_contains($category, 'name="action" value="delete"'),

    'Product search remains restaurant-scoped' =>
        str_contains($product, 'WHERE p.restaurant_id = :restaurant_id'),

    'Category search remains restaurant-scoped' =>
        str_contains($category, 'WHERE restaurant_id = :restaurant_id'),

    'System check includes search test' =>
        str_contains(
            file_get_contents($root . '/bin/check.php'),
            "'Product and category search test' => 'bin/test-search.php'"
        ),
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
    echo "SEARCH TEST FAILED.\n";
    exit(1);
}

echo "RESULT: " . count($checks) . "/" . count($checks) . " PASSED\n";
