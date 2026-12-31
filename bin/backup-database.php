<?php

declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

use QMenuFy\Core\Database;

$root = dirname(__DIR__);
$storage = $root . '/storage';
$backupDirectory = $storage . '/backups';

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

    if (!is_dir($storage) || is_link($storage)) {
        throw new RuntimeException('Storage directory is missing or unsafe.');
    }

    if (!is_dir($backupDirectory)) {
        if (!mkdir($backupDirectory, 0700, true) && !is_dir($backupDirectory)) {
            throw new RuntimeException('Could not create backup directory.');
        }
    }

    if (is_link($backupDirectory) || !is_writable($backupDirectory)) {
        throw new RuntimeException('Backup directory is unsafe or not writable.');
    }

    $dumpBinary = trim((string) shell_exec(
        'command -v mariadb-dump 2>/dev/null'
    ));

    if ($dumpBinary === '') {
        $dumpBinary = trim((string) shell_exec(
            'command -v mysqldump 2>/dev/null'
        ));
    }

    if ($dumpBinary === '' || !is_executable($dumpBinary)) {
        throw new RuntimeException(
            'mariadb-dump or mysqldump executable was not found.'
        );
    }

    $filename = 'qmenufy_' . gmdate('Ymd_His') . '_'
        . bin2hex(random_bytes(4)) . '.sql';

    $backupPath = $backupDirectory . '/' . $filename;
    $output = fopen($backupPath, 'xb');

    if ($output === false) {
        throw new RuntimeException('Could not create backup file.');
    }

    chmod($backupPath, 0600);

    $environment = getenv();

    if (!is_array($environment)) {
        $environment = [];
    }

    $environment['MYSQL_PWD'] = $config['password'];

    $command = [
        $dumpBinary,
        '--host=' . $config['host'],
        '--port=' . (string) $port,
        '--user=' . $config['username'],
        '--default-character-set=utf8mb4',
        '--single-transaction',
        '--quick',
        '--skip-lock-tables',
        '--triggers',
        '--hex-blob',
        '--add-drop-table',
        $config['database'],
    ];

    $process = proc_open(
        $command,
        [
            0 => ['pipe', 'r'],
            1 => $output,
            2 => ['pipe', 'w'],
        ],
        $pipes,
        $root,
        $environment
    );

    if (!is_resource($process)) {
        fclose($output);
        @unlink($backupPath);
        throw new RuntimeException('Could not start database backup process.');
    }

    fclose($pipes[0]);
    $errorOutput = stream_get_contents($pipes[2]);
    fclose($pipes[2]);
    fclose($output);

    $exitCode = proc_close($process);

    clearstatcache(true, $backupPath);

    if (
        $exitCode !== 0 ||
        !is_file($backupPath) ||
        filesize($backupPath) === 0
    ) {
        @unlink($backupPath);

        throw new RuntimeException(
            'Database backup failed. ' . trim((string) $errorOutput)
        );
    }

    echo "[PASS] Database backup created.\n";
    echo "File: storage/backups/{$filename}\n";
    echo "Size: " . number_format(filesize($backupPath)) . " bytes\n";
    echo "Permissions: 0600\n";
} catch (Throwable $exception) {
    fwrite(STDERR, "[FAIL] " . $exception->getMessage() . PHP_EOL);
    exit(1);
}
