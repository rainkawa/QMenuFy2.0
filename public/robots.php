<?php

declare(strict_types=1);

$app = require dirname(__DIR__) . '/config/app.php';

$baseUrl = rtrim(trim((string) ($app['public_base_url'] ?? '')), '/');
$parts = parse_url($baseUrl);

$validBaseUrl = (
    $baseUrl !== '' &&
    is_array($parts) &&
    !empty($parts['scheme']) &&
    !empty($parts['host']) &&
    in_array(strtolower($parts['scheme']), ['http', 'https'], true)
);

header('Content-Type: text/plain; charset=UTF-8');
header('X-Content-Type-Options: nosniff');

echo "User-agent: *\n";
echo "Allow: /\n";
echo "Disallow: /admin/\n";
echo "Disallow: /platform/\n";
echo "Disallow: /login.php\n";
echo "Disallow: /logout.php\n";

if ($validBaseUrl) {
    echo "\nSitemap: {$baseUrl}/sitemap.xml\n";
}
