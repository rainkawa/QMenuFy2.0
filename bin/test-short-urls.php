<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$checks = [];

$checks['Router exists'] = is_file($root . '/public/router.php');
$checks['Apache rewrite exists'] = is_file($root . '/public/.htaccess');
$checks['Public URL helper exists'] = is_file($root . '/app/Core/PublicUrl.php');

$bootstrap = file_get_contents($root . '/app/bootstrap.php');
$router = file_get_contents($root . '/public/router.php');
$menu = file_get_contents($root . '/public/menu.php');
$platform = file_get_contents($root . '/public/platform/index.php');
$qr = file_get_contents($root . '/public/platform/qr.php');
$rewrite = file_get_contents($root . '/public/.htaccess');
$config = file_get_contents($root . '/config/app.php');

$checks['Bootstrap loads PublicUrl'] =
    str_contains($bootstrap, 'Core/PublicUrl.php');

$checks['Router validates slug'] =
    str_contains($router, 'PublicUrl::isValidSlug');

$checks['Router loads menu'] =
    str_contains($router, "require __DIR__ . '/menu.php'");

$checks['Menu validates slug'] =
    str_contains($menu, 'PublicUrl::isValidSlug($slug)');

$checks['Menu language links use clean URL'] =
    str_contains($menu, 'href="/<?= menu_e($slug) ?>?lang=');

$checks['Platform validates slug'] =
    str_contains($platform, 'PublicUrl::isValidSlug($slug)');

$checks['QR uses PublicUrl helper'] =
    str_contains($qr, 'PublicUrl::menuUrl');

$checks['Apache rewrite routes restaurant slug'] =
    str_contains($rewrite, 'menu.php?slug=$1');

$checks['Version is 2.2.1.1'] =
    str_contains($config, "'version' => '2.2.1.1'");

$failed = false;

echo "========================================\n";
echo " QMenuFy 2.2.1.1 SHORT URL TEST\n";
echo "========================================\n";

foreach ($checks as $name => $passed) {
    echo ($passed ? '[PASS] ' : '[FAIL] ') . $name . PHP_EOL;
    if (!$passed) $failed = true;
}

if ($failed) exit(1);

echo "All short URL tests passed.\n";
