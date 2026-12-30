<?php

declare(strict_types=1);

namespace QMenuFy\Core;

use PDO;
use PDOException;
use RuntimeException;

final class Database
{
    private static ?PDO $connection = null;

    public static function connection(): PDO
    {
        if (self::$connection instanceof PDO) {
            return self::$connection;
        }

        $configPath = dirname(__DIR__, 2) . '/config/database.php';

        if (!is_file($configPath)) {
            throw new RuntimeException(
                'Database configuration file not found.'
            );
        }

        $config = require $configPath;

        if (!is_array($config)) {
            throw new RuntimeException('Database configuration is invalid.');
        }

        foreach (['host', 'database', 'username', 'password', 'charset'] as $key) {
            if (!array_key_exists($key, $config) || !is_string($config[$key])) {
                throw new RuntimeException('Database configuration is invalid.');
            }
        }

        if (
            trim($config['host']) === '' ||
            trim($config['database']) === '' ||
            trim($config['username']) === '' ||
            $config['charset'] !== 'utf8mb4'
        ) {
            throw new RuntimeException('Database configuration is invalid.');
        }

        $port = $config['port'] ?? null;

        if (
            !(is_int($port) || (is_string($port) && ctype_digit($port))) ||
            (int) $port < 1 ||
            (int) $port > 65535
        ) {
            throw new RuntimeException('Database configuration is invalid.');
        }

        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=%s',
            $config['host'],
            (int) $port,
            $config['database'],
            $config['charset']
        );

        try {
            self::$connection = new PDO(
                $dsn,
                $config['username'],
                $config['password'],
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ]
            );

            return self::$connection;
        } catch (PDOException $exception) {
            throw new RuntimeException(
                'Database connection failed.',
                0,
                $exception
            );
        }
    }
}
