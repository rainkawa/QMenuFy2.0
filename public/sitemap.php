<?php

declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

use QMenuFy\Core\Database;
use QMenuFy\Core\PublicUrl;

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

if (!$validBaseUrl) {
    http_response_code(503);
    header('Content-Type: text/plain; charset=UTF-8');
    exit('Sitemap unavailable: configure public_base_url in config/app.php.');
}

try {
    $pdo = Database::connection();

    $restaurantQuery = $pdo->query(
        'SELECT slug
         FROM restaurants
         WHERE status = "active"
         ORDER BY slug ASC'
    );

    $restaurants = $restaurantQuery->fetchAll(PDO::FETCH_COLUMN);
} catch (Throwable) {
    http_response_code(503);
    header('Content-Type: text/plain; charset=UTF-8');
    exit('Sitemap temporarily unavailable.');
}

$pages = [
    '/',
    '/privacy.php',
    '/terms.php',
];

$urls = [];

foreach ($pages as $page) {
    $urls[] = $baseUrl . $page;
}

foreach ($restaurants as $slug) {
    $slug = (string) $slug;

    if (!PublicUrl::isValidSlug($slug)) {
        continue;
    }

    $urls[] = $baseUrl . '/' . rawurlencode($slug);
}

header('Content-Type: application/xml; charset=UTF-8');
header('X-Content-Type-Options: nosniff');

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

foreach ($urls as $url) {
    $location = htmlspecialchars(
        $url,
        ENT_XML1 | ENT_QUOTES,
        'UTF-8'
    );

    echo "  <url>\n";
    echo "    <loc>{$location}</loc>\n";
    echo "  </url>\n";
}

echo "</urlset>\n";
