<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$checks = [];

$add = static function (string $name, bool $passed) use (&$checks): void {
    $checks[] = [$name, $passed];
    echo ($passed ? '[PASS] ' : '[FAIL] ') . $name . PHP_EOL;
};

$read = static function (string $relativePath) use ($root): string {
    $path = $root . '/' . $relativePath;

    if (!is_file($path) || !is_readable($path)) {
        return '';
    }

    $content = file_get_contents($path);

    return is_string($content) ? $content : '';
};

$home = $read('public/index.php');
$css = $read('public/assets/css/marketing.css');
$rewrite = $read('public/.htaccess');
$config = require $root . '/config/app.php';

$add(
    'Homepage exists and uses Albanian document language',
    $home !== '' && str_contains($home, '<html lang="sq">')
);

$add(
    'Homepage navigation contains all three section links',
    str_contains($home, 'href="#features"') &&
    str_contains($home, 'href="#how-it-works"') &&
    str_contains($home, 'href="#contact"')
);

$add(
    'Mobile navigation remains visible',
    str_contains($css, '.site-nav {') &&
    str_contains($css, 'display: flex;') &&
    str_contains($css, 'flex: 1 0 100%;') &&
    !str_contains($css, '.site-nav {' . "\n        display: none;")
);

$add(
    'Mobile header supports a second navigation row',
    str_contains($css, 'flex-wrap: wrap;') &&
    str_contains($css, 'order: 3;')
);

$add(
    'Mobile navigation links have touch-friendly height',
    str_contains($css, 'min-height: 36px;')
);

$add(
    'Keyboard focus indicators are defined',
    str_contains($css, ':focus-visible') &&
    str_contains($css, 'outline-offset:')
);

$add(
    'Reduced motion preference remains supported',
    str_contains($css, 'prefers-reduced-motion: reduce')
);

$add(
    'QR generation responsibility is accurately described',
    str_contains(
        $read('public/assets/js/marketing.js'),
        'A QMenuFy platform administrator generates'
    ) && !str_contains(
        $read('public/assets/js/marketing.js'),
        'Receive your restaurant QR code and place it where customers can scan it.'
    )
);

$add(
    'Homepage does not introduce a demo menu or account',
    !preg_match('/demo[-_ ]?(menu|account|system|mode)/i', $home)
);

$add(
    'Existing restaurant slug route remains unchanged',
    str_contains($rewrite, 'menu.php?slug=$1')
);

$add(
    'Application version matches release 2.4.4.10',
    is_array($config) &&
    ($config['version'] ?? null) === '2.4.4.10'
);

$footerFiles = [
    'public/admin/account.php',
    'public/admin/categories.php',
    'public/admin/password.php',
    'public/admin/settings.php',
    'public/admin/translations.php',
    'public/admin/index.php',
    'public/platform/index.php',
    'public/support.php',
    'public/platform/edit.php',
    'public/admin/products.php',
    'public/privacy.php',
    'public/terms.php',
];

foreach ($footerFiles as $file) {
    $content = $read($file);

    $add(
        $file . ' has no stale hard-coded footer version',
        $content !== '' &&
        !preg_match('/QMenuFy\s+2\.\d+\.\d+/', $content)
    );
}

$add(
    'Privacy footer uses version-independent branding',
    str_contains($read('public/legal-page.php'), '<footer class="legal-footer">')
);

$add(
    'Terms footer uses version-independent branding',
    str_contains($read('public/legal-page.php'), '<footer class="legal-footer">')
);

$failed = count(array_filter(
    $checks,
    static fn(array $check): bool => !$check[1]
));

echo "----------------------------------------\n";
echo (count($checks) - $failed) . '/' . count($checks) . " passed.\n";

if ($failed > 0) {
    echo "VISUAL AND CONTENT TEST FAILED.\n";
    exit(1);
}

echo "VISUAL AND CONTENT TEST PASSED.\n";
