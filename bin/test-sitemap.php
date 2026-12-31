<?php

declare(strict_types=1);

echo "========================================\n";
echo " QMenuFy RESTAURANT SITEMAP TEST\n";
echo "========================================\n";

$root = dirname(__DIR__);

$sitemapPath = $root . '/public/sitemap.php';
$robotsPath = $root . '/public/robots.php';
$rewritePath = $root . '/public/.htaccess';
$checkPath = $root . '/bin/check.php';
$menuPath = $root . '/public/menu.php';

$files = [
    $sitemapPath,
    $robotsPath,
    $rewritePath,
    $checkPath,
    $menuPath,
];

foreach ($files as $file) {
    if (!is_file($file)) {
        fwrite(STDERR, "[FAIL] Missing file: {$file}\n");
        exit(1);
    }
}

$sitemap = file_get_contents($sitemapPath);
$robots = file_get_contents($robotsPath);
$rewrite = file_get_contents($rewritePath);
$systemCheck = file_get_contents($checkPath);
$menu = file_get_contents($menuPath);

$checks = [
    'Sitemap endpoint loads application bootstrap' =>
        str_contains($sitemap, "app/bootstrap.php"),

    'Sitemap uses configured public base URL' =>
        str_contains($sitemap, "['public_base_url']"),

    'Sitemap requires official HTTPS domain' =>
        str_contains($sitemap, "=== 'https'") &&
        str_contains($sitemap, "=== 'qmenufy.com'"),

    'Sitemap queries active restaurants only' =>
        str_contains($sitemap, 'WHERE status = "active"'),

    'Restaurant slugs are ordered consistently' =>
        str_contains($sitemap, 'ORDER BY slug ASC'),

    'Restaurant menu slugs are validated' =>
        str_contains($sitemap, 'PublicUrl::isValidSlug($slug)'),

    'Restaurant menu URLs use existing slug route' =>
        str_contains($sitemap, '$baseUrl . \'/\' . rawurlencode($slug)'),

    'Existing public pages remain in sitemap' =>
        str_contains($sitemap, "'/'") &&
        str_contains($sitemap, "'/privacy.php'") &&
        str_contains($sitemap, "'/terms.php'"),

    'Sitemap outputs XML content type' =>
        str_contains($sitemap, 'application/xml; charset=UTF-8'),

    'Sitemap uses XML-safe URL escaping' =>
        str_contains($sitemap, 'ENT_XML1 | ENT_QUOTES'),

    'Sitemap has standard urlset namespace' =>
        str_contains($sitemap, 'http://www.sitemaps.org/schemas/sitemap/0.9'),

    'Database errors do not expose internal details' =>
        str_contains($sitemap, 'Sitemap temporarily unavailable.'),

    'Sitemap rewrite route exists' =>
        str_contains($rewrite, 'RewriteRule ^sitemap\\.xml$ sitemap.php [END]'),

    'Robots file advertises sitemap URL' =>
        str_contains($robots, 'Sitemap: {$baseUrl}/sitemap.xml'),

    'Public menu route remains unchanged' =>
        str_contains($menu, 'PublicUrl::isValidSlug($slug)'),

    'Sitemap test is registered in system check' =>
        str_contains(
            $systemCheck,
            "'Restaurant sitemap test' => 'bin/test-sitemap.php'"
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
    echo "SITEMAP TEST FAILED.\n";
    exit(1);
}

echo "RESULT: " . count($checks) . "/" . count($checks) . " PASSED\n";
