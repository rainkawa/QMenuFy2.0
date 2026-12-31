<?php

declare(strict_types=1);

require dirname(__DIR__, 2) . '/app/bootstrap.php';

use QMenuFy\Core\Auth;
use QMenuFy\Core\Csrf;
use QMenuFy\Core\Database;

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

function category_e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Csrf::verify($_POST['_csrf_token'] ?? null)) {
        http_response_code(403);
        exit('Invalid CSRF token.');
    }

    $action = (string) ($_POST['action'] ?? '');

    try {
        if ($action === 'save') {
            $id = filter_var($_POST['id'] ?? 0, FILTER_VALIDATE_INT);
            $name = trim((string) ($_POST['name'] ?? ''));
            $description = trim((string) ($_POST['description'] ?? ''));

            if ($id === false || $id < 0) {
                throw new RuntimeException('Invalid category ID.');
            }

            if ($name === '' || mb_strlen($name) > 120) {
                throw new RuntimeException('Category name is required. Maximum 120 characters.');
            }

            if (mb_strlen($description) > 5000) {
                throw new RuntimeException('Description is too long.');
            }

            if ($id === 0) {
                $nextOrder = $pdo->prepare(
                    'SELECT COALESCE(MAX(sort_order), 0) + 1
                     FROM categories
                     WHERE restaurant_id = :restaurant_id'
                );

                $nextOrder->execute([
                    'restaurant_id' => $restaurantId,
                ]);

                $sortOrder = (int) $nextOrder->fetchColumn();

                $insert = $pdo->prepare(
                    'INSERT INTO categories
                        (restaurant_id, name, description, sort_order, is_active)
                     VALUES
                        (:restaurant_id, :name, :description, :sort_order, 1)'
                );

                $insert->execute([
                    'restaurant_id' => $restaurantId,
                    'name' => $name,
                    'description' => $description !== '' ? $description : null,
                    'sort_order' => $sortOrder,
                ]);

                header('Location: /admin/categories.php?saved=1');
                exit;
            }

            $update = $pdo->prepare(
                'UPDATE categories
                 SET name = :name,
                     description = :description
                 WHERE id = :id
                   AND restaurant_id = :restaurant_id'
            );

            $update->execute([
                'name' => $name,
                'description' => $description !== '' ? $description : null,
                'id' => $id,
                'restaurant_id' => $restaurantId,
            ]);

            $check = $pdo->prepare(
                'SELECT id FROM categories
                 WHERE id = :id AND restaurant_id = :restaurant_id'
            );

            $check->execute([
                'id' => $id,
                'restaurant_id' => $restaurantId,
            ]);

            if (!$check->fetchColumn()) {
                throw new RuntimeException('Category not found.');
            }

            header('Location: /admin/categories.php?saved=1');
            exit;
        }

        if ($action === 'toggle') {
            $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);

            if (!$id || $id < 1) {
                throw new RuntimeException('Invalid category ID.');
            }

            $update = $pdo->prepare(
                'UPDATE categories
                 SET is_active = IF(is_active = 1, 0, 1)
                 WHERE id = :id
                   AND restaurant_id = :restaurant_id'
            );

            $update->execute([
                'id' => $id,
                'restaurant_id' => $restaurantId,
            ]);

            if ($update->rowCount() !== 1) {
                throw new RuntimeException('Category not found.');
            }

            header('Location: /admin/categories.php?updated=1');
            exit;
        }

        if ($action === 'delete') {
            $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);

            if (!$id || $id < 1) {
                throw new RuntimeException('Invalid category ID.');
            }

            $pdo->beginTransaction();

            $categoryCheck = $pdo->prepare(
                'SELECT id FROM categories
                 WHERE id = :id AND restaurant_id = :restaurant_id
                 FOR UPDATE'
            );

            $categoryCheck->execute([
                'id' => $id,
                'restaurant_id' => $restaurantId,
            ]);

            if (!$categoryCheck->fetchColumn()) {
                throw new RuntimeException('Category not found.');
            }

            // Detach this restaurant's products before deleting the category.
            // The composite foreign key blocks cross-restaurant relationships.
            $unlinkProducts = $pdo->prepare(
                'UPDATE products
                 SET category_id = NULL
                 WHERE category_id = :category_id
                   AND restaurant_id = :restaurant_id'
            );

            $unlinkProducts->execute([
                'category_id' => $id,
                'restaurant_id' => $restaurantId,
            ]);

            $delete = $pdo->prepare(
                'DELETE FROM categories
                 WHERE id = :id
                   AND restaurant_id = :restaurant_id'
            );

            $delete->execute([
                'id' => $id,
                'restaurant_id' => $restaurantId,
            ]);

            if ($delete->rowCount() !== 1) {
                throw new RuntimeException('Category could not be deleted.');
            }

            $pdo->commit();

            header('Location: /admin/categories.php?deleted=1');
            exit;
        }

        if ($action === 'move') {
            $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
            $direction = (string) ($_POST['direction'] ?? '');

            if (!$id || $id < 1 || !in_array($direction, ['up', 'down'], true)) {
                throw new RuntimeException('Invalid sorting request.');
            }

            $pdo->beginTransaction();

            $statement = $pdo->prepare(
                'SELECT id
                 FROM categories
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
                throw new RuntimeException('Category not found.');
            }

            $target = $direction === 'up'
                ? $position - 1
                : $position + 1;

            if ($target >= 0 && $target < count($ids)) {
                [$ids[$position], $ids[$target]] =
                    [$ids[$target], $ids[$position]];

                $update = $pdo->prepare(
                    'UPDATE categories
                     SET sort_order = :sort_order
                     WHERE id = :id
                       AND restaurant_id = :restaurant_id'
                );

                foreach ($ids as $index => $categoryId) {
                    $update->execute([
                        'sort_order' => $index + 1,
                        'id' => $categoryId,
                        'restaurant_id' => $restaurantId,
                    ]);
                }
            }

            $pdo->commit();

            header('Location: /admin/categories.php?sorted=1');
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

$list = $pdo->prepare(
    'SELECT id, name, description, sort_order, is_active
     FROM categories
     WHERE restaurant_id = :restaurant_id
     ORDER BY sort_order ASC, id ASC'
);

$list->execute([
    'restaurant_id' => $restaurantId,
]);

$categories = $list->fetchAll();
$csrfToken = Csrf::token();

$successMessages = [
    'saved' => 'Category saved successfully.',
    'updated' => 'Category status updated.',
    'deleted' => 'Category deleted successfully.',
    'sorted' => 'Category order updated.',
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
    <title>Categories - QMenuFy</title>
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
        .field input,.field textarea {
            width:100%;
            padding:12px;
            border:1px solid #383349;
            border-radius:8px;
            background:#09090f;
            color:white;
            font:inherit;
        }
        .field textarea { min-height:75px; resize:vertical; }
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
        .category {
            padding:16px 0;
            border-bottom:1px solid #29253a;
        }
        .category:last-child { border-bottom:0; }

        .category-edit {
            margin-top: 10px;
        }

        .category-edit summary {
            display: inline-flex;
            align-items: center;
            min-height: 36px;
            padding: 8px 12px;
            border: 1px solid #51436e;
            border-radius: 7px;
            background: #211a32;
            color: #ddd6fe;
            font-size: 13px;
            font-weight: 650;
            cursor: pointer;
            list-style: none;
        }

        .category-edit summary::-webkit-details-marker {
            display: none;
        }

        .category-edit[open] summary {
            margin-bottom: 8px;
            border-color: #8b5cf6;
        }

        .category-edit form {
            margin-top: 8px;
            padding: 14px;
            border: 1px solid #29253a;
            border-radius: 9px;
            background: #0d0c14;
        }
        .category-name { font-weight:700; }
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
                <h1>Categories</h1>
                <p class="muted">Manage your restaurant menu categories.</p>
            </div>
            <a class="back" href="/admin/">Dashboard</a>
        </div>

        <?php if ($success !== null): ?>
            <div class="success"><?= category_e($success) ?></div>
        <?php endif; ?>

        <?php if ($error !== null): ?>
            <div class="error"><?= category_e($error) ?></div>
        <?php endif; ?>

        <section class="section">
            <h2>Add category</h2>

            <form method="POST">
                <input type="hidden" name="_csrf_token"
                       value="<?= category_e($csrfToken) ?>">
                <input type="hidden" name="action" value="save">
                <input type="hidden" name="id" value="0">

                <div class="field">
                    <label for="new-name">Category name</label>
                    <input id="new-name" name="name" maxlength="120" required>
                </div>

                <div class="field">
                    <label for="new-description">Description</label>
                    <textarea id="new-description" name="description"
                              maxlength="5000"></textarea>
                </div>

                <button class="primary" type="submit">Add category</button>
            </form>
        </section>

        <section class="section">
            <h2>Your categories (<?= count($categories) ?>)</h2>

            <div class="field">
                <label for="category-search">Search categories</label>
                <input
                    id="category-search"
                    type="search"
                    placeholder="Search by category name or description..."
                    autocomplete="off"
                >
            </div>

            <p class="muted" id="category-search-count">
                Showing <?= count($categories) ?> of <?= count($categories) ?> categories
            </p>

            <p class="muted" id="category-search-empty" hidden>
                No categories match your search.
            </p>

            <?php if (!$categories): ?>
                <p class="muted">No categories created yet.</p>
            <?php endif; ?>

            <?php foreach ($categories as $index => $category): ?>
                <article
                    class="category"
                    data-search="<?= category_e(strtolower(
                        (string) $category['name'] . ' ' .
                        (string) ($category['description'] ?? '')
                    )) ?>"
                >
                    <div class="category-name">
                        <?= category_e($category['name']) ?>
                    </div>

                    <p class="muted">
                        <span class="<?= $category['is_active'] ? 'active' : 'inactive' ?>">
                            <?= $category['is_active'] ? 'Active' : 'Inactive' ?>
                        </span>
                        · Order <?= (int) $category['sort_order'] ?>
                    </p>

                    <details class="category-edit">
                        <summary>Edit category</summary>
                        <form method="POST">
                            <input type="hidden" name="_csrf_token"
                                   value="<?= category_e($csrfToken) ?>">
                            <input type="hidden" name="action" value="save">
                            <input type="hidden" name="id"
                                   value="<?= (int) $category['id'] ?>">

                        <div class="field">
                            <label>Name</label>
                            <input name="name" maxlength="120"
                                   value="<?= category_e($category['name']) ?>"
                                   required>
                        </div>

                        <div class="field">
                            <label>Description</label>
                            <textarea name="description"
                                      maxlength="5000"><?= category_e($category['description']) ?></textarea>
                        </div>

                            <button class="primary" type="submit">Save changes</button>
                        </form>
                    </details>

                    <div class="actions">
                        <form method="POST">
                            <input type="hidden" name="_csrf_token"
                                   value="<?= category_e($csrfToken) ?>">
                            <input type="hidden" name="action" value="move">
                            <input type="hidden" name="id"
                                   value="<?= (int) $category['id'] ?>">
                            <input type="hidden" name="direction" value="up">
                            <button type="submit"
                                <?= $index === 0 ? 'disabled' : '' ?>>↑ Up</button>
                        </form>

                        <form method="POST">
                            <input type="hidden" name="_csrf_token"
                                   value="<?= category_e($csrfToken) ?>">
                            <input type="hidden" name="action" value="move">
                            <input type="hidden" name="id"
                                   value="<?= (int) $category['id'] ?>">
                            <input type="hidden" name="direction" value="down">
                            <button type="submit"
                                <?= $index === count($categories) - 1
                                    ? 'disabled' : '' ?>>↓ Down</button>
                        </form>

                        <form method="POST">
                            <input type="hidden" name="_csrf_token"
                                   value="<?= category_e($csrfToken) ?>">
                            <input type="hidden" name="action" value="toggle">
                            <input type="hidden" name="id"
                                   value="<?= (int) $category['id'] ?>">
                            <button type="submit">
                                <?= $category['is_active'] ? 'Deactivate' : 'Activate' ?>
                            </button>
                        </form>

                        <form method="POST"
                              onsubmit="return confirm('Delete this category? Its products will become uncategorized.');">
                            <input type="hidden" name="_csrf_token"
                                   value="<?= category_e($csrfToken) ?>">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id"
                                   value="<?= (int) $category['id'] ?>">
                            <button class="danger" type="submit">Delete</button>
                        </form>
                    </div>
                </article>
            <?php endforeach; ?>
        </section>
    </section>

    <script>
    (() => {
        const input = document.getElementById('category-search');
        const categories = Array.from(document.querySelectorAll('.category'));
        const counter = document.getElementById('category-search-count');
        const emptyState = document.getElementById('category-search-empty');

        if (!input || !counter || !emptyState) {
            return;
        }

        const filterCategories = () => {
            const query = input.value.trim().toLocaleLowerCase();
            let visible = 0;

            categories.forEach((category) => {
                const searchableText = (
                    category.dataset.search || ''
                ).toLocaleLowerCase();

                const matches = searchableText.includes(query);
                category.hidden = !matches;

                if (matches) {
                    visible++;
                }
            });

            counter.textContent =
                `Showing ${visible} of ${categories.length} categories`;

            emptyState.hidden = visible !== 0 || categories.length === 0;
        };

        input.addEventListener('input', filterCategories);
    })();
    </script>

    <footer>QMenuFy · Category management</footer>
</main>
</body>
</html>
