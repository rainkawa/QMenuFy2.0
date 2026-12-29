<?php

declare(strict_types=1);

require dirname(__DIR__) . '/app/Core/PublicUrl.php';

use QMenuFy\Core\PublicUrl;

echo "========================================\n";
echo " QMenuFy v2.0.8 PUBLIC URL TEST\n";
echo "========================================\n";

$passed = 0;
$failed = 0;

function check(string $name, bool $result): void
{
    global $passed, $failed;

    echo ($result ? '[PASS] ' : '[FAIL] ') . $name . PHP_EOL;

    if ($result) {
        $passed++;
    } else {
        $failed++;
    }
}

check(
    'Valid HTTPS domain creates menu URL',
    PublicUrl::menuUrl('test-restaurant', 'https://example.com')
        === 'https://example.com/menu.php?slug=test-restaurant'
);

check(
    'Trailing slash is accepted',
    PublicUrl::menuUrl('my-place', 'https://example.com/')
        === 'https://example.com/menu.php?slug=my-place'
);

$invalidUrls = [
    '',
    'http://example.com',
    'http://localhost:8000',
    'https://localhost',
    'https://127.0.0.1',
    'https://example.com/path',
    'https://user@example.com',
    'https://example.com?x=1',
    'https://example.com#fragment',
    'https://example.com:8443',
];

foreach ($invalidUrls as $url) {
    try {
        PublicUrl::menuUrl('test-restaurant', $url);
        check('Reject invalid base URL: ' . ($url === '' ? '(empty)' : $url), false);
    } catch (RuntimeException) {
        check('Reject invalid base URL: ' . ($url === '' ? '(empty)' : $url), true);
    }
}

try {
    PublicUrl::menuUrl('../invalid', 'https://example.com');
    check('Reject invalid restaurant slug', false);
} catch (RuntimeException) {
    check('Reject invalid restaurant slug', true);
}

echo "----------------------------------------\n";
echo "Passed: {$passed}\n";
echo "Failed: {$failed}\n";

if ($failed > 0) {
    exit(1);
}

echo "All public URL tests passed.\n";
