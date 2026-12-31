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
        'restaurant_menu' => 'MENU E RESTORANTIT',
        'categories' => 'Kategoritë',
        'category_aria' => 'Kategoritë e menusë',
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
        'restaurant_menu' => 'RESTAURANT MENU',
        'categories' => 'Categories',
        'category_aria' => 'Menu categories',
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
        'restaurant_menu' => 'RESTORAN MENÜSÜ',
        'categories' => 'Kategoriler',
        'category_aria' => 'Menü kategorileri',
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
        'restaurant_menu' => 'RESTAURANTMENÜ',
        'categories' => 'Kategorien',
        'category_aria' => 'Menükategorien',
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
        'category_image' => null,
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
                'category_image' => null,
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

    if (
        $groups[$key]['category_image'] === null &&
        !empty($product['image_path'])
    ) {
        $groups[$key]['category_image'] = $product['image_path'];
    }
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
    --bg: #09090f;
    --panel: #11101a;
    --panel-2: #171323;
    --panel-3: #1c172b;
    --border: #29253a;
    --border-hover: #51436e;
    --purple: #a78bfa;
    --purple-strong: #8b5cf6;
    --text: #f5f3ff;
    --muted: #aaa3ba;
    --soft: #777087;
    --success: #42c995;
    --radius: 17px;
    font-family: Inter, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
}

* { box-sizing: border-box; }

html {
    min-width: 320px;
    scroll-behavior: smooth;
    background: var(--bg);
}

body {
    margin: 0;
    min-height: 100vh;
    color: var(--text);
    background:
        radial-gradient(ellipse at 50% -15%, rgba(88, 54, 145, .24), transparent 43%),
        radial-gradient(ellipse at 100% 35%, rgba(74, 48, 120, .09), transparent 34%),
        var(--bg);
    font-size: 14px;
    line-height: 1.6;
    -webkit-font-smoothing: antialiased;
}

body, button, input { font-family: inherit; }
button, a { -webkit-tap-highlight-color: transparent; }
a { color: inherit; }

[hidden] { display: none !important; }

.menu-shell {
    width: min(1040px, calc(100% - 40px));
    margin: 0 auto;
    padding: 22px 0 45px;
}

/* Brand bar */
.top {
    min-height: 58px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    padding: 0 0 17px;
    border-bottom: 1px solid rgba(255,255,255,.07);
}

.brand {
    display: inline-flex;
    align-items: center;
    gap: 9px;
    color: #f5f3ff;
    font-size: 19px;
    font-weight: 850;
    letter-spacing: -.8px;
}

.brand::before {
    content: "";
    width: 9px;
    height: 9px;
    border-radius: 3px;
    background: var(--purple);
    box-shadow: 0 0 18px rgba(167,139,250,.75);
    transform: rotate(45deg);
}

.languages {
    display: flex;
    align-items: center;
    justify-content: flex-end;
    flex-wrap: wrap;
    gap: 5px;
}

.languages a {
    min-width: 37px;
    padding: 7px 9px;
    border: 1px solid transparent;
    border-radius: 8px;
    color: var(--muted);
    font-size: 10px;
    font-weight: 800;
    text-align: center;
    text-decoration: none;
    transition: .2s ease;
}

.languages a:hover,
.languages a.selected {
    border-color: rgba(167,139,250,.35);
    color: #e9ddff;
    background: rgba(139,92,246,.13);
}

/* Restaurant identity */
.restaurant-header {
    position: relative;
    display: grid;
    grid-template-columns: 104px minmax(0,1fr);
    align-items: center;
    gap: 24px;
    margin: 30px 0 34px;
    padding: 29px;
    overflow: hidden;
    border: 1px solid var(--border);
    border-radius: 22px;
    background:
        radial-gradient(ellipse at 90% 0%, rgba(139,92,246,.18), transparent 48%),
        linear-gradient(135deg, #171323, #100f18 75%);
    box-shadow: 0 22px 65px rgba(0,0,0,.22);
}

.restaurant-header::after {
    position: absolute;
    right: -70px;
    bottom: -125px;
    width: 260px;
    height: 260px;
    border: 1px solid rgba(167,139,250,.12);
    border-radius: 50%;
    content: "";
    pointer-events: none;
}

.restaurant-logo,
.restaurant-logo-placeholder {
    position: relative;
    z-index: 1;
    display: flex;
    width: 104px;
    height: 104px;
    align-items: center;
    justify-content: center;
    border: 1px solid rgba(167,139,250,.3);
    border-radius: 19px;
    background: linear-gradient(145deg, #29203e, #171323);
    color: var(--purple);
    object-fit: cover;
    font-size: 38px;
    font-weight: 850;
    box-shadow: 0 10px 30px rgba(0,0,0,.25);
}

.restaurant-copy { position: relative; z-index: 1; min-width: 0; }

.restaurant-eyebrow {
    margin: 0 0 7px;
    color: var(--purple);
    font-size: 10px;
    font-weight: 850;
    letter-spacing: 2px;
}

.restaurant-header h1 {
    margin: 0;
    color: var(--text);
    font-size: clamp(25px, 4vw, 37px);
    font-weight: 850;
    line-height: 1.15;
    letter-spacing: -1.5px;
    overflow-wrap: anywhere;
}

.restaurant-description {
    max-width: 680px;
    margin: 10px 0 0;
    color: var(--muted);
    font-size: 13px;
    line-height: 1.75;
}

.restaurant-meta {
    display: flex;
    flex-wrap: wrap;
    gap: 9px 18px;
    margin-top: 16px;
    color: #c4bbd5;
    font-size: 11px;
}

.restaurant-meta span,
.restaurant-meta a {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    color: #c4bbd5;
    text-decoration: none;
}

.restaurant-meta span::before { content: "⌖"; color: var(--purple); }
.restaurant-meta a::before { content: "↗"; color: var(--purple); }

/* Menu heading and search */
.menu-heading {
    display: flex;
    align-items: flex-end;
    justify-content: space-between;
    gap: 15px;
    margin: 0 0 17px;
}

.menu-heading h2 {
    margin: 0;
    color: var(--text);
    font-size: 25px;
    font-weight: 820;
    letter-spacing: -.9px;
}

.product-count {
    padding: 6px 10px;
    border: 1px solid var(--border);
    border-radius: 8px;
    color: var(--purple);
    background: rgba(139,92,246,.08);
    font-size: 10px;
    font-weight: 800;
    white-space: nowrap;
}

.search-box {
    position: relative;
    margin: 0 0 23px;
}

.search-box input {
    display: block;
    width: 100%;
    height: 49px;
    padding: 0 48px 0 17px;
    outline: none;
    border: 1px solid var(--border);
    border-radius: 11px;
    color: var(--text);
    background: rgba(17,16,26,.92);
    font-size: 13px;
    transition: .2s ease;
}

.search-box input::placeholder { color: var(--soft); }

.search-box input:focus {
    border-color: var(--purple-strong);
    box-shadow: 0 0 0 3px rgba(139,92,246,.12);
}

.search-icon {
    position: absolute;
    top: 50%;
    right: 17px;
    color: var(--purple);
    font-size: 22px;
    transform: translateY(-50%);
    pointer-events: none;
}

/* Main menu layout */
.menu-layout {
    display: grid;
    grid-template-columns: 220px minmax(0,1fr);
    align-items: start;
    gap: 23px;
}

.category-overview {
    position: sticky;
    top: 18px;
    padding: 12px;
    border: 1px solid var(--border);
    border-radius: 14px;
    background: rgba(17,16,26,.92);
}

.category-overview-label {
    margin: 3px 9px 10px;
    color: var(--soft);
    font-size: 9px;
    font-weight: 850;
    letter-spacing: 1.7px;
    text-transform: uppercase;
}

.category-grid {
    display: flex;
    flex-direction: column;
    gap: 5px;
}

.category-tile {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 9px;
    min-height: 43px;
    padding: 10px 11px;
    border: 1px solid transparent;
    border-radius: 9px;
    color: #b9b1c9;
    background: transparent;
    font-size: 12px;
    font-weight: 650;
    text-decoration: none;
    transition: .18s ease;
}

.category-tile::after {
    content: "›";
    color: #716987;
    font-size: 19px;
    line-height: 1;
}

.category-tile:hover {
    color: #fff;
    background: rgba(255,255,255,.035);
}

.category-tile.active {
    border-color: rgba(167,139,250,.24);
    color: #eee8ff;
    background: linear-gradient(100deg, rgba(139,92,246,.19), rgba(139,92,246,.06));
}

.category-tile.active::after { color: var(--purple); }

.menu-content {
    min-width: 0;
    padding: 21px;
    border: 1px solid var(--border);
    border-radius: 15px;
    background: linear-gradient(150deg, rgba(19,17,29,.98), rgba(14,13,21,.98));
    box-shadow: 0 16px 45px rgba(0,0,0,.15);
}

.category-section { min-width: 0; }

.category-title-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding-bottom: 16px;
    border-bottom: 1px solid var(--border);
}

.category-title-row h2 {
    margin: 0;
    color: var(--text);
    font-size: 21px;
    font-weight: 820;
    letter-spacing: -.7px;
    overflow-wrap: anywhere;
}

.category-title-row span {
    color: var(--soft);
    font-size: 10px;
    white-space: nowrap;
}

.category-description {
    margin: 13px 0 3px;
    color: var(--muted);
    font-size: 12px;
    line-height: 1.7;
}

.category-empty,
.empty {
    margin-top: 15px;
    padding: 25px;
    border: 1px dashed var(--border-hover);
    border-radius: 11px;
    color: var(--muted);
    text-align: center;
}

/* Product rows */
.product-list { display: flex; flex-direction: column; }

.product-card {
    display: grid;
    grid-template-columns: 104px minmax(0,1fr);
    align-items: center;
    gap: 17px;
    min-width: 0;
    padding: 17px 0;
    border-bottom: 1px solid rgba(255,255,255,.065);
    cursor: pointer;
    transition: background .18s ease;
}

.product-card:last-child { border-bottom: 0; }
.product-card:hover .product-info h3 { color: var(--purple); }

.product-media {
    width: 104px;
    height: 91px;
    overflow: hidden;
    border: 1px solid var(--border);
    border-radius: 12px;
    background: linear-gradient(145deg, #211a31, #15121f);
}

.product-media img {
    display: block;
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform .3s ease;
}

.product-card:hover .product-media img { transform: scale(1.045); }

.product-media-placeholder {
    display: flex;
    width: 100%;
    height: 100%;
    align-items: center;
    justify-content: center;
    color: rgba(167,139,250,.75);
    font-size: 27px;
    font-weight: 850;
}

.product-content { min-width: 0; }

.product-topline {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 14px;
}

.product-info { min-width: 0; }

.product-info h3 {
    margin: 0;
    color: #f1edfa;
    font-size: 14px;
    font-weight: 760;
    line-height: 1.4;
    transition: color .18s ease;
    overflow-wrap: anywhere;
}

.product-info p {
    display: -webkit-box;
    margin: 5px 0 0;
    overflow: hidden;
    color: #9991a9;
    font-size: 11px;
    line-height: 1.65;
    -webkit-box-orient: vertical;
    -webkit-line-clamp: 2;
}

.price {
    flex: 0 0 auto;
    padding: 6px 9px;
    border: 1px solid rgba(167,139,250,.23);
    border-radius: 8px;
    color: #d9caff;
    background: rgba(139,92,246,.10);
    font-size: 12px;
    font-weight: 850;
    white-space: nowrap;
}

.featured-badge {
    display: inline-flex;
    margin-bottom: 5px;
    color: #c5a9ff;
    font-size: 9px;
    font-weight: 850;
    letter-spacing: .4px;
}

/* Product detail */
.product-dialog {
    width: min(470px, calc(100% - 28px));
    max-width: 470px;
    max-height: min(88vh, 760px);
    padding: 0;
    overflow: auto;
    border: 1px solid var(--border-hover);
    border-radius: 18px;
    color: var(--text);
    background: #12101b;
    box-shadow: 0 25px 100px rgba(0,0,0,.65);
}

.product-dialog::backdrop { background: rgba(4,3,8,.82); backdrop-filter: blur(5px); }

/* Accessible fallback for browsers without native dialog.showModal(). */
.product-dialog.is-fallback-open {
    position: fixed;
    inset: 50% auto auto 50%;
    z-index: 1000;
    display: block;
    transform: translate(-50%, -50%);
    max-width: min(470px, calc(100% - 28px));
    max-height: min(88vh, 760px);
    box-shadow:
        0 0 0 100vmax rgba(4,3,8,.82),
        0 25px 100px rgba(0,0,0,.65);
}


.product-dialog-content { padding: 23px; }

.product-dialog-image {
    display: block;
    width: 100%;
    max-height: 240px;
    margin-bottom: 19px;
    border-radius: 12px;
    object-fit: cover;
}

.product-dialog-content h2 {
    margin: 0 0 9px;
    color: var(--text);
    font-size: 22px;
    font-weight: 830;
    line-height: 1.3;
}

.product-dialog-description,
.product-dialog-ingredients p {
    color: var(--muted);
    font-size: 12px;
    line-height: 1.75;
}

.product-dialog-content section { margin-top: 18px; }

.product-dialog-content section h3 {
    margin: 0 0 8px;
    color: var(--purple);
    font-size: 10px;
    font-weight: 850;
    letter-spacing: 1px;
    text-transform: uppercase;
}

.product-dialog-content ul {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    margin: 0;
    padding: 0;
    list-style: none;
}

.product-dialog-content li {
    padding: 6px 9px;
    border: 1px solid var(--border);
    border-radius: 7px;
    color: #c9c0d8;
    background: var(--panel-2);
    font-size: 10px;
}

.product-dialog-price {
    margin-top: 17px;
    color: #d8c6ff;
    font-size: 19px;
    font-weight: 850;
}

.product-dialog-actions { margin-top: 22px; }

.product-dialog-close {
    width: 100%;
    min-height: 45px;
    border: 1px solid rgba(167,139,250,.4);
    border-radius: 9px;
    color: #f4edff;
    background: linear-gradient(110deg, #7045c7, #8b5cf6);
    font-size: 12px;
    font-weight: 800;
    cursor: pointer;
}

.contact {
    margin-top: 25px;
    padding: 22px;
    border: 1px solid var(--border);
    border-radius: 14px;
    background: var(--panel);
    text-align: center;
}

.contact h2 { margin: 0 0 5px; font-size: 16px; font-weight: 800; }
.contact p { color: var(--muted); font-size: 12px; }

.contact a {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-height: 40px;
    margin-top: 5px;
    padding: 0 17px;
    border: 1px solid rgba(167,139,250,.35);
    border-radius: 8px;
    color: #eee6ff;
    background: rgba(139,92,246,.15);
    font-size: 11px;
    font-weight: 800;
    text-decoration: none;
}

.search-empty {
    display: none;
    margin-top: 15px;
    padding: 20px;
    border: 1px dashed var(--border-hover);
    border-radius: 10px;
    color: var(--muted);
    text-align: center;
}

.back-top {
    position: fixed;
    right: 20px;
    bottom: 20px;
    z-index: 30;
    display: flex;
    width: 43px;
    height: 43px;
    align-items: center;
    justify-content: center;
    border: 1px solid var(--border-hover);
    border-radius: 12px;
    color: var(--purple);
    background: rgba(17,16,26,.94);
    font-size: 20px;
    text-decoration: none;
    box-shadow: 0 8px 25px rgba(0,0,0,.3);
    backdrop-filter: blur(12px);
}

footer {
    padding: 22px 0 4px;
    color: var(--soft);
    font-size: 10px;
    text-align: center;
}

footer a {
    color: #c4b0ff;
    font-weight: 850;
    letter-spacing: .2px;
    text-decoration: none;
}

@media (max-width: 700px) {
    .menu-shell { width: min(100% - 28px, 560px); padding-top: 14px; }
    .restaurant-header { grid-template-columns: 76px minmax(0,1fr); gap: 16px; padding: 20px; margin: 21px 0 27px; border-radius: 17px; }
    .restaurant-logo, .restaurant-logo-placeholder { width: 76px; height: 76px; border-radius: 14px; font-size: 29px; }
    .restaurant-header h1 { font-size: 25px; }
    .restaurant-description { font-size: 12px; }
    .menu-layout { display: block; }
    .category-overview { position: static; margin-bottom: 12px; padding: 9px; overflow: hidden; }
    .category-overview-label { margin: 2px 7px 7px; }
    .category-grid { flex-direction: row; gap: 6px; overflow-x: auto; padding-bottom: 2px; scrollbar-width: none; }
    .category-grid::-webkit-scrollbar { display: none; }
    .category-tile { flex: 0 0 auto; min-height: 37px; padding: 8px 12px; border-color: var(--border); white-space: nowrap; font-size: 11px; }
    .category-tile::after { display: none; }
    .menu-content { padding: 16px; }
    .category-title-row h2 { font-size: 19px; }
}

@media (max-width: 430px) {
    .menu-shell { width: calc(100% - 22px); }
    .top { min-height: 49px; }
    .brand { font-size: 17px; }
    .languages { gap: 2px; }
    .languages a { min-width: 31px; padding: 6px 5px; font-size: 9px; }
    .restaurant-header { grid-template-columns: 62px minmax(0,1fr); gap: 13px; padding: 16px; }
    .restaurant-logo, .restaurant-logo-placeholder { width: 62px; height: 62px; border-radius: 12px; font-size: 24px; }
    .restaurant-header h1 { font-size: 22px; letter-spacing: -.8px; }
    .restaurant-eyebrow { font-size: 8px; }
    .restaurant-meta { gap: 7px 12px; font-size: 10px; }
    .menu-heading h2 { font-size: 22px; }
    .product-card { grid-template-columns: 83px minmax(0,1fr); gap: 11px; padding: 14px 0; }
    .product-media { width: 83px; height: 79px; border-radius: 9px; }
    .product-info h3 { font-size: 12px; }
    .product-info p { font-size: 10px; -webkit-line-clamp: 2; }
    .price { padding: 5px 7px; font-size: 10px; }
    .product-topline { gap: 7px; }
    .menu-content { padding: 13px; }
    .category-title-row h2 { font-size: 17px; }
}

@media (prefers-reduced-motion: reduce) {
    *, *::before, *::after {
        scroll-behavior: auto !important;
        transition-duration: .01ms !important;
    }
}
</style>
</head>
<body>



<main class="menu-shell" id="top">

    <header class="top">
        <div class="brand"><?= menu_e($restaurant['name']) ?></div>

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

    <section class="restaurant-header">
        <?php if (!empty($restaurant['logo_path'])): ?>
            <img
                class="restaurant-logo"
                src="<?= menu_e($restaurant['logo_path']) ?>"
                alt="<?= menu_e($restaurant['name']) ?> logo"
                decoding="async"
            >
        <?php else: ?>
            <div class="restaurant-logo-placeholder" aria-hidden="true">
                <?= menu_e(mb_strtoupper(mb_substr($restaurant['name'], 0, 1, 'UTF-8'), 'UTF-8')) ?>
            </div>
        <?php endif; ?>

        <div class="restaurant-copy">
            <p class="restaurant-eyebrow"><?= menu_e($t['restaurant_menu']) ?></p>
            <h1><?= menu_e($restaurant['name']) ?></h1>

            <?php if (!empty($restaurant['description'])): ?>
                <p class="restaurant-description">
                    <?= nl2br(menu_e($restaurant['description'])) ?>
                </p>
            <?php else: ?>
                <p class="restaurant-description"><?= menu_e($t['welcome']) ?></p>
            <?php endif; ?>

            <?php if (!empty($restaurant['show_contact_info'])): ?>
                <div class="restaurant-meta">
                    <?php if (!empty($restaurant['address'])): ?>
                        <span><?= menu_e($restaurant['address']) ?></span>
                    <?php endif; ?>

                    <?php if (!empty($restaurant['phone'])): ?>
                        <a href="tel:<?= menu_e($restaurant['phone']) ?>">
                            <?= menu_e($restaurant['phone']) ?>
                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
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

        <div class="menu-layout">
            <section class="category-overview" aria-label="<?= menu_e($t['category_aria']) ?>">
                <p class="category-overview-label"><?= menu_e($t['categories']) ?></p>
                <div class="category-grid" role="tablist">
                    <?php foreach ($groups as $index => $group): ?>
                        <a
                            class="category-tile<?= $index === array_key_first($groups) ? ' active' : '' ?>"
                            href="#<?= menu_e($group['id']) ?>"
                            data-category-link
                            role="tab"
                            aria-selected="<?= $index === array_key_first($groups) ? 'true' : 'false' ?>"
                        ><?= menu_e($group['name']) ?></a>
                    <?php endforeach; ?>
                </div>
            </section>

            <div class="menu-content" id="menu-groups">
                <?php $firstGroup = true; ?>
                <?php foreach ($groups as $group): ?>
                    <section
                        class="category-section<?= $firstGroup ? ' active' : '' ?>"
                        id="<?= menu_e($group['id']) ?>"
                        data-category
                        <?= $firstGroup ? '' : 'hidden' ?>
                    >
                        <div class="category-title-row">
                            <h2><?= menu_e($group['name']) ?></h2>
                            <span><?= count($group['products']) ?> <?= menu_e($t['products']) ?></span>
                        </div>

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
                                <?= menu_e($emptyText[$language] ?? $emptyText['en']) ?>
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

                                    $hasImage = !empty($restaurant['show_product_images'])
                                        && !empty($product['image_path']);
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
                                        data-allergens="<?= menu_e(implode(',', $product['allergens'] ?? [])) ?>"
                                        data-diet-labels="<?= menu_e(implode(',', $product['diet_labels'] ?? [])) ?>"
                                        data-image="<?= menu_e($hasImage ? (string) $product['image_path'] : '') ?>"
                                        data-search="<?= menu_e(mb_strtolower(
                                            $product['name'] . ' ' .
                                            ($product['description'] ?? '') . ' ' .
                                            ($product['ingredients'] ?? ''),
                                            'UTF-8'
                                        )) ?>"
                                    >
                                        <?php if ($hasImage): ?>
                                            <div class="product-media">
                                                <img
                                                    src="<?= menu_e($product['image_path']) ?>"
                                                    alt="<?= menu_e($product['name']) ?>"
                                                    loading="lazy"
                                                    decoding="async"
                                                >
                                            </div>
                                        <?php endif; ?>

                                        <div class="product-content">
                                            <div class="product-topline">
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
                                                <div class="price"><?= menu_e($displayPrice) ?></div>
                                            </div>
                                        </div>
                                    </article>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </section>
                    <?php $firstGroup = false; ?>
                <?php endforeach; ?>
            </div>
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

    <a class="back-top" href="#top" aria-label="Back to top">↑</a>

    <footer>
        <a href="https://qmenufy.com" target="_blank" rel="noopener noreferrer">QMenuFy</a>
    </footer>

</main>


<script>
(function () {
    'use strict';

    const search = document.getElementById('menu-search');
    const products = Array.from(document.querySelectorAll('[data-product]'));
    const categories = Array.from(document.querySelectorAll('[data-category]'));
    const links = Array.from(document.querySelectorAll('[data-category-link]'));
    const count = document.getElementById('product-count');
    const empty = document.getElementById('search-empty');

    const productLabel = <?= json_encode(
        $t['products'],
        JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
    ) ?>;

    function normalize(value) {
        let result = String(value || '').toLocaleLowerCase();
        if (typeof result.normalize === 'function') {
            result = result.normalize('NFD').replace(/[\u0300-\u036f]/g, '');
        }
        return result.trim();
    }

    function activateCategory(id, updateHash) {
        let selected = false;

        categories.forEach(function (category) {
            const active = category.id === id;
            category.classList.toggle('active', active);
            category.hidden = !active;
            if (active) selected = true;
        });

        links.forEach(function (link) {
            const active = link.getAttribute('href') === '#' + id;
            link.classList.toggle('active', active);
            link.setAttribute('aria-selected', active ? 'true' : 'false');
            if (active) {
                link.setAttribute('aria-current', 'true');
                link.scrollIntoView({
                    behavior: 'smooth',
                    block: 'nearest',
                    inline: 'center'
                });
            } else {
                link.removeAttribute('aria-current');
            }
        });

        if (selected && updateHash && history.replaceState) {
            history.replaceState(null, '', '#' + id);
        }
        return selected;
    }

    links.forEach(function (link) {
        link.addEventListener('click', function (event) {
            event.preventDefault();
            const id = (link.getAttribute('href') || '').slice(1);
            if (search && search.value.trim() !== '') {
                search.value = '';
                filterProducts();
            }
            activateCategory(id, true);
        });
    });

    function filterProducts() {
        const query = normalize(search ? search.value : '');
        let visibleCount = 0;

        products.forEach(function (product) {
            const content = normalize(product.getAttribute('data-search') || '');
            const visible = content.indexOf(query) !== -1;
            product.hidden = !visible;
            if (visible) visibleCount++;
        });

        categories.forEach(function (category) {
            const matching = Array.from(
                category.querySelectorAll('[data-product]')
            ).some(function (item) {
                return !item.hidden;
            });
            category.dataset.hasMatches = matching ? '1' : '0';
        });

        links.forEach(function (link) {
            const id = (link.getAttribute('href') || '').slice(1);
            const category = document.getElementById(id);
            link.hidden = query !== '' &&
                !(category && category.dataset.hasMatches === '1');
        });

        if (query !== '') {
            const firstMatch = categories.find(function (category) {
                return category.dataset.hasMatches === '1';
            });
            if (firstMatch) {
                activateCategory(firstMatch.id, false);
            } else {
                categories.forEach(function (category) {
                    category.hidden = true;
                });
            }
        } else if (categories.length) {
            const current = categories.find(function (category) {
                return category.classList.contains('active');
            });
            activateCategory(current ? current.id : categories[0].id, false);
        }

        if (count) count.textContent = visibleCount + ' ' + productLabel;
        if (empty) empty.style.display =
            query !== '' && visibleCount === 0 ? 'block' : 'none';
    }

    if (search) search.addEventListener('input', filterProducts);

    const initialHash = decodeURIComponent(location.hash.slice(1));
    if (initialHash && activateCategory(initialHash, false)) {
        // Valid category hash.
    } else if (categories.length) {
        activateCategory(categories[0].id, false);
    }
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
