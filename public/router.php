<?php

declare(strict_types=1);

$publicRoot = realpath(__DIR__);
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

if ($decodedPath === '/') {
    return false;
}

$requested = realpath($publicRoot . $decodedPath);

if (
    $requested !== false &&
    $publicRoot !== false &&
    (
        $requested === $publicRoot ||
        str_starts_with($requested, $publicRoot . DIRECTORY_SEPARATOR)
    ) &&
    (is_file($requested) || is_dir($requested))
) {
    return false;
}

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

require __DIR__ . '/menu.php';
