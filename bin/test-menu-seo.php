<?php

declare(strict_types=1);

echo "========================================\n";
echo " QMenuFy RESTAURANT MENU SEO TEST\n";
echo "========================================\n";

$root = dirname(__DIR__);

$settingsPath = $root . '/public/admin/settings.php';
$menuPath = $root . '/public/menu.php';
$schemaPath = $root . '/database/schema.sql';
$migrationPath = $root . '/database/migrations/20261230_030000_add_restaurant_seo_fields.php';
$checkPath = $root . '/bin/check.php';

$files = [
    $settingsPath,
    $menuPath,
    $schemaPath,
    $migrationPath,
    $checkPath,
];

foreach ($files as $file) {
    if (!is_file($file)) {
        fwrite(STDERR, "[FAIL] Missing file: {$file}\n");
        exit(1);
    }
}

$settings = file_get_contents($settingsPath);
$menu = file_get_contents($menuPath);
$schema = file_get_contents($schemaPath);
$migration = file_get_contents($migrationPath);
$systemCheck = file_get_contents($checkPath);

$checks = [
    'SEO migration exists' =>
        is_file($migrationPath),

    'Migration checks existing database columns' =>
        str_contains($migration, 'information_schema.columns'),

    'Migration adds SEO title column' =>
        str_contains($migration, "'seo_title' => 'VARCHAR(180) NULL'"),

    'Migration adds SEO description column' =>
        str_contains($migration, "'seo_description' => 'VARCHAR(320) NULL'"),

    'Fresh schema contains SEO title' =>
        str_contains($schema, 'seo_title VARCHAR(180) NULL'),

    'Fresh schema contains SEO description' =>
        str_contains($schema, 'seo_description VARCHAR(320) NULL'),

    'Restaurant settings load SEO fields' =>
        str_contains($settings, 'seo_title,') &&
        str_contains($settings, 'seo_description,'),

    'SEO title input exists' =>
        str_contains($settings, 'name="seo_title"'),

    'SEO description input exists' =>
        str_contains($settings, 'name="seo_description"'),

    'SEO title length is limited' =>
        str_contains($settings, 'mb_strlen($seoTitle) > 180'),

    'SEO description length is limited' =>
        str_contains($settings, 'mb_strlen($seoDescription) > 320'),

    'SEO fields are saved to restaurants' =>
        str_contains($settings, 'seo_title = :seo_title') &&
        str_contains($settings, 'seo_description = :seo_description'),

    'SEO values are bound to prepared statement' =>
        str_contains($settings, "'seo_title' => \$seoTitle") &&
        str_contains($settings, "'seo_description' => \$seoDescription"),

    'Settings form retains CSRF protection' =>
        str_contains($settings, 'Csrf::verify'),

    'Public menu loads SEO values' =>
        str_contains($menu, 'seo_title, seo_description'),

    'Automatic SEO title fallback exists' =>
        str_contains($menu, "\$restaurant['name'] . ' - ' . \$t['menu']"),

    'Automatic SEO description fallback exists' =>
        str_contains($menu, 'descriptionSource'),

    'Canonical URL is generated from configured base URL' =>
        str_contains($menu, "['public_base_url']") &&
        str_contains($menu, '<link rel="canonical"'),

    'Open Graph title and description exist' =>
        str_contains($menu, 'property="og:title"') &&
        str_contains($menu, 'property="og:description"'),

    'Open Graph URL is conditional on configured base URL' =>
        str_contains($menu, 'property="og:url"'),

    'Restaurant logo is used as social image' =>
        str_contains($menu, 'property="og:image"') &&
        str_contains($menu, '$ogImageUrl'),

    'Twitter Card metadata exists' =>
        str_contains($menu, 'name="twitter:card"') &&
        str_contains($menu, 'name="twitter:title"'),

    'SEO output is HTML escaped' =>
        str_contains($menu, 'menu_e($seoTitle)') &&
        str_contains($menu, 'menu_e($seoDescription)'),

    'Four language alternatives are generated' =>
        str_contains($menu, "['sq', 'en', 'tr', 'de']") &&
        str_contains($menu, 'hreflang="<?= menu_e($alternateLanguage) ?>"'),

    'Default language has x-default alternate URL' =>
        str_contains($menu, 'hreflang="x-default"') &&
        str_contains($menu, '$languageUrls[$defaultLanguage]'),

    'Canonical URL requires official HTTPS domain' =>
        str_contains($menu, "=== 'https'") &&
        str_contains($menu, "=== 'qmenufy.com'"),

    'Social image has alternative text' =>
        str_contains($menu, 'property="og:image:alt"') &&
        str_contains($menu, 'name="twitter:image:alt"'),

    'Existing public menu route remains unchanged' =>
        str_contains($menu, 'PublicUrl::isValidSlug($slug)'),

    'SEO test is registered in system check' =>
        str_contains(
            $systemCheck,
            "'Restaurant menu SEO test' => 'bin/test-menu-seo.php'"
        ),
];

$failed = false;

foreach ($checks as $name => $passed) {
    echo ($passed ? '[PASS] ' : '[FAIL] ') . $name . PHP_EOL;

    if (!$passed) {
        $failed = true;
    }
}

echo "----------------------------------------\n";

if ($failed) {
    echo "MENU SEO TEST FAILED.\n";
    exit(1);
}

echo "RESULT: " . count($checks) . "/" . count($checks) . " PASSED\n";
