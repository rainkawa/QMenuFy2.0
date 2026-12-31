<?php

declare(strict_types=1);

echo "========================================\\n";
echo " QMenuFy 2.4.4.10 APPLICATION CONFIG TEST\\n";
echo "========================================\\n";

$root = dirname(__DIR__);
$configPath = $root . '/config/app.php';
$urlClassPath = $root . '/app/Core/PublicUrl.php';

if (!is_file($configPath) || !is_file($urlClassPath)) {
    fwrite(STDERR, "[FAIL] Required configuration files are missing.\\n");
    exit(1);
}

$config = require $configPath;
require_once $urlClassPath;

$baseUrl = $config['public_base_url'] ?? null;
$checks = [
    'Application name is QMenuFy' =>
        ($config['name'] ?? null) === 'QMenuFy',

    'Application version is 2.4.4.10' =>
        ($config['version'] ?? null) === '2.4.4.10',

    'Official public URL is HTTPS qmenufy.com' =>
        $baseUrl === 'https://qmenufy.com',

    'Canonical URL does not use www' =>
        is_string($baseUrl) &&
        !str_contains($baseUrl, 'www.'),

    'Environment is production' =>
        ($config['environment'] ?? null) === 'production',

    'Timezone remains Europe/Belgrade' =>
        ($config['timezone'] ?? null) === 'Europe/Belgrade',

    'Support email uses official QMenuFy address' =>
        ($config['support']['email'] ?? null) === 'info@qmenufy.com',

    'Support WhatsApp number is configured' =>
        ($config['support']['whatsapp'] ?? null) === '38349317381',

    'Restaurant QR URL uses official domain' =>
        is_string($baseUrl) &&
        \QMenuFy\Core\PublicUrl::menuUrl(
            'sample-restaurant',
            $baseUrl
        ) === 'https://qmenufy.com/sample-restaurant',
];

$passed = 0;
$failed = 0;

foreach ($checks as $name => $result) {
    echo ($result ? '[PASS] ' : '[FAIL] ') . $name . PHP_EOL;
    $result ? $passed++ : $failed++;
}

echo "----------------------------------------\\n";
echo "Passed: {$passed} | Failed: {$failed}\\n";

if ($failed > 0) {
    echo "APPLICATION CONFIG TEST FAILED.\\n";
    exit(1);
}

echo "APPLICATION CONFIG TEST PASSED.\\n";
