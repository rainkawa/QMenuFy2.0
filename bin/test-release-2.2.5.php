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

$app = require $root . '/config/app.php';

check(
    'Application version is 2.2.5',
    ($app['version'] ?? null) === '2.2.5'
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
        file_get_contents($root . '/public/router.php'),
        "decodedPath === '/sitemap.xml'"
    )
);

check(
    'Router supports robots',
    str_contains(
        file_get_contents($root . '/public/router.php'),
        "decodedPath === '/robots.txt'"
    )
);

check(
    'Apache sitemap rewrite exists',
    str_contains(
        file_get_contents($root . '/public/.htaccess'),
        'sitemap.php [END]'
    )
);

check(
    'Apache robots rewrite exists',
    str_contains(
        file_get_contents($root . '/public/.htaccess'),
        'robots.php [END]'
    )
);

check(
    'Restaurant URL routing remains available',
    str_contains(
        file_get_contents($root . '/public/.htaccess'),
        'menu.php?slug=$1'
    )
);

check(
    'Privacy page shows version 2.2.5',
    str_contains(
        file_get_contents($root . '/public/privacy.php'),
        'QMenuFy 2.2.5'
    )
);

check(
    'Terms page shows version 2.2.5',
    str_contains(
        file_get_contents($root . '/public/terms.php'),
        'QMenuFy 2.2.5'
    )
);

check(
    'README identifies version 2.2.5',
    str_contains(
        file_get_contents($root . '/README.md'),
        '# QMenuFy 2.2.5'
    )
);

check(
    'Database configuration remains ignored',
    str_contains(
        file_get_contents($root . '/.gitignore'),
        '/config/database.php'
    )
);

$failed = count(array_filter(
    $checks,
    static fn(array $item): bool => !$item[1]
));

echo PHP_EOL;
echo '======================================' . PHP_EOL;
echo ' RELEASE TEST: '
    . (count($checks) - $failed)
    . '/'
    . count($checks)
    . ' PASSED' . PHP_EOL;
echo '======================================' . PHP_EOL;

exit($failed === 0 ? 0 : 1);
