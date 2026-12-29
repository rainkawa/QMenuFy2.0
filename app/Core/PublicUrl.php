<?php

declare(strict_types=1);

namespace QMenuFy\Core;

final class PublicUrl
{
    private const RESERVED_SLUGS = [
        'admin', 'platform', 'login', 'logout',
        'menu', 'menu-php', 'index', 'index-php',
        'router', 'router-php', 'assets', 'uploads',
        'storage', 'api', 'robots', 'robots-txt',
        'favicon', 'favicon-ico', 'sitemap',
        'sitemap-xml', 'health', 'status',
    ];

    public static function isValidSlug(string $slug): bool
    {
        if (
            $slug === '' ||
            strlen($slug) > 180 ||
            !preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug)
        ) {
            return false;
        }

        return !in_array($slug, self::RESERVED_SLUGS, true);
    }

    public static function menuUrl(string $slug, string $baseUrl): string
    {
        if (!self::isValidSlug($slug)) {
            throw new \RuntimeException('Invalid restaurant menu slug.');
        }

        $baseUrl = trim($baseUrl);

        if ($baseUrl === '' || strlen($baseUrl) > 255) {
            throw new \RuntimeException('Public base URL is missing or too long.');
        }

        $parts = parse_url($baseUrl);

        if (
            $parts === false ||
            strtolower((string) ($parts['scheme'] ?? '')) !== 'https' ||
            empty($parts['host']) ||
            isset($parts['user']) ||
            isset($parts['pass']) ||
            isset($parts['query']) ||
            isset($parts['fragment']) ||
            (isset($parts['path']) && !in_array($parts['path'], ['', '/'], true))
        ) {
            throw new \RuntimeException(
                'Public base URL must be a clean HTTPS origin.'
            );
        }

        $host = strtolower((string) $parts['host']);

        if (
            filter_var($host, FILTER_VALIDATE_IP) !== false ||
            filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) === false ||
            !str_contains($host, '.')
        ) {
            throw new \RuntimeException('Public base URL must use a valid public domain.');
        }

        if (isset($parts['port']) && (int) $parts['port'] !== 443) {
            throw new \RuntimeException('Public base URL must use standard HTTPS port.');
        }

        return 'https://' . $host . '/' . rawurlencode($slug);
    }
}
