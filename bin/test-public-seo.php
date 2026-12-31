<?php

declare(strict_types=1);

echo "========================================\n";
echo " QMenuFy PUBLIC SEO METADATA TEST\n";
echo "========================================\n";

$root = dirname(__DIR__);

$read = static function (string $path) use ($root): string {
    $file = $root . '/' . $path;

    if (!is_file($file) || !is_readable($file)) {
        return '';
    }

    $content = file_get_contents($file);

    return is_string($content) ? $content : '';
};

$config = require $root . '/config/app.php';

$home = $read('public/index.php');
$privacy = $read('public/legal-page.php');
$terms = $read('public/legal-page.php');
$privacyWrapper = $read('public/privacy.php');
$termsWrapper = $read('public/terms.php');
$menu = $read('public/menu.php');
$sitemap = $read('public/sitemap.php');
$robots = $read('public/robots.php');
$rewrite = $read('public/.htaccess');
$router = $read('public/router.php');
$systemCheck = $read('bin/check.php');

$checks = [
    'Application uses official QMenuFy domain' =>
        ($config['public_base_url'] ?? null) === 'https://qmenufy.com',

    'Homepage has canonical metadata' =>
        str_contains($home, '<link rel="canonical"'),

    'Homepage has Open Graph metadata' =>
        str_contains($home, 'property="og:title"') &&
        str_contains($home, 'property="og:description"') &&
        str_contains($home, 'property="og:image"'),

    'Homepage has Twitter image metadata' =>
        str_contains($home, 'name="twitter:image"') &&
        str_contains($home, 'name="twitter:image:alt"'),

    'Privacy page uses shared legal template' =>
        str_contains($privacyWrapper, "require __DIR__ . '/legal-page.php'"),

    'Terms page uses shared legal template' =>
        str_contains($termsWrapper, "require __DIR__ . '/legal-page.php'"),

    'Privacy page has canonical metadata' =>
        str_contains($privacy, '<link rel="canonical"'),

    'Privacy page has Open Graph metadata' =>
        str_contains($privacy, 'property="og:title"') &&
        str_contains($privacy, 'property="og:image"'),

    'Privacy page has Twitter Card metadata' =>
        str_contains($privacy, 'name="twitter:card"') &&
        str_contains($privacy, 'name="twitter:image"'),

    'Terms page has canonical metadata' =>
        str_contains($terms, '<link rel="canonical"'),

    'Terms page has Open Graph metadata' =>
        str_contains($terms, 'property="og:title"') &&
        str_contains($terms, 'property="og:image"'),

    'Terms page has Twitter Card metadata' =>
        str_contains($terms, 'name="twitter:card"') &&
        str_contains($terms, 'name="twitter:image"'),

    'Restaurant menu has canonical metadata' =>
        str_contains($menu, '<link rel="canonical"'),

    'Restaurant menu has all supported language alternatives' =>
        str_contains($menu, "['sq', 'en', 'tr', 'de']") &&
        str_contains($menu, 'hreflang="<?= menu_e($alternateLanguage) ?>"'),

    'Restaurant menu has x-default alternate' =>
        str_contains($menu, 'hreflang="x-default"'),

    'Restaurant menu social images include alternative text' =>
        str_contains($menu, 'property="og:image:alt"') &&
        str_contains($menu, 'name="twitter:image:alt"'),

    'Sitemap requires HTTPS' =>
        str_contains($sitemap, "=== 'https'"),

    'Sitemap requires official canonical host' =>
        str_contains($sitemap, "=== 'qmenufy.com'"),

    'Sitemap includes public legal pages' =>
        str_contains($sitemap, "'/privacy.php'") &&
        str_contains($sitemap, "'/terms.php'"),

    'Sitemap includes active restaurants only' =>
        str_contains($sitemap, 'WHERE status = "active"'),

    'Robots file requires official HTTPS domain' =>
        str_contains($robots, "=== 'https'") &&
        str_contains($robots, "=== 'qmenufy.com'"),

    'Robots file advertises sitemap' =>
        str_contains($robots, 'Sitemap: {$baseUrl}/sitemap.xml'),

    'Robots file excludes private dashboards' =>
        str_contains($robots, 'Disallow: /admin/') &&
        str_contains($robots, 'Disallow: /platform/') &&
        str_contains($robots, 'Disallow: /login.php') &&
        str_contains($robots, 'Disallow: /logout.php'),

    'Apache exposes sitemap.xml route' =>
        str_contains($rewrite, 'RewriteRule ^sitemap\\.xml$ sitemap.php [END]'),

    'Apache exposes robots.txt route' =>
        str_contains($rewrite, 'RewriteRule ^robots\\.txt$ robots.php [END]'),

    'Local router exposes sitemap.xml' =>
        str_contains($router, "=== '/sitemap.xml'"),

    'Local router exposes robots.txt' =>
        str_contains($router, "=== '/robots.txt'"),

    'Public SEO test is registered in system check' =>
        str_contains(
            $systemCheck,
            "'Public SEO metadata test' => 'bin/test-public-seo.php'"
        ),
];

$failed = 0;

foreach ($checks as $name => $passed) {
    echo ($passed ? '[PASS] ' : '[FAIL] ') . $name . PHP_EOL;

    if (!$passed) {
        $failed++;
    }
}

echo "----------------------------------------\n";
echo (count($checks) - $failed) . '/' . count($checks) . " passed.\n";

if ($failed > 0) {
    echo "PUBLIC SEO TEST FAILED.\n";
    exit(1);
}

echo "PUBLIC SEO TEST PASSED.\n";
