<?php

declare(strict_types=1);

echo "========================================\n";
echo " QMenuFy 2.2.1.1 PLATFORM EXPERIENCE TEST\n";
echo "========================================\n";

$root = dirname(__DIR__);
$pagePath = $root . '/public/platform/index.php';
$configPath = $root . '/config/app.php';

foreach ([$pagePath, $configPath] as $file) {
    if (!is_file($file)) {
        fwrite(STDERR, "[FAIL] Missing file: {$file}\n");
        exit(1);
    }
}

$page = file_get_contents($pagePath);
$config = file_get_contents($configPath);

$checks = [
    'Platform dashboard exists' =>
        str_contains($page, 'PLATFORM CONTROL'),

    'Restaurant search input exists' =>
        str_contains($page, 'id="restaurant-search"'),

    'Search uses GET request' =>
        str_contains($page, 'method="GET" action="/platform/"'),

    'Search checks restaurant name' =>
        str_contains($page, "$" . "restaurant['name'] ?? ''"),

    'Search checks restaurant slug' =>
        str_contains($page, "$" . "restaurant['slug'] ?? ''"),

    'Search checks manager name' =>
        str_contains($page, "$" . "restaurant['manager_name'] ?? ''"),

    'Search checks manager email' =>
        str_contains($page, "$" . "restaurant['manager_email'] ?? ''"),

    'Search is case-insensitive' =>
        str_contains($page, 'mb_stripos('),

    'Active status filter exists' =>
        str_contains($page, 'value="active"'),

    'Suspended status filter exists' =>
        str_contains($page, 'value="suspended"'),

    'All status filter exists' =>
        str_contains($page, 'value="all"'),

    'Suspended restaurant statistics exist' =>
        str_contains($page, '$suspended') &&
        str_contains($page, 'Suspended restaurants'),

    'Total statistics exist' =>
        str_contains($page, '$total = count($restaurants);'),

    'Active statistics exist' =>
        str_contains($page, '$active = count(array_filter('),

    'Filtered result count exists' =>
        str_contains($page, 'Showing <?= count($restaurants) ?> of <?= $total ?> restaurants'),

    'Filter reset link exists' =>
        str_contains($page, 'href="/platform/">Reset</a>'),

    'Public menu link exists' =>
        str_contains($page, 'Open public menu:'),

    'Public menu link uses restaurant slug' =>
        str_contains($page, "rawurlencode((string) \$restaurant['slug'])"),

    'Public menu link opens safely' =>
        str_contains($page, 'rel="noopener noreferrer"'),

    'Restaurant creation remains available' =>
        str_contains($page, 'value="create_restaurant"'),

    'Restaurant status changes remain available' =>
        str_contains($page, 'value="change_status"'),

    'QR generation remains available' =>
        str_contains($page, '/platform/qr.php'),

    'CSRF verification remains enabled' =>
        str_contains($page, 'Csrf::verify'),

    'HTML output remains escaped' =>
        str_contains($page, 'htmlspecialchars'),

    'Application version is 2.2.1.1' =>
        str_contains($config, "'version' => '2.2.1.1'"),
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
    echo "PLATFORM EXPERIENCE TEST FAILED.\n";
    exit(1);
}

echo "ALL PLATFORM EXPERIENCE TESTS PASSED.\n";
