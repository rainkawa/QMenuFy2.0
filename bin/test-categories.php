<?php

declare(strict_types=1);

echo "========================================\n";
echo " QMenuFy 2.3.12 CATEGORY TEST\n";
echo "========================================\n";

$root = dirname(__DIR__);
$pagePath = $root . '/public/admin/categories.php';
$schemaPath = $root . '/database/schema.sql';

if (!is_file($pagePath) || !is_file($schemaPath)) {
    fwrite(STDERR, "[FAIL] Required files missing.\n");
    exit(1);
}

$page = file_get_contents($pagePath);
$schema = file_get_contents($schemaPath);

$checks = [
    'Categories table exists' =>
        str_contains($schema, 'CREATE TABLE IF NOT EXISTS categories'),

    'Restaurant ownership column exists' =>
        str_contains($schema, 'restaurant_id BIGINT UNSIGNED NOT NULL'),

    'Category description exists' =>
        str_contains($schema, 'description TEXT NULL'),

    'Category sorting exists' =>
        str_contains($schema, 'sort_order INT NOT NULL DEFAULT 0'),

    'Category active status exists' =>
        str_contains($schema, 'is_active TINYINT(1) NOT NULL DEFAULT 1'),

    'Restaurant role enforced' =>
        str_contains($page, "Auth::hasRole('restaurant')"),

    'Authenticated restaurant ID used' =>
        str_contains($page, "$" . "user['restaurant_id']"),

    'CSRF verification exists' =>
        str_contains($page, 'Csrf::verify'),

    'Category creation exists' =>
        str_contains($page, 'INSERT INTO categories'),

    'Category update is tenant-scoped' =>
        str_contains($page, 'WHERE id = :id' . "\n" .
            '                   AND restaurant_id = :restaurant_id'),

    'Category deletion is tenant-scoped' =>
        str_contains($page, 'DELETE FROM categories' . "\n" .
            '                 WHERE id = :id' . "\n" .
            '                   AND restaurant_id = :restaurant_id'),

    'Category status toggle exists' =>
        str_contains($page, 'SET is_active = IF(is_active = 1, 0, 1)'),

    'Category sorting exists' =>
        str_contains($page, "'sort_order' => \$index + 1"),

    'Prepared statements used' =>
        str_contains($page, '$pdo->prepare('),

    'HTML output escaped' =>
        str_contains($page, 'htmlspecialchars'),

    'Transaction rollback exists' =>
        str_contains($page, '$pdo->rollBack()'),

    'Category deletion detaches same-restaurant products' =>
        str_contains($page, 'SET category_id = NULL')
        && str_contains($page, 'restaurant_id = :restaurant_id'),

    'Category deletion uses a transaction' =>
        str_contains($page, '$pdo->beginTransaction()')
        && str_contains($page, '$pdo->commit()')
        && str_contains($page, '$pdo->rollBack()'),

    'Composite category relationship exists in schema' =>
        str_contains($schema, 'FOREIGN KEY (restaurant_id, category_id)'),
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
    echo "CATEGORY TEST FAILED.\n";
    exit(1);
}

echo "ALL CATEGORY STATIC TESTS PASSED.\n";
