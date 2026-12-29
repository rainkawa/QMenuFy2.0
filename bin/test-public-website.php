<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$checks = [];

function check(string $label, bool $condition): void
{
    global $checks;
    $checks[] = [$label, $condition];
    echo ($condition ? '[PASS] ' : '[FAIL] ') . $label . PHP_EOL;
}

$homePath = $root . '/public/index.php';
$cssPath = $root . '/public/assets/css/marketing.css';
$ogPath = $root . '/public/assets/images/og-image.svg';
$sitemapPath = $root . '/public/sitemap.php';
$robotsPath = $root . '/public/robots.php';
$htaccessPath = $root . '/public/.htaccess';

$home = is_file($homePath) ? file_get_contents($homePath) : '';
$css = is_file($cssPath) ? file_get_contents($cssPath) : '';
$sitemap = is_file($sitemapPath) ? file_get_contents($sitemapPath) : '';
$robots = is_file($robotsPath) ? file_get_contents($robotsPath) : '';
$htaccess = is_file($htaccessPath) ? file_get_contents($htaccessPath) : '';

check('Homepage exists', is_file($homePath));
check('Marketing stylesheet exists', is_file($cssPath));
check('Open Graph image exists', is_file($ogPath));
check('Sitemap endpoint exists', is_file($sitemapPath));
check('Robots endpoint exists', is_file($robotsPath));

check('Homepage includes SEO description', str_contains($home, 'name="description"'));
check('Homepage includes canonical URL support', str_contains($home, 'rel="canonical"'));
check('Homepage includes Open Graph metadata', str_contains($home, 'property="og:title"'));
check('Homepage includes Open Graph image metadata', str_contains($home, 'og-image.svg'));
check('Homepage includes Twitter card metadata', str_contains($home, 'twitter:card'));
check('Homepage loads marketing stylesheet', str_contains($home, '/assets/css/marketing.css'));

check('Sitemap uses configured public base URL', str_contains($sitemap, "public_base_url"));
check('Sitemap contains homepage', str_contains($sitemap, "'/'"));
check('Sitemap contains privacy page', str_contains($sitemap, "'/privacy.php'"));
check('Sitemap contains terms page', str_contains($sitemap, "'/terms.php'"));
check('Sitemap excludes protected support page', !str_contains($sitemap, "'/support.php'"));
check('Sitemap rejects missing or invalid base URL', str_contains($sitemap, 'Sitemap unavailable'));

check('Robots endpoint declares user agent', str_contains($robots, 'User-agent: *'));
check('Robots endpoint blocks admin area', str_contains($robots, 'Disallow: /admin/'));
check('Robots endpoint blocks platform area', str_contains($robots, 'Disallow: /platform/'));
check('Robots endpoint references sitemap when configured', str_contains($robots, 'Sitemap:'));

check('Apache maps sitemap XML', str_contains($htaccess, 'sitemap.php [END]'));
check('Apache maps robots TXT', str_contains($htaccess, 'robots.php [END]'));
check('Restaurant slug route remains available', str_contains($htaccess, 'menu.php?slug=$1'));

check('No demo menu link added', !preg_match('/demo[-_ ]?menu/i', $home));
check('No demo system added to homepage', !preg_match('/demo[-_ ]?(system|account|mode)/i', $home));
check('No example menu added to homepage', !preg_match('/example[-_ ]?menu/i', $home));

$failed = count(array_filter(
    $checks,
    static fn(array $item): bool => !$item[1]
));

echo PHP_EOL . '======================================' . PHP_EOL;
echo 'PUBLIC WEBSITE RESULT: ' .
    (count($checks) - $failed) . '/' . count($checks) . ' PASSED' . PHP_EOL;
echo '======================================' . PHP_EOL;

exit($failed === 0 ? 0 : 1);
