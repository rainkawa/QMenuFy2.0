<?php

declare(strict_types=1);

namespace QMenuFy\Core;

use RuntimeException;

final class LoginRateLimiter
{
    private const MAX_ATTEMPTS = 5;
    private const IP_MAX_ATTEMPTS = 20;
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

    public static function ipKey(string $ip): string
    {
        return hash('sha256', 'ip|' . $ip);
    }

    private static function withStore(callable $callback): mixed
    {
        $directory = self::directory();

        if (
            !is_dir($directory) &&
            !mkdir($directory, 0700, true) &&
            !is_dir($directory)
        ) {
            throw new RuntimeException('Rate limit storage unavailable.');
        }

        $lockPath = $directory . '/attempts.lock';
        $dataPath = $directory . '/attempts.json';

        $lock = fopen($lockPath, 'c');

        if ($lock === false) {
            throw new RuntimeException('Rate limit lock unavailable.');
        }

        try {
            if (!flock($lock, LOCK_EX)) {
                throw new RuntimeException('Rate limit lock unavailable.');
            }

            @chmod($lockPath, 0600);

            $handle = fopen($dataPath, 'c+');

            if ($handle === false) {
                throw new RuntimeException('Rate limit storage unavailable.');
            }

            try {
                @chmod($dataPath, 0600);

                rewind($handle);
                $raw = stream_get_contents($handle);

                if ($raw === false) {
                    throw new RuntimeException('Cannot read rate limit storage.');
                }

                $records = [];

                if ($raw !== '') {
                    $decoded = json_decode($raw, true);

                    if (!is_array($decoded)) {
                        throw new RuntimeException('Invalid rate limit storage.');
                    }

                    $records = $decoded;
                }

                $now = time();

                foreach ($records as $key => $record) {
                    if (
                        !is_string($key) ||
                        !preg_match('/^[a-f0-9]{64}$/', $key) ||
                        !is_array($record)
                    ) {
                        unset($records[$key]);
                        continue;
                    }

                    $started = (int) ($record['started_at'] ?? 0);
                    $blocked = (int) ($record['blocked_until'] ?? 0);

                    $expires = max(
                        $started + self::WINDOW_SECONDS,
                        $blocked
                    );

                    if ($started <= 0 || $expires <= $now) {
                        unset($records[$key]);
                    }
                }

                $result = $callback($records, $now);

                $json = json_encode(
                    $records,
                    JSON_THROW_ON_ERROR
                );

                rewind($handle);

                if (!ftruncate($handle, 0)) {
                    throw new RuntimeException('Cannot update rate limit storage.');
                }

                $written = fwrite($handle, $json);

                if ($written === false || $written !== strlen($json)) {
                    throw new RuntimeException('Cannot write rate limit storage.');
                }

                if (!fflush($handle)) {
                    throw new RuntimeException('Cannot flush rate limit storage.');
                }

                return $result;
            } finally {
                fclose($handle);
            }
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    private static function remainingFor(
        string $key,
        int $maximum
    ): int {
        return self::withStore(
            function (array &$records, int $now) use ($key, $maximum): int {
                $record = $records[$key] ?? null;

                if (!is_array($record)) {
                    return 0;
                }

                $blockedUntil = (int) ($record['blocked_until'] ?? 0);

                if ($blockedUntil > $now) {
                    return $blockedUntil - $now;
                }

                $started = (int) ($record['started_at'] ?? 0);

                if (
                    $started <= 0 ||
                    ($now - $started) >= self::WINDOW_SECONDS
                ) {
                    unset($records[$key]);
                    return 0;
                }

                if ((int) ($record['attempts'] ?? 0) >= $maximum) {
                    unset($records[$key]);
                }

                return 0;
            }
        );
    }

    private static function failedFor(
        string $key,
        int $maximum
    ): void {
        self::withStore(
            function (array &$records, int $now) use ($key, $maximum): void {
                $record = $records[$key] ?? [];
                $started = (int) ($record['started_at'] ?? 0);

                if (
                    $started <= 0 ||
                    ($now - $started) >= self::WINDOW_SECONDS
                ) {
                    $record = [
                        'started_at' => $now,
                        'attempts' => 0,
                        'blocked_until' => 0,
                    ];
                }

                $record['attempts'] =
                    (int) ($record['attempts'] ?? 0) + 1;

                if ($record['attempts'] >= $maximum) {
                    $record['blocked_until'] = $now + self::BLOCK_SECONDS;
                }

                $records[$key] = $record;
            }
        );
    }

    private static function clearKey(string $key): void
    {
        self::withStore(
            function (array &$records) use ($key): void {
                unset($records[$key]);
            }
        );
    }

    public static function remaining(string $key): int
    {
        return self::remainingFor($key, self::MAX_ATTEMPTS);
    }

    public static function remainingIp(string $key): int
    {
        return self::remainingFor($key, self::IP_MAX_ATTEMPTS);
    }

    public static function failed(string $key): void
    {
        self::failedFor($key, self::MAX_ATTEMPTS);
    }

    public static function failedIp(string $key): void
    {
        self::failedFor($key, self::IP_MAX_ATTEMPTS);
    }

    public static function clear(string $key): void
    {
        self::clearKey($key);
    }

    public static function clearIp(string $key): void
    {
        self::clearKey($key);
    }
}
