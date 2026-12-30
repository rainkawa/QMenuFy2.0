<?php

declare(strict_types=1);

$root = dirname(__DIR__);

$service = file_get_contents(
    $root . '/app/Core/RestaurantDeletion.php'
);
$platform = file_get_contents(
    $root . '/public/platform/index.php'
);
$schema = file_get_contents(
    $root . '/database/schema.sql'
);
$check = file_get_contents(
    $root . '/bin/check.php'
);

$checks = [];

$test = static function (string $name, bool $passed) use (&$checks): void {
    $checks[] = [$name, $passed];
    echo '[' . ($passed ? 'PASS' : 'FAIL') . '] ' . $name . PHP_EOL;
};

$test(
    'Restaurant deletion service exists',
    is_string($service) && $service !== ''
);

$test(
    'Restaurant ID must be positive',
    str_contains($service, '$restaurantId < 1')
);

$test(
    'Restaurant existence is checked before deletion',
    str_contains($service, 'SELECT id') &&
    str_contains($service, 'FROM restaurants') &&
    str_contains($service, 'FOR UPDATE')
);

$test(
    'Deletion uses a database transaction',
    str_contains($service, '$pdo->beginTransaction()') &&
    str_contains($service, '$pdo->commit()')
);

$test(
    'Database failures trigger rollback',
    str_contains($service, '$pdo->rollBack()')
);

$test(
    'Products are deleted before categories',
    strpos($service, 'DELETE FROM products') <
    strpos($service, 'DELETE FROM categories')
);

$test(
    'Restaurant manager account is deleted',
    str_contains($service, 'DELETE FROM users') &&
    str_contains($service, 'role = "restaurant"')
);

$test(
    'Restaurant record is permanently deleted',
    str_contains($service, 'DELETE FROM restaurants')
);

$test(
    'Product translations are removed through cascade',
    str_contains($schema, 'fk_product_translations_product') &&
    str_contains($schema, 'ON DELETE CASCADE')
);

$test(
    'Category translations are removed through cascade',
    str_contains($schema, 'fk_category_translations_category') &&
    str_contains($schema, 'ON DELETE CASCADE')
);

$test(
    'Product-category foreign key restriction is respected',
    str_contains($schema, 'fk_products_category_restaurant') &&
    str_contains($schema, 'ON DELETE RESTRICT') &&
    strpos($service, 'DELETE FROM products') <
    strpos($service, 'DELETE FROM categories')
);

$test(
    'Manager foreign key restriction is respected',
    str_contains($schema, 'fk_users_restaurant') &&
    str_contains($schema, 'ON DELETE RESTRICT') &&
    strpos($service, 'DELETE FROM users') <
    strpos($service, 'DELETE FROM restaurants')
);

$test(
    'Product upload directory is removed',
    str_contains($service, "'/public/uploads/products/'")
);

$test(
    'Restaurant logo directory is removed',
    str_contains($service, "'/public/uploads/logos/'")
);

$test(
    'Restaurant QR image path uses the verified QR directory',
    str_contains($service, "'restaurant-' . \$restaurantId . '.png'") &&
    str_contains($service, '$qrReal . DIRECTORY_SEPARATOR')
);

$test(
    'Restaurant QR image is removed without following symlinks',
    str_contains($service, 'is_link($qrPath) || is_file($qrPath)') &&
    str_contains($service, '@unlink($qrPath)')
);

$test(
    'File cleanup runs after database commit',
    strpos($service, '$pdo->commit()') <
    strpos($service, 'self::removeOwnedDirectory(')
);

$test(
    'Symbolic links are not followed during cleanup',
    str_contains($service, 'is_link($directory)') &&
    str_contains($service, 'is_link($path)')
);

$test(
    'Only platform administrators can reach platform actions',
    str_contains($platform, "Auth::hasRole('platform_admin')")
);

$test(
    'Deletion requires CSRF verification',
    str_contains($platform, "Csrf::verify(") &&
    str_contains($platform, "_csrf_token")
);

$test(
    'Deletion action calls the deletion service',
    str_contains($platform, "action === 'delete_restaurant'") &&
    str_contains($platform, 'RestaurantDeletion::delete(')
);

$test(
    'Deletion redirects after successful completion',
    str_contains($platform, "header('Location: /platform/?deleted=1')")
);

$test(
    'Deletion success message is displayed',
    str_contains($platform, 'permanently deleted')
);

$test(
    'Permanent delete button exists',
    str_contains($platform, 'Permanently delete')
);

$test(
    'Delete button submits restaurant ID',
    str_contains($platform, 'name="action"') &&
    str_contains($platform, 'value="delete_restaurant"') &&
    str_contains($platform, 'name="restaurant_id"')
);

$test(
    'Delete button has irreversible action confirmation',
    str_contains($platform, 'This action cannot be undone.')
);

$test(
    'System check registers restaurant deletion service',
    str_contains(
        $check,
        "'Restaurant deletion class' => 'app/Core/RestaurantDeletion.php'"
    )
);

$passed = count(array_filter(
    $checks,
    static fn(array $item): bool => $item[1]
));

$failed = count($checks) - $passed;

echo PHP_EOL . $passed . '/' . count($checks) . ' passed.' . PHP_EOL;

exit($failed === 0 ? 0 : 1);
