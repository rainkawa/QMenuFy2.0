<?php

declare(strict_types=1);

echo "========================================\n";
echo " QMenuFy DATABASE INSTALLATION TEST\n";
echo "========================================\n";

$root = dirname(__DIR__);

$schemaPath = $root . '/database/schema.sql';
$migrationPath = $root
    . '/database/migrations/20261230_010000_enforce_single_restaurant_manager.php';
$migratePath = $root . '/bin/migrate.php';
$databaseClassPath = $root . '/app/Core/Database.php';
$systemCheckPath = $root . '/bin/check.php';
$installGuidePath = $root . '/INSTALL.md';
$storageMarkerPath = $root . '/storage/.gitkeep';

$schema = file_get_contents($schemaPath);
$migration = file_get_contents($migrationPath);
$migrate = file_get_contents($migratePath);
$databaseClass = file_get_contents($databaseClassPath);
$systemCheck = file_get_contents($systemCheckPath);
$installGuide = file_get_contents($installGuidePath);
$adminCreation = file_get_contents($root . '/bin/create-admin.php');

$checks = [];

$checks['Schema file is readable'] = $schema !== false;
$checks['Migration file is readable'] = $migration !== false;
$checks['Migration runner is readable'] = $migrate !== false;
$checks['Database class is readable'] = $databaseClass !== false;
$checks['System check is readable'] = $systemCheck !== false;
$checks['Installation guide is readable'] = $installGuide !== false;

$checks['Admin creation preserves password whitespace'] =
    $adminCreation !== false &&
    str_contains($adminCreation, 'rtrim((string) fgets(STDIN)');

$checks['Admin creation hides password on supported terminals'] =
    $adminCreation !== false &&
    str_contains($adminCreation, 'stream_isatty(STDIN)') &&
    str_contains($adminCreation, 'stty -echo') &&
    str_contains($adminCreation, 'stty echo');

$checks['Admin creation validates bcrypt password byte limit'] =
    $adminCreation !== false &&
    str_contains($adminCreation, 'PASSWORD_DEFAULT === PASSWORD_BCRYPT') &&
    str_contains($adminCreation, 'strlen($password) > 72');

$checks['Admin password validation messages use real newlines'] =
    $adminCreation !== false &&
    str_contains($adminCreation, 'characters.' . "\\n" . '");') &&
    str_contains($adminCreation, 'bytes.' . "\\n" . '");') &&
    !str_contains($adminCreation, 'characters.\\\\n');

$checks['Admin password input failures are handled safely'] =
    $adminCreation !== false &&
    str_contains($adminCreation, 'catch (Throwable)') &&
    str_contains($adminCreation, 'Password input failed.');

$checks['Admin password input error uses a real newline'] =
    $adminCreation !== false &&
    str_contains($adminCreation, 'terminal support.' . "\\n" . '");') &&
    !str_contains($adminCreation, 'terminal support.\\\\n');

$checks['Admin creation validates password character length'] =
    $adminCreation !== false &&
    str_contains($adminCreation, "mb_strlen(");

$checks['Storage directory is preserved in repository'] =
    is_file($storageMarkerPath);

if ($installGuide !== false) {
    $checks['Installation guide creates required directories'] =
        str_contains($installGuide, 'mkdir -p storage public/uploads');
}

if (
    $databaseClass !== false &&
    $systemCheck !== false
) {
    $checks['Database configuration is validated before PDO connection'] =
        str_contains($databaseClass, 'Database configuration is invalid.') &&
        str_contains($databaseClass, "'host', 'database', 'username', 'password', 'charset'") &&
        str_contains($databaseClass, '(int) $port > 65535') &&
        str_contains($databaseClass, "'utf8mb4'");

    $checks['Database connection error does not expose PDO message'] =
        str_contains($databaseClass, "'Database connection failed.'") &&
        !str_contains($databaseClass, "'Database connection failed: '");

    $checks['System check verifies storage directory'] =
        str_contains($systemCheck, "'/storage'") &&
        str_contains($systemCheck, "'Storage directory'") &&
        str_contains($systemCheck, 'is_writable($storagePath)');

    $checks['System check validates all database configuration value types'] =
        str_contains($systemCheck, "foreach (['host', 'database', 'username', 'password', 'charset'] as " . '$key' . ")") &&
        str_contains($systemCheck, 'is_string($databaseConfig[$key])');

    $checks['System check validates database port type'] =
        str_contains($systemCheck, 'is_int($port)') &&
        str_contains($systemCheck, 'is_string($port)') &&
        str_contains($systemCheck, 'ctype_digit($port)');

    $checks['System check validates database port range'] =
        str_contains($systemCheck, '(int) $port >= 1') &&
        str_contains($systemCheck, '(int) $port <= 65535');

    $checks['System check rejects empty database connection fields'] =
        str_contains($systemCheck, "trim(" . '$databaseConfig' . "['host']) !== ''") &&
        str_contains($systemCheck, "trim(" . '$databaseConfig' . "['database']) !== ''") &&
        str_contains($systemCheck, "trim(" . '$databaseConfig' . "['username']) !== ''");

    $checks['System check requires utf8mb4 charset'] =
        str_contains($systemCheck, '$databaseConfig[\'charset\'] === \'utf8mb4\'');
}

if (
    $schema !== false &&
    $migration !== false &&
    $migrate !== false
) {
    $checks['Schema does not create a database'] =
        !preg_match('/^\s*CREATE\s+DATABASE\b/im', $schema);

    $checks['Schema does not select a database'] =
        !preg_match('/^\s*USE\s+/im', $schema);

    $checks['Schema has no trailing commas before closing definitions'] =
        !preg_match('/,\s*\)/', $schema);

    preg_match_all('/CREATE\s+TABLE\s+IF\s+NOT\s+EXISTS/i', $schema, $tables);
    preg_match_all(
        '/\)\s*ENGINE\s*=\s*InnoDB\s+DEFAULT\s+CHARSET\s*=\s*utf8mb4\s+COLLATE\s*=\s*utf8mb4_unicode_ci\s*;/i',
        $schema,
        $charsets
    );

    $checks['Every schema table explicitly uses utf8mb4'] =
        count($tables[0]) > 0 &&
        count($tables[0]) === count($charsets[0]);

    $checks['Fresh schema leaves manager index to migration'] =
        !str_contains($schema, 'uq_users_restaurant_role');

    $checks['Manager migration creates unique index'] =
        str_contains($migration, 'ADD UNIQUE KEY uq_users_restaurant_role');

    $lockPosition = strpos($migrate, 'SELECT GET_LOCK');
    $readPosition = strpos($migrate, 'FROM schema_migrations');

    $schemaGuardPosition = strpos(
        $migrate,
        '$requiredSchemaTables = ['
    );
    $trackingCreatePosition = strpos(
        $migrate,
        'CREATE TABLE IF NOT EXISTS schema_migrations'
    );

    $checks['Initial schema is validated before migration tracking is created'] =
        $schemaGuardPosition !== false &&
        $trackingCreatePosition !== false &&
        $schemaGuardPosition < $trackingCreatePosition &&
        str_contains($migrate, "'restaurants'") &&
        str_contains($migrate, "'users'") &&
        str_contains($migrate, "'categories'") &&
        str_contains($migrate, "'products'") &&
        str_contains($migrate, "'product_translations'") &&
        str_contains($migrate, "'category_translations'");

    $checks['Migration lock is acquired before applied records are read'] =
        $lockPosition !== false &&
        $readPosition !== false &&
        $lockPosition < $readPosition;

    $checks['Migration lock is released after migration execution'] =
        str_contains($migrate, 'SELECT RELEASE_LOCK(?)');

    $checks['Migration lock is only acquired for up command'] =
        str_contains($migrate, "if (\$command === 'up')") &&
        str_contains($migrate, 'GET_LOCK');

    $checks['Migration filenames enforce database length limit'] =
        str_contains($migrate, 'strlen($name) > 190');

    $checks['Migration timestamps are calendar-valid'] =
        str_contains($migrate, 'DateTimeImmutable::createFromFormat') &&
        str_contains($migrate, "format('Ymd_His')");

    $checks['Migration descriptions are non-empty and within database limit'] =
        str_contains($migrate, 'trim($definition[\'description\']) === \'\'') &&
        str_contains($migrate, 'mb_strlen($definition[\'description\'], \'UTF-8\') > 255');

    $checks['Migration checksum failures are handled'] =
        str_contains($migrate, '$checksum = hash_file') &&
        str_contains($migrate, '!is_string($checksum)');
}

$failed = false;

foreach ($checks as $name => $passed) {
    echo ($passed ? '[PASS] ' : '[FAIL] ') . $name . PHP_EOL;

    if (!$passed) {
        $failed = true;
    }
}

echo "----------------------------------------\n";
echo 'PASS: ' . count(array_filter($checks)) .
    ' | FAIL: ' . count(array_filter($checks, static fn ($v) => !$v)) .
    PHP_EOL;

if ($failed) {
    echo "DATABASE INSTALLATION TEST FAILED.\n";
    exit(1);
}

echo "ALL DATABASE INSTALLATION TESTS PASSED.\n";
