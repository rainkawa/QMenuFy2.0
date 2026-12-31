<?php

declare(strict_types=1);

require dirname(__DIR__, 2) . '/app/bootstrap.php';

use QMenuFy\Core\Auth;
use QMenuFy\Core\Csrf;
use QMenuFy\Core\Database;
use QMenuFy\Core\ProductImage;

if (!Auth::check()) {
    header('Location: /login.php');
    exit;
}

if (!Auth::hasRole('restaurant')) {
    http_response_code(403);
    exit('Access denied.');
}

$user = Auth::user();

if (!$user || empty($user['restaurant_id'])) {
    http_response_code(403);
    exit('Invalid restaurant account.');
}

$restaurantId = (int) $user['restaurant_id'];
$pdo = Database::connection();

function product_e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

$error = null;

$dietLabelDefinitions = [
    'vegetarian' => 'Vegetarian',
    'vegan' => 'Vegan',
    'gluten_free' => 'Gluten-free',
    'lactose_free' => 'Lactose-free',
    'keto' => 'Keto',
    'low_carb' => 'Low-carb',
];

$saveProductDietLabels = static function (
    PDO $pdo,
    int $productId,
    array $labels
): void {
    $pdo->beginTransaction();

    try {
        $delete = $pdo->prepare(
            'DELETE FROM product_diet_labels WHERE product_id = :product_id'
        );
        $delete->execute(['product_id' => $productId]);

        if ($labels !== []) {
            $insert = $pdo->prepare(
                'INSERT INTO product_diet_labels
                    (product_id, label_code)
                 VALUES
                    (:product_id, :label_code)'
            );

            foreach ($labels as $code) {
                $insert->execute([
                    'product_id' => $productId,
                    'label_code' => $code,
                ]);
            }
        }

        $pdo->commit();
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        throw $exception;
    }
};

$allergenDefinitions = [
    'gluten' => 'Gluten-containing cereals',
    'crustaceans' => 'Crustaceans',
    'eggs' => 'Eggs',
    'fish' => 'Fish',
    'peanuts' => 'Peanuts',
    'soybeans' => 'Soybeans',
    'milk' => 'Milk',
    'nuts' => 'Nuts',
    'celery' => 'Celery',
    'mustard' => 'Mustard',
    'sesame' => 'Sesame seeds',
    'sulphites' => 'Sulphur dioxide and sulphites',
    'lupin' => 'Lupin',
    'molluscs' => 'Molluscs',
];

$saveProductAllergens = static function (
    PDO $pdo,
    int $productId,
    array $allergens
): void {
    $pdo->beginTransaction();

    try {
        $delete = $pdo->prepare(
            'DELETE FROM product_allergens WHERE product_id = :product_id'
        );
        $delete->execute(['product_id' => $productId]);

        if ($allergens !== []) {
            $insert = $pdo->prepare(
                'INSERT INTO product_allergens
                    (product_id, allergen_code)
                 VALUES
                    (:product_id, :allergen_code)'
            );

            foreach ($allergens as $code) {
                $insert->execute([
                    'product_id' => $productId,
                    'allergen_code' => $code,
                ]);
            }
        }

        $pdo->commit();
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        throw $exception;
    }
};

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Csrf::verify($_POST['_csrf_token'] ?? null)) {
        http_response_code(403);
        exit('Invalid CSRF token.');
    }

    $action = (string) ($_POST['action'] ?? '');

    try {
        if ($action === 'upload_image') {
            $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);

            if (!$id || $id < 1) {
                throw new RuntimeException('Invalid product ID.');
            }

            $find = $pdo->prepare(
                'SELECT image_path
                 FROM products
                 WHERE id = :id
                   AND restaurant_id = :restaurant_id
                 LIMIT 1'
            );
            $find->execute([
                'id' => $id,
                'restaurant_id' => $restaurantId,
            ]);
            $existing = $find->fetch();

            if (!$existing) {
                throw new RuntimeException('Product not found.');
            }

            $newPath = ProductImage::store(
                $_FILES['product_image'] ?? [],
                $restaurantId
            );

            try {
                $updateImage = $pdo->prepare(
                    'UPDATE products
                     SET image_path = :image_path
                     WHERE id = :id
                       AND restaurant_id = :restaurant_id'
                );
                $updateImage->execute([
                    'image_path' => $newPath,
                    'id' => $id,
                    'restaurant_id' => $restaurantId,
                ]);
            } catch (Throwable $exception) {
                ProductImage::delete($newPath, $restaurantId);
                throw $exception;
            }

            ProductImage::delete(
                $existing['image_path'] ?? null,
                $restaurantId
            );

            header('Location: /admin/products.php?image=1');
            exit;
        }

        if ($action === 'remove_image') {
            $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);

            if (!$id || $id < 1) {
                throw new RuntimeException('Invalid product ID.');
            }

            $find = $pdo->prepare(
                'SELECT image_path
                 FROM products
                 WHERE id = :id
                   AND restaurant_id = :restaurant_id
                 LIMIT 1'
            );
            $find->execute([
                'id' => $id,
                'restaurant_id' => $restaurantId,
            ]);
            $existing = $find->fetch();

            if (!$existing) {
                throw new RuntimeException('Product not found.');
            }

            $remove = $pdo->prepare(
                'UPDATE products
                 SET image_path = NULL
                 WHERE id = :id
                   AND restaurant_id = :restaurant_id'
            );
            $remove->execute([
                'id' => $id,
                'restaurant_id' => $restaurantId,
            ]);

            ProductImage::delete(
                $existing['image_path'] ?? null,
                $restaurantId
            );

            header('Location: /admin/products.php?image_removed=1');
            exit;
        }

        if ($action === 'save') {
            $id = filter_var($_POST['id'] ?? '0', FILTER_VALIDATE_INT);
            $categoryId = filter_var(
                $_POST['category_id'] ?? '0',
                FILTER_VALIDATE_INT
            );

            $name = trim((string) ($_POST['name'] ?? ''));
            $description = trim((string) ($_POST['description'] ?? ''));
            $ingredients = trim((string) ($_POST['ingredients'] ?? ''));
            $price = trim((string) ($_POST['price'] ?? ''));
            $isFeatured = ($_POST['is_featured'] ?? '') === '1' ? 1 : 0;

            $rawAllergens = $_POST['allergens'] ?? [];

            if (!is_array($rawAllergens)) {
                throw new RuntimeException('Invalid allergen selection.');
            }

            $selectedAllergens = [];

            foreach ($rawAllergens as $allergenCode) {
                if (
                    !is_string($allergenCode) ||
                    !array_key_exists($allergenCode, $allergenDefinitions)
                ) {
                    throw new RuntimeException('Invalid allergen selection.');
                }

                $selectedAllergens[] = $allergenCode;
            }

            $selectedAllergens = array_values(
                array_unique($selectedAllergens)
            );

            $rawDietLabels = $_POST['diet_labels'] ?? [];

            if (!is_array($rawDietLabels)) {
                throw new RuntimeException('Invalid diet label selection.');
            }

            $selectedDietLabels = [];

            foreach ($rawDietLabels as $labelCode) {
                if (
                    !is_string($labelCode) ||
                    !array_key_exists($labelCode, $dietLabelDefinitions)
                ) {
                    throw new RuntimeException('Invalid diet label selection.');
                }

                $selectedDietLabels[] = $labelCode;
            }

            $selectedDietLabels = array_values(
                array_unique($selectedDietLabels)
            );

            if ($id === false || $id < 0) {
                throw new RuntimeException('Invalid product ID.');
            }

            if ($categoryId === false || $categoryId < 0) {
                throw new RuntimeException('Invalid category selection.');
            }

            if ($name === '' || mb_strlen($name) > 150) {
                throw new RuntimeException(
                    'Product name is required. Maximum 150 characters.'
                );
            }

            if (mb_strlen($description) > 5000) {
                throw new RuntimeException('Description is too long.');
            }

            if (mb_strlen($ingredients) > 3000) {
                throw new RuntimeException('Ingredients are too long. Maximum 3000 characters.');
            }

            if (!preg_match('/^\d{1,8}(?:\.\d{1,2})?$/', $price)) {
                throw new RuntimeException(
                    'Price must be a non-negative number with up to 2 decimals.'
                );
            }

            if ($categoryId > 0) {
                $categoryCheck = $pdo->prepare(
                    'SELECT id
                     FROM categories
                     WHERE id = :category_id
                       AND restaurant_id = :restaurant_id
                     LIMIT 1'
                );

                $categoryCheck->execute([
                    'category_id' => $categoryId,
                    'restaurant_id' => $restaurantId,
                ]);

                if (!$categoryCheck->fetchColumn()) {
                    throw new RuntimeException(
                        'Selected category does not belong to your restaurant.'
                    );
                }
            }

            $categoryValue = $categoryId > 0 ? $categoryId : null;

            if ($id === 0) {
                $nextOrder = $pdo->prepare(
                    'SELECT COALESCE(MAX(sort_order), 0) + 1
                     FROM products
                     WHERE restaurant_id = :restaurant_id'
                );

                $nextOrder->execute([
                    'restaurant_id' => $restaurantId,
                ]);

                $sortOrder = (int) $nextOrder->fetchColumn();

                $insert = $pdo->prepare(
                    'INSERT INTO products
                        (restaurant_id, category_id, name, description,
                         ingredients, price, is_available, is_featured, sort_order)
                     VALUES
                        (:restaurant_id, :category_id, :name, :description,
                         :ingredients, :price, 1, :is_featured, :sort_order)'
                );

                $insert->execute([
                    'restaurant_id' => $restaurantId,
                    'category_id' => $categoryValue,
                    'name' => $name,
                    'description' => $description !== '' ? $description : null,
                    'ingredients' => $ingredients !== '' ? $ingredients : null,
                    'price' => $price,
                    'is_featured' => $isFeatured,
                    'sort_order' => $sortOrder,
                ]);

                $newProductId = (int) $pdo->lastInsertId();

                if ($newProductId < 1) {
                    throw new RuntimeException('Unable to create product.');
                }

                $saveProductAllergens(
                    $pdo,
                    $newProductId,
                    $selectedAllergens
                );

                $saveProductDietLabels(
                    $pdo,
                    $newProductId,
                    $selectedDietLabels
                );

                header('Location: /admin/products.php?saved=1');
                exit;
            }

            $update = $pdo->prepare(
                'UPDATE products
                 SET category_id = :category_id,
                     name = :name,
                     description = :description,
                     ingredients = :ingredients,
                     price = :price,
                     is_featured = :is_featured
                 WHERE id = :id
                   AND restaurant_id = :restaurant_id'
            );

            $update->execute([
                'category_id' => $categoryValue,
                'name' => $name,
                'description' => $description !== '' ? $description : null,
                'ingredients' => $ingredients !== '' ? $ingredients : null,
                'price' => $price,
                'is_featured' => $isFeatured,
                'id' => $id,
                'restaurant_id' => $restaurantId,
            ]);

            $exists = $pdo->prepare(
                'SELECT id
                 FROM products
                 WHERE id = :id
                   AND restaurant_id = :restaurant_id'
            );

            $exists->execute([
                'id' => $id,
                'restaurant_id' => $restaurantId,
            ]);

            if (!$exists->fetchColumn()) {
                throw new RuntimeException('Product not found.');
            }

            $saveProductAllergens(
                $pdo,
                (int) $id,
                $selectedAllergens
            );

            $saveProductDietLabels(
                $pdo,
                (int) $id,
                $selectedDietLabels
            );

            header('Location: /admin/products.php?saved=1');
            exit;
        }

        if ($action === 'duplicate') {
            $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);

            if (!$id || $id < 1) {
                throw new RuntimeException('Invalid product ID.');
            }

            $duplicatedImagePath = null;

            try {
                $pdo->beginTransaction();

                $find = $pdo->prepare(
                    'SELECT
                        id, category_id, name, description,
                        ingredients, price, image_path
                     FROM products
                     WHERE id = :id
                       AND restaurant_id = :restaurant_id
                     LIMIT 1
                     FOR UPDATE'
                );

                $find->execute([
                    'id' => $id,
                    'restaurant_id' => $restaurantId,
                ]);

                $source = $find->fetch();

                if (!$source) {
                    throw new RuntimeException('Product not found.');
                }

                $nextOrder = $pdo->prepare(
                    'SELECT COALESCE(MAX(sort_order), 0) + 1
                     FROM products
                     WHERE restaurant_id = :restaurant_id'
                );

                $nextOrder->execute([
                    'restaurant_id' => $restaurantId,
                ]);

                $sortOrder = (int) $nextOrder->fetchColumn();

                $copyName = mb_substr(
                    (string) $source['name'],
                    0,
                    143,
                    'UTF-8'
                ) . ' (Copy)';

                $duplicatedImagePath =
                    \QMenuFy\Core\ProductImage::duplicate(
                        $source['image_path'] ?? null,
                        $restaurantId
                    );

                $insert = $pdo->prepare(
                    'INSERT INTO products
                        (restaurant_id, category_id, name, description,
                         ingredients, price, image_path, is_available, sort_order)
                     VALUES
                        (:restaurant_id, :category_id, :name, :description,
                         :ingredients, :price, :image_path, 0, :sort_order)'
                );

                $insert->execute([
                    'restaurant_id' => $restaurantId,
                    'category_id' => $source['category_id'],
                    'name' => $copyName,
                    'description' => $source['description'],
                    'ingredients' => $source['ingredients'],
                    'price' => $source['price'],
                    'image_path' => $duplicatedImagePath,
                    'sort_order' => $sortOrder,
                ]);

                $newProductId = (int) $pdo->lastInsertId();

                if ($newProductId < 1) {
                    throw new RuntimeException('Unable to create product copy.');
                }

                $copyTranslations = $pdo->prepare(
                    'INSERT INTO product_translations
                        (product_id, language_code, name, description)
                     SELECT
                        :new_product_id, language_code, name, description
                     FROM product_translations
                     WHERE product_id = :source_product_id'
                );

                $copyTranslations->execute([
                    'new_product_id' => $newProductId,
                    'source_product_id' => $id,
                ]);

                $pdo->commit();
            } catch (Throwable $exception) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                if ($duplicatedImagePath !== null) {
                    \QMenuFy\Core\ProductImage::delete(
                        $duplicatedImagePath,
                        $restaurantId
                    );
                }

                throw $exception;
            }

            header('Location: /admin/products.php?duplicated=1');
            exit;
        }

        if ($action === 'toggle') {
            $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);

            if (!$id || $id < 1) {
                throw new RuntimeException('Invalid product ID.');
            }

            $update = $pdo->prepare(
                'UPDATE products
                 SET is_available = IF(is_available = 1, 0, 1)
                 WHERE id = :id
                   AND restaurant_id = :restaurant_id'
            );

            $update->execute([
                'id' => $id,
                'restaurant_id' => $restaurantId,
            ]);

            if ($update->rowCount() !== 1) {
                throw new RuntimeException('Product not found.');
            }

            header('Location: /admin/products.php?updated=1');
            exit;
        }

        if ($action === 'delete') {
            $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);

            if (!$id || $id < 1) {
                throw new RuntimeException('Invalid product ID.');
            }

            $find = $pdo->prepare(
                'SELECT image_path
                 FROM products
                 WHERE id = :id
                   AND restaurant_id = :restaurant_id
                 LIMIT 1'
            );

            $find->execute([
                'id' => $id,
                'restaurant_id' => $restaurantId,
            ]);

            $product = $find->fetch();

            if (!$product) {
                throw new RuntimeException('Product not found.');
            }

            $delete = $pdo->prepare(
                'DELETE FROM products
                 WHERE id = :id
                   AND restaurant_id = :restaurant_id'
            );

            $delete->execute([
                'id' => $id,
                'restaurant_id' => $restaurantId,
            ]);

            if ($delete->rowCount() !== 1) {
                throw new RuntimeException('Product not found.');
            }

            ProductImage::delete(
                $product['image_path'] ?? null,
                $restaurantId
            );

            header('Location: /admin/products.php?deleted=1');
            exit;
        }

        if ($action === 'move') {
            $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
            $direction = (string) ($_POST['direction'] ?? '');

            if (
                !$id ||
                $id < 1 ||
                !in_array($direction, ['up', 'down'], true)
            ) {
                throw new RuntimeException('Invalid sorting request.');
            }

            $pdo->beginTransaction();

            $statement = $pdo->prepare(
                'SELECT id
                 FROM products
                 WHERE restaurant_id = :restaurant_id
                 ORDER BY sort_order ASC, id ASC
                 FOR UPDATE'
            );

            $statement->execute([
                'restaurant_id' => $restaurantId,
            ]);

            $ids = array_map(
                'intval',
                $statement->fetchAll(PDO::FETCH_COLUMN)
            );

            $position = array_search((int) $id, $ids, true);

            if ($position === false) {
                throw new RuntimeException('Product not found.');
            }

            $target = $direction === 'up'
                ? $position - 1
                : $position + 1;

            if ($target >= 0 && $target < count($ids)) {
                [$ids[$position], $ids[$target]] =
                    [$ids[$target], $ids[$position]];

                $update = $pdo->prepare(
                    'UPDATE products
                     SET sort_order = :sort_order
                     WHERE id = :id
                       AND restaurant_id = :restaurant_id'
                );

                foreach ($ids as $index => $productId) {
                    $update->execute([
                        'sort_order' => $index + 1,
                        'id' => $productId,
                        'restaurant_id' => $restaurantId,
                    ]);
                }
            }

            $pdo->commit();

            header('Location: /admin/products.php?sorted=1');
            exit;
        }

        throw new RuntimeException('Unknown action.');

    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        if ($exception instanceof PDOException) {
            error_log($exception->getMessage());
            $error = 'Database operation failed.';
        } else {
            $error = $exception->getMessage();
        }
    }
}

$categoryQuery = $pdo->prepare(
    'SELECT id, name, is_active
     FROM categories
     WHERE restaurant_id = :restaurant_id
     ORDER BY sort_order ASC, id ASC'
);

$categoryQuery->execute([
    'restaurant_id' => $restaurantId,
]);

$categories = $categoryQuery->fetchAll();

$productQuery = $pdo->prepare(
    'SELECT
        p.id,
        p.category_id,
        p.name,
        p.description,
        p.ingredients,
        p.price,
        p.image_path,
        p.is_available,
        p.is_featured,
        p.sort_order,
        c.name AS category_name
     FROM products p
     LEFT JOIN categories c
        ON c.id = p.category_id
       AND c.restaurant_id = p.restaurant_id
     WHERE p.restaurant_id = :restaurant_id
     ORDER BY p.sort_order ASC, p.id ASC'
);

$productQuery->execute([
    'restaurant_id' => $restaurantId,
]);

$products = $productQuery->fetchAll();

$allergenQuery = $pdo->prepare(
    'SELECT pa.product_id, pa.allergen_code
     FROM product_allergens pa
     INNER JOIN products p
        ON p.id = pa.product_id
     WHERE p.restaurant_id = :restaurant_id
     ORDER BY pa.allergen_code ASC'
);

$allergenQuery->execute([
    'restaurant_id' => $restaurantId,
]);

$productAllergenMap = [];

foreach ($allergenQuery->fetchAll(PDO::FETCH_ASSOC) as $row) {
    $productAllergenMap[(int) $row['product_id']][] =
        $row['allergen_code'];
}

$dietLabelQuery = $pdo->prepare(
    'SELECT pdl.product_id, pdl.label_code
     FROM product_diet_labels pdl
     INNER JOIN products p
        ON p.id = pdl.product_id
     WHERE p.restaurant_id = :restaurant_id
     ORDER BY pdl.label_code ASC'
);

$dietLabelQuery->execute([
    'restaurant_id' => $restaurantId,
]);

$productDietLabelMap = [];

foreach ($dietLabelQuery->fetchAll(PDO::FETCH_ASSOC) as $row) {
    $productDietLabelMap[(int) $row['product_id']][] =
        $row['label_code'];
}

foreach ($products as &$product) {
    $product['allergens'] =
        $productAllergenMap[(int) $product['id']] ?? [];

    $product['diet_labels'] =
        $productDietLabelMap[(int) $product['id']] ?? [];
}
unset($product);

$csrfToken = Csrf::token();

$successMessages = [
    'saved' => 'Product saved successfully.',
    'duplicated' => 'Product copied successfully. The copy is unavailable until you activate it.',
    'updated' => 'Product availability updated.',
    'deleted' => 'Product deleted successfully.',
    'sorted' => 'Product order updated.',
    'image' => 'Product image uploaded successfully.',
    'image_removed' => 'Product image removed successfully.',
];

$success = null;

foreach ($successMessages as $key => $message) {
    if (isset($_GET[$key])) {
        $success = $message;
        break;
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Products - QMenuFy</title>
    <link rel="stylesheet" href="/assets/css/app.css">
    <style>
        .panel { padding: 25px 0 50px; }
        .header {
            display:flex;
            justify-content:space-between;
            align-items:center;
            flex-wrap:wrap;
            gap:15px;
        }
        .header h1 { font-size:29px; }
        .muted {
            color:#9999aa;
            font-size:13px;
            line-height:1.6;
        }
        .section {
            margin-top:20px;
            padding:21px;
            border:1px solid #29253a;
            border-radius:12px;
            background:#11101a;
        }
        .section h2 { margin-top:0; font-size:20px; }
        .field { margin:15px 0; }
        .field label {
            display:block;
            margin-bottom:7px;
            color:#c4b5fd;
            font-size:13px;
        }
        .field input,.field textarea,.field select {
            width:100%;
            padding:12px;
            border:1px solid #383349;
            border-radius:8px;
            background:#09090f;
            color:white;
            font:inherit;
        }
        .field textarea { min-height:75px; resize:vertical; }
        .allergen-grid {
            display:grid;
            grid-template-columns:repeat(auto-fit,minmax(210px,1fr));
            gap:9px;
            margin-top:12px;
        }
        .allergen-option {
            display:flex;
            align-items:flex-start;
            gap:9px;
            padding:10px;
            border:1px solid #383349;
            border-radius:8px;
            background:#09090f;
            color:#ddd6fe;
            font-size:12px;
            line-height:1.5;
            cursor:pointer;
        }
        .allergen-option input {
            flex:0 0 auto;
            margin-top:2px;
            accent-color:#8b5cf6;
        }
        button,.back {
            display:inline-block;
            padding:9px 13px;
            border:1px solid #51436e;
            border-radius:7px;
            background:#211a32;
            color:#ddd6fe;
            font:inherit;
            font-size:13px;
            cursor:pointer;
            text-decoration:none;
        }
        button:disabled { opacity:.35; cursor:not-allowed; }
        .primary {
            background:#8b5cf6;
            border-color:#8b5cf6;
            color:white;
            font-weight:700;
        }
        .danger {
            border-color:#713b48;
            color:#fca5a5;
            background:#25131a;
        }
        .product {
            padding:18px 0;
            border-bottom:1px solid #29253a;
        }
        .product:last-child { border-bottom:0; }
        .product-name { font-weight:700; font-size:15px; }
        .product-editor {
            margin-top: 10px;
            border-top: 1px solid #29253a;
        }
        .product-editor summary {
            display: inline-flex;
            align-items: center;
            min-height: 38px;
            padding: 7px 12px;
            border: 1px solid #383349;
            border-radius: 7px;
            background: #191725;
            color: #ddd6fe;
            font-size: 12px;
            font-weight: 650;
            cursor: pointer;
            list-style: none;
        }
        .product-editor summary::-webkit-details-marker {
            display: none;
        }
        .product-editor summary::before {
            content: "+";
            margin-right: 7px;
            font-size: 16px;
        }
        .product-editor[open] summary::before {
            content: "−";
        }
        .product-editor[open] {
            padding-top: 12px;
        }
        .product-editor > form,
        .product-editor > .actions {
            margin-top: 12px;
        }
        .product-editor .field {
            margin: 12px 0;
        }
        .product-editor .allergen-grid {
            grid-template-columns: repeat(auto-fit,minmax(160px,1fr));
        }
        .product-editor .allergen-option {
            padding: 8px;
            font-size: 12px;
        }
        .featured-option {
            display:flex !important;
            align-items:center;
            gap:9px;
            color:#fcd34d !important;
            cursor:pointer;
        }
        .featured-option input {
            width:auto !important;
            accent-color:#f59e0b;
        }
        .featured-status {
            display:inline-block;
            margin-left:7px;
            padding:3px 7px;
            border:1px solid #80621f;
            border-radius:6px;
            color:#fcd34d;
            font-size:10px;
            font-weight:700;
            vertical-align:middle;
        }
        .price { color:#c4b5fd; font-weight:700; }
        .actions {
            display:flex;
            flex-wrap:wrap;
            gap:7px;
            margin-top:12px;
        }
        .actions form { display:inline; }
        .success,.error {
            margin-top:16px;
            padding:12px;
            border-radius:8px;
            font-size:13px;
        }
        .success { border:1px solid #286044; color:#86efac; }
        .error { border:1px solid #713b48; color:#fca5a5; }
        .active { color:#86efac; }
        .inactive { color:#fca5a5; }
        @media(max-width:500px) {
            .section { padding:16px; }
        }
    </style>
</head>
<body>
<main class="container">
    <a class="brand" href="/" aria-label="QMenuFy homepage">QMenuFy</a>

    <section class="panel">
        <div class="header">
            <div>
                <p class="eyebrow">RESTAURANT MANAGEMENT</p>
                <h1>Products</h1>
                <p class="muted">Manage your restaurant menu products.</p>
            </div>
            <a class="back" href="/admin/">Dashboard</a>
        </div>

        <?php if ($success !== null): ?>
            <div class="success"><?= product_e($success) ?></div>
        <?php endif; ?>

        <?php if ($error !== null): ?>
            <div class="error"><?= product_e($error) ?></div>
        <?php endif; ?>

        <section class="section">
            <h2>Add product</h2>

            <form method="POST">
                <input type="hidden" name="_csrf_token"
                       value="<?= product_e($csrfToken) ?>">
                <input type="hidden" name="action" value="save">
                <input type="hidden" name="id" value="0">

                <div class="field">
                    <label for="new-name">Product name</label>
                    <input id="new-name" name="name" maxlength="150" required>
                </div>

                <div class="field">
                    <label for="new-category">Category</label>
                    <select id="new-category" name="category_id">
                        <option value="0">Uncategorized</option>
                        <?php foreach ($categories as $category): ?>
                            <option value="<?= (int) $category['id'] ?>">
                                <?= product_e($category['name']) ?>
                                <?= $category['is_active'] ? '' : ' (Inactive)' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="field">
                    <label for="new-price">Price</label>
                    <input id="new-price" name="price"
                           type="number" min="0" max="99999999.99"
                           step="0.01" inputmode="decimal" required>
                </div>

                <div class="field">
                    <label for="new-description">Description</label>
                    <textarea id="new-description" name="description"
                              maxlength="5000"></textarea>
                </div>

                <div class="field">
                    <label for="new-ingredients">Ingredients</label>
                    <textarea
                        id="new-ingredients"
                        name="ingredients"
                        maxlength="3000"
                        placeholder="List the ingredients used in this product..."
                    ></textarea>
                    <p class="muted">Optional. Maximum 3000 characters.</p>
                </div>

                <div class="field featured-field">
                    <label class="featured-option">
                        <input type="checkbox" name="is_featured" value="1">
                        <span>Mark as featured product</span>
                    </label>
                    <p class="muted">Featured products appear first in their category on the public menu.</p>
                </div>

                <div class="field diet-label-field">
                    <strong>Diet labels</strong>
                    <p class="muted">
                        Select the dietary characteristics of this product.
                    </p>
                    <div class="allergen-grid">
                        <?php foreach ($dietLabelDefinitions as $code => $label): ?>
                            <label class="allergen-option">
                                <input
                                    type="checkbox"
                                    name="diet_labels[]"
                                    value="<?= product_e($code) ?>"
                                >
                                <span><?= product_e($label) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="field allergen-field">
                    <strong>Allergens</strong>
                    <p class="muted">
                        Select every allergen present in this product.
                    </p>
                    <div class="allergen-grid">
                        <?php foreach ($allergenDefinitions as $code => $label): ?>
                            <label class="allergen-option">
                                <input
                                    type="checkbox"
                                    name="allergens[]"
                                    value="<?= product_e($code) ?>"
                                >
                                <span><?= product_e($label) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <button class="primary" type="submit">Add product</button>
            </form>
        </section>

        <section class="section">
            <h2>Your products (<?= count($products) ?>)</h2>

            <div class="field">
                <label for="product-search">Search products</label>
                <input
                    id="product-search"
                    type="search"
                    placeholder="Search by product, description or category..."
                    autocomplete="off"
                >
            </div>

            <p class="muted" id="product-search-count">
                Showing <?= count($products) ?> of <?= count($products) ?> products
            </p>

            <p class="muted" id="product-search-empty" hidden>
                No products match your search.
            </p>

            <?php if (!$products): ?>
                <p class="muted">No products created yet.</p>
            <?php endif; ?>

            <?php foreach ($products as $index => $product): ?>
                <article
                    class="product"
                    data-search="<?= product_e(strtolower(
                        (string) $product['name'] . ' ' .
                        (string) ($product['description'] ?? '') . ' ' .
                        (string) ($product['ingredients'] ?? '') . ' ' .
                        (string) ($product['category_name'] ?? '')
                    )) ?>"
                >
                    <div class="product-name">
                        <?= product_e($product['name']) ?>
                        <?php if ((int) $product['is_featured'] === 1): ?>
                            <span class="featured-status">Featured</span>
                        <?php endif; ?>
                    </div>

                    <p class="muted">
                        <span class="price">
                            <?= product_e(number_format((float) $product['price'], 2, '.', '')) ?>
                        </span>
                        ·
                        <?= product_e($product['category_name'] ?? 'Uncategorized') ?>
                        ·
                        <span class="<?= $product['is_available'] ? 'active' : 'inactive' ?>">
                            <?= $product['is_available'] ? 'Available' : 'Unavailable' ?>
                        </span>
                    </p>

                    <details class="product-editor">
                        <summary>Edit product</summary>

                    <?php if (!empty($product['image_path'])): ?>
                        <img
                            src="<?= product_e($product['image_path']) ?>"
                            alt="<?= product_e($product['name']) ?>"
                            loading="lazy"
                            decoding="async"
                            style="display:block;width:100%;max-width:220px;max-height:160px;object-fit:cover;border-radius:9px;margin:12px 0;"
                        >
                    <?php endif; ?>

                    <form method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="_csrf_token"
                               value="<?= product_e($csrfToken) ?>">
                        <input type="hidden" name="action" value="upload_image">
                        <input type="hidden" name="id"
                               value="<?= (int) $product['id'] ?>">
                        <div class="field">
                            <label>Product image (JPG, PNG or WebP, max 3 MB; auto-optimized when supported)</label>
                            <input type="file" name="product_image"
                                   accept="image/jpeg,image/png,image/webp" required>
                        </div>
                        <button type="submit">Upload / replace image</button>
                    </form>

                    <?php if (!empty($product['image_path'])): ?>
                        <form method="POST" style="margin-top:8px;">
                            <input type="hidden" name="_csrf_token"
                                   value="<?= product_e($csrfToken) ?>">
                            <input type="hidden" name="action" value="remove_image">
                            <input type="hidden" name="id"
                                   value="<?= (int) $product['id'] ?>">
                            <button class="danger" type="submit">Remove image</button>
                        </form>
                    <?php endif; ?>

                    <form method="POST">
                        <input type="hidden" name="_csrf_token"
                               value="<?= product_e($csrfToken) ?>">
                        <input type="hidden" name="action" value="save">
                        <input type="hidden" name="id"
                               value="<?= (int) $product['id'] ?>">

                        <div class="field">
                            <label>Product name</label>
                            <input name="name" maxlength="150"
                                   value="<?= product_e($product['name']) ?>"
                                   required>
                        </div>

                        <div class="field">
                            <label>Category</label>
                            <select name="category_id">
                                <option value="0"
                                    <?= $product['category_id'] === null ? 'selected' : '' ?>>
                                    Uncategorized
                                </option>
                                <?php foreach ($categories as $category): ?>
                                    <option value="<?= (int) $category['id'] ?>"
                                        <?= (int) $product['category_id'] === (int) $category['id']
                                            ? 'selected' : '' ?>>
                                        <?= product_e($category['name']) ?>
                                        <?= $category['is_active'] ? '' : ' (Inactive)' ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="field">
                            <label>Price</label>
                            <input name="price" type="number"
                                   min="0" max="99999999.99" step="0.01"
                                   inputmode="decimal"
                                   value="<?= product_e(number_format((float) $product['price'], 2, '.', '')) ?>"
                                   required>
                        </div>

                        <div class="field">
                            <label>Description</label>
                            <textarea name="description"
                                      maxlength="5000"><?= product_e($product['description']) ?></textarea>
                        </div>

                        <div class="field">
                            <label>Ingredients</label>
                            <textarea
                                name="ingredients"
                                maxlength="3000"
                                placeholder="List the ingredients used in this product..."
                            ><?= product_e($product['ingredients'] ?? '') ?></textarea>
                            <p class="muted">Optional. Maximum 3000 characters.</p>
                        </div>

                        <div class="field featured-field">
                            <label class="featured-option">
                                <input
                                    type="checkbox"
                                    name="is_featured"
                                    value="1"
                                    <?= (int) $product['is_featured'] === 1 ? 'checked' : '' ?>
                                >
                                <span>Mark as featured product</span>
                            </label>
                            <p class="muted">Featured products appear first in their category on the public menu.</p>
                        </div>

                        <div class="field diet-label-field">
                            <strong>Diet labels</strong>
                            <p class="muted">
                                Select the dietary characteristics of this product.
                            </p>
                            <div class="allergen-grid">
                                <?php foreach ($dietLabelDefinitions as $code => $label): ?>
                                    <label class="allergen-option">
                                        <input
                                            type="checkbox"
                                            name="diet_labels[]"
                                            value="<?= product_e($code) ?>"
                                            <?= in_array(
                                                $code,
                                                $product['diet_labels'],
                                                true
                                            ) ? 'checked' : '' ?>
                                        >
                                        <span><?= product_e($label) ?></span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <div class="field allergen-field">
                            <strong>Allergens</strong>
                            <p class="muted">
                                Select every allergen present in this product.
                            </p>
                            <div class="allergen-grid">
                                <?php foreach ($allergenDefinitions as $code => $label): ?>
                                    <label class="allergen-option">
                                        <input
                                            type="checkbox"
                                            name="allergens[]"
                                            value="<?= product_e($code) ?>"
                                            <?= in_array(
                                                $code,
                                                $product['allergens'],
                                                true
                                            ) ? 'checked' : '' ?>
                                        >
                                        <span><?= product_e($label) ?></span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <button class="primary" type="submit">Save changes</button>
                    </form>

                    <div class="actions">
                        <form method="POST">
                            <input type="hidden" name="_csrf_token"
                                   value="<?= product_e($csrfToken) ?>">
                            <input type="hidden" name="action" value="duplicate">
                            <input type="hidden" name="id"
                                   value="<?= (int) $product['id'] ?>">
                            <button type="submit">Duplicate product</button>
                        </form>

                        <form method="POST">
                            <input type="hidden" name="_csrf_token"
                                   value="<?= product_e($csrfToken) ?>">
                            <input type="hidden" name="action" value="move">
                            <input type="hidden" name="id"
                                   value="<?= (int) $product['id'] ?>">
                            <input type="hidden" name="direction" value="up">
                            <button type="submit"
                                <?= $index === 0 ? 'disabled' : '' ?>>↑ Up</button>
                        </form>

                        <form method="POST">
                            <input type="hidden" name="_csrf_token"
                                   value="<?= product_e($csrfToken) ?>">
                            <input type="hidden" name="action" value="move">
                            <input type="hidden" name="id"
                                   value="<?= (int) $product['id'] ?>">
                            <input type="hidden" name="direction" value="down">
                            <button type="submit"
                                <?= $index === count($products) - 1
                                    ? 'disabled' : '' ?>>↓ Down</button>
                        </form>

                        <form method="POST">
                            <input type="hidden" name="_csrf_token"
                                   value="<?= product_e($csrfToken) ?>">
                            <input type="hidden" name="action" value="toggle">
                            <input type="hidden" name="id"
                                   value="<?= (int) $product['id'] ?>">
                            <button type="submit">
                                <?= $product['is_available']
                                    ? 'Mark unavailable' : 'Mark available' ?>
                            </button>
                        </form>

                        <form method="POST"
                              onsubmit="return confirm('Delete this product permanently?');">
                            <input type="hidden" name="_csrf_token"
                                   value="<?= product_e($csrfToken) ?>">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id"
                                   value="<?= (int) $product['id'] ?>">
                            <button class="danger" type="submit">Delete</button>
                        </form>
                    </div>
                    </details>
                </article>
            <?php endforeach; ?>
        </section>
    </section>

    <script>
    (() => {
        const input = document.getElementById('product-search');
        const products = Array.from(document.querySelectorAll('.product'));
        const counter = document.getElementById('product-search-count');
        const emptyState = document.getElementById('product-search-empty');

        if (!input || !counter || !emptyState) {
            return;
        }

        const filterProducts = () => {
            const query = input.value.trim().toLocaleLowerCase();
            let visible = 0;

            products.forEach((product) => {
                const searchableText = (
                    product.dataset.search || ''
                ).toLocaleLowerCase();

                const matches = searchableText.includes(query);
                product.hidden = !matches;

                if (matches) {
                    visible++;
                }
            });

            counter.textContent =
                `Showing ${visible} of ${products.length} products`;

            emptyState.hidden = visible !== 0 || products.length === 0;
        };

        input.addEventListener('input', filterProducts);
    })();
    </script>

    <footer>QMenuFy · Product management</footer>
</main>
</body>
</html>
