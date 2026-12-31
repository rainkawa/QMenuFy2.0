<?php

declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

use QMenuFy\Core\Database;

echo "========================================\n";
echo " QMenuFy 2.4.4.2 RELATIONSHIP INTEGRITY TEST\n";
echo "========================================\n";

$pdo = Database::connection();
$failed = false;

function relationship_check(string $name, bool $passed): void
{
    echo ($passed ? '[PASS] ' : '[FAIL] ') . $name . PHP_EOL;

    if (!$passed) {
        throw new RuntimeException($name);
    }
}

try {
    $index = $pdo->prepare(
        "SELECT COUNT(*)
         FROM information_schema.statistics
         WHERE table_schema = DATABASE()
           AND table_name = 'categories'
           AND index_name = 'uq_categories_restaurant_id'"
    );
    $index->execute();

    relationship_check(
        'Composite category unique index exists',
        (int) $index->fetchColumn() > 0
    );

    $foreignKey = $pdo->prepare(
        "SELECT COUNT(*)
         FROM information_schema.key_column_usage
         WHERE constraint_schema = DATABASE()
           AND table_name = 'products'
           AND constraint_name = 'fk_products_category_restaurant'
           AND (
                (column_name = 'restaurant_id'
                 AND referenced_column_name = 'restaurant_id')
                OR
                (column_name = 'category_id'
                 AND referenced_column_name = 'id')
           )"
    );
    $foreignKey->execute();

    relationship_check(
        'Composite product/category foreign key exists',
        (int) $foreignKey->fetchColumn() === 2
    );

    $pdo->beginTransaction();

    $suffix = bin2hex(random_bytes(6));

    $restaurantInsert = $pdo->prepare(
        'INSERT INTO restaurants (name, slug)
         VALUES (:name, :slug)'
    );

    $restaurantInsert->execute([
        'name' => 'Relationship Test A',
        'slug' => 'relationship-test-a-' . $suffix,
    ]);
    $restaurantA = (int) $pdo->lastInsertId();

    $restaurantInsert->execute([
        'name' => 'Relationship Test B',
        'slug' => 'relationship-test-b-' . $suffix,
    ]);
    $restaurantB = (int) $pdo->lastInsertId();

    // Verify the database-level user role constraint.
    $roleConstraint = $pdo->prepare(
        "SELECT COUNT(*)
         FROM information_schema.table_constraints
         WHERE constraint_schema = DATABASE()
           AND table_name = 'users'
           AND constraint_name = 'chk_users_role_restaurant'
           AND constraint_type = 'CHECK'"
    );
    $roleConstraint->execute();

    relationship_check(
        'User role and restaurant CHECK constraint exists',
        (int) $roleConstraint->fetchColumn() === 1
    );

    $userInsert = $pdo->prepare(
        'INSERT INTO users
            (restaurant_id, name, email, password_hash, role)
         VALUES
            (:restaurant_id, :name, :email, :password_hash, :role)'
    );

    $validPlatformAdmin = $userInsert->execute([
        'restaurant_id' => null,
        'name' => 'Valid Platform Admin',
        'email' => 'valid-admin-' . $suffix . '@example.test',
        'password_hash' => 'relationship-test-hash',
        'role' => 'platform_admin',
    ]);

    relationship_check(
        'Platform administrator with NULL restaurant is allowed',
        $validPlatformAdmin && $userInsert->rowCount() === 1
    );

    $validRestaurantManager = $userInsert->execute([
        'restaurant_id' => $restaurantA,
        'name' => 'Valid Restaurant Manager',
        'email' => 'valid-manager-' . $suffix . '@example.test',
        'password_hash' => 'relationship-test-hash',
        'role' => 'restaurant',
    ]);

    relationship_check(
        'Restaurant manager with restaurant assignment is allowed',
        $validRestaurantManager && $userInsert->rowCount() === 1
    );

    $invalidManagerBlocked = false;

    try {
        $userInsert->execute([
            'restaurant_id' => null,
            'name' => 'Invalid Restaurant Manager',
            'email' => 'invalid-manager-' . $suffix . '@example.test',
            'password_hash' => 'relationship-test-hash',
            'role' => 'restaurant',
        ]);
    } catch (PDOException $exception) {
        $invalidManagerBlocked = in_array(
            (int) ($exception->errorInfo[1] ?? 0),
            [4025, 3819],
            true
        );
    }

    relationship_check(
        'Restaurant manager without restaurant is blocked',
        $invalidManagerBlocked
    );

    $invalidAdminBlocked = false;

    try {
        $userInsert->execute([
            'restaurant_id' => $restaurantA,
            'name' => 'Invalid Platform Admin',
            'email' => 'invalid-admin-' . $suffix . '@example.test',
            'password_hash' => 'relationship-test-hash',
            'role' => 'platform_admin',
        ]);
    } catch (PDOException $exception) {
        $invalidAdminBlocked = in_array(
            (int) ($exception->errorInfo[1] ?? 0),
            [4025, 3819],
            true
        );
    }

    relationship_check(
        'Platform administrator assigned to restaurant is blocked',
        $invalidAdminBlocked
    );

    $categoryInsert = $pdo->prepare(
        'INSERT INTO categories (restaurant_id, name)
         VALUES (:restaurant_id, :name)'
    );

    $categoryInsert->execute([
        'restaurant_id' => $restaurantB,
        'name' => 'Foreign Category',
    ]);
    $foreignCategory = (int) $pdo->lastInsertId();

    $productInsert = $pdo->prepare(
        'INSERT INTO products
            (restaurant_id, category_id, name, price)
         VALUES
            (:restaurant_id, :category_id, :name, 1.00)'
    );

    $crossRestaurantBlocked = false;

    try {
        $productInsert->execute([
            'restaurant_id' => $restaurantA,
            'category_id' => $foreignCategory,
            'name' => 'Invalid Cross Restaurant Product',
        ]);
    } catch (PDOException $exception) {
        $driverCode = (int) ($exception->errorInfo[1] ?? 0);
        $crossRestaurantBlocked = $driverCode === 1452;
    }

    relationship_check(
        'Cross-restaurant product/category assignment is blocked',
        $crossRestaurantBlocked
    );

    $categoryInsert->execute([
        'restaurant_id' => $restaurantA,
        'name' => 'Own Category',
    ]);
    $ownCategory = (int) $pdo->lastInsertId();

    $productInsert->execute([
        'restaurant_id' => $restaurantA,
        'category_id' => $ownCategory,
        'name' => 'Valid Same Restaurant Product',
    ]);
    $ownProduct = (int) $pdo->lastInsertId();

    $deleteBlocked = false;

    try {
        $deleteCategory = $pdo->prepare(
            'DELETE FROM categories WHERE id = :id'
        );
        $deleteCategory->execute(['id' => $ownCategory]);
    } catch (PDOException $exception) {
        $deleteBlocked = (int) ($exception->errorInfo[1] ?? 0) === 1451;
    }

    relationship_check(
        'Linked category cannot be deleted directly',
        $deleteBlocked
    );

    $detach = $pdo->prepare(
        'UPDATE products SET category_id = NULL WHERE id = :id'
    );
    $detach->execute(['id' => $ownProduct]);

    $deleteCategory = $pdo->prepare(
        'DELETE FROM categories WHERE id = :id'
    );
    $deleteCategory->execute(['id' => $ownCategory]);

    relationship_check(
        'Unlinked category can be deleted safely',
        $deleteCategory->rowCount() === 1
    );

    $pdo->rollBack();

    echo "----------------------------------------\n";
    echo "ALL RELATIONSHIP INTEGRITY TESTS PASSED.\n";
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    fwrite(STDERR, "[FAIL] " . $exception->getMessage() . PHP_EOL);
    exit(1);
}
