<?php

declare(strict_types=1);

require dirname(__DIR__) . '/app/Core/PublicUrl.php';

use QMenuFy\Core\PublicUrl;

echo "========================================\n";
echo " QMenuFy 2.0.10 PUBLIC URL TEST\n";
echo "========================================\n";

$passed = 0;
$failed = 0;

function check(string $name, bool $result): void
{
    global $passed, $failed;
    echo ($result ? '[PASS] ' : '[FAIL] ') . $name . PHP_EOL;
    if ($result) $passed++;
    else $failed++;
}

check(
    'Clean URL generated',
    PublicUrl::menuUrl('test-restaurant', 'https://example.com')
        === 'https://example.com/test-restaurant'
);

check(
    'Trailing slash accepted',
    PublicUrl::menuUrl('my-place', 'https://example.com/')
        === 'https://example.com/my-place'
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
        check('Reject invalid URL: ' . ($url ?: '(empty)'), false);
    } catch (RuntimeException) {
        check('Reject invalid URL: ' . ($url ?: '(empty)'), true);
    }
}

foreach (['../bad', 'Admin', 'admin', 'platform', 'a/b', 'bad--slug', ''] as $slug) {
    check(
        'Reject invalid slug: ' . ($slug ?: '(empty)'),
        !PublicUrl::isValidSlug($slug)
    );
}

check('Accept valid slug', PublicUrl::isValidSlug('my-restaurant-22'));

echo "----------------------------------------\n";
echo "Passed: $passed\nFailed: $failed\n";

if ($failed > 0) exit(1);
echo "All public URL tests passed.\n";
