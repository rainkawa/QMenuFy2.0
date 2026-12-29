<?php

declare(strict_types=1);

namespace QMenuFy\Core;

final class PublicUrl
{
    public static function menuUrl(string $slug, string $baseUrl): string
    {
        $baseUrl = trim($baseUrl);

        if ($baseUrl === '') {
            throw new \RuntimeException(
                'Public base URL is not configured. Set public_base_url in config/app.php.'
            );
        }

        if (strlen($baseUrl) > 255) {
            throw new \RuntimeException('Public base URL is too long.');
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
                'Public base URL must be a clean HTTPS origin, such as https://example.com.'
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
            throw new \RuntimeException('Public base URL must use the standard HTTPS port.');
        }

        if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug)) {
            throw new \RuntimeException('Invalid restaurant menu slug.');
        }

        return 'https://' . $host .
            '/menu.php?slug=' . rawurlencode($slug);
    }
}
