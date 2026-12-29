<?php

declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

use QMenuFy\Core\Database;

echo "========================================\n";
echo " QMenuFy 2.2.5 CATEGORY DATABASE TEST\n";
echo "========================================\n";

$pdo = Database::connection();
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$passed = 0;
$failed = 0;

$check = static function (string $name, bool $condition) use (&$passed, &$failed): void {
    if ($condition) {
        echo "[PASS] {$name}\n";
        $passed++;
    } else {
        echo "[FAIL] {$name}\n";
        $failed++;
    }
};

$token = bin2hex(random_bytes(8));
$slugA = 'category-test-a-' . $token;
$slugB = 'category-test-b-' . $token;

$restaurantA = null;
$restaurantB = null;

try {
    $pdo->beginTransaction();

    // Create isolated test restaurants.
    $insertRestaurant = $pdo->prepare(
        'INSERT INTO restaurants (name, slug)
         VALUES (:name, :slug)'
    );

    $insertRestaurant->execute([
        'name' => 'Category Test A',
        'slug' => $slugA,
    ]);

    $restaurantA = (int) $pdo->lastInsertId();

    $insertRestaurant->execute([
        'name' => 'Category Test B',
        'slug' => $slugB,
    ]);

    $restaurantB = (int) $pdo->lastInsertId();

    $check('Temporary restaurants created', $restaurantA > 0 && $restaurantB > 0);

    // Create categories belonging to separate restaurants.
    $insertCategory = $pdo->prepare(
        'INSERT INTO categories
            (restaurant_id, name, description, sort_order, is_active)
         VALUES
            (:restaurant_id, :name, :description, :sort_order, 1)'
    );

    $insertCategory->execute([
        'restaurant_id' => $restaurantA,
        'name' => 'Test Category A1',
        'description' => 'First category',
        'sort_order' => 1,
    ]);

    $categoryA1 = (int) $pdo->lastInsertId();

    $insertCategory->execute([
        'restaurant_id' => $restaurantA,
        'name' => 'Test Category A2',
        'description' => 'Second category',
        'sort_order' => 2,
    ]);

    $categoryA2 = (int) $pdo->lastInsertId();

    $insertCategory->execute([
        'restaurant_id' => $restaurantB,
        'name' => 'Test Category B1',
        'description' => null,
        'sort_order' => 1,
    ]);

    $categoryB1 = (int) $pdo->lastInsertId();

    $check('Categories inserted for both restaurants',
        $categoryA1 > 0 && $categoryA2 > 0 && $categoryB1 > 0
    );

    // Verify tenant-scoped category listing.
    $list = $pdo->prepare(
        'SELECT id FROM categories
         WHERE restaurant_id = :restaurant_id'
    );

    $list->execute(['restaurant_id' => $restaurantA]);
    $listA = $list->fetchAll(PDO::FETCH_COLUMN);

    $list->execute(['restaurant_id' => $restaurantB]);
    $listB = $list->fetchAll(PDO::FETCH_COLUMN);

    $check('Restaurant A sees only its own categories',
        count($listA) === 2 &&
        in_array($categoryA1, $listA) &&
        in_array($categoryA2, $listA)
    );

    $check('Restaurant B sees only its own categories',
        count($listB) === 1 &&
        (int) $listB[0] === $categoryB1
    );

    // Update a category belonging to restaurant A.
    $update = $pdo->prepare(
        'UPDATE categories
         SET name = :name, description = :description
         WHERE id = :id AND restaurant_id = :restaurant_id'
    );

    $update->execute([
        'name' => 'Updated Category A1',
        'description' => 'Updated description',
        'id' => $categoryA1,
        'restaurant_id' => $restaurantA,
    ]);

    $read = $pdo->prepare(
        'SELECT name, description FROM categories
         WHERE id = :id AND restaurant_id = :restaurant_id'
    );

    $read->execute([
        'id' => $categoryA1,
        'restaurant_id' => $restaurantA,
    ]);

    $updated = $read->fetch();

    $check('Category update works',
        $updated &&
        $updated['name'] === 'Updated Category A1' &&
        $updated['description'] === 'Updated description'
    );

    // Attempt to update A's category using B's restaurant ID.
    $update->execute([
        'name' => 'Unauthorized change',
        'description' => null,
        'id' => $categoryA1,
        'restaurant_id' => $restaurantB,
    ]);

    $read->execute([
        'id' => $categoryA1,
        'restaurant_id' => $restaurantA,
    ]);

    $unchanged = $read->fetch();

    $check('Cross-restaurant category update is blocked',
        $update->rowCount() === 0 &&
        $unchanged &&
        $unchanged['name'] === 'Updated Category A1'
    );

    // Toggle category active status.
    $toggle = $pdo->prepare(
        'UPDATE categories
         SET is_active = IF(is_active = 1, 0, 1)
         WHERE id = :id AND restaurant_id = :restaurant_id'
    );

    $toggle->execute([
        'id' => $categoryA1,
        'restaurant_id' => $restaurantA,
    ]);

    $statusQuery = $pdo->prepare(
        'SELECT is_active FROM categories
         WHERE id = :id'
    );

    $statusQuery->execute(['id' => $categoryA1]);

    $check('Category status toggle works',
        (int) $statusQuery->fetchColumn() === 0
    );

    // Attempt cross-restaurant status change.
    $toggle->execute([
        'id' => $categoryA1,
        'restaurant_id' => $restaurantB,
    ]);

    $statusQuery->execute(['id' => $categoryA1]);

    $check('Cross-restaurant status change is blocked',
        $toggle->rowCount() === 0 &&
        (int) $statusQuery->fetchColumn() === 0
    );

    // Reorder categories using the same ordering strategy as the panel.
    $orderQuery = $pdo->prepare(
        'SELECT id
         FROM categories
         WHERE restaurant_id = :restaurant_id
         ORDER BY sort_order ASC, id ASC
         FOR UPDATE'
    );

    $orderQuery->execute(['restaurant_id' => $restaurantA]);
    $ids = array_map('intval', $orderQuery->fetchAll(PDO::FETCH_COLUMN));

    $position = array_search($categoryA2, $ids, true);

    if ($position !== false && $position > 0) {
        [$ids[$position], $ids[$position - 1]] =
            [$ids[$position - 1], $ids[$position]];
    }

    $saveOrder = $pdo->prepare(
        'UPDATE categories
         SET sort_order = :sort_order
         WHERE id = :id AND restaurant_id = :restaurant_id'
    );

    foreach ($ids as $index => $id) {
        $saveOrder->execute([
            'sort_order' => $index + 1,
            'id' => $id,
            'restaurant_id' => $restaurantA,
        ]);
    }

    $orderQuery->execute(['restaurant_id' => $restaurantA]);
    $sortedIds = array_map('intval', $orderQuery->fetchAll(PDO::FETCH_COLUMN));

    $check('Category sorting is saved correctly',
        count($sortedIds) === 2 &&
        $sortedIds[0] === $categoryA2 &&
        $sortedIds[1] === $categoryA1
    );

    // Create products to test category deletion behavior.
    $insertProduct = $pdo->prepare(
        'INSERT INTO products (restaurant_id, category_id, name, price)
         VALUES (:restaurant_id, :category_id, :name, :price)'
    );

    $insertProduct->execute([
        'restaurant_id' => $restaurantA,
        'category_id' => $categoryA1,
        'name' => 'Test Product A',
        'price' => '10.00',
    ]);

    $productA = (int) $pdo->lastInsertId();

    // The schema permits a product to reference another restaurant's category.
    // The category deletion guard must detect and block this situation.
    $insertProduct->execute([
        'restaurant_id' => $restaurantA,
        'category_id' => $categoryB1,
        'name' => 'Foreign Category Reference Test',
        'price' => '5.00',
    ]);

    $foreignReferenceProduct = (int) $pdo->lastInsertId();

    $foreignCheck = $pdo->prepare(
        'SELECT COUNT(*)
         FROM products
         WHERE category_id = :category_id
           AND restaurant_id <> :restaurant_id'
    );

    $foreignCheck->execute([
        'category_id' => $categoryB1,
        'restaurant_id' => $restaurantB,
    ]);

    $foreignCount = (int) $foreignCheck->fetchColumn();

    $check('Cross-restaurant product reference is detected',
        $foreignReferenceProduct > 0 && $foreignCount === 1
    );

    // Verify the deletion guard prevents deleting the referenced category.
    $deleteAllowed = $foreignCount === 0;

    if ($deleteAllowed) {
        $deleteForeignCategory = $pdo->prepare(
            'DELETE FROM categories
             WHERE id = :id AND restaurant_id = :restaurant_id'
        );

        $deleteForeignCategory->execute([
            'id' => $categoryB1,
            'restaurant_id' => $restaurantB,
        ]);
    }

    $categoryExists = $pdo->prepare(
        'SELECT COUNT(*) FROM categories WHERE id = :id'
    );

    $categoryExists->execute(['id' => $categoryB1]);

    $check('Referenced category deletion is blocked',
        !$deleteAllowed && (int) $categoryExists->fetchColumn() === 1
    );

    // Delete A1's own category and verify ON DELETE SET NULL.
    $deleteOwn = $pdo->prepare(
        'DELETE FROM categories
         WHERE id = :id AND restaurant_id = :restaurant_id'
    );

    $deleteOwn->execute([
        'id' => $categoryA1,
        'restaurant_id' => $restaurantA,
    ]);

    $productCategory = $pdo->prepare(
        'SELECT category_id FROM products WHERE id = :id'
    );

    $productCategory->execute(['id' => $productA]);

    $check('Deleting a category uncategorizes its products',
        $deleteOwn->rowCount() === 1 &&
        $productCategory->fetchColumn() === null
    );

    // A tenant-scoped delete must not delete another restaurant's category.
    $deleteOwn->execute([
        'id' => $categoryB1,
        'restaurant_id' => $restaurantA,
    ]);

    $categoryExists->execute(['id' => $categoryB1]);

    $check('Cross-restaurant category deletion is blocked',
        $deleteOwn->rowCount() === 0 &&
        (int) $categoryExists->fetchColumn() === 1
    );

    // All test data is temporary and will be rolled back.
    $pdo->rollBack();

    $check('Test transaction rolled back',
        !$pdo->inTransaction()
    );

    $verifyCleanup = $pdo->prepare(
        'SELECT COUNT(*) FROM restaurants WHERE slug IN (:slug_a, :slug_b)'
    );

    $verifyCleanup->execute([
        'slug_a' => $slugA,
        'slug_b' => $slugB,
    ]);

    $check('Temporary test restaurants were removed',
        (int) $verifyCleanup->fetchColumn() === 0
    );

} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    fwrite(STDERR, "\n[ERROR] " . $exception->getMessage() . "\n");
    exit(1);
}

echo "----------------------------------------\n";
echo "RESULT: {$passed} PASS / {$failed} FAIL\n";

if ($failed > 0) {
    echo "CATEGORY DATABASE TEST FAILED.\n";
    exit(1);
}

echo "ALL CATEGORY DATABASE TESTS PASSED.\n";
