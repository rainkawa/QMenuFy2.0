<?php

declare(strict_types=1);

echo "========================================\n";
echo " QMenuFy 2.4.4.5 MENU LINK TEST\n";
echo "========================================\n";

$root = dirname(__DIR__);
$dashboardPath = $root . '/public/admin/index.php';
$configPath = $root . '/config/app.php';
$checkPath = $root . '/bin/check.php';

foreach ([$dashboardPath, $configPath, $checkPath] as $file) {
    if (!is_file($file)) {
        fwrite(STDERR, "[FAIL] Missing file: {$file}\n");
        exit(1);
    }
}

$dashboard = file_get_contents($dashboardPath);
$config = file_get_contents($configPath);
$systemCheck = file_get_contents($checkPath);

$checks = [
    'Application version is 2.4.4.10' =>
        str_contains($config, "'version' => '2.4.4.10'"),

    'Dashboard loads public base URL configuration' =>
        str_contains($dashboard, "['public_base_url']"),

    'Menu path uses the restaurant slug' =>
        str_contains($dashboard, "rawurlencode((string) \$restaurant['slug'])"),

    'Configured public URL uses PublicUrl validation' =>
        str_contains($dashboard, 'PublicUrl::menuUrl('),

    'Public menu link field exists' =>
        str_contains($dashboard, 'id="public-menu-link"'),

    'Public menu link is read-only' =>
        str_contains($dashboard, 'id="public-menu-link"') &&
        str_contains($dashboard, 'readonly'),

    'Copy link button exists' =>
        str_contains($dashboard, 'id="copy-menu-link"'),

    'Copy button receives the resolved menu URL' =>
        str_contains($dashboard, 'data-copy-url="<?= e($menuUrl) ?>"'),

    'Relative menu URL resolves against current site origin' =>
        str_contains($dashboard, 'new URL(address, window.location.origin)'),

    'Clipboard API is used when available' =>
        str_contains($dashboard, 'navigator.clipboard.writeText(absoluteUrl)'),

    'Legacy clipboard fallback is available' =>
        str_contains($dashboard, "document.execCommand('copy')"),

    'Copy result is announced accessibly' =>
        str_contains($dashboard, 'aria-live="polite"') &&
        str_contains($dashboard, 'id="copy-menu-link-status"'),

    'Copy action is attached to button click' =>
        str_contains($dashboard, "button.addEventListener('click'"),

    'Existing public menu route remains unchanged' =>
        str_contains($dashboard, 'href="/<?= rawurlencode($restaurant[\'slug\']) ?>"'),

    'System check includes menu link test' =>
        str_contains($systemCheck, "'Public menu link copy test' => 'bin/test-menu-link.php'"),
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
    echo "MENU LINK TEST FAILED.\n";
    exit(1);
}

echo "RESULT: " . count($checks) . "/" . count($checks) . " PASSED\n";
