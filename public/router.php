<?php

declare(strict_types=1);

/**
 * QMenuFy 2.0.9
 * PHP built-in server router
 */

$publicRoot = __DIR__;
$uri = $_SERVER['REQUEST_URI'] ?? '/';

$path = parse_url($uri, PHP_URL_PATH);

if (!is_string($path) || $path === '') {
    http_response_code(400);
    exit('Bad Request');
}

$decodedPath = rawurldecode($path);

if (
    str_contains($decodedPath, "\0") ||
    str_contains($decodedPath, '\\') ||
    str_contains($decodedPath, '//')
) {
    http_response_code(400);
    exit('Bad Request');
}

/*
 * Let PHP serve existing files and directories normally.
 */
$file = realpath($publicRoot . $decodedPath);
$realRoot = realpath($publicRoot);

if (
    $file !== false &&
    $realRoot !== false &&
    str_starts_with($file, $realRoot . DIRECTORY_SEPARATOR) &&
    is_file($file)
) {
    return false;
}

/*
 * Root URL: serve homepage.
 */
if ($decodedPath === '/') {
    return false;
}

/*
 * Only one-segment restaurant slugs are accepted.
 */
$slug = trim($decodedPath, '/');

if (
    $slug === '' ||
    str_contains($slug, '/') ||
    !preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug)
) {
    http_response_code(404);
    exit('Not Found');
}

require_once dirname(__DIR__) . '/app/bootstrap.php';

if (!\QMenuFy\Core\PublicUrl::isValidSlug($slug)) {
    http_response_code(404);
    exit('Not Found');
}

$_GET['slug'] = $slug;

require $publicRoot . '/menu.php';
