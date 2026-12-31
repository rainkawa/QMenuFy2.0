<?php

declare(strict_types=1);

$app = require dirname(__DIR__) . '/config/app.php';

$baseUrl = rtrim(trim((string) ($app['public_base_url'] ?? '')), '/');
$parts = $baseUrl !== '' ? parse_url($baseUrl) : false;

$validBaseUrl = is_array($parts)
    && strtolower((string) ($parts['scheme'] ?? '')) === 'https'
    && strtolower((string) ($parts['host'] ?? '')) === 'qmenufy.com'
    && !isset($parts['user'])
    && !isset($parts['pass'])
    && !isset($parts['query'])
    && !isset($parts['fragment'])
    && !isset($parts['port'])
    && (
        !isset($parts['path']) ||
        $parts['path'] === '' ||
        $parts['path'] === '/'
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
