<?php

declare(strict_types=1);

echo "========================================\n";
echo " QMenuFy MENU SHARING FEATURE TEST\n";
echo "========================================\n";

$root = dirname(__DIR__);
$dashboardPath = $root . '/public/admin/index.php';
$checkPath = $root . '/bin/check.php';

foreach ([$dashboardPath, $checkPath] as $file) {
    if (!is_file($file)) {
        fwrite(STDERR, "[FAIL] Missing file: {$file}\n");
        exit(1);
    }
}

$dashboard = file_get_contents($dashboardPath);
$systemCheck = file_get_contents($checkPath);

$checks = [
    'Share button exists' =>
        str_contains($dashboard, 'id="share-menu-link"'),

    'Share button has accessible button type' =>
        preg_match('/<button\b(?=[^>]*\bid="share-menu-link")(?=[^>]*\btype="button")[^>]*>/', $dashboard) === 1,

    'Restaurant name is passed to share button' =>
        str_contains($dashboard, 'data-share-title="<?= e($restaurant[\'name\']) ?>"'),

    'Existing copy link feature remains' =>
        str_contains($dashboard, 'id="copy-menu-link"'),

    'Existing public menu URL remains available' =>
        str_contains($dashboard, 'data-copy-url="<?= e($menuUrl) ?>"'),

    'Share button has dedicated styling' =>
        str_contains($dashboard, '.share-menu-button'),

    'Mobile share layout is responsive' =>
        str_contains($dashboard, 'flex-basis: 100%'),

    'Native Web Share API is supported' =>
        str_contains($dashboard, 'navigator.share'),

    'Native share includes a title' =>
        str_contains($dashboard, 'title: shareTitle'),

    'Native share includes restaurant name' =>
        str_contains($dashboard, 'data-share-title'),

    'Native share includes the absolute menu URL' =>
        str_contains($dashboard, 'url: menuUrl'),

    'Relative menu URL resolves against site origin' =>
        str_contains($dashboard, 'new URL(address, window.location.origin)'),

    'WhatsApp fallback is available' =>
        str_contains($dashboard, 'https://wa.me/?text='),

    'WhatsApp share text is URL encoded' =>
        str_contains($dashboard, 'encodeURIComponent(whatsappText)'),

    'WhatsApp fallback opens through location navigation' =>
        str_contains($dashboard, 'window.location.assign(whatsappUrl)'),

    'Cancelled native share does not trigger fallback' =>
        str_contains($dashboard, "error.name === 'AbortError'"),

    'Share result is announced accessibly' =>
        str_contains($dashboard, 'Menu shared successfully.') &&
        str_contains($dashboard, 'id="copy-menu-link-status"'),

    'Share action is attached to button click' =>
        str_contains($dashboard, "button.addEventListener('click'"),

    'System check registers menu sharing test' =>
        str_contains($systemCheck, "'Menu sharing test' => 'bin/test-menu-sharing.php'"),
];

$passed = 0;
$failed = 0;

foreach ($checks as $name => $result) {
    echo ($result ? '[PASS] ' : '[FAIL] ') . $name . PHP_EOL;

    if ($result) {
        $passed++;
    } else {
        $failed++;
    }
}

echo "----------------------------------------\n";
echo "{$passed}/" . count($checks) . " passed.\n";

if ($failed > 0) {
    exit(1);
}

echo "MENU SHARING TEST PASSED.\n";
