<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';

use QMenuFy\Core\Database;

$pdo = Database::connection();
$appConfig = require dirname(__DIR__) . '/config/app.php';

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
        id, name, slug, description, seo_title, seo_description, logo_path,
        phone, address, default_language,
        currency_code, currency_position, price_format,
        price_decimal_places, show_product_images, show_contact_info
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
        'welcome' => 'Mirë se vini',
        'empty' => 'Menuja është ende bosh.',
        'uncategorized' => 'Të tjera',
        'contact' => 'Kontakti',
        'search' => 'Kërko produkte...',
        'search_empty' => 'Nuk u gjet asnjë produkt.',
        'products' => 'produkte',
        'all' => 'Të gjitha',
        'clear' => 'Pastro kërkimin',
        'call' => 'Telefono',
        'details' => 'Detajet e produktit',
        'ingredients' => 'Përbërësit',
        'close' => 'Mbyll',
    ],
    'en' => [
        'menu' => 'Menu',
        'welcome' => 'Welcome',
        'empty' => 'The menu is currently empty.',
        'uncategorized' => 'Other',
        'contact' => 'Contact',
        'search' => 'Search products...',
        'search_empty' => 'No products found.',
        'products' => 'products',
        'all' => 'All',
        'clear' => 'Clear search',
        'call' => 'Call',
        'details' => 'Product details',
        'ingredients' => 'Ingredients',
        'close' => 'Close',
    ],
    'tr' => [
        'menu' => 'Menü',
        'welcome' => 'Hoş geldiniz',
        'empty' => 'Menü henüz boş.',
        'uncategorized' => 'Diğer',
        'contact' => 'İletişim',
        'search' => 'Ürün ara...',
        'search_empty' => 'Ürün bulunamadı.',
        'products' => 'ürün',
        'all' => 'Tümü',
        'clear' => 'Aramayı temizle',
        'call' => 'Ara',
        'details' => 'Ürün detayları',
        'ingredients' => 'İçindekiler',
        'close' => 'Kapat',
    ],
    'de' => [
        'menu' => 'Speisekarte',
        'welcome' => 'Willkommen',
        'empty' => 'Die Speisekarte ist noch leer.',
        'uncategorized' => 'Sonstiges',
        'contact' => 'Kontakt',
        'search' => 'Produkte suchen...',
        'search_empty' => 'Keine Produkte gefunden.',
        'products' => 'Produkte',
        'all' => 'Alle',
        'clear' => 'Suche löschen',
        'call' => 'Anrufen',
        'details' => 'Produktdetails',
        'ingredients' => 'Zutaten',
        'close' => 'Schließen',
    ],
];

$t = $translations[$language];

$dietLabelTranslations = [
    'sq' => [
        'vegetarian' => 'Vegjetariane',
        'vegan' => 'Vegane',
        'gluten_free' => 'Pa gluten',
        'lactose_free' => 'Pa laktozë',
        'keto' => 'Keto',
        'low_carb' => 'Me pak karbohidrate',
        'heading' => 'Etiketat dietike',
    ],
    'en' => [
        'vegetarian' => 'Vegetarian',
        'vegan' => 'Vegan',
        'gluten_free' => 'Gluten-free',
        'lactose_free' => 'Lactose-free',
        'keto' => 'Keto',
        'low_carb' => 'Low-carb',
        'heading' => 'Diet labels',
    ],
    'tr' => [
        'vegetarian' => 'Vejetaryen',
        'vegan' => 'Vegan',
        'gluten_free' => 'Glütensiz',
        'lactose_free' => 'Laktozsuz',
        'keto' => 'Ketojenik',
        'low_carb' => 'Düşük karbonhidratlı',
        'heading' => 'Diyet etiketleri',
    ],
    'de' => [
        'vegetarian' => 'Vegetarisch',
        'vegan' => 'Vegan',
        'gluten_free' => 'Glutenfrei',
        'lactose_free' => 'Laktosefrei',
        'keto' => 'Keto',
        'low_carb' => 'Kohlenhydratarm',
        'heading' => 'Ernährungshinweise',
    ],
];

$allergenLabels = [
    'sq' => [
        'gluten' => 'Drithëra që përmbajnë gluten',
        'crustaceans' => 'Krustace',
        'eggs' => 'Vezë',
        'fish' => 'Peshk',
        'peanuts' => 'Kikirikë',
        'soybeans' => 'Sojë',
        'milk' => 'Qumësht',
        'nuts' => 'Fruta arrore',
        'celery' => 'Selino',
        'mustard' => 'Mustardë',
        'sesame' => 'Fara susami',
        'sulphites' => 'Dioksid squfuri dhe sulfite',
        'lupin' => 'Lupinë',
        'molluscs' => 'Molusqe',
    ],
    'en' => [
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
    ],
    'tr' => [
        'gluten' => 'Gluten içeren tahıllar',
        'crustaceans' => 'Kabuklular',
        'eggs' => 'Yumurta',
        'fish' => 'Balık',
        'peanuts' => 'Yer fıstığı',
        'soybeans' => 'Soya fasulyesi',
        'milk' => 'Süt',
        'nuts' => 'Sert kabuklu yemişler',
        'celery' => 'Kereviz',
        'mustard' => 'Hardal',
        'sesame' => 'Susam',
        'sulphites' => 'Kükürt dioksit ve sülfitler',
        'lupin' => 'Acı bakla',
        'molluscs' => 'Yumuşakçalar',
    ],
    'de' => [
        'gluten' => 'Glutenhaltiges Getreide',
        'crustaceans' => 'Krebstiere',
        'eggs' => 'Eier',
        'fish' => 'Fisch',
        'peanuts' => 'Erdnüsse',
        'soybeans' => 'Sojabohnen',
        'milk' => 'Milch',
        'nuts' => 'Schalenfrüchte',
        'celery' => 'Sellerie',
        'mustard' => 'Senf',
        'sesame' => 'Sesamsamen',
        'sulphites' => 'Schwefeldioxid und Sulphite',
        'lupin' => 'Lupinen',
        'molluscs' => 'Weichtiere',
    ],
];

$seoTitle = trim((string) ($restaurant['seo_title'] ?? ''));

if ($seoTitle === '') {
    $seoTitle = $restaurant['name'] . ' - ' . $t['menu'];
}

$seoDescription = trim((string) ($restaurant['seo_description'] ?? ''));

if ($seoDescription === '') {
    $descriptionSource = trim(strip_tags(
        (string) ($restaurant['description'] ?? '')
    ));

    if ($descriptionSource === '') {
        $descriptionSource = $restaurant['name'] . ' - ' . $t['menu'];
    }

    $seoDescription = mb_substr(
        preg_replace('/\\s+/u', ' ', $descriptionSource) ?? $descriptionSource,
        0,
        160,
        'UTF-8'
    );
}

$baseUrl = rtrim(
    trim((string) ($appConfig['public_base_url'] ?? '')),
    '/'
);

$baseUrlParts = $baseUrl !== '' ? parse_url($baseUrl) : false;

$validBaseUrl = is_array($baseUrlParts)
    && strtolower((string) ($baseUrlParts['scheme'] ?? '')) === 'https'
    && strtolower((string) ($baseUrlParts['host'] ?? '')) === 'qmenufy.com'
    && !isset($baseUrlParts['user'])
    && !isset($baseUrlParts['pass'])
    && !isset($baseUrlParts['query'])
    && !isset($baseUrlParts['fragment'])
    && !isset($baseUrlParts['port'])
    && (
        !isset($baseUrlParts['path']) ||
        $baseUrlParts['path'] === '' ||
        $baseUrlParts['path'] === '/'
    );

$canonicalUrl = null;
$ogImageUrl = null;
$languageUrls = [];

if ($validBaseUrl) {
    $canonicalUrl = 'https://qmenufy.com/' . rawurlencode($slug);

    if ($language !== $defaultLanguage) {
        $canonicalUrl .= '?lang=' . rawurlencode($language);
    }

    foreach ($allowedLanguages as $alternateLanguage) {
        $alternateUrl = 'https://qmenufy.com/' . rawurlencode($slug);

        if ($alternateLanguage !== $defaultLanguage) {
            $alternateUrl .= '?lang=' . rawurlencode($alternateLanguage);
        }

        $languageUrls[$alternateLanguage] = $alternateUrl;
    }

    $logoPath = (string) ($restaurant['logo_path'] ?? '');

    if (str_starts_with($logoPath, '/uploads/')) {
        $ogImageUrl = 'https://qmenufy.com' . $logoPath;
    } elseif (str_starts_with($logoPath, 'uploads/')) {
        $ogImageUrl = 'https://qmenufy.com/' . $logoPath;
    }
}

$ogLocales = [
    'sq' => 'sq_AL',
    'en' => 'en_US',
    'tr' => 'tr_TR',
    'de' => 'de_DE',
];

$ogLocale = $ogLocales[$language] ?? 'en_US';

$currencySymbols = [
    'EUR' => '€',
    'USD' => '$',
    'GBP' => '£',
    'CHF' => 'CHF',
    'RSD' => 'дин.',
    'ALL' => 'L',
    'MKD' => 'ден.',
    'TRY' => '₺',
];

$currencyCode = (string) ($restaurant['currency_code'] ?? 'EUR');

if (!isset($currencySymbols[$currencyCode])) {
    $currencyCode = 'EUR';
}

$currencySymbol = $currencySymbols[$currencyCode];

$priceFormats = [
    'us' => ['decimal' => '.', 'thousands' => ','],
    'eu' => ['decimal' => ',', 'thousands' => '.'],
    'space' => ['decimal' => ',', 'thousands' => ' '],
];

$priceFormat = (string) ($restaurant['price_format'] ?? 'eu');

if (!isset($priceFormats[$priceFormat])) {
    $priceFormat = 'eu';
}

$priceSeparators = $priceFormats[$priceFormat];
$priceDecimals = (int) ($restaurant['price_decimal_places'] ?? 2);

if (!in_array($priceDecimals, [0, 2], true)) {
    $priceDecimals = 2;
}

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
        p.ingredients,
        p.price,
        p.image_path,
        p.is_featured,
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
        p.is_featured DESC,
        p.sort_order ASC,
        p.id ASC'
);

$productQuery->execute([
    'language' => $language,
    'restaurant_id' => (int) $restaurant['id'],
]);

$products = $productQuery->fetchAll();

$productAllergenQuery = $pdo->prepare(
    'SELECT pa.product_id, pa.allergen_code
     FROM product_allergens pa
     INNER JOIN products p
        ON p.id = pa.product_id
     WHERE p.restaurant_id = :restaurant_id
       AND p.is_available = 1
     ORDER BY pa.allergen_code ASC'
);

$productAllergenQuery->execute([
    'restaurant_id' => (int) $restaurant['id'],
]);

$productAllergenMap = [];

foreach ($productAllergenQuery->fetchAll(PDO::FETCH_ASSOC) as $row) {
    $productAllergenMap[(int) $row['product_id']][] =
        $row['allergen_code'];
}

$dietLabelQuery = $pdo->prepare(
    'SELECT pdl.product_id, pdl.label_code
     FROM product_diet_labels pdl
     INNER JOIN products p
        ON p.id = pdl.product_id
     WHERE p.restaurant_id = :restaurant_id
       AND p.is_available = 1
     ORDER BY pdl.label_code ASC'
);

$dietLabelQuery->execute([
    'restaurant_id' => (int) $restaurant['id'],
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

$featuredLabels = [
    'sq' => 'E preferuar',
    'en' => 'Featured',
    'tr' => 'Öne Çıkan',
    'de' => 'Empfohlen',
];

$groups = [];

foreach ($categories as $category) {
    $groups[(string) $category['id']] = [
        'id' => 'category-' . (int) $category['id'],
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
                'id' => 'category-uncategorized',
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

$totalProducts = count($products);
?>
<!DOCTYPE html>
<html lang="<?= menu_e($language) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta name="description"
          content="<?= menu_e($seoDescription) ?>">
    <meta name="robots" content="index,follow">

    <?php if ($canonicalUrl !== null): ?>
        <link rel="canonical" href="<?= menu_e($canonicalUrl) ?>">
    <?php endif; ?>

    <?php foreach ($languageUrls as $alternateLanguage => $alternateUrl): ?>
        <link rel="alternate"
              hreflang="<?= menu_e($alternateLanguage) ?>"
              href="<?= menu_e($alternateUrl) ?>">
    <?php endforeach; ?>

    <?php if (isset($languageUrls[$defaultLanguage])): ?>
        <link rel="alternate"
              hreflang="x-default"
              href="<?= menu_e($languageUrls[$defaultLanguage]) ?>">
    <?php endif; ?>

    <meta property="og:type" content="website">
    <meta property="og:site_name" content="QMenuFy">
    <meta property="og:title" content="<?= menu_e($seoTitle) ?>">
    <meta property="og:description" content="<?= menu_e($seoDescription) ?>">
    <meta property="og:locale" content="<?= menu_e($ogLocale) ?>">

    <?php if ($canonicalUrl !== null): ?>
        <meta property="og:url" content="<?= menu_e($canonicalUrl) ?>">
    <?php endif; ?>

    <?php if ($ogImageUrl !== null): ?>
        <meta property="og:image" content="<?= menu_e($ogImageUrl) ?>">
        <meta property="og:image:alt" content="<?= menu_e($restaurant['name'] . ' logo') ?>">
    <?php endif; ?>

    <meta name="twitter:card"
          content="<?= $ogImageUrl !== null ? 'summary_large_image' : 'summary' ?>">
    <meta name="twitter:title" content="<?= menu_e($seoTitle) ?>">
    <meta name="twitter:description" content="<?= menu_e($seoDescription) ?>">

    <?php if ($ogImageUrl !== null): ?>
        <meta name="twitter:image" content="<?= menu_e($ogImageUrl) ?>">
        <meta name="twitter:image:alt" content="<?= menu_e($restaurant['name'] . ' logo') ?>">
    <?php endif; ?>

    <title><?= menu_e($seoTitle) ?></title>

    <style>
        :root {
            color-scheme: dark;
            font-family: Inter, system-ui, -apple-system, sans-serif;
            background: #09090f;
            color: #f5f3ff;
        }

        * {
            box-sizing: border-box;
        }

        html {
            scroll-behavior: smooth;
            scroll-padding-top: 115px;
        }

        body {
            margin: 0;
            min-height: 100vh;
            background:
                radial-gradient(ellipse at 50% 0%, #21143d 0%, transparent 48%),
                #09090f;
        }

        a {
            color: inherit;
        }

        button,
        input {
            font: inherit;
        }

        .container {
            width: min(760px, 100%);
            margin: auto;
            padding: 20px 18px 45px;
        }

        .top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
            margin-bottom: 22px;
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
            padding: 7px 10px;
            border: 1px solid #302a40;
            border-radius: 7px;
            color: #aaa3ba;
            font-size: 11px;
            text-decoration: none;
            transition: .2s;
        }

        .languages a.selected {
            border-color: #8b5cf6;
            background: #211735;
            color: #ddd6fe;
        }

        .hero {
            padding: 34px 22px;
            border: 1px solid #30283f;
            border-radius: 17px;
            background: linear-gradient(145deg, #191326, #11101a);
            text-align: center;
        }

        .restaurant-logo {
            display:block;
            width:120px;
            height:120px;
            max-width:100%;
            margin:0 auto 18px;
            object-fit:contain;
            border:1px solid #30283f;
            border-radius:14px;
            background:#09090f;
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
            overflow-wrap: anywhere;
        }

        .hero .address {
            color: #c4b5fd;
            font-size: 12px;
        }

        .menu-heading {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            margin: 27px 0 14px;
        }

        .menu-heading h2 {
            margin: 0;
            font-size: 21px;
        }

        .product-count {
            color: #9993a8;
            font-size: 12px;
            white-space: nowrap;
        }

        .search-box {
            position: relative;
            margin-bottom: 15px;
        }

        .search-box input {
            width: 100%;
            padding: 14px 45px 14px 15px;
            border: 1px solid #383047;
            border-radius: 11px;
            outline: none;
            background: #11101a;
            color: #f5f3ff;
            font-size: 14px;
            transition: border-color .2s;
        }

        .search-box input:focus {
            border-color: #8b5cf6;
        }

        .search-box input::placeholder {
            color: #777185;
        }

        .search-icon {
            position: absolute;
            top: 50%;
            right: 15px;
            transform: translateY(-50%);
            color: #a78bfa;
            pointer-events: none;
        }

        .category-nav {
            position: sticky;
            top: 0;
            z-index: 10;
            display: flex;
            gap: 8px;
            overflow-x: auto;
            padding: 12px 0;
            margin: 0 -18px 12px;
            padding-left: 18px;
            padding-right: 18px;
            background: rgba(9, 9, 15, .94);
            border-bottom: 1px solid #211d2b;
            scrollbar-width: thin;
            scrollbar-color: #51436e transparent;
        }

        .category-nav a {
            flex: 0 0 auto;
            padding: 9px 13px;
            border: 1px solid #302a40;
            border-radius: 20px;
            color: #c4b5fd;
            background: #11101a;
            font-size: 12px;
            text-decoration: none;
            white-space: nowrap;
        }

        .category-nav a:hover,
        .category-nav a:focus {
            border-color: #8b5cf6;
            background: #211735;
        }

        .category-section {
            padding-top: 8px;
            margin-bottom: 25px;
            scroll-margin-top: 90px;
        }

        .section-title {
            margin: 15px 0 12px;
            padding-bottom: 10px;
            border-bottom: 1px solid #30283f;
            color: #c4b5fd;
            font-size: 19px;
            overflow-wrap: anywhere;
        }

        .category-description {
            margin: -2px 0 12px;
            color: #9993a8;
            font-size: 13px;
            line-height: 1.6;
            white-space: pre-line;
            overflow-wrap: anywhere;
        }

        .product-list {
            display: flex;
            flex-direction: column;
        }

        .product-card {
            display: flex;
            align-items: center;
            gap: 14px;
            min-width: 0;
            padding: 15px 0;
            border-bottom: 1px solid #211d2b;
        }

        .product-card:last-child {
            border-bottom: 0;
        }

        .product-card {
            cursor: pointer;
        }

        .product-card:focus-visible {
            outline: 2px solid #a78bfa;
            outline-offset: 4px;
            border-radius: 8px;
        }

.featured-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            margin-bottom: 8px;
            padding: 4px 9px;
            border: 1px solid rgba(167, 139, 250, 0.35);
            border-radius: 999px;
            color: #c4b5fd;
            background: rgba(139, 92, 246, 0.12);
            font-size: 11px;
            font-weight: 700;
        }

                .product-image {
            display: block;
            width: 104px;
            height: 94px;
            flex: 0 0 104px;
            object-fit: cover;
            border: 1px solid #30283f;
            border-radius: 10px;
            background: #11101a;
        }

        .product-info {
            flex: 1;
            min-width: 0;
        }

        .product-info h3 {
            margin: 0 0 6px;
            color: #f5f3ff;
            font-size: 15px;
            line-height: 1.4;
            overflow-wrap: anywhere;
        }

        .product-info p {
            margin: 0;
            color: #9993a8;
            font-size: 12px;
            line-height: 1.6;
            white-space: pre-line;
            overflow-wrap: anywhere;
        }

        .price {
            flex: 0 0 auto;
            color: #c4b5fd;
            font-size: 14px;
            font-weight: 800;
            white-space: nowrap;
        }

        .product-dialog {
            width: min(520px, calc(100% - 28px));
            max-height: min(85vh, 760px);
            padding: 0;
            overflow: auto;
            border: 1px solid #51436e;
            border-radius: 16px;
            background: #11101a;
            color: #f5f3ff;
        }

        .product-dialog::backdrop {
            background: rgba(0, 0, 0, .78);
            backdrop-filter: blur(4px);
        }

        .product-dialog-content {
            padding: 20px;
        }

        .product-dialog-image {
            display: block;
            width: 100%;
            max-height: 300px;
            margin-bottom: 18px;
            border: 1px solid #30283f;
            border-radius: 11px;
            background: #09090f;
            object-fit: contain;
        }

        .product-dialog-image[hidden] {
            display: none;
        }

        .product-dialog h2 {
            margin: 0 0 10px;
            font-size: 23px;
            overflow-wrap: anywhere;
        }

        .product-dialog-description {
            margin: 0;
            color: #aaa3ba;
            font-size: 14px;
            line-height: 1.7;
            white-space: pre-line;
            overflow-wrap: anywhere;
        }

        .product-dialog-price {
            margin-top: 18px;
            color: #c4b5fd;
            font-size: 19px;
            font-weight: 800;
        }

        .product-dialog-allergens {
            margin-top: 20px;
            padding: 14px;
            border: 1px solid #51436e;
            border-radius: 10px;
            background: #191326;
        }

        .product-dialog-allergens h3 {
            margin: 0 0 10px;
            color: #ddd6fe;
            font-size: 14px;
        }

        .product-dialog-allergens ul {
            display: flex;
            flex-wrap: wrap;
            gap: 7px;
            margin: 0;
            padding: 0;
            list-style: none;
        }

        .product-dialog-allergens li {
            padding: 6px 9px;
            border: 1px solid #51436e;
            border-radius: 7px;
            background: #211735;
            color: #ddd6fe;
            font-size: 12px;
        }

        .product-dialog-diet-labels {
            margin-top: 18px;
            padding: 14px;
            border: 1px solid #365b4b;
            border-radius: 10px;
            background: #101d18;
        }

        .product-dialog-diet-labels h3 {
            margin: 0 0 10px;
            color: #bbf7d0;
            font-size: 14px;
        }

        .product-dialog-diet-labels ul {
            display: flex;
            flex-wrap: wrap;
            gap: 7px;
            margin: 0;
            padding: 0;
            list-style: none;
        }

        .product-dialog-diet-labels li {
            padding: 6px 9px;
            border: 1px solid #365b4b;
            border-radius: 7px;
            background: #17291f;
            color: #bbf7d0;
            font-size: 12px;
        }

        .product-dialog-actions {
            display: flex;
            justify-content: flex-end;
            margin-top: 22px;
        }

        .product-dialog-close {
            padding: 10px 16px;
            border: 1px solid #51436e;
            border-radius: 8px;
            background: #211735;
            color: #ddd6fe;
            cursor: pointer;
        }

        /* Fallback for browsers without native modal dialog support. */
        .product-dialog.is-fallback-open {
            position: fixed;
            inset: 0;
            z-index: 1000;
            display: block;
            margin: auto;
            box-shadow: 0 0 0 100vmax rgba(0, 0, 0, .78);
        }

        .category-empty,
        .empty,
        .search-empty {
            padding: 18px 15px;
            border: 1px dashed #383047;
            border-radius: 11px;
            color: #9993a8;
            font-size: 13px;
            text-align: center;
        }

        .empty {
            padding: 30px 15px;
        }

        .search-empty {
            display: none;
            margin-top: 15px;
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
            display: inline-block;
            margin-top: 5px;
            padding: 10px 14px;
            border: 1px solid #51436e;
            border-radius: 8px;
            color: #ddd6fe;
            background: #211735;
            font-size: 13px;
            text-decoration: none;
        }

        .back-top {
            display: block;
            width: fit-content;
            margin: 25px auto 0;
            padding: 9px 14px;
            border: 1px solid #302a40;
            border-radius: 20px;
            color: #aaa3ba;
            font-size: 12px;
            text-decoration: none;
        }

        footer {
            margin-top: 30px;
            color: #686276;
            font-size: 11px;
            text-align: center;
        }

        [hidden] {
            display: none !important;
        }

        @media(max-width: 480px) {
            .container {
                padding: 16px 14px 35px;
            }

            .hero {
                padding: 27px 17px;
            }

            .category-nav {
                margin-left: -14px;
                margin-right: -14px;
                padding-left: 14px;
                padding-right: 14px;
            }

            .product-card {
                gap: 10px;
            }

            .product-image {
                width: 82px;
                height: 78px;
                flex-basis: 82px;
            }

            .product-info h3 {
                font-size: 14px;
            }

            .price {
                font-size: 12px;
            }
        }

        @media(prefers-reduced-motion: reduce) {
            html {
                scroll-behavior: auto;
            }

            *,
            *::before,
            *::after {
                transition-duration: .01ms !important;
            }
        }

        /* QMenuFy clean customer menu */
        :root {
            color-scheme: light;
            font-family: Inter, system-ui, -apple-system, sans-serif;
            background: #f7f5f0;
            color: #292720;
        }

        body {
            background: #f7f5f0;
            color: #292720;
        }

        .container {
            width: min(900px, 100%);
            padding: 18px 20px 45px;
        }

        .brand {
            color: #777064;
            font-size: 11px;
            letter-spacing: 2px;
        }

        .languages a {
            border-color: #e5e0d6;
            border-radius: 20px;
            background: #fff;
            color: #777064;
        }

        .languages a.selected {
            border-color: #34312b;
            background: #34312b;
            color: #fff;
        }

        .hero {
            padding: 25px 20px;
            border: 1px solid #eae5dc;
            border-radius: 16px;
            background: #fff;
            box-shadow: 0 6px 24px rgba(45,39,28,.04);
        }

        .restaurant-logo {
            width: 92px;
            height: 92px;
            border-color: #eee9e0;
            border-radius: 50%;
            background: #faf9f6;
        }

        .hero h1 {
            color: #292720;
            font-size: clamp(25px, 6vw, 34px);
        }

        .hero p {
            color: #77736a;
            font-size: 13px;
        }

        .hero .address {
            color: #655f53;
        }

        .menu-heading h2,
        .section-title {
            color: #292720;
        }

        .product-count {
            color: #858075;
        }

        .search-box input {
            border-color: #e6e1d8;
            border-radius: 11px;
            background: #fff;
            color: #292720;
        }

        .search-box input:focus {
            border-color: #9b927f;
        }

        .search-box input::placeholder {
            color: #a39d91;
        }

        .category-nav {
            top: 0;
            margin: 0 -20px 15px;
            padding: 11px 20px;
            border-bottom: 1px solid #e9e4db;
            background: rgba(247,245,240,.97);
            scrollbar-width: none;
        }

        .category-nav::-webkit-scrollbar {
            display: none;
        }

        .category-nav a {
            padding: 8px 13px;
            border: 1px solid #e4dfd5;
            border-radius: 22px;
            background: #fff;
            color: #625d53;
        }

        .category-nav a:hover,
        .category-nav a:focus {
            border-color: #34312b;
            background: #34312b;
            color: #fff;
        }

        .category-section {
            margin-bottom: 24px;
        }

        .section-title {
            border-bottom-color: #e7e1d7;
            font-size: 19px;
        }

        .category-description {
            color: #827c70;
        }

        .product-list {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 13px;
        }

        .product-card {
            display: flex;
            flex-direction: column;
            align-items: stretch;
            gap: 0;
            padding: 0;
            overflow: hidden;
            border: 1px solid #eae5dc;
            border-bottom: 1px solid #eae5dc;
            border-radius: 13px;
            background: #fff;
            box-shadow: 0 5px 18px rgba(45,39,28,.035);
        }

        .product-card:last-child {
            border-bottom: 1px solid #eae5dc;
        }

        .product-image {
            width: 100%;
            height: 168px;
            flex: 0 0 auto;
            object-fit: cover;
            border: 0;
            border-radius: 0;
            background: #eeeae2;
        }

        .product-info {
            padding: 13px 14px 14px;
        }

        .product-info h3 {
            color: #292720;
            font-size: 15px;
        }

        .product-info p {
            color: #817b70;
            font-size: 12px;
        }

        .featured-badge {
            border-color: #e9dfc8;
            background: #f7f1e4;
            color: #78633d;
        }

        .product-dialog {
            border-color: #e6e0d6;
            border-radius: 16px;
            background: #fff;
            color: #292720;
        }

        .product-dialog::backdrop {
            background: rgba(35,32,27,.55);
        }

        .product-dialog h2,
        .product-dialog-price {
            color: #292720;
        }

        .product-dialog-description {
            color: #777064;
        }

        .product-dialog-allergens,
        .product-dialog-diet-labels {
            border-color: #e8e2d8;
            background: #faf8f4;
        }

        .product-dialog-allergens h3 {
            color: #5e574c;
        }

        .product-dialog-allergens li {
            border-color: #e5dfd5;
            background: #fff;
            color: #625d53;
        }

        .product-dialog-close {
            border-color: #34312b;
            background: #34312b;
            color: #fff;
        }

        .back-top {
            color: #655f53;
        }

        @media (max-width: 560px) {
            .container {
                padding: 14px 14px 38px;
            }

            .category-nav {
                margin-left: -14px;
                margin-right: -14px;
                padding-left: 14px;
                padding-right: 14px;
            }

            .product-list {
                grid-template-columns: 1fr;
                gap: 10px;
            }

            .product-card {
                flex-direction: row;
                align-items: center;
                gap: 12px;
                padding: 10px;
            }

            .product-image {
                width: 96px;
                height: 92px;
                flex: 0 0 96px;
                border-radius: 9px;
            }

            .product-info {
                padding: 2px 0;
            }
        }



/* QMenuFy — Clean minimal restaurant menu */
:root {
    color-scheme: light;
    font-family: Inter, system-ui, -apple-system, sans-serif;
    background: #ffffff;
    color: #202124;
}

html {
    scroll-padding-top: 78px;
}

body {
    background: #ffffff;
    color: #202124;
}

.container {
    width: min(720px, 100%);
    padding: 18px 18px 40px;
}

.top {
    margin-bottom: 18px;
}

.brand {
    color: #555b61;
    font-size: 11px;
    letter-spacing: 1.5px;
}

.languages {
    gap: 4px;
}

.languages a {
    padding: 6px 9px;
    border: 1px solid #e8e8e8;
    border-radius: 6px;
    background: #fff;
    color: #666;
}

.languages a.selected {
    border-color: #222;
    background: #222;
    color: #fff;
}

.hero {
    padding: 12px 0 20px;
    border: 0;
    border-radius: 0;
    background: transparent;
    box-shadow: none;
    text-align: left;
}

.restaurant-logo {
    width: 68px;
    height: 68px;
    margin: 0 0 14px;
    border: 0;
    border-radius: 10px;
    background: #f5f5f5;
}

.hero h1 {
    color: #202124;
    font-size: clamp(25px, 6vw, 32px);
    letter-spacing: -0.7px;
}

.hero p {
    margin: 8px 0 0;
    color: #777;
    font-size: 13px;
    line-height: 1.6;
}

.hero .address {
    color: #555;
}

.menu-heading {
    margin: 20px 0 12px;
}

.menu-heading h2 {
    color: #202124;
    font-size: 20px;
}

.product-count {
    color: #888;
}

.search-box {
    margin-bottom: 12px;
}

.search-box input {
    padding: 12px 42px 12px 13px;
    border: 1px solid #e7e7e7;
    border-radius: 8px;
    background: #fafafa;
    color: #202124;
    font-size: 14px;
}

.search-box input:focus {
    border-color: #888;
}

.search-icon {
    color: #777;
}

.category-nav {
    top: 0;
    gap: 18px;
    margin: 0 -18px 14px;
    padding: 12px 18px;
    border: 0;
    border-bottom: 1px solid #eeeeee;
    background: rgba(255,255,255,.97);
    scrollbar-width: none;
}

.category-nav::-webkit-scrollbar {
    display: none;
}

.category-nav a {
    padding: 7px 0;
    border: 0;
    border-bottom: 2px solid transparent;
    border-radius: 0;
    background: transparent;
    color: #666;
    font-size: 13px;
}

.category-nav a:hover,
.category-nav a:focus {
    border-color: #222;
    background: transparent;
    color: #222;
}

.category-section {
    padding-top: 4px;
    margin-bottom: 24px;
}

.section-title {
    margin: 14px 0 10px;
    padding-bottom: 9px;
    border-bottom: 1px solid #eeeeee;
    color: #202124;
    font-size: 18px;
    font-weight: 700;
}

.category-description {
    color: #777;
    font-size: 12px;
}

.product-list {
    display: flex;
    flex-direction: column;
    gap: 0;
}

.product-card {
    display: flex;
    flex-direction: row;
    align-items: center;
    gap: 12px;
    min-width: 0;
    padding: 13px 0;
    border: 0;
    border-bottom: 1px solid #eeeeee;
    border-radius: 0;
    background: transparent;
    box-shadow: none;
    cursor: pointer;
}

.product-card:last-child {
    border-bottom: 0;
}

.product-image {
    width: 76px;
    height: 76px;
    flex: 0 0 76px;
    border: 0;
    border-radius: 8px;
    background: #f3f3f3;
    object-fit: cover;
}

.product-info {
    flex: 1;
    min-width: 0;
    padding: 0;
}

.product-info h3 {
    margin: 0 0 5px;
    color: #202124;
    font-size: 14px;
    font-weight: 650;
    line-height: 1.4;
}

.product-info p {
    display: -webkit-box;
    overflow: hidden;
    -webkit-box-orient: vertical;
    -webkit-line-clamp: 2;
    margin: 0;
    color: #777;
    font-size: 12px;
    line-height: 1.5;
}

.price {
    flex: 0 0 auto;
    color: #202124;
    font-size: 14px;
    font-weight: 700;
}

.featured-badge {
    margin-bottom: 5px;
    padding: 2px 6px;
    border: 0;
    border-radius: 4px;
    background: #f2f2f2;
    color: #555;
    font-size: 10px;
}

.product-dialog {
    border: 1px solid #eeeeee;
    border-radius: 12px;
    background: #fff;
    color: #202124;
}

.product-dialog::backdrop {
    background: rgba(0,0,0,.48);
    backdrop-filter: none;
}

.product-dialog-content {
    padding: 18px;
}

.product-dialog-image {
    border: 0;
    border-radius: 8px;
    background: #f5f5f5;
}

.product-dialog h2,
.product-dialog-price {
    color: #202124;
}

.product-dialog-description {
    color: #666;
}

.product-dialog-allergens,
.product-dialog-diet-labels {
    border: 0;
    border-radius: 8px;
    background: #f7f7f7;
}

.product-dialog-allergens h3,
.product-dialog-diet-labels h3 {
    color: #333;
}

.product-dialog-allergens li {
    border-color: #e5e5e5;
    background: #fff;
    color: #444;
}

.product-dialog-diet-labels li {
    border-color: #dce9df;
    background: #fff;
    color: #356344;
}

.product-dialog-close {
    border-color: #222;
    border-radius: 7px;
    background: #222;
    color: #fff;
}

.contact {
    padding: 16px 0;
    border: 0;
    border-top: 1px solid #eee;
    border-radius: 0;
    background: transparent;
}

.contact h2 {
    color: #222;
}

.contact p {
    color: #666;
}

.contact a {
    border-color: #222;
    border-radius: 7px;
    background: #222;
    color: #fff;
}

.back-top {
    border: 0;
    color: #666;
}

footer {
    color: #999;
}

@media (max-width: 560px) {
    .container {
        padding: 14px 14px 32px;
    }

    .category-nav {
        margin-left: -14px;
        margin-right: -14px;
        padding-left: 14px;
        padding-right: 14px;
    }

    .product-card {
        flex-direction: row;
        gap: 11px;
        padding: 12px 0;
    }

    .product-image {
        width: 68px;
        height: 68px;
        flex-basis: 68px;
    }

    .product-info {
        padding: 0;
    }

    .product-info h3 {
        font-size: 14px;
    }

    .price {
        font-size: 13px;
    }
}

    </style>
</head>
<body>

<main class="container" id="top">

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
        <?php if (!empty($restaurant['logo_path'])): ?>
            <img
                class="restaurant-logo"
                src="<?= menu_e($restaurant['logo_path']) ?>"
                alt="<?= menu_e($restaurant['name']) ?> logo"
                decoding="async"
            >
        <?php endif; ?>

        <h1><?= menu_e($restaurant['name']) ?></h1>

        <?php if (!empty($restaurant['description'])): ?>
            <p><?= nl2br(menu_e($restaurant['description'])) ?></p>
        <?php else: ?>
            <p><?= menu_e($t['welcome']) ?></p>
        <?php endif; ?>

        <?php if (
            !empty($restaurant['show_contact_info']) &&
            !empty($restaurant['address'])
        ): ?>
            <p class="address"><?= menu_e($restaurant['address']) ?></p>
        <?php endif; ?>
    </section>

    <div class="menu-heading">
        <h2><?= menu_e($t['menu']) ?></h2>
        <span class="product-count" id="product-count">
            <?= $totalProducts ?> <?= menu_e($t['products']) ?>
        </span>
    </div>

    <?php if ($totalProducts > 0): ?>
        <div class="search-box">
            <input
                type="search"
                id="menu-search"
                placeholder="<?= menu_e($t['search']) ?>"
                aria-label="<?= menu_e($t['search']) ?>"
                autocomplete="off"
            >
            <span class="search-icon" aria-hidden="true">⌕</span>
        </div>
    <?php endif; ?>

    <?php if (!$groups): ?>
        <div class="empty"><?= menu_e($t['empty']) ?></div>
    <?php else: ?>

        <nav class="category-nav" aria-label="<?= menu_e($t['menu']) ?>">
            <?php foreach ($groups as $group): ?>
                <a href="#<?= menu_e($group['id']) ?>">
                    <?= menu_e($group['name']) ?>
                </a>
            <?php endforeach; ?>
        </nav>

        <div id="menu-groups">
            <?php foreach ($groups as $group): ?>
                <section
                    class="category-section"
                    id="<?= menu_e($group['id']) ?>"
                    data-category
                >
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
                            <?php
                            $emptyText = [
                                'sq' => 'Nuk ka produkte në këtë kategori.',
                                'en' => 'No products in this category yet.',
                                'tr' => 'Bu kategoride henüz ürün yok.',
                                'de' => 'Noch keine Produkte in dieser Kategorie.',
                            ];
                            ?>
                            <?= menu_e($emptyText[$language]) ?>
                        </div>
                    <?php else: ?>
                        <div class="product-list">
                            <?php foreach ($group['products'] as $product): ?>
                                <?php
                                $formattedPrice = number_format(
                                    (float) $product['price'],
                                    $priceDecimals,
                                    $priceSeparators['decimal'],
                                    $priceSeparators['thousands']
                                );

                                $displayPrice = ($restaurant['currency_position'] ?? 'after') === 'before'
                                    ? $currencySymbol . ' ' . $formattedPrice
                                    : $formattedPrice . ' ' . $currencySymbol;
                                ?>
                                <article
                                    class="product-card"
                                    data-product
                                    role="button"
                                    tabindex="0"
                                    aria-haspopup="dialog"
                                    data-name="<?= menu_e($product['name']) ?>"
                                    data-description="<?= menu_e($product['description'] ?? '') ?>"
                                    data-ingredients="<?= menu_e($product['ingredients'] ?? '') ?>"
                                    data-price="<?= menu_e($displayPrice) ?>"
                                    data-allergens="<?= menu_e(
                                        implode(',', $product['allergens'] ?? [])
                                    ) ?>"
                                    data-diet-labels="<?= menu_e(
                                        implode(',', $product['diet_labels'] ?? [])
                                    ) ?>"
                                    data-image="<?= menu_e(
                                        (string) ($product['image_path'] ?? '')
                                    ) ?>"
                                    data-search="<?= menu_e(
                                        mb_strtolower(
                                            $product['name'] . ' ' .
                                            ($product['description'] ?? '') . ' ' .
                                            ($product['ingredients'] ?? ''),
                                            'UTF-8'
                                        )
                                    ) ?>"
                                >
                                    <?php if (!empty($product['image_path'])): ?>
                                        <img
                                            class="product-image"
                                            src="<?= menu_e($product['image_path']) ?>"
                                            alt="<?= menu_e($product['name']) ?>"
                                            loading="lazy"
                                            decoding="async"
                                        >
                                    <?php endif; ?>

                                    <div class="product-info">
                                        <?php if ((int) $product['is_featured'] === 1): ?>
                                            <span class="featured-badge">
                                                ★ <?= menu_e($featuredLabels[$language]) ?>
                                            </span>
                                        <?php endif; ?>
                                        <h3><?= menu_e($product['name']) ?></h3>

                                        <?php if (!empty($product['description'])): ?>
                                            <p><?= menu_e($product['description']) ?></p>
                                        <?php endif; ?>
                                    </div>

                                    <div class="price">
                                        <?= menu_e($displayPrice) ?>
                                    </div>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </section>
            <?php endforeach; ?>
        </div>

        <div class="search-empty" id="search-empty">
            <?= menu_e($t['search_empty']) ?>
        </div>
    <?php endif; ?>

    <dialog
        class="product-dialog"
        id="product-dialog"
        aria-labelledby="product-dialog-title"
    >
        <div class="product-dialog-content">
            <img
                class="product-dialog-image"
                id="product-dialog-image"
                alt=""
                hidden
            >

            <h2 id="product-dialog-title"></h2>

            <p
                class="product-dialog-description"
                id="product-dialog-description"
                hidden
            ></p>

            <section
                class="product-dialog-ingredients"
                id="product-dialog-ingredients-section"
                hidden
            >
                <h3><?= menu_e($t['ingredients']) ?></h3>
                <p id="product-dialog-ingredients"></p>
            </section>

            <div
                class="product-dialog-price"
                id="product-dialog-price"
            ></div>

            <section
                class="product-dialog-allergens"
                id="product-dialog-allergens-section"
                hidden
            >
                <h3><?= menu_e([
                    'sq' => 'Alergjenët',
                    'en' => 'Allergens',
                    'tr' => 'Alerjenler',
                    'de' => 'Allergene',
                ][$language]) ?></h3>
                <ul id="product-dialog-allergens"></ul>
            </section>

            <section
                class="product-dialog-diet-labels"
                id="product-dialog-diet-section"
                hidden
            >
                <h3><?= menu_e($dietLabelTranslations[$language]['heading']) ?></h3>
                <ul id="product-dialog-diet-labels"></ul>
            </section>

            <div class="product-dialog-actions">
                <button
                    class="product-dialog-close"
                    id="product-dialog-close"
                    type="button"
                ><?= menu_e($t['close']) ?></button>
            </div>
        </div>
    </dialog>

    <?php if (
        !empty($restaurant['show_contact_info']) &&
        !empty($restaurant['phone'])
    ): ?>
        <section class="contact">
            <h2><?= menu_e($t['contact']) ?></h2>
            <p><?= menu_e($restaurant['phone']) ?></p>
            <a href="tel:<?= menu_e($restaurant['phone']) ?>">
                <?= menu_e($t['call']) ?>
            </a>
        </section>
    <?php endif; ?>

    <a class="back-top" href="#top">↑ <?= menu_e($t['menu']) ?></a>

    <footer>
        <?= menu_e($restaurant['name']) ?> · QMenuFy
    </footer>

</main>

<script>
(function () {
    'use strict';

    const search = document.getElementById('menu-search');

    if (!search) {
        return;
    }

    const products = Array.from(
        document.querySelectorAll('[data-product]')
    );

    const categories = Array.from(
        document.querySelectorAll('[data-category]')
    );

    const count = document.getElementById('product-count');
    const empty = document.getElementById('search-empty');

    const productLabel = <?= json_encode(
        $t['products'],
        JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
    ) ?>;

    const normalize = function (value) {
        let normalized = String(value || '').toLocaleLowerCase();

        if (typeof normalized.normalize === 'function') {
            normalized = normalized.normalize('NFD');
            normalized = normalized.replace(/[\u0300-\u036f]/g, '');
        }

        return normalized.trim();
    };

    search.addEventListener('input', function () {
        const query = normalize(search.value);
        let visibleCount = 0;

        products.forEach(function (product) {
            const content = normalize(
                product.getAttribute('data-search') || ''
            );

            const visible = content.indexOf(query) !== -1;

            product.hidden = !visible;

            if (visible) {
                visibleCount++;
            }
        });

        categories.forEach(function (category) {
            const categoryProducts = Array.from(
                category.querySelectorAll('[data-product]')
            );

            const hasVisibleProduct = categoryProducts.some(
                function (product) {
                    return !product.hidden;
                }
            );

            const originallyEmpty = categoryProducts.length === 0;

            category.hidden = query !== '' &&
                !hasVisibleProduct &&
                !originallyEmpty;
        });

        if (count) {
            count.textContent = visibleCount + ' ' + productLabel;
        }

        if (empty) {
            empty.style.display =
                query !== '' && visibleCount === 0
                    ? 'block'
                    : 'none';
        }
    });
})();
</script>

<script>
(function () {
    'use strict';

    const dialog = document.getElementById('product-dialog');
    const title = document.getElementById('product-dialog-title');
    const description = document.getElementById('product-dialog-description');
    const ingredientsSection = document.getElementById(
        'product-dialog-ingredients-section'
    );
    const ingredientsText = document.getElementById(
        'product-dialog-ingredients'
    );
    const price = document.getElementById('product-dialog-price');
    const image = document.getElementById('product-dialog-image');
    const closeButton = document.getElementById('product-dialog-close');
    const allergenSection = document.getElementById(
        'product-dialog-allergens-section'
    );
    const allergenList = document.getElementById(
        'product-dialog-allergens'
    );
    const dietSection = document.getElementById(
        'product-dialog-diet-section'
    );
    const dietList = document.getElementById(
        'product-dialog-diet-labels'
    );

    const dietLabels = <?= json_encode(
        array_diff_key(
            $dietLabelTranslations[$language],
            ['heading' => true]
        ),
        JSON_UNESCAPED_UNICODE |
        JSON_HEX_TAG |
        JSON_HEX_AMP |
        JSON_HEX_APOS |
        JSON_HEX_QUOT
    ) ?>;

    const allergenLabels = <?= json_encode(
        $allergenLabels[$language],
        JSON_UNESCAPED_UNICODE |
        JSON_HEX_TAG |
        JSON_HEX_AMP |
        JSON_HEX_APOS |
        JSON_HEX_QUOT
    ) ?>;

    if (
        !dialog ||
        !title ||
        !description ||
        !ingredientsSection ||
        !ingredientsText ||
        !price ||
        !image ||
        !closeButton ||
        !allergenSection ||
        !allergenList ||
        !dietSection ||
        !dietList
    ) {
        return;
    }

    let lastTrigger = null;

    function closeProductDialog() {
        if (
            typeof dialog.close === 'function' &&
            !dialog.classList.contains('is-fallback-open')
        ) {
            dialog.close();
            return;
        }

        dialog.removeAttribute('open');
        dialog.classList.remove('is-fallback-open');
        dialog.removeAttribute('aria-modal');

        if (lastTrigger && typeof lastTrigger.focus === 'function') {
            lastTrigger.focus();
        }
    }

    function openProduct(card) {
        lastTrigger = card;

        title.textContent = card.dataset.name || '';
        description.textContent = card.dataset.description || '';
        description.hidden = description.textContent.trim() === '';

        ingredientsText.textContent = card.dataset.ingredients || '';
        ingredientsSection.hidden =
            ingredientsText.textContent.trim() === '';

        price.textContent = card.dataset.price || '';

        while (allergenList.firstChild) {
            allergenList.removeChild(allergenList.firstChild);
        }

        const allergenCodes = (card.dataset.allergens || '')
            .split(',')
            .filter(function (code) {
                return Object.prototype.hasOwnProperty.call(
                    allergenLabels,
                    code
                );
            });

        allergenCodes.forEach(function (code) {
            const item = document.createElement('li');
            item.textContent = allergenLabels[code];
            allergenList.appendChild(item);
        });

        allergenSection.hidden = allergenCodes.length === 0;

        while (dietList.firstChild) {
            dietList.removeChild(dietList.firstChild);
        }

        const dietCodes = (card.dataset.dietLabels || '')
            .split(',')
            .filter(function (code) {
                return Object.prototype.hasOwnProperty.call(
                    dietLabels,
                    code
                );
            });

        dietCodes.forEach(function (code) {
            const item = document.createElement('li');
            item.textContent = dietLabels[code];
            dietList.appendChild(item);
        });

        dietSection.hidden = dietCodes.length === 0;

        const imagePath = card.dataset.image || '';

        if (imagePath !== '') {
            image.decoding = 'async';
            image.src = imagePath;
            image.alt = card.dataset.name || '';
            image.hidden = false;
        } else {
            image.removeAttribute('src');
            image.alt = '';
            image.hidden = true;
        }

        if (typeof dialog.showModal === 'function') {
            dialog.showModal();
        } else {
            dialog.setAttribute('role', 'dialog');
            dialog.setAttribute('aria-modal', 'true');
            dialog.classList.add('is-fallback-open');
            dialog.setAttribute('open', '');
            closeButton.focus();
        }
    }

    document.querySelectorAll('[data-product]').forEach(function (card) {
        card.addEventListener('click', function () {
            openProduct(card);
        });

        card.addEventListener('keydown', function (event) {
            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                openProduct(card);
            }
        });
    });

    closeButton.addEventListener('click', function () {
        closeProductDialog();
    });

    dialog.addEventListener('click', function (event) {
        if (event.target === dialog) {
            closeProductDialog();
        }
    });

    dialog.addEventListener('keydown', function (event) {
        if (
            event.key === 'Escape' &&
            dialog.classList.contains('is-fallback-open')
        ) {
            event.preventDefault();
            closeProductDialog();
        }
    });

    dialog.addEventListener('close', function () {
        if (lastTrigger && typeof lastTrigger.focus === 'function') {
            lastTrigger.focus();
        }
    });
})();
</script>

</body>
</html>
