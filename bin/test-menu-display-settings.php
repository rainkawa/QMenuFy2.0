<?php

declare(strict_types=1);

echo "========================================\n";
echo " QMenuFy 2.4.4 MENU DISPLAY SETTINGS REGRESSION TEST\n";
echo "========================================\n";

$root = dirname(__DIR__);

$settings = file_get_contents($root . '/public/admin/settings.php');
$menu = file_get_contents($root . '/public/menu.php');
$config = file_get_contents($root . '/config/app.php');
$schema = file_get_contents($root . '/database/schema.sql');
$migration = file_get_contents($root . '/database/migrate-2.2.3.sql');

$checks = [
    'Application version is 2.4.4.10' =>
        str_contains($config, "'version' => '2.4.4.10'"),

    'Currency column exists' =>
        str_contains($schema, 'currency_code CHAR(3)'),

    'Currency position column exists' =>
        str_contains($schema, 'currency_position'),

    'Price format column exists' =>
        str_contains($schema, 'price_format'),

    'Decimal places column exists' =>
        str_contains($schema, 'price_decimal_places'),

    'Product image visibility column exists' =>
        str_contains($schema, 'show_product_images'),

    'Contact visibility column exists' =>
        str_contains($schema, 'show_contact_info'),

    'Migration adds currency settings' =>
        str_contains($migration, 'ADD COLUMN IF NOT EXISTS currency_code'),

    'Migration defaults to EUR' =>
        str_contains($migration, "DEFAULT 'EUR'"),

    'Settings load currency fields' =>
        str_contains($settings, 'currency_code,'),

    'Currency validation exists' =>
        str_contains($settings, '$supportedCurrencies'),

    'EUR is supported' =>
        str_contains($settings, "'EUR'"),

    'USD is supported' =>
        str_contains($settings, "'USD'"),

    'GBP is supported' =>
        str_contains($settings, "'GBP'"),

    'CHF is supported' =>
        str_contains($settings, "'CHF'"),

    'RSD is supported' =>
        str_contains($settings, "'RSD'"),

    'ALL is supported' =>
        str_contains($settings, "'ALL'"),

    'MKD is supported' =>
        str_contains($settings, "'MKD'"),

    'TRY is supported' =>
        str_contains($settings, "'TRY'"),

    'Currency position validation exists' =>
        str_contains($settings, "['before', 'after']"),

    'Price format validation exists' =>
        str_contains($settings, "['us', 'eu', 'space']"),

    'Decimal validation exists' =>
        str_contains($settings, '[0, 2]'),

    'Product image visibility is saved' =>
        str_contains($settings, 'show_product_images = :show_product_images'),

    'Contact visibility is saved' =>
        str_contains($settings, 'show_contact_info = :show_contact_info'),

    'Settings update is restaurant-scoped' =>
        str_contains($settings, 'WHERE id = :restaurant_id'),

    'CSRF verification remains enabled' =>
        str_contains($settings, 'Csrf::verify'),

    'Public menu loads currency settings' =>
        str_contains($menu, 'currency_code, currency_position, price_format'),

    'Public menu formats prices' =>
        str_contains($menu, '$formattedPrice = number_format('),

    'Public menu renders currency' =>
        str_contains($menu, '$displayPrice'),

    'Currency before price is supported' =>
        str_contains($menu, "'before'"),

    'Currency after price is supported' =>
        str_contains($menu, "'after'"),

    'Product image visibility setting is used' =>
        str_contains($menu, 'show_product_images'),

    'Contact visibility setting is used' =>
        str_contains($menu, 'show_contact_info'),

    'Product prices remain numeric in database' =>
        str_contains($schema, 'price DECIMAL(10,2)'),

    'No ordering endpoint is introduced' =>
        !str_contains($menu, 'order.php'),
];

$failed = false;

foreach ($checks as $name => $passed) {
    echo ($passed ? '[PASS] ' : '[FAIL] ') . $name . PHP_EOL;

    if (!$passed) {
        $failed = true;
    }
}

echo "----------------------------------------\n";
echo "Passed: " . (count($checks) - count(array_filter($checks, fn($v) => !$v))) . "\n";
echo "Failed: " . count(array_filter($checks, fn($v) => !$v)) . "\n";

if ($failed) {
    echo "MENU DISPLAY SETTINGS TEST FAILED.\n";
    exit(1);
}

echo "ALL MENU DISPLAY SETTINGS TESTS PASSED.\n";
