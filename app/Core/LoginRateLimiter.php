<?php

declare(strict_types=1);

namespace QMenuFy\Core;

use RuntimeException;

final class LoginRateLimiter
{
    private const MAX_ATTEMPTS = 5;
    private const WINDOW_SECONDS = 900;
    private const BLOCK_SECONDS = 1800;

    private static function directory(): string
    {
        return dirname(__DIR__, 2) . '/storage/rate-limit';
    }

    public static function key(string $email, string $ip): string
    {
        return hash(
            'sha256',
            strtolower(trim($email)) . '|' . $ip
        );
    }

    private static function path(string $key): string
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $key)) {
            throw new RuntimeException('Invalid rate limit key.');
        }

        $directory = self::directory();

        if (
            !is_dir($directory) &&
            !mkdir($directory, 0700, true) &&
            !is_dir($directory)
        ) {
            throw new RuntimeException('Rate limit storage unavailable.');
        }

        return $directory . '/' . $key . '.json';
    }

    private static function locked(string $key, callable $callback): mixed
    {
        $path = self::path($key);
        $handle = fopen($path, 'c+');

        if ($handle === false) {
            throw new RuntimeException('Rate limit storage unavailable.');
        }

        try {
            if (!flock($handle, LOCK_EX)) {
                throw new RuntimeException('Rate limit lock unavailable.');
            }

            rewind($handle);
            $raw = stream_get_contents($handle);
            $data = [];

            if (is_string($raw) && $raw !== '') {
                $decoded = json_decode($raw, true);

                if (is_array($decoded)) {
                    $data = $decoded;
                }
            }

            $result = $callback($data);

            rewind($handle);
            ftruncate($handle, 0);
            fwrite($handle, json_encode($data, JSON_THROW_ON_ERROR));
            fflush($handle);

            return $result;
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }

    public static function remaining(string $key): int
    {
        return self::locked($key, function (array &$data): int {
            $now = time();
            $blockedUntil = (int) ($data['blocked_until'] ?? 0);

            if ($blockedUntil > $now) {
                return $blockedUntil - $now;
            }

            $started = (int) ($data['started_at'] ?? 0);

            if ($started === 0 || ($now - $started) >= self::WINDOW_SECONDS) {
                $data = [];
            }

            return 0;
        });
    }

    public static function failed(string $key): void
    {
        self::locked($key, function (array &$data): void {
            $now = time();
            $started = (int) ($data['started_at'] ?? 0);

            if ($started === 0 || ($now - $started) >= self::WINDOW_SECONDS) {
                $data = [
                    'started_at' => $now,
                    'attempts' => 0,
                    'blocked_until' => 0,
                ];
            }

            $data['attempts'] = (int) ($data['attempts'] ?? 0) + 1;

            if ($data['attempts'] >= self::MAX_ATTEMPTS) {
                $data['blocked_until'] = $now + self::BLOCK_SECONDS;
            }
        });
    }

    public static function clear(string $key): void
    {
        $path = self::path($key);

        if (is_file($path) && !is_link($path)) {
            @unlink($path);
        }
    }
}
