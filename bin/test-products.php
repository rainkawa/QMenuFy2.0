<?php

declare(strict_types=1);

echo "========================================\n";
echo " QMenuFy 2.3.10 PRODUCT TEST\n";
echo "========================================\n";

$root = dirname(__DIR__);
$pagePath = $root . '/public/admin/products.php';
$schemaPath = $root . '/database/schema.sql';

if (!is_file($pagePath) || !is_file($schemaPath)) {
    fwrite(STDERR, "[FAIL] Required files missing.\n");
    exit(1);
}

$page = file_get_contents($pagePath);
$schema = file_get_contents($schemaPath);

$checks = [
    'Products table exists' =>
        str_contains($schema, 'CREATE TABLE IF NOT EXISTS products'),

    'Product restaurant ownership exists' =>
        str_contains($schema, 'restaurant_id BIGINT UNSIGNED NOT NULL'),

    'Product category relationship exists' =>
        str_contains($schema, 'REFERENCES categories (restaurant_id, id)'),

    'Composite restaurant/category foreign key exists' =>
        str_contains($schema, 'FOREIGN KEY (restaurant_id, category_id)'),

    'Category relationship restricts unsafe deletion' =>
        str_contains($schema, 'ON DELETE RESTRICT'),

    'Product name column exists' =>
        str_contains($schema, 'name VARCHAR(150) NOT NULL'),

    'Product description column exists' =>
        str_contains($schema, 'description TEXT NULL'),

    'Product price column exists' =>
        str_contains($schema, 'price DECIMAL(10,2) NOT NULL'),

    'Product availability column exists' =>
        str_contains($schema, 'is_available TINYINT(1) NOT NULL DEFAULT 1'),

    'Product sorting column exists' =>
        str_contains($schema, 'sort_order INT NOT NULL DEFAULT 0'),

    'Restaurant role enforced' =>
        str_contains($page, "Auth::hasRole('restaurant')"),

    'Authenticated restaurant ID used' =>
        str_contains($page, "$" . "user['restaurant_id']"),

    'CSRF verification exists' =>
        str_contains($page, 'Csrf::verify'),

    'Product creation exists' =>
        str_contains($page, 'INSERT INTO products'),

    'Product update is tenant-scoped' =>
        str_contains($page, 'WHERE id = :id' . "\n" .
            '                   AND restaurant_id = :restaurant_id'),

    'Product deletion is tenant-scoped' =>
        str_contains($page, 'DELETE FROM products' . "\n" .
            '                 WHERE id = :id' . "\n" .
            '                   AND restaurant_id = :restaurant_id'),

    'Product availability toggle exists' =>
        str_contains($page, 'SET is_available = IF(is_available = 1, 0, 1)'),

    'Category ownership validation exists' =>
        str_contains($page, 'Selected category does not belong to your restaurant.'),

    'Price validation exists' =>
        str_contains($page, 'preg_match(')
        && str_contains($page, '$price')
        && str_contains($page, '1,8'),

    'Product sorting exists' =>
        str_contains($page, "'sort_order' => \$index + 1"),

    'Prepared statements used' =>
        str_contains($page, '$pdo->prepare('),

    'HTML output escaped' =>
        str_contains($page, 'htmlspecialchars'),

    'Transaction rollback exists' =>
        str_contains($page, '$pdo->rollBack()'),

    'Category list is restaurant-scoped' =>
        str_contains($page, 'FROM categories' . "\n" .
            '     WHERE restaurant_id = :restaurant_id'),

    'Product list is restaurant-scoped' =>
        str_contains($page, 'WHERE p.restaurant_id = :restaurant_id'),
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
    echo "PRODUCT TEST FAILED.\n";
    exit(1);
}

echo "ALL PRODUCT STATIC TESTS PASSED.\n";
