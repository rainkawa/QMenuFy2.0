<?php

declare(strict_types=1);

echo "========================================\n";
echo " QMenuFy 2.2.1.1 SUPPORT TEST\n";
echo "========================================\n";

$root = dirname(__DIR__);

$files = [
    'config' => $root . '/config/app.php',
    'support' => $root . '/public/support.php',
    'restaurant' => $root . '/public/admin/index.php',
    'platform' => $root . '/public/platform/index.php',
];

foreach ($files as $name => $path) {
    if (!is_file($path)) {
        fwrite(STDERR, "[FAIL] Missing file: {$name}\n");
        exit(1);
    }
}

$config = file_get_contents($files['config']);
$support = file_get_contents($files['support']);
$restaurant = file_get_contents($files['restaurant']);
$platform = file_get_contents($files['platform']);

$checks = [
    'Application version is 2.2.1.1' =>
        str_contains($config, "'version' => '2.2.1.1'"),

    'WhatsApp number is configured' =>
        str_contains($config, "'whatsapp' => '38349317381'"),

    'Support email is configured' =>
        str_contains($config, "'email' => 'info@qmenufy.com'"),

    'Support page requires authentication' =>
        str_contains($support, 'Auth::check()'),

    'Only supported account roles are accepted' =>
        str_contains($support, "'restaurant', 'platform_admin'"),

    'Restaurant account is checked against database' =>
        str_contains($support, 'WHERE id = :id AND status = "active"'),

    'WhatsApp link uses official wa.me endpoint' =>
        str_contains($support, 'https://wa.me/'),

    'WhatsApp message is URL encoded' =>
        str_contains($support, "rawurlencode(\$message)"),

    'Email link uses mailto' =>
        str_contains($support, "'mailto:'"),

    'Email subject is URL encoded' =>
        str_contains($support, "rawurlencode(\$subject)"),

    'Restaurant information is included in message' =>
        str_contains($support, 'Restaurant: {$restaurantName}'),

    'HTML output is escaped' =>
        str_contains($support, 'htmlspecialchars'),

    'External WhatsApp link uses safe target attributes' =>
        str_contains($support, 'rel="noopener noreferrer"'),

    'Restaurant dashboard links to support' =>
        str_contains($restaurant, 'href="/support.php"'),

    'Platform dashboard links to support' =>
        str_contains($platform, 'href="/support.php"'),

    'No in-app ticket system is introduced' =>
        !str_contains($support, 'INSERT INTO support_tickets'),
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
    echo "SUPPORT TEST FAILED.\n";
    exit(1);
}

echo "ALL SUPPORT TESTS PASSED.\n";
