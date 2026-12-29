<?php

declare(strict_types=1);

$app = require dirname(__DIR__) . '/config/app.php';

$baseUrl = rtrim(trim((string) ($app['public_base_url'] ?? '')), '/');
$parts = parse_url($baseUrl);

if (
    $baseUrl === '' ||
    !is_array($parts) ||
    empty($parts['scheme']) ||
    empty($parts['host']) ||
    !in_array(strtolower($parts['scheme']), ['http', 'https'], true)
) {
    http_response_code(503);
    header('Content-Type: text/plain; charset=UTF-8');
    exit('Sitemap unavailable: configure public_base_url in config/app.php.');
}

$pages = [
    '/',
    '/privacy.php',
    '/terms.php',
];

header('Content-Type: application/xml; charset=UTF-8');
header('X-Content-Type-Options: nosniff');

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

foreach ($pages as $page) {
    $url = htmlspecialchars($baseUrl . $page, ENT_XML1 | ENT_QUOTES, 'UTF-8');

    echo "  <url>\n";
    echo "    <loc>{$url}</loc>\n";
    echo "  </url>\n";
}

echo "</urlset>\n";
