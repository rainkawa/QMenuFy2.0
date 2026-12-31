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

function translation_e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

$languages = [
    'sq' => 'Albanian',
    'en' => 'English',
    'tr' => 'Turkish',
    'de' => 'German',
];

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Csrf::verify($_POST['_csrf_token'] ?? null)) {
        http_response_code(403);
        exit('Invalid CSRF token.');
    }

    try {
        $type = (string) ($_POST['type'] ?? '');
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);

        if (!$id || $id < 1) {
            throw new RuntimeException('Invalid item ID.');
        }

        if ($type === 'product') {
            $table = 'product_translations';
            $idColumn = 'product_id';
            $sourceTable = 'products';
            $maxName = 150;
        } elseif ($type === 'category') {
            $table = 'category_translations';
            $idColumn = 'category_id';
            $sourceTable = 'categories';
            $maxName = 120;
        } else {
            throw new RuntimeException('Invalid translation type.');
        }

        $ownership = $pdo->prepare(
            "SELECT id
             FROM {$sourceTable}
             WHERE id = :id
               AND restaurant_id = :restaurant_id
             LIMIT 1"
        );

        $ownership->execute([
            'id' => $id,
            'restaurant_id' => $restaurantId,
        ]);

        if (!$ownership->fetchColumn()) {
            throw new RuntimeException('Item not found.');
        }

        $entries = $_POST['translations'] ?? [];

        if (!is_array($entries)) {
            throw new RuntimeException('Invalid translation data.');
        }

        $pdo->beginTransaction();

        foreach ($languages as $language => $languageName) {
            $entry = $entries[$language] ?? [];

            if (!is_array($entry)) {
                $entry = [];
            }

            $name = trim((string) ($entry['name'] ?? ''));
            $description = trim((string) ($entry['description'] ?? ''));

            if (mb_strlen($name) > $maxName) {
                throw new RuntimeException(
                    $languageName . ': name is too long.'
                );
            }

            if (mb_strlen($description) > 5000) {
                throw new RuntimeException(
                    $languageName . ': description is too long.'
                );
            }

            if ($name === '' && $description === '') {
                $delete = $pdo->prepare(
                    "DELETE FROM {$table}
                     WHERE {$idColumn} = :item_id
                       AND language_code = :language"
                );

                $delete->execute([
                    'item_id' => $id,
                    'language' => $language,
                ]);

                continue;
            }

            $save = $pdo->prepare(
                "INSERT INTO {$table}
                    ({$idColumn}, language_code, name, description)
                 VALUES
                    (:item_id, :language, :name, :description)
                 ON DUPLICATE KEY UPDATE
                    name = VALUES(name),
                    description = VALUES(description)"
            );

            $save->execute([
                'item_id' => $id,
                'language' => $language,
                'name' => $name,
                'description' => $description !== '' ? $description : null,
            ]);
        }

        $pdo->commit();

        header('Location: /admin/translations.php?saved=1');
        exit;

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

$productQuery = $pdo->prepare(
    'SELECT id, name, description
     FROM products
     WHERE restaurant_id = :restaurant_id
     ORDER BY sort_order ASC, id ASC'
);

$productQuery->execute([
    'restaurant_id' => $restaurantId,
]);

$products = $productQuery->fetchAll();

$categoryQuery = $pdo->prepare(
    'SELECT id, name, description
     FROM categories
     WHERE restaurant_id = :restaurant_id
     ORDER BY sort_order ASC, id ASC'
);

$categoryQuery->execute([
    'restaurant_id' => $restaurantId,
]);

$categories = $categoryQuery->fetchAll();

$productTranslations = [];

$productTranslationQuery = $pdo->prepare(
    'SELECT pt.product_id, pt.language_code, pt.name, pt.description
     FROM product_translations pt
     INNER JOIN products p ON p.id = pt.product_id
     WHERE p.restaurant_id = :restaurant_id'
);

$productTranslationQuery->execute([
    'restaurant_id' => $restaurantId,
]);

foreach ($productTranslationQuery->fetchAll() as $translation) {
    $productTranslations[(int) $translation['product_id']]
        [$translation['language_code']] = $translation;
}

$categoryTranslations = [];

$categoryTranslationQuery = $pdo->prepare(
    'SELECT ct.category_id, ct.language_code, ct.name, ct.description
     FROM category_translations ct
     INNER JOIN categories c ON c.id = ct.category_id
     WHERE c.restaurant_id = :restaurant_id'
);

$categoryTranslationQuery->execute([
    'restaurant_id' => $restaurantId,
]);

foreach ($categoryTranslationQuery->fetchAll() as $translation) {
    $categoryTranslations[(int) $translation['category_id']]
        [$translation['language_code']] = $translation;
}

$csrfToken = Csrf::token();
$success = isset($_GET['saved']);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Translations - QMenuFy</title>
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
        .translation-item {
            padding:18px 0;
            border-bottom:1px solid #29253a;
        }
        .translation-item:last-child { border-bottom:0; }
        .translation-item h3 {
            margin:0 0 5px;
            overflow-wrap:anywhere;
        }
        .language-box {
            margin-top:14px;
            padding:14px;
            border:1px solid #29253a;
            border-radius:9px;
            background:#0b0a12;
        }
        .language-box h4 {
            margin:0 0 12px;
            color:#c4b5fd;
        }
        .field { margin:12px 0; }
        .field label {
            display:block;
            margin-bottom:7px;
            color:#c4b5fd;
            font-size:13px;
        }
        .field input,.field textarea {
            width:100%;
            padding:11px;
            border:1px solid #383349;
            border-radius:8px;
            background:#09090f;
            color:white;
            font:inherit;
        }
        .field textarea {
            min-height:65px;
            resize:vertical;
        }
        button,.back {
            display:inline-block;
            padding:10px 14px;
            border:1px solid #51436e;
            border-radius:7px;
            background:#211a32;
            color:#ddd6fe;
            font:inherit;
            font-size:13px;
            cursor:pointer;
            text-decoration:none;
        }
        .primary {
            background:#8b5cf6;
            border-color:#8b5cf6;
            color:white;
            font-weight:700;
        }
        .success,.error {
            margin-top:16px;
            padding:12px;
            border-radius:8px;
            font-size:13px;
        }
        .success { border:1px solid #286044; color:#86efac; }
        .error { border:1px solid #713b48; color:#fca5a5; }
        @media(max-width:500px) {
            .section { padding:16px; }
            .language-box { padding:11px; }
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
                <h1>Translations</h1>
                <p class="muted">
                    Translate your product and category names and descriptions.
                </p>
            </div>
            <a class="back" href="/admin/">Dashboard</a>
        </div>

        <?php if ($success): ?>
            <div class="success">Translations saved successfully.</div>
        <?php endif; ?>

        <?php if ($error !== null): ?>
            <div class="error"><?= translation_e($error) ?></div>
        <?php endif; ?>

        <section class="section">
            <h2>Product translations (<?= count($products) ?>)</h2>

            <?php if (!$products): ?>
                <p class="muted">No products created yet.</p>
            <?php endif; ?>

            <?php foreach ($products as $product): ?>
                <?php
                $itemId = (int) $product['id'];
                $existing = $productTranslations[$itemId] ?? [];
                ?>
                <article class="translation-item">
                    <h3><?= translation_e($product['name']) ?></h3>
                    <p class="muted">
                        <?= translation_e($product['description'] ?? '') ?>
                    </p>

                    <form method="POST">
                        <input type="hidden" name="_csrf_token"
                               value="<?= translation_e($csrfToken) ?>">
                        <input type="hidden" name="type" value="product">
                        <input type="hidden" name="id" value="<?= $itemId ?>">

                        <?php foreach ($languages as $code => $languageName): ?>
                            <?php $entry = $existing[$code] ?? []; ?>
                            <div class="language-box">
                                <h4><?= translation_e($languageName) ?> (<?= strtoupper($code) ?>)</h4>

                                <div class="field">
                                    <label>Product name</label>
                                    <input
                                        name="translations[<?= translation_e($code) ?>][name]"
                                        maxlength="150"
                                        value="<?= translation_e($entry['name'] ?? '') ?>"
                                    >
                                </div>

                                <div class="field">
                                    <label>Product description</label>
                                    <textarea
                                        name="translations[<?= translation_e($code) ?>][description]"
                                        maxlength="5000"
                                    ><?= translation_e($entry['description'] ?? '') ?></textarea>
                                </div>
                            </div>
                        <?php endforeach; ?>

                        <p><button class="primary" type="submit">Save product translations</button></p>
                    </form>
                </article>
            <?php endforeach; ?>
        </section>

        <section class="section">
            <h2>Category translations (<?= count($categories) ?>)</h2>

            <?php if (!$categories): ?>
                <p class="muted">No categories created yet.</p>
            <?php endif; ?>

            <?php foreach ($categories as $category): ?>
                <?php
                $itemId = (int) $category['id'];
                $existing = $categoryTranslations[$itemId] ?? [];
                ?>
                <article class="translation-item">
                    <h3><?= translation_e($category['name']) ?></h3>
                    <p class="muted">
                        <?= translation_e($category['description'] ?? '') ?>
                    </p>

                    <form method="POST">
                        <input type="hidden" name="_csrf_token"
                               value="<?= translation_e($csrfToken) ?>">
                        <input type="hidden" name="type" value="category">
                        <input type="hidden" name="id" value="<?= $itemId ?>">

                        <?php foreach ($languages as $code => $languageName): ?>
                            <?php $entry = $existing[$code] ?? []; ?>
                            <div class="language-box">
                                <h4><?= translation_e($languageName) ?> (<?= strtoupper($code) ?>)</h4>

                                <div class="field">
                                    <label>Category name</label>
                                    <input
                                        name="translations[<?= translation_e($code) ?>][name]"
                                        maxlength="120"
                                        value="<?= translation_e($entry['name'] ?? '') ?>"
                                    >
                                </div>

                                <div class="field">
                                    <label>Category description</label>
                                    <textarea
                                        name="translations[<?= translation_e($code) ?>][description]"
                                        maxlength="5000"
                                    ><?= translation_e($entry['description'] ?? '') ?></textarea>
                                </div>
                            </div>
                        <?php endforeach; ?>

                        <p><button class="primary" type="submit">Save category translations</button></p>
                    </form>
                </article>
            <?php endforeach; ?>
        </section>
    </section>

    <footer>QMenuFy · Product and category translations</footer>
</main>
</body>
</html>
