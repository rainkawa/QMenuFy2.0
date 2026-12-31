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

/* QMenuFy public menu - warm minimal redesign */
:root {
    color-scheme: light;
    --menu-bg: #f8f6f0;
    --menu-surface: #fffefa;
    --menu-text: #292b24;
    --menu-muted: #858477;
    --menu-line: #e9e5d9;
    --menu-accent: #66745a;
    --menu-accent-dark: #48563e;
    --menu-soft: #eeeee5;
    font-family: Inter, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
    background: var(--menu-bg);
    color: var(--menu-text);
    -webkit-font-smoothing: antialiased;
}

* { box-sizing: border-box; }

html {
    scroll-behavior: smooth;
    scroll-padding-top: 105px;
}

body {
    margin: 0;
    min-height: 100vh;
    background: var(--menu-bg);
    color: var(--menu-text);
}

body, button, input { font-family: inherit; }
button, input { font: inherit; }
a { color: inherit; }

.container {
    width: min(100% - 36px, 760px);
    margin: 0 auto;
    padding: 22px 0 45px;
}

.top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 14px;
    padding: 0 0 17px;
    margin-bottom: 30px;
    border-bottom: 1px solid var(--menu-line);
}

.brand {
    min-width: 0;
    color: var(--menu-text);
    font-size: 14px;
    font-weight: 750;
    letter-spacing: -.2px;
    overflow-wrap: anywhere;
}

.languages {
    display: flex;
    align-items: center;
    gap: 4px;
}

.languages a {
    display: inline-flex;
    justify-content: center;
    align-items: center;
    min-width: 34px;
    height: 32px;
    padding: 0 8px;
    border-radius: 8px;
    color: var(--menu-muted);
    background: transparent;
    font-size: 11px;
    font-weight: 700;
    text-decoration: none;
}

.languages a.selected {
    color: #fff;
    background: var(--menu-accent-dark);
}

.hero {
    padding: 20px 0 28px;
    text-align: center;
    background: transparent;
}

.restaurant-logo {
    display: block;
    width: 78px;
    height: 78px;
    margin: 0 auto 17px;
    border-radius: 18px;
    object-fit: cover;
    background: var(--menu-soft);
}

.hero h1 {
    margin: 0;
    color: var(--menu-text);
    font-size: clamp(28px, 7vw, 39px);
    line-height: 1.16;
    font-weight: 780;
    letter-spacing: -1.3px;
    overflow-wrap: anywhere;
}

.hero p {
    max-width: 520px;
    margin: 11px auto 0;
    color: var(--menu-muted);
    font-size: 14px;
    line-height: 1.7;
}

.hero .address {
    margin-top: 8px;
    font-size: 12px;
}

.featured-section {
    margin: 15px 0 30px;
}

.featured-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 13px;
}

.featured-heading h2 {
    margin: 0;
    font-size: 18px;
    font-weight: 750;
    letter-spacing: -.4px;
}

.featured-heading > span {
    color: #b18a43;
    font-size: 18px;
}

.featured-track {
    display: flex;
    gap: 12px;
    overflow-x: auto;
    padding: 2px 1px 12px;
    scrollbar-width: thin;
    scrollbar-color: #d8d2c4 transparent;
    -webkit-overflow-scrolling: touch;
}

.featured-card {
    flex: 0 0 155px;
    display: flex;
    flex-direction: column;
    gap: 7px;
    min-width: 0;
    padding: 9px;
    border: 1px solid var(--menu-line);
    border-radius: 13px;
    background: var(--menu-surface);
    text-decoration: none;
    transition: transform .18s, border-color .18s;
}

.featured-card:active { transform: scale(.98); }

.featured-card img {
    width: 100%;
    height: 105px;
    border-radius: 8px;
    object-fit: cover;
    background: var(--menu-soft);
}

.featured-card-name {
    overflow: hidden;
    color: var(--menu-text);
    font-size: 12px;
    font-weight: 700;
    line-height: 1.4;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.featured-card strong {
    color: var(--menu-accent-dark);
    font-size: 12px;
    font-weight: 800;
}

.menu-heading {
    display: flex;
    align-items: baseline;
    justify-content: space-between;
    gap: 12px;
    margin: 25px 0 15px;
}

.menu-heading h2 {
    margin: 0;
    font-size: 25px;
    font-weight: 780;
    letter-spacing: -.8px;
}

.product-count {
    color: var(--menu-muted);
    font-size: 11px;
}

.search-box {
    position: relative;
    margin: 0 0 18px;
}

.search-box input {
    width: 100%;
    height: 48px;
    padding: 0 42px 0 15px;
    border: 1px solid var(--menu-line);
    border-radius: 11px;
    outline: none;
    background: var(--menu-surface);
    color: var(--menu-text);
    font-size: 13px;
}

.search-box input:focus {
    border-color: var(--menu-accent);
    box-shadow: 0 0 0 3px rgba(102,116,90,.10);
}

.search-icon {
    position: absolute;
    top: 50%;
    right: 15px;
    transform: translateY(-50%);
    color: var(--menu-muted);
    font-size: 20px;
    pointer-events: none;
}

.category-nav {
    position: sticky;
    top: 0;
    z-index: 10;
    display: flex;
    gap: 8px;
    overflow-x: auto;
    margin: 0 -18px 25px;
    padding: 12px 18px;
    border-top: 1px solid var(--menu-line);
    border-bottom: 1px solid var(--menu-line);
    background: rgba(248,246,240,.97);
    scrollbar-width: none;
    -webkit-overflow-scrolling: touch;
}

.category-nav::-webkit-scrollbar { display: none; }

.category-nav a {
    flex: 0 0 auto;
    padding: 9px 14px;
    border: 1px solid transparent;
    border-radius: 20px;
    background: #eeece3;
    color: #68695e;
    font-size: 12px;
    font-weight: 650;
    text-decoration: none;
    white-space: nowrap;
    transition: background .18s, color .18s;
}

.category-nav a.active {
    border-color: var(--menu-accent-dark);
    background: var(--menu-accent-dark);
    color: #fff;
}

.category-section {
    margin: 0 0 30px;
    padding: 0;
    border: 0;
    background: transparent;
    scroll-margin-top: 100px;
}

.section-title {
    margin: 0 0 8px;
    color: var(--menu-text);
    font-size: 20px;
    font-weight: 760;
    letter-spacing: -.5px;
}

.category-description {
    margin: 0 0 13px;
    color: var(--menu-muted);
    font-size: 12px;
    line-height: 1.6;
}

.product-list {
    display: flex;
    flex-direction: column;
    gap: 0;
}

.product-card {
    display: grid;
    grid-template-columns: minmax(0, 1fr) 82px;
    align-items: center;
    gap: 10px 13px;
    min-height: 88px;
    padding: 13px 12px;
    margin-bottom: 9px;
    border: 1px solid var(--menu-line);
    border-radius: 12px;
    background: var(--menu-surface);
    box-shadow: 0 2px 8px rgba(45,43,32,.025);
    cursor: pointer;
    text-align: left;
}

.product-card[hidden] { display: none !important; }

.product-card:focus-visible {
    outline: 2px solid var(--menu-accent);
    outline-offset: 3px;
}

.product-info {
    grid-column: 1;
    grid-row: 1;
    min-width: 0;
}

.product-info h3 {
    margin: 0;
    color: var(--menu-text);
    font-size: 14px;
    font-weight: 730;
    line-height: 1.4;
}

.product-info p {
    display: -webkit-box;
    overflow: hidden;
    margin: 5px 0 0;
    color: var(--menu-muted);
    font-size: 11px;
    line-height: 1.5;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
}

.product-image {
    grid-column: 2;
    grid-row: 1;
    width: 82px;
    height: 72px;
    border-radius: 9px;
    object-fit: cover;
    background: var(--menu-soft);
}

.product-card:has(.product-image) {
    grid-template-columns: minmax(0, 1fr) 82px;
}

.product-card:has(.product-image) .price {
    display: block;
    grid-column: 1;
    grid-row: 2;
}

.product-card:not(:has(.product-image)) {
    grid-template-columns: minmax(0, 1fr) auto;
}

.product-card:not(:has(.product-image)) .price {
    grid-column: 2;
    grid-row: 1;
}

.price {
    color: var(--menu-accent-dark);
    font-size: 13px;
    font-weight: 800;
    white-space: nowrap;
}

.featured-badge {
    display: inline-flex;
    margin: 0 0 5px;
    color: #9a783b;
    font-size: 10px;
    font-weight: 750;
}

.empty, .category-empty {
    padding: 20px 0;
    color: var(--menu-muted);
    font-size: 13px;
}

.search-empty {
    display: none;
    padding: 25px 0;
    color: var(--menu-muted);
    text-align: center;
    font-size: 13px;
}

.product-dialog {
    width: min(440px, calc(100% - 28px));
    max-height: min(84vh, 760px);
    padding: 0;
    overflow: auto;
    border: 1px solid var(--menu-line);
    border-radius: 17px;
    background: var(--menu-surface);
    color: var(--menu-text);
    box-shadow: 0 18px 65px rgba(0,0,0,.18);
}

.product-dialog::backdrop {
    background: rgba(35,34,28,.48);
    backdrop-filter: blur(3px);
}

.product-dialog-content { padding: 23px; }

.product-dialog-image {
    display: block;
    width: calc(100% + 46px);
    max-width: none;
    height: 220px;
    margin: -23px -23px 20px;
    object-fit: cover;
    background: var(--menu-soft);
}

.product-dialog-content h2 {
    margin: 0 0 10px;
    font-size: 23px;
    font-weight: 760;
}

.product-dialog-description,
.product-dialog-content p {
    color: var(--menu-muted);
    font-size: 13px;
    line-height: 1.7;
}

.product-dialog-price {
    margin: 17px 0;
    color: var(--menu-accent-dark);
    font-size: 20px;
    font-weight: 800;
}

.product-dialog-content section {
    margin-top: 20px;
    padding-top: 15px;
    border-top: 1px solid var(--menu-line);
}

.product-dialog-content section h3 {
    margin: 0 0 9px;
    font-size: 13px;
    font-weight: 750;
}

.product-dialog-content ul {
    display: flex;
    flex-wrap: wrap;
    gap: 7px;
    margin: 0;
    padding: 0;
    list-style: none;
}

.product-dialog-content li {
    padding: 6px 9px;
    border-radius: 7px;
    background: var(--menu-soft);
    color: #626257;
    font-size: 11px;
}

.product-dialog-actions { margin-top: 22px; }

.product-dialog-close {
    width: 100%;
    min-height: 44px;
    border: 0;
    border-radius: 9px;
    background: var(--menu-accent-dark);
    color: #fff;
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
}

.contact {
    margin-top: 35px;
    padding: 22px 0;
    border-top: 1px solid var(--menu-line);
    text-align: center;
}

.contact h2 { margin: 0 0 8px; font-size: 17px; }
.contact p { color: var(--menu-muted); font-size: 13px; }

.contact a {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-height: 42px;
    margin-top: 5px;
    padding: 0 18px;
    border-radius: 9px;
    background: var(--menu-accent-dark);
    color: #fff;
    font-size: 12px;
    font-weight: 700;
    text-decoration: none;
}

.back-top {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 43px;
    height: 43px;
    margin: 25px auto;
    border: 1px solid var(--menu-line);
    border-radius: 50%;
    background: var(--menu-surface);
    color: var(--menu-accent-dark);
    font-size: 22px;
    text-decoration: none;
}

footer {
    padding: 20px 0 0;
    border-top: 1px solid var(--menu-line);
    color: var(--menu-muted);
    font-size: 11px;
    text-align: center;
}

footer a {
    color: var(--menu-accent-dark);
    font-weight: 750;
    text-decoration: none;
}

@media (min-width: 700px) {
    .container { padding-top: 30px; }
    .category-nav { margin-left: 0; margin-right: 0; }
    .product-card { grid-template-columns: minmax(0,1fr) 100px; }
    .product-image { width: 100px; height: 82px; }
    .product-card:has(.product-image) { grid-template-columns: minmax(0,1fr) 100px; }
}

@media (max-width: 480px) {
    .container { width: calc(100% - 30px); padding-top: 15px; }
    .top { margin-bottom: 22px; }
    .hero { padding-top: 13px; }
    .hero h1 { font-size: 30px; }
    .category-nav { margin-left: -15px; margin-right: -15px; padding-left: 15px; padding-right: 15px; }
    .product-card { grid-template-columns: minmax(0,1fr) 76px; padding: 11px; }
    .product-image { width: 76px; height: 68px; }
    .product-card:has(.product-image) { grid-template-columns: minmax(0,1fr) 76px; }
}

@media (prefers-reduced-motion: reduce) {
    *, *::before, *::after { scroll-behavior: auto !important; transition-duration: .01ms !important; }
}

</style>
</head>
<body>

<main class="container" id="top">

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


    <?php
    $featuredProducts = array_values(array_filter(
        $products,
        static fn(array $item): bool => (int) ($item['is_featured'] ?? 0) === 1
    ));
    ?>

    <?php if ($featuredProducts): ?>
        <section class="featured-section" aria-label="<?= menu_e($featuredLabels[$language]) ?>">
            <div class="featured-heading">
                <h2><?= menu_e($featuredLabels[$language]) ?></h2>
                <span>★</span>
            </div>

            <div class="featured-track">
                <?php foreach ($featuredProducts as $featuredProduct): ?>
                    <?php
                    $featuredFormattedPrice = number_format(
                        (float) $featuredProduct['price'],
                        $priceDecimals,
                        $priceSeparators['decimal'],
                        $priceSeparators['thousands']
                    );
                    $featuredDisplayPrice = ($restaurant['currency_position'] ?? 'after') === 'before'
                        ? $currencySymbol . ' ' . $featuredFormattedPrice
                        : $featuredFormattedPrice . ' ' . $currencySymbol;
                    ?>
                    <a class="featured-card"
                       href="#product-<?= (int) $featuredProduct['id'] ?>">
                        <?php if (!empty($featuredProduct['image_path'])): ?>
                            <img src="<?= menu_e($featuredProduct['image_path']) ?>"
                                 alt="<?= menu_e($featuredProduct['name']) ?>"
                                 loading="lazy">
                        <?php endif; ?>
                        <span class="featured-card-name">
                            <?= menu_e($featuredProduct['name']) ?>
                        </span>
                        <strong><?= menu_e($featuredDisplayPrice) ?></strong>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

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
                <a href="#<?= menu_e($group['id']) ?>" data-category-link>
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
                                    id="product-<?= (int) $product['id'] ?>"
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

    <a class="back-top" href="#top" aria-label="Back to top">↑</a>

    <footer>
        <a href="https://qmenufy.com" target="_blank" rel="noopener noreferrer">QMenuFy</a>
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

    function setActiveCategory(id) {
        links.forEach(function (link) {
            const active = link.getAttribute('href') === '#' + id;
            link.classList.toggle('active', active);
            if (active) {
                link.setAttribute('aria-current', 'location');
                link.scrollIntoView({ behavior: 'smooth', block: 'nearest', inline: 'center' });
            } else {
                link.removeAttribute('aria-current');
            }
        });
    }

    links.forEach(function (link) {
        link.addEventListener('click', function () {
            const id = (link.getAttribute('href') || '').slice(1);
            if (id) setActiveCategory(id);
        });
    });

    if ('IntersectionObserver' in window) {
        const observer = new IntersectionObserver(function (entries) {
            const visible = entries
                .filter(function (entry) { return entry.isIntersecting; })
                .sort(function (a, b) {
                    return b.intersectionRatio - a.intersectionRatio;
                })[0];

            if (visible) setActiveCategory(visible.target.id);
        }, {
            rootMargin: '-110px 0px -58% 0px',
            threshold: [0, 0.15, 0.35, 0.6]
        });

        categories.forEach(function (category) {
            observer.observe(category);
        });
    } else if (categories.length) {
        setActiveCategory(categories[0].id);
    }

    if (!search) return;

    search.addEventListener('input', function () {
        const query = normalize(search.value);
        let visibleCount = 0;

        products.forEach(function (product) {
            const content = normalize(product.getAttribute('data-search') || '');
            const visible = content.indexOf(query) !== -1;
            product.hidden = !visible;
            if (visible) visibleCount++;
        });

        categories.forEach(function (category) {
            const items = Array.from(category.querySelectorAll('[data-product]'));
            const hasVisible = items.some(function (item) { return !item.hidden; });
            category.hidden = query !== '' && !hasVisible && items.length > 0;
        });

        if (count) count.textContent = visibleCount + ' ' + productLabel;
        if (empty) empty.style.display = query !== '' && visibleCount === 0 ? 'block' : 'none';

        if (query === '' && categories.length) {
            const active = links.find(function (link) {
                return link.classList.contains('active');
            });
            if (active) setActiveCategory(active.getAttribute('href').slice(1));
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
