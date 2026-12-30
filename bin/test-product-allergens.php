<?php

declare(strict_types=1);

echo "========================================\n";
echo " QMenuFy PRODUCT ALLERGEN TEST\n";
echo "========================================\n";

$root = dirname(__DIR__);

$adminPath = $root . '/public/admin/products.php';
$menuPath = $root . '/public/menu.php';
$migrationPath = $root .
    '/database/migrations/20261230_030000_add_product_allergens.php';
$checkPath = $root . '/bin/check.php';

foreach ([$adminPath, $menuPath, $migrationPath, $checkPath] as $file) {
    if (!is_file($file)) {
        fwrite(STDERR, "[FAIL] Missing file: {$file}\n");
        exit(1);
    }
}

$admin = file_get_contents($adminPath);
$menu = file_get_contents($menuPath);
$migration = file_get_contents($migrationPath);
$systemCheck = file_get_contents($checkPath);

$codes = [
    'gluten',
    'crustaceans',
    'eggs',
    'fish',
    'peanuts',
    'soybeans',
    'milk',
    'nuts',
    'celery',
    'mustard',
    'sesame',
    'sulphites',
    'lupin',
    'molluscs',
];

$checks = [
    'Product allergen migration exists' =>
        str_contains($migration, 'CREATE TABLE IF NOT EXISTS product_allergens'),

    'Allergen table references products' =>
        str_contains($migration, 'REFERENCES products(id)'),

    'Allergen records are deleted with their product' =>
        str_contains($migration, 'ON DELETE CASCADE'),

    'Allergen selection is validated as an array' =>
        str_contains($admin, '$rawAllergens = $_POST[\'allergens\'] ?? []') &&
        str_contains($admin, '!is_array($rawAllergens)'),

    'Unknown allergen codes are rejected' =>
        str_contains($admin, 'Invalid allergen selection.') &&
        str_contains($admin, 'array_key_exists($allergenCode, $allergenDefinitions)'),

    'Duplicate allergen selections are removed' =>
        str_contains($admin, 'array_unique($selectedAllergens)'),

    'Allergen saving uses a transaction' =>
        str_contains($admin, '$pdo->beginTransaction()') &&
        str_contains($admin, '$pdo->commit()') &&
        str_contains($admin, '$pdo->rollBack()'),

    'Allergens are saved for new products' =>
        str_contains($admin, '$saveProductAllergens(') &&
        str_contains($admin, '$newProductId'),

    'Allergens are updated for existing products' =>
        str_contains($admin, '(int) $id') &&
        str_contains($admin, '$selectedAllergens'),

    'Allergen queries are restaurant-scoped in admin' =>
        str_contains($admin, 'WHERE p.restaurant_id = :restaurant_id'),

    'New product form includes allergen checkboxes' =>
        str_contains($admin, 'id="new-description"') &&
        str_contains($admin, 'name="allergens[]"'),

    'Existing product form restores selected allergens' =>
        str_contains($admin, '$product[\'allergens\']') &&
        str_contains($admin, '? \'checked\' : \'\''),

    'All fourteen standard allergen codes are defined' =>
        count(array_filter(
            $codes,
            static fn (string $code): bool =>
                str_contains($admin, "'" . $code . "' =>")
        )) === 14,

    'Public menu loads product allergens' =>
        str_contains($menu, 'FROM product_allergens pa') &&
        str_contains($menu, '$productAllergenMap'),

    'Public allergen query is restaurant-scoped' =>
        str_contains($menu, 'p.restaurant_id = :restaurant_id') &&
        str_contains($menu, 'p.is_available = 1'),

    'Product cards pass allergen codes to details' =>
        str_contains($menu, 'data-allergens='),

    'Product detail dialog contains allergen section' =>
        str_contains($menu, 'id="product-dialog-allergens-section"'),

    'Allergen labels are rendered with textContent' =>
        str_contains($menu, 'item.textContent = allergenLabels[code]'),

    'Products without allergens hide the allergen section' =>
        str_contains($menu, 'allergenSection.hidden = allergenCodes.length === 0'),

    'Albanian allergen labels exist' =>
        str_contains($menu, "'sq' => [") &&
        str_contains($menu, "'gluten' => 'Drithëra që përmbajnë gluten'"),

    'English allergen labels exist' =>
        str_contains($menu, "'en' => [") &&
        str_contains($menu, "'gluten' => 'Gluten-containing cereals'"),

    'Turkish allergen labels exist' =>
        str_contains($menu, "'tr' => [") &&
        str_contains($menu, "'gluten' => 'Gluten içeren tahıllar'"),

    'German allergen labels exist' =>
        str_contains($menu, "'de' => [") &&
        str_contains($menu, "'gluten' => 'Glutenhaltiges Getreide'"),

    'Allergen test is registered in system check' =>
        str_contains(
            $systemCheck,
            "'Product allergen test' => 'bin/test-product-allergens.php'"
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
    echo "PRODUCT ALLERGEN TEST FAILED.\n";
    exit(1);
}

echo "RESULT: " . count($checks) . "/" . count($checks) . " PASSED\n";
