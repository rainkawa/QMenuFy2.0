<?php

declare(strict_types=1);

echo "====================================\n";
echo " QMenuFy 2.0.0 SYSTEM CHECK\n";
echo "====================================\n";

$checks = [
    'PHP version 8.0+' => version_compare(PHP_VERSION, '8.0.0', '>='),
    'PDO extension' => extension_loaded('pdo'),
    'PDO MySQL driver' => in_array('mysql', PDO::getAvailableDrivers(), true),
    'Application bootstrap' => is_file(__DIR__ . '/../app/bootstrap.php'),
    'Database class' => is_file(__DIR__ . '/../app/Core/Database.php'),
    'Database schema' => is_file(__DIR__ . '/../database/schema.sql'),
    'Public entry point' => is_file(__DIR__ . '/../public/index.php'),
];

$failed = false;

foreach ($checks as $name => $passed) {
    echo ($passed ? '[PASS] ' : '[FAIL] ') . $name . PHP_EOL;

    if (!$passed) {
        $failed = true;
    }
}

echo "------------------------------------\n";

if ($failed) {
    echo "Some checks failed.\n";
    exit(1);
}

echo "All system checks passed.\n";
