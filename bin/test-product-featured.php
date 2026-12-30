<?php

declare(strict_types=1);

$root = dirname(__DIR__);

$migration = file_get_contents($root . '/database/migrations/20261230_050000_add_product_featured.php');
$admin = file_get_contents($root . '/public/admin/products.php');
$menu = file_get_contents($root . '/public/menu.php');
$systemCheck = file_get_contents($root . '/bin/check.php');

$checks = [
    'Migration adds featured column' =>
        str_contains($migration, 'ADD COLUMN is_featured'),
    'Featured defaults to disabled' =>
        str_contains($migration, 'is_featured TINYINT UNSIGNED NOT NULL DEFAULT 0'),
    'Featured index exists' =>
        str_contains($migration, 'idx_products_restaurant_featured'),
    'New product form has featured checkbox' =>
        str_contains($admin, 'name="is_featured"'),
    'Edit form restores featured state' =>
        str_contains($admin, "\$product['is_featured']") &&
        str_contains($admin, "'checked'"),
    'POST accepts explicit checked value' =>
        str_contains($admin, "(\$_POST['is_featured'] ?? '') === '1'"),
    'New product INSERT saves featured state' =>
        str_contains($admin, 'is_featured, sort_order') &&
        str_contains($admin, "'is_featured' => \$isFeatured"),
    'Existing product UPDATE saves featured state' =>
        str_contains($admin, 'is_featured = :is_featured'),
    'Admin query loads featured state' =>
        str_contains($admin, 'p.is_featured'),
    'Admin list displays featured status' =>
        str_contains($admin, 'featured-status'),
    'Public menu query loads featured state' =>
        str_contains($menu, 'p.is_featured'),
    'Featured products sort first in categories' =>
        str_contains($menu, 'p.is_featured DESC'),
    'Public menu displays featured badge' =>
        str_contains($menu, 'class="featured-badge"'),
    'Albanian featured translation exists' =>
        str_contains($menu, 'E preferuar'),
    'English featured translation exists' =>
        str_contains($menu, "'en' => 'Featured'"),
    'Turkish featured translation exists' =>
        str_contains($menu, 'Öne Çıkan'),
    'German featured translation exists' =>
        str_contains($menu, 'Empfohlen'),
    'Featured label is escaped' =>
        str_contains($menu, 'menu_e($featuredLabels[$language])'),
    'Allergen and diet features remain present' =>
        str_contains($admin, '$saveProductAllergens') &&
        str_contains($admin, '$saveProductDietLabels') &&
        str_contains($menu, '$productAllergenQuery') &&
        str_contains($menu, '$dietLabelQuery'),
    'Feature test is registered' =>
        str_contains($systemCheck, "'Featured products test' => 'bin/test-product-featured.php'"),
];

$passed = 0;
$failed = 0;

echo "========================================\n";
echo " QMenuFy FEATURED PRODUCTS TEST\n";
echo "========================================\n";

foreach ($checks as $label => $result) {
    if ($result) {
        echo "[PASS] {$label}\n";
        $passed++;
    } else {
        echo "[FAIL] {$label}\n";
        $failed++;
    }
}

echo "----------------------------------------\n";
echo "PASSED: {$passed} | FAILED: {$failed}\n";

exit($failed === 0 ? 0 : 1);
