<?php

declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

use QMenuFy\Core\Database;

$root = dirname(__DIR__);

try {
    Database::connection();

    $config = require $root . '/config/database.php';

    if (!is_array($config)) {
        throw new RuntimeException('Database configuration is invalid.');
    }

    foreach (['host', 'database', 'username', 'password', 'charset'] as $key) {
        if (!isset($config[$key]) || !is_string($config[$key])) {
            throw new RuntimeException('Database configuration is incomplete.');
        }
    }

    $port = $config['port'] ?? null;

    if (
        !(is_int($port) || (is_string($port) && ctype_digit($port))) ||
        (int) $port < 1 ||
        (int) $port > 65535 ||
        !preg_match('/^[A-Za-z0-9_]+$/D', $config['database'])
    ) {
        throw new RuntimeException('Database configuration is invalid.');
    }

    $filename = $argv[1] ?? '';
    $confirmation = $argv[2] ?? '';

    if (
        !is_string($filename) ||
        basename($filename) !== $filename ||
        !preg_match(
            '/^qmenufy_\d{8}_\d{6}_[a-f0-9]{8}\.sql$/D',
            $filename
        )
    ) {
        throw new RuntimeException(
            'Usage: php bin/restore-database.php BACKUP_FILENAME.sql --confirm=DATABASE_NAME'
        );
    }

    if ($confirmation !== '--confirm=' . $config['database']) {
        throw new RuntimeException(
            'Restore requires exact database confirmation: --confirm='
            . $config['database']
        );
    }

    $storage = $root . '/storage';
    $backupDirectory = $storage . '/backups';
    $backupPath = $backupDirectory . '/' . $filename;

    if (
        !is_dir($storage) ||
        is_link($storage) ||
        !is_dir($backupDirectory) ||
        is_link($backupDirectory)
    ) {
        throw new RuntimeException('Backup directory is missing or unsafe.');
    }

    if (
        !is_file($backupPath) ||
        is_link($backupPath) ||
        !is_readable($backupPath) ||
        filesize($backupPath) === 0
    ) {
        throw new RuntimeException('Backup file is missing, empty or unsafe.');
    }

    $realDirectory = realpath($backupDirectory);
    $realFile = realpath($backupPath);

    if (
        $realDirectory === false ||
        $realFile === false ||
        dirname($realFile) !== $realDirectory
    ) {
        throw new RuntimeException('Backup file path is invalid.');
    }

    $clientBinary = trim((string) shell_exec(
        'command -v mariadb 2>/dev/null'
    ));

    if ($clientBinary === '') {
        $clientBinary = trim((string) shell_exec(
            'command -v mysql 2>/dev/null'
        ));
    }

    if ($clientBinary === '' || !is_executable($clientBinary)) {
        throw new RuntimeException(
            'mariadb or mysql client executable was not found.'
        );
    }

    $input = fopen($realFile, 'rb');

    if ($input === false) {
        throw new RuntimeException('Could not open backup file.');
    }

    $environment = getenv();

    if (!is_array($environment)) {
        $environment = [];
    }

    $environment['MYSQL_PWD'] = $config['password'];

    $command = [
        $clientBinary,
        '--host=' . $config['host'],
        '--port=' . (string) $port,
        '--user=' . $config['username'],
        '--default-character-set=utf8mb4',
        '--database=' . $config['database'],
    ];

    echo "WARNING: This operation replaces database tables and data.\n";
    echo "Database: " . $config['database'] . "\n";
    echo "Backup: " . $filename . "\n";

    $process = proc_open(
        $command,
        [
            0 => $input,
            1 => ['file', '/dev/null', 'a'],
            2 => ['pipe', 'w'],
        ],
        $pipes,
        $root,
        $environment
    );

    if (!is_resource($process)) {
        fclose($input);
        throw new RuntimeException('Could not start database restore process.');
    }

    $errorOutput = stream_get_contents($pipes[2]);
    fclose($pipes[2]);
    fclose($input);

    $exitCode = proc_close($process);

    if ($exitCode !== 0) {
        throw new RuntimeException(
            'Database restore failed. Inspect the database before retrying. '
            . trim((string) $errorOutput)
        );
    }

    echo "[PASS] Database restore completed.\n";
} catch (Throwable $exception) {
    fwrite(STDERR, "[FAIL] " . $exception->getMessage() . PHP_EOL);
    exit(1);
}
