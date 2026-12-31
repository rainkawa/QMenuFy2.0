<?php

declare(strict_types=1);

echo "========================================\n";
echo " QMenuFy 2.4.4.9 DATABASE RELEASE TEST\n";
echo "========================================\n";

$root = dirname(__DIR__);

$read = static function (string $path) use ($root): string {
    $content = file_get_contents($root . '/' . $path);

    if (!is_string($content)) {
        throw new RuntimeException('Could not read ' . $path);
    }

    return $content;
};

$checks = [];

$config = $read('config/app.php');
$schema = $read('database/schema.sql');
$migrate = $read('bin/migrate.php');
$check = $read('bin/check.php');
$ci = $read('.github/workflows/ci.yml');
$install = $read('INSTALL.md');
$readme = $read('README.md');
$gitignore = $read('.gitignore');
$backup = $read('bin/backup-database.php');
$restore = $read('bin/restore-database.php');
$migrationGuide = $read('database/migrations/README.md');

$checks['Application version is 2.4.4.10'] =
    str_contains($config, "'version' => '2.4.4.10'");

$expectedTables = [
    'restaurants',
    'users',
    'categories',
    'products',
    'product_translations',
    'category_translations',
];

preg_match_all(
    '/CREATE\s+TABLE\s+IF\s+NOT\s+EXISTS\s+([a-zA-Z0-9_]+)/i',
    $schema,
    $tableMatches
);

$schemaTables = $tableMatches[1] ?? [];

foreach ($expectedTables as $table) {
    $checks['Initial schema contains table: ' . $table] =
        in_array($table, $schemaTables, true);
}

preg_match_all(
    '/CREATE\s+TABLE\s+IF\s+NOT\s+EXISTS\s+[a-zA-Z0-9_]+(.*?)ENGINE\s*=\s*InnoDB/is',
    $schema,
    $engineMatches
);

$checks['Every initial schema table uses InnoDB'] =
    count($schemaTables) > 0 &&
    count($schemaTables) === count($engineMatches[0]);

$checks['Initial schema uses utf8mb4'] =
    str_contains($schema, 'DEFAULT CHARSET=utf8mb4');

$checks['Initial schema defines foreign keys'] =
    substr_count(strtoupper($schema), 'FOREIGN KEY') >= 5;

$checks['Initial schema avoids destructive database selection'] =
    !preg_match('/^\s*(CREATE\s+DATABASE|USE\s+)/im', $schema);

$migrationFiles = glob($root . '/database/migrations/*.php') ?: [];
sort($migrationFiles, SORT_STRING);

$validMigrations = count($migrationFiles) > 0;
$migrationNames = [];

foreach ($migrationFiles as $file) {
    $name = basename($file);

    if (
        !preg_match(
            '/^(\d{8})_(\d{6})_[a-z0-9_]+\.php$/D',
            $name,
            $parts
        )
    ) {
        $validMigrations = false;
        continue;
    }

    $timestamp = DateTimeImmutable::createFromFormat(
        '!Ymd His',
        $parts[1] . ' ' . $parts[2]
    );

    if (
        $timestamp === false ||
        $timestamp->format('Ymd_His') !== $parts[1] . '_' . $parts[2]
    ) {
        $validMigrations = false;
    }

    $definition = require $file;

    if (
        !is_array($definition) ||
        !isset($definition['description']) ||
        !is_string($definition['description']) ||
        trim($definition['description']) === '' ||
        !isset($definition['up']) ||
        !is_callable($definition['up'])
    ) {
        $validMigrations = false;
    }

    $migrationNames[] = $name;
}

$checks['All migration files have valid names and definitions'] =
    $validMigrations;

$checks['Migration filenames are unique'] =
    count($migrationNames) === count(array_unique($migrationNames));

$checks['Migration runner validates migration checksums'] =
    str_contains($migrate, 'hash_file') &&
    str_contains($migrate, 'hash_equals');

$checks['Migration runner uses an advisory lock'] =
    str_contains($migrate, 'GET_LOCK') &&
    str_contains($migrate, 'RELEASE_LOCK');

$checks['Migration runner checks the initial schema'] =
    str_contains($migrate, '$requiredSchemaTables');

$checks['Backup command uses transactional dump'] =
    str_contains($backup, '--single-transaction') &&
    str_contains($backup, '--quick');

$checks['Backup command avoids table locks'] =
    str_contains($backup, '--skip-lock-tables');

$checks['Backup command protects backup file permissions'] =
    str_contains($backup, 'chmod($backupPath, 0600)');

$checks['Backup command refuses symbolic-link directories'] =
    str_contains($backup, 'is_link($storage)') &&
    str_contains($backup, 'is_link($backupDirectory)');

$checks['Backup command does not expose password in command arguments'] =
    str_contains($backup, "['MYSQL_PWD']") &&
    !str_contains($backup, '--password=');

$checks['Restore requires explicit database confirmation'] =
    str_contains($restore, '--confirm=') &&
    str_contains($restore, "'--confirm=' . \$config['database']");

$checks['Restore only accepts generated backup filenames'] =
    str_contains($restore, 'qmenufy_') &&
    str_contains($restore, 'basename($filename)');

$checks['Restore rejects symbolic links'] =
    str_contains($restore, 'is_link($backupDirectory)') &&
    str_contains($restore, 'is_link($backupPath)');

$checks['Restore validates canonical backup path'] =
    str_contains($restore, 'realpath($backupDirectory)') &&
    str_contains($restore, 'dirname($realFile) !== $realDirectory');

$checks['Restore does not expose password in command arguments'] =
    str_contains($restore, "['MYSQL_PWD']") &&
    !str_contains($restore, '--password=');

$checks['Backup files are excluded from Git'] =
    str_contains($gitignore, '/storage/backups/');

$checks['System check registers backup and restore commands'] =
    str_contains($check, 'bin/backup-database.php') &&
    str_contains($check, 'bin/restore-database.php');

$checks['System check registers database release test'] =
    str_contains($check, 'bin/test-database-release.php');

$checks['CI runs all database installation and release tests'] =
    str_contains($ci, "find bin -maxdepth 1 -type f -name 'test-*.php'") &&
    str_contains($ci, 'php "$test_file"') &&
    str_contains($ci, 'php bin/migrate.php up');

$checks['Installation guide documents backup command'] =
    str_contains($install, 'php bin/backup-database.php');

$checks['Installation guide documents restore command'] =
    str_contains($install, 'php bin/restore-database.php');

$checks['Migration guide documents backup before updates'] =
    str_contains($migrationGuide, 'php bin/backup-database.php');

$checks['README documents database backup and restore'] =
    str_contains($readme, 'php bin/backup-database.php') &&
    str_contains($readme, 'php bin/restore-database.php');

$failed = 0;

foreach ($checks as $name => $passed) {
    echo ($passed ? '[PASS] ' : '[FAIL] ') . $name . PHP_EOL;

    if (!$passed) {
        $failed++;
    }
}

echo "----------------------------------------\n";
echo 'PASS: ' . (count($checks) - $failed)
    . ' | FAIL: ' . $failed . PHP_EOL;

if ($failed > 0) {
    echo "DATABASE RELEASE TEST FAILED.\n";
    exit(1);
}

echo "ALL DATABASE RELEASE TESTS PASSED.\n";
