<?php

declare(strict_types=1);

echo "========================================\n";
echo " QMenuFy 2.4.4.10 RELEASE READINESS TEST\n";
echo "========================================\n";

$root = dirname(__DIR__);

$read = static function (string $path) use ($root): string {
    $content = file_get_contents($root . '/' . $path);

    if (!is_string($content)) {
        throw new RuntimeException('Could not read ' . $path);
    }

    return $content;
};

$app = require $root . '/config/app.php';
$readme = $read('README.md');
$install = $read('INSTALL.md');
$ci = $read('.github/workflows/ci.yml');
$gitignore = $read('.gitignore');
$check = $read('bin/check.php');
$appConfigTest = $read('bin/test-app-config.php');
$legalTest = $read('bin/test-legal.php');
$supportTest = $read('bin/test-support.php');
$legacyReleaseTest = $read('bin/test-release-2.3.1.php');

$checks = [
    'Application name is QMenuFy' =>
        ($app['name'] ?? null) === 'QMenuFy',

    'Application version is 2.4.4.10' =>
        ($app['version'] ?? null) === '2.4.4.10',

    'Production environment is selected' =>
        ($app['environment'] ?? null) === 'production',

    'Official HTTPS domain is configured' =>
        ($app['public_base_url'] ?? null) === 'https://qmenufy.com',

    'Official timezone is configured' =>
        ($app['timezone'] ?? null) === 'Europe/Belgrade',

    'Official support email is configured' =>
        ($app['support']['email'] ?? null) === 'info@qmenufy.com',

    'Official WhatsApp number is configured' =>
        ($app['support']['whatsapp'] ?? null) === '38349317381',

    'README title matches final release' =>
        str_starts_with($readme, '# QMenuFy 2.4.4.10'),

    'README release section matches final release' =>
        str_contains($readme, '## Release 2.4.4.10'),

    'README contains 2.5.0 launch readiness guidance' =>
        str_contains($readme, '## 2.5.0 launch readiness'),

    'README documents official domain' =>
        str_contains($readme, 'https://qmenufy.com'),

    'Installation guide title matches final release' =>
        str_starts_with($install, '# QMenuFy 2.4.4.10'),

    'Installation guide contains final readiness checklist' =>
        str_contains($install, '## 10. Final release readiness'),

    'Installation guide documents public document root' =>
        str_contains($install, "public/` directory"),

    'Installation guide protects private database configuration' =>
        str_contains($install, 'Never commit') &&
        str_contains($install, 'config/database.php'),

    'Installation guide documents private SMTP configuration' =>
        str_contains($install, 'config/mail.php') &&
        str_contains($install, 'Never commit SMTP credentials'),

    'Installation guide documents backup and restore' =>
        str_contains($install, 'php bin/backup-database.php') &&
        str_contains($install, 'php bin/restore-database.php'),

    'CI retains PHP 8.1 compatibility' =>
        str_contains($ci, "'8.1'"),

    'CI retains PHP 8.5 compatibility' =>
        str_contains($ci, "'8.5'"),

    'CI automatically discovers PHP test files' =>
        str_contains($ci, "find bin -maxdepth 1 -type f -name 'test-*.php'"),

    'CI executes discovered PHP test files' =>
        str_contains($ci, 'php "$test_file"'),

    'CI includes application configuration test' =>
        is_file($root . '/bin/test-app-config.php'),

    'CI includes database installation test' =>
        is_file($root . '/bin/test-database-install.php'),

    'CI includes database release test' =>
        is_file($root . '/bin/test-database-release.php'),

    'CI includes final security test' =>
        is_file($root . '/bin/test-security-final.php'),

    'CI includes final release readiness test' =>
        is_file($root . '/bin/test-release-readiness.php'),

    'System check registers final release readiness test' =>
        str_contains($check, "'Release readiness test' => 'bin/test-release-readiness.php'"),

    'Application config test expects final version' =>
        str_contains($appConfigTest, "=== '2.4.4.10'"),

    'Legal test expects final version' =>
        str_contains($legalTest, "=== '2.4.4.10'"),

    'Support test expects final version' =>
        str_contains($supportTest, "'version' => '2.4.4.10'"),

    'Legacy release test expects current application version' =>
        str_contains($legacyReleaseTest, "=== '2.4.4.10'") &&
        str_contains($legacyReleaseTest, "?? '2.4.4.10'"),

    'Database credentials remain excluded from Git' =>
        str_contains($gitignore, '/config/database.php'),

    'SMTP credentials remain excluded from Git' =>
        str_contains($gitignore, '/config/mail.php'),

    'Database backups remain excluded from Git' =>
        str_contains($gitignore, '/storage/backups/'),

    'No www prefix is used in official domain' =>
        !str_contains((string) ($app['public_base_url'] ?? ''), 'www.'),
];

$failed = 0;

foreach ($checks as $name => $passed) {
    echo ($passed ? '[PASS] ' : '[FAIL] ') . $name . PHP_EOL;

    if (!$passed) {
        $failed++;
    }
}

$headingMatches = [];
preg_match_all('/^## (\d+)\./m', $install, $headingMatches);
$headingNumbers = $headingMatches[1] ?? [];

$uniqueHeadings =
    count($headingNumbers) === count(array_unique($headingNumbers));

echo ($uniqueHeadings ? '[PASS] ' : '[FAIL] ')
    . 'Installation guide numbered sections are unique' . PHP_EOL;

if (!$uniqueHeadings) {
    $failed++;
}

echo "----------------------------------------\n";
echo 'PASS: ' . (count($checks) + 1 - $failed)
    . ' | FAIL: ' . $failed . PHP_EOL;

if ($failed > 0) {
    echo "RELEASE READINESS TEST FAILED.\n";
    exit(1);
}

echo "ALL RELEASE READINESS TESTS PASSED.\n";
