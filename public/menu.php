<?php

declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

use QMenuFy\Core\Database;

$pdo = Database::connection();

function menu_e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

$slug = trim((string) ($_GET['slug'] ?? ''));

if (!\QMenuFy\Core\PublicUrl::isValidSlug($slug)) {
    http_response_code(404);
    exit('Menu not found.');
}

$restaurantQuery = $pdo->prepare(
    'SELECT
        id,
        name,
        slug,
        description,
        logo_path,
        phone,
        address,
        default_language
     FROM restaurants
     WHERE slug = :slug
       AND status = "active"
     LIMIT 1'
);

$restaurantQuery->execute(['slug' => $slug]);
$restaurant = $restaurantQuery->fetch();

if (!$restaurant) {
    http_response_code(404);
    exit('Menu not found.');
}

$allowedLanguages = ['sq', 'en', 'tr', 'de'];

$defaultLanguage = in_array(
    $restaurant['default_language'],
    $allowedLanguages,
    true
) ? $restaurant['default_language'] : 'sq';

$language = (string) ($_GET['lang'] ?? $defaultLanguage);

if (!in_array($language, $allowedLanguages, true)) {
    $language = $defaultLanguage;
}

$translations = [
    'sq' => [
        'menu' => 'Menuja',
        'description' => 'Mirë se vini',
        'categories' => 'Kategoritë',
        'empty' => 'Menuja është ende bosh.',
        'uncategorized' => 'Të tjera',
        'no_description' => '',
        'contact' => 'Kontakti',
        'price' => 'Çmimi',
        'empty_category' => 'Nuk ka produkte në këtë kategori.',
    ],
    'en' => [
        'menu' => 'Menu',
        'description' => 'Welcome',
        'categories' => 'Categories',
        'empty' => 'The menu is currently empty.',
        'uncategorized' => 'Other',
        'no_description' => '',
        'contact' => 'Contact',
        'price' => 'Price',
        'empty_category' => 'No products in this category yet.',
    ],
    'tr' => [
        'menu' => 'Menü',
        'description' => 'Hoş geldiniz',
        'categories' => 'Kategoriler',
        'empty' => 'Menü henüz boş.',
        'uncategorized' => 'Diğer',
        'no_description' => '',
        'contact' => 'İletişim',
        'price' => 'Fiyat',
        'empty_category' => 'Bu kategoride henüz ürün yok.',
    ],
    'de' => [
        'menu' => 'Speisekarte',
        'description' => 'Willkommen',
        'categories' => 'Kategorien',
        'empty' => 'Die Speisekarte ist noch leer.',
        'uncategorized' => 'Sonstiges',
        'no_description' => '',
        'contact' => 'Kontakt',
        'price' => 'Preis',
        'empty_category' => 'Noch keine Produkte in dieser Kategorie.',
    ],
];

$t = $translations[$language];

$categoryQuery = $pdo->prepare(
    'SELECT
        c.id,
        c.name,
        c.description,
        c.sort_order,
        COALESCE(NULLIF(ct.name, \'\'), c.name) AS category_name,
        COALESCE(NULLIF(ct.description, \'\'), c.description) AS category_description
     FROM categories c
     LEFT JOIN category_translations ct
        ON ct.category_id = c.id
       AND ct.language_code = :language
     WHERE c.restaurant_id = :restaurant_id
       AND c.is_active = 1
     ORDER BY c.sort_order ASC, c.id ASC'
);

$categoryQuery->execute([
    'language' => $language,
    'restaurant_id' => (int) $restaurant['id'],
]);

$categories = $categoryQuery->fetchAll();

$productQuery = $pdo->prepare(
    'SELECT
        p.id,
        p.category_id,
        COALESCE(NULLIF(pt.name, \'\'), p.name) AS name,
        COALESCE(NULLIF(pt.description, \'\'), p.description) AS description,
        p.price,
        p.image_path,
        p.sort_order
     FROM products p
     LEFT JOIN product_translations pt
        ON pt.product_id = p.id
       AND pt.language_code = :language
     LEFT JOIN categories c
        ON c.id = p.category_id
       AND c.restaurant_id = p.restaurant_id
       AND c.is_active = 1
     WHERE p.restaurant_id = :restaurant_id
       AND p.is_available = 1
       AND (
           p.category_id IS NULL
           OR c.id IS NOT NULL
       )
     ORDER BY
        COALESCE(c.sort_order, 2147483647) ASC,
        c.id ASC,
        p.sort_order ASC,
        p.id ASC'
);

$productQuery->execute([
    'language' => $language,
    'restaurant_id' => (int) $restaurant['id'],
]);

$products = $productQuery->fetchAll();

$groups = [];

foreach ($categories as $category) {
    $groups[(string) $category['id']] = [
        'name' => $category['category_name'],
        'description' => $category['category_description'],
        'products' => [],
    ];
}

foreach ($products as $product) {
    if ($product['category_id'] === null) {
        $key = 'uncategorized';

        if (!isset($groups[$key])) {
            $groups[$key] = [
                'name' => $t['uncategorized'],
                'description' => '',
                'products' => [],
            ];
        }
    } else {
        $key = (string) $product['category_id'];

        if (!isset($groups[$key])) {
            continue;
        }
    }

    $groups[$key]['products'][] = $product;
}
?>
<!DOCTYPE html>
<html lang="<?= menu_e($language) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta name="description"
          content="<?= menu_e($restaurant['description'] ?: $restaurant['name']) ?>">

    <meta name="robots" content="index,follow">

    <title><?= menu_e($restaurant['name']) ?> - <?= menu_e($t['menu']) ?></title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            background: #09090f;
            color: #f5f3ff;
            font-family: system-ui, -apple-system, sans-serif;
        }

        a {
            color: inherit;
        }

        .container {
            width: min(760px, 100%);
            margin: auto;
            padding: 24px 18px 50px;
        }

        .top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
            margin-bottom: 25px;
        }

        .brand {
            color: #a78bfa;
            font-size: 13px;
            font-weight: 800;
            letter-spacing: 2px;
        }

        .languages {
            display: flex;
            gap: 6px;
            flex-wrap: wrap;
        }

        .languages a {
            padding: 6px 9px;
            border: 1px solid #302a40;
            border-radius: 7px;
            color: #aaa3ba;
            font-size: 12px;
            text-decoration: none;
        }

        .languages a.selected {
            border-color: #8b5cf6;
            background: #211735;
            color: #ddd6fe;
        }

        .hero {
            padding: 30px 22px;
            border: 1px solid #30283f;
            border-radius: 16px;
            background: linear-gradient(145deg, #191326, #11101a);
            text-align: center;
        }

        .hero h1 {
            margin: 0;
            font-size: clamp(27px, 7vw, 40px);
            letter-spacing: -1px;
            overflow-wrap: anywhere;
        }

        .hero p {
            color: #aaa3ba;
            font-size: 14px;
            line-height: 1.7;
        }

        .hero .address {
            color: #c4b5fd;
            font-size: 12px;
        }

        .section-title {
            margin: 32px 0 13px;
            padding-bottom: 10px;
            border-bottom: 1px solid #30283f;
            color: #c4b5fd;
            font-size: 19px;
        }

        .category-description {
            margin: -3px 0 13px;
            color: #9993a8;
            font-size: 13px;
            line-height: 1.6;
            white-space: pre-line;
            overflow-wrap: anywhere;
        }

        .category-empty {
            padding: 15px;
            border: 1px dashed #383047;
            border-radius: 9px;
            color: #777185;
            font-size: 13px;
        }

        .product {
            display: flex;
            justify-content: space-between;
            gap: 16px;
            padding: 17px 0;
            border-bottom: 1px solid #211d2b;
        }

        .product-info {
            min-width: 0;
        }

        .product-image {
            display: block;
            width: 112px;
            height: 92px;
            flex: 0 0 112px;
            object-fit: cover;
            border-radius: 9px;
            border: 1px solid #30283f;
        }

        @media(max-width: 480px) {
            .product-image {
                width: 88px;
                height: 78px;
                flex-basis: 88px;
            }
        }


        .product h3 {
            margin: 0 0 6px;
            font-size: 16px;
            overflow-wrap: anywhere;
        }

        .product p {
            margin: 0;
            color: #9993a8;
            font-size: 13px;
            line-height: 1.6;
            white-space: pre-line;
            overflow-wrap: anywhere;
        }

        .price {
            flex-shrink: 0;
            color: #c4b5fd;
            font-size: 15px;
            font-weight: 800;
            white-space: nowrap;
        }

        .empty {
            padding: 28px 15px;
            border: 1px dashed #383047;
            border-radius: 12px;
            color: #aaa3ba;
            text-align: center;
        }

        .contact {
            margin-top: 35px;
            padding: 20px;
            border: 1px solid #30283f;
            border-radius: 12px;
            background: #11101a;
        }

        .contact h2 {
            margin-top: 0;
            font-size: 17px;
        }

        .contact p {
            color: #aaa3ba;
            font-size: 13px;
            overflow-wrap: anywhere;
        }

        .contact a {
            color: #c4b5fd;
            text-decoration: none;
        }

        footer {
            margin-top: 30px;
            color: #686276;
            font-size: 11px;
            text-align: center;
        }
    </style>
</head>
<body>

<main class="container">

    <header class="top">
        <div class="brand">QMENUFY</div>

        <nav class="languages" aria-label="Language">
            <?php foreach ($allowedLanguages as $code): ?>
                <a
                    href="/<?= menu_e($slug) ?>?lang=<?= menu_e($code) ?>"
                    class="<?= $language === $code ? 'selected' : '' ?>"
                    <?= $language === $code ? 'aria-current="page"' : '' ?>
                ><?= strtoupper(menu_e($code)) ?></a>
            <?php endforeach; ?>
        </nav>
    </header>

    <section class="hero">
        <h1><?= menu_e($restaurant['name']) ?></h1>

        <?php if (!empty($restaurant['description'])): ?>
            <p><?= nl2br(menu_e($restaurant['description'])) ?></p>
        <?php endif; ?>

        <?php if (!empty($restaurant['address'])): ?>
            <p class="address"><?= menu_e($restaurant['address']) ?></p>
        <?php endif; ?>
    </section>

    <h2 class="section-title"><?= menu_e($t['menu']) ?></h2>

    <?php if (!$groups): ?>
        <div class="empty"><?= menu_e($t['empty']) ?></div>
    <?php else: ?>

        <?php foreach ($groups as $group): ?>
            <section>
                <h2 class="section-title">
                    <?= menu_e($group['name']) ?>
                </h2>

                <?php if (!empty($group['description'])): ?>
                    <p class="category-description">
                        <?= nl2br(menu_e($group['description'])) ?>
                    </p>
                <?php endif; ?>

                <?php if (!$group['products']): ?>
                    <div class="category-empty">
                        <?= menu_e($t['empty_category']) ?>
                    </div>
                <?php else: ?>

                    <?php foreach ($group['products'] as $product): ?>
                        <article class="product">
                            <?php if (!empty($product['image_path'])): ?>
                                <img
                                    class="product-image"
                                    src="<?= menu_e($product['image_path']) ?>"
                                    alt="<?= menu_e($product['name']) ?>"
                                    loading="lazy"
                                >
                            <?php endif; ?>

                            <div class="product-info">
                                <h3><?= menu_e($product['name']) ?></h3>

                                <?php if (!empty($product['description'])): ?>
                                    <p><?= menu_e($product['description']) ?></p>
                                <?php endif; ?>
                            </div>

                            <div class="price">
                                <?= menu_e(number_format((float) $product['price'], 2, '.', '')) ?>
                            </div>
                        </article>
                    <?php endforeach; ?>

                <?php endif; ?>
            </section>
        <?php endforeach; ?>

    <?php endif; ?>

    <?php if (!empty($restaurant['phone'])): ?>
        <section class="contact">
            <h2><?= menu_e($t['contact']) ?></h2>
            <p>
                <a href="tel:<?= menu_e($restaurant['phone']) ?>">
                    <?= menu_e($restaurant['phone']) ?>
                </a>
            </p>
        </section>
    <?php endif; ?>

    <footer>
        <?= menu_e($restaurant['name']) ?> · QMenuFy
    </footer>

</main>

</body>
</html>
