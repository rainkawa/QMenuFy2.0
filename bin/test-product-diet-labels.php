<?php

declare(strict_types=1);

echo "========================================\n";
echo " QMenuFy PRODUCT DIET LABEL TEST\n";
echo "========================================\n";

$root = dirname(__DIR__);

$adminPath = $root . '/public/admin/products.php';
$menuPath = $root . '/public/menu.php';
$migrationPath = $root .
    '/database/migrations/20261230_040000_add_product_diet_labels.php';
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
    'vegetarian',
    'vegan',
    'gluten_free',
    'lactose_free',
    'keto',
    'low_carb',
];

$checks = [
    'Diet label migration exists' =>
        str_contains($migration, 'CREATE TABLE IF NOT EXISTS product_diet_labels'),

    'Diet labels reference products' =>
        str_contains($migration, 'REFERENCES products(id)'),

    'Diet labels cascade when a product is deleted' =>
        str_contains($migration, 'ON DELETE CASCADE'),

    'Diet label POST input must be an array' =>
        str_contains($admin, '$rawDietLabels = $_POST[\'diet_labels\'] ?? []') &&
        str_contains($admin, '!is_array($rawDietLabels)'),

    'Unknown diet label codes are rejected' =>
        str_contains($admin, 'Invalid diet label selection.') &&
        str_contains($admin, 'array_key_exists($labelCode, $dietLabelDefinitions)'),

    'Duplicate diet labels are removed' =>
        str_contains($admin, 'array_unique($selectedDietLabels)'),

    'Diet label saving uses a transaction' =>
        str_contains($admin, '$pdo->beginTransaction()') &&
        str_contains($admin, '$pdo->commit()') &&
        str_contains($admin, '$pdo->rollBack()'),

    'New products save diet labels' =>
        str_contains($admin, '$newProductId') &&
        str_contains($admin, '$saveProductDietLabels('),

    'Existing products update diet labels' =>
        str_contains($admin, '$saveProductDietLabels(') &&
        str_contains($admin, '(int) $id'),

    'Admin diet label query is restaurant-scoped' =>
        str_contains($admin, 'WHERE p.restaurant_id = :restaurant_id'),

    'New product form contains diet label controls' =>
        str_contains($admin, 'name="diet_labels[]"'),

    'Existing product form restores selected diet labels' =>
        str_contains($admin, "$" . "product['diet_labels']") &&
        str_contains($admin, "'checked'"),

    'All six diet label codes are defined' =>
        count(array_filter(
            $codes,
            static fn (string $code): bool =>
                str_contains($admin, "'" . $code . "' =>")
        )) === 6,

    'Public menu loads diet labels' =>
        str_contains($menu, 'FROM product_diet_labels pdl') &&
        str_contains($menu, '$productDietLabelMap'),

    'Public diet label query is restaurant-scoped' =>
        str_contains($menu, 'p.restaurant_id = :restaurant_id') &&
        str_contains($menu, 'p.is_available = 1'),

    'Product cards expose diet label codes' =>
        str_contains($menu, 'data-diet-labels='),

    'Product detail dialog has a diet label section' =>
        str_contains($menu, 'id="product-dialog-diet-section"'),

    'Diet label rendering uses textContent' =>
        str_contains($menu, 'item.textContent = dietLabels[code]'),

    'Products without diet labels hide the section' =>
        str_contains($menu, 'dietSection.hidden = dietCodes.length === 0'),

    'Albanian diet label translations exist' =>
        str_contains($menu, "'sq' => [") &&
        str_contains($menu, "'vegetarian' => 'Vegjetariane'"),

    'English diet label translations exist' =>
        str_contains($menu, "'en' => [") &&
        str_contains($menu, "'vegetarian' => 'Vegetarian'"),

    'Turkish diet label translations exist' =>
        str_contains($menu, "'tr' => [") &&
        str_contains($menu, "'vegetarian' => 'Vejetaryen'"),

    'German diet label translations exist' =>
        str_contains($menu, "'de' => [") &&
        str_contains($menu, "'vegetarian' => 'Vegetarisch'"),

    'Existing allergen functionality remains present' =>
        str_contains($admin, '$saveProductAllergens') &&
        str_contains($menu, 'product-dialog-allergens-section'),

    'Diet label test is registered in system check' =>
        str_contains(
            $systemCheck,
            "'Product diet label test' => 'bin/test-product-diet-labels.php'"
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
    echo "PRODUCT DIET LABEL TEST FAILED.\n";
    exit(1);
}

echo "RESULT: " . count($checks) . "/" . count($checks) . " PASSED\n";
