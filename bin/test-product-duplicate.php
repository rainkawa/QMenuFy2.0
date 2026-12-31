<?php

declare(strict_types=1);

echo "========================================\n";
echo " QMenuFy 2.4.4 PRODUCT DUPLICATION TEST\n";
echo "========================================\n";

$root = dirname(__DIR__);

$productsPath = $root . '/public/admin/products.php';
$imagePath = $root . '/app/Core/ProductImage.php';
$configPath = $root . '/config/app.php';
$checkPath = $root . '/bin/check.php';

foreach ([$productsPath, $imagePath, $configPath, $checkPath] as $file) {
    if (!is_file($file)) {
        fwrite(STDERR, "[FAIL] Missing file: {$file}\n");
        exit(1);
    }
}

$products = file_get_contents($productsPath);
$image = file_get_contents($imagePath);
$config = file_get_contents($configPath);
$systemCheck = file_get_contents($checkPath);

$checks = [
    'Application version is 2.4.4.10' =>
        str_contains($config, "'version' => '2.4.4.10'"),

    'Duplicate action is handled' =>
        str_contains($products, "\$action === 'duplicate'"),

    'Duplicate action validates product ID' =>
        str_contains($products, 'FILTER_VALIDATE_INT') &&
        str_contains($products, 'Invalid product ID.'),

    'Duplicate source lookup is restaurant-scoped' =>
        str_contains($products, 'WHERE id = :id') &&
        str_contains($products, 'AND restaurant_id = :restaurant_id'),

    'Duplicate source row is locked during copy' =>
        str_contains($products, 'LIMIT 1') &&
        str_contains($products, 'FOR UPDATE'),

    'Duplicate operation uses a database transaction' =>
        str_contains($products, '$pdo->beginTransaction()') &&
        str_contains($products, '$pdo->commit()') &&
        str_contains($products, '$pdo->rollBack()'),

    'Copy name is bounded to the product name limit' =>
        str_contains($products, 'mb_substr(') &&
        str_contains($products, "' (Copy)'"),

    'Product category is preserved' =>
        str_contains($products, "'category_id' => \$source['category_id']"),

    'Product description is preserved' =>
        str_contains($products, "'description' => \$source['description']"),

    'Product price is preserved' =>
        str_contains($products, "'price' => \$source['price']"),

    'New product is unavailable by default' =>
        str_contains($products, ':price, :image_path, 0, :sort_order'),

    'New product is placed at the end of the restaurant list' =>
        str_contains($products, 'MAX(sort_order), 0) + 1') &&
        str_contains($products, "'sort_order' => \$sortOrder"),

    'Product translations are copied' =>
        str_contains($products, 'INSERT INTO product_translations') &&
        str_contains($products, 'FROM product_translations') &&
        str_contains($products, 'source_product_id'),

    'Product image is duplicated independently' =>
        str_contains($products, 'ProductImage::duplicate('),

    'Copied image is removed if the database operation fails' =>
        str_contains($products, 'ProductImage::delete(') &&
        str_contains($products, '$duplicatedImagePath !== null'),

    'Duplicate success message exists' =>
        str_contains($products, "'duplicated' => 'Product copied successfully."),

    'Duplicate form includes CSRF token' =>
        str_contains($products, 'name="action" value="duplicate"') &&
        str_contains($products, 'name="_csrf_token"'),

    'Duplicate form submits the current product ID' =>
        str_contains($products, 'name="action" value="duplicate"') &&
        str_contains($products, "value=\"<?= (int) \$product['id'] ?>\""),

    'Product image helper has a duplicate method' =>
        str_contains($image, 'public static function duplicate('),

    'Image duplicate validates restaurant-specific path' =>
        str_contains($image, "'/uploads/products/' . \$restaurantId . '/'"),

    'Image duplicate rejects symbolic links' =>
        str_contains($image, 'is_link($source)'),

    'Image duplicate creates a fresh random filename' =>
        str_contains($image, 'bin2hex(random_bytes(16))'),

    'Image duplicate copies the original file bytes' =>
        str_contains($image, 'copy($source, $destination)'),

    'Existing product search remains available' =>
        str_contains($products, 'id="product-search"') &&
        str_contains($products, "input.addEventListener('input', filterProducts)"),

    'System check includes product duplication test' =>
        str_contains($systemCheck, "'Product duplication test' => 'bin/test-product-duplicate.php'"),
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
    echo "PRODUCT DUPLICATION TEST FAILED.\n";
    exit(1);
}

echo "RESULT: " . count($checks) . "/" . count($checks) . " PASSED\n";
