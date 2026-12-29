<?php

declare(strict_types=1);

echo "========================================\n";
echo " QMenuFy 2.0.6 PUBLIC MENU TEST\n";
echo "========================================\n";

$root = dirname(__DIR__);
$pagePath = $root . '/public/menu.php';
$schemaPath = $root . '/database/schema.sql';

if (!is_file($pagePath) || !is_file($schemaPath)) {
    fwrite(STDERR, "[FAIL] Required files missing.\n");
    exit(1);
}

$page = file_get_contents($pagePath);
$schema = file_get_contents($schemaPath);

$checks = [
    'Public menu page exists' =>
        is_file($pagePath),

    'Restaurant lookup uses slug' =>
        str_contains($page, 'WHERE slug = :slug'),

    'Suspended restaurants are hidden' =>
        str_contains($page, 'AND status = "active"'),

    'Restaurant ID scopes product query' =>
        str_contains($page, 'p.restaurant_id = :restaurant_id'),

    'Inactive categories are hidden' =>
        str_contains($page, 'c.is_active = 1'),

    'Unavailable products are hidden' =>
        str_contains($page, 'p.is_available = 1'),

    'Products with invalid category ownership are hidden' =>
        str_contains($page, 'OR c.id IS NOT NULL'),

    'Products are sorted' =>
        str_contains($page, 'p.sort_order ASC'),

    'Categories are grouped' =>
        str_contains($page, '$groups[$key]'),

    'Albanian language exists' =>
        str_contains($page, "'sq' =>"),

    'English language exists' =>
        str_contains($page, "'en' =>"),

    'Turkish language exists' =>
        str_contains($page, "'tr' =>"),

    'German language exists' =>
        str_contains($page, "'de' =>"),

    'Language input is validated' =>
        str_contains($page, 'in_array($language, $allowedLanguages, true)'),

    'Prepared statements are used' =>
        str_contains($page, '$pdo->prepare('),

    'HTML output is escaped' =>
        str_contains($page, 'htmlspecialchars'),

    'Invalid slug is rejected' =>
        str_contains($page, 'PublicUrl::isValidSlug($slug)'),

    'No customer authentication required' =>
        !str_contains($page, 'Auth::check()'),

    'No order endpoint introduced' =>
        !str_contains($page, 'INSERT INTO orders'),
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
    echo "PUBLIC MENU TEST FAILED.\n";
    exit(1);
}

echo "ALL PUBLIC MENU STATIC TESTS PASSED.\n";
