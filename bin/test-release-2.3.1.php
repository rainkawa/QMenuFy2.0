<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$checks = [];

function check(string $label, bool $condition): void
{
    global $checks;

    $checks[] = [$label, $condition];

    echo ($condition ? '[PASS] ' : '[FAIL] ')
        . $label . PHP_EOL;
}

function readFileContent(string $relativePath): string
{
    global $root;

    $path = $root . '/' . $relativePath;

    if (!is_file($path)) {
        return '';
    }

    $content = file_get_contents($path);

    return is_string($content) ? $content : '';
}

$app = require $root . '/config/app.php';

$qr = readFileContent('app/ThirdParty/phpqrcode.php');
$home = readFileContent('public/index.php');
$admin = readFileContent('public/admin/index.php');
$platform = readFileContent('public/platform/index.php');
$readme = readFileContent('README.md');

check(
    'Application version is 2.4.4.10',
    ($app['version'] ?? null) === '2.4.4.10'
);

check(
    'Homepage fallback version is current',
    str_contains($home, "?? '2.4.4.10'")
);

check(
    'Restaurant dashboard footer is current',
    str_contains($admin, 'QMenuFy · Restaurant administration')
);

check(
    'Platform dashboard footer is current',
    str_contains($platform, 'QMenuFy · Platform administration')
);

check(
    'QRimage PNG colors have compatible defaults',
    str_contains(
        $qr,
        '$back_color = 0xFFFFFF, $fore_color = 0x000000'
    ) &&
    str_contains($qr, 'public static function png(')
);

check(
    'QRvect SVG colors have compatible defaults',
    str_contains(
        $qr,
        '$back_color = 0xFFFFFF, $fore_color = 0x000000'
    ) &&
    str_contains($qr, 'public static function svg(')
);

check(
    'Public homepage exists',
    is_file($root . '/public/index.php')
);

check(
    'Marketing stylesheet exists',
    is_file($root . '/public/assets/css/marketing.css')
);

check(
    'Open Graph image exists',
    is_file($root . '/public/assets/images/og-image.svg')
);

check(
    'Sitemap endpoint exists',
    is_file($root . '/public/sitemap.php')
);

check(
    'Robots endpoint exists',
    is_file($root . '/public/robots.php')
);

check(
    'Public website test exists',
    is_file($root . '/bin/test-public-website.php')
);

check(
    'Router supports sitemap',
    str_contains(
        readFileContent('public/router.php'),
        "decodedPath === '/sitemap.xml'"
    )
);

check(
    'Router supports robots',
    str_contains(
        readFileContent('public/router.php'),
        "decodedPath === '/robots.txt'"
    )
);

$htaccess = readFileContent('public/.htaccess');

check(
    'Apache sitemap rewrite exists',
    str_contains($htaccess, 'sitemap.php [END]')
);

check(
    'Apache robots rewrite exists',
    str_contains($htaccess, 'robots.php [END]')
);

check(
    'Restaurant URL routing remains available',
    str_contains($htaccess, 'menu.php?slug=$1')
);

check(
    'Privacy page uses shared version-independent footer',
    str_contains(
        readFileContent('public/privacy.php'),
        "require __DIR__ . '/legal-page.php'"
    ) &&
    str_contains(
        readFileContent('public/legal-page.php'),
        '<footer class="legal-footer">'
    ) &&
    str_contains(
        readFileContent('public/legal-page.php'),
        '<a href="/">QMenuFy</a>'
    )
);

check(
    'Terms page uses shared version-independent footer',
    str_contains(
        readFileContent('public/terms.php'),
        "require __DIR__ . '/legal-page.php'"
    ) &&
    str_contains(
        readFileContent('public/legal-page.php'),
        '<footer class="legal-footer">'
    ) &&
    str_contains(
        readFileContent('public/legal-page.php'),
        '<a href="/">QMenuFy</a>'
    )
);

check(
    'README identifies version 2.4.4.10',
    str_contains($readme, '# QMenuFy 2.4.4.10')
);

check(
    'README documents public website release',
    str_contains($readme, 'Canonical URLs and multilingual hreflang metadata')
);

check(
    'Database configuration remains ignored',
    str_contains(
        readFileContent('.gitignore'),
        '/config/database.php'
    )
);

$testFiles = [
    'bin/test-translations.php',
    'bin/test-security.php',
    'bin/test-category-menu.php',
    'bin/test-management.php',
    'bin/test-qr.php',
    'bin/test-menu.php',
];

foreach ($testFiles as $file) {
    $content = readFileContent($file);

    check(
        basename($file) . ' has no stale version references',
        !str_contains($content, '2.2.2') &&
        !str_contains($content, '2.2.4.1')
    );
}

$failed = count(array_filter(
    $checks,
    static fn(array $item): bool => !$item[1]
));

echo PHP_EOL;
echo '========================================' . PHP_EOL;
echo ' RELEASE TEST: '
    . (count($checks) - $failed)
    . '/'
    . count($checks)
    . ' PASSED' . PHP_EOL;
echo '========================================' . PHP_EOL;

exit($failed === 0 ? 0 : 1);
