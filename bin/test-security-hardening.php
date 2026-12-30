<?php

declare(strict_types=1);

echo "========================================\n";
echo " QMenuFy 2.4.2 SECURITY HARDENING TEST\n";
echo "========================================\n";

$root = dirname(__DIR__);

$productsPath = $root . '/public/admin/products.php';
$deletionPath = $root . '/app/Core/RestaurantDeletion.php';
$storagePath = $root . '/app/Core/UploadStorage.php';
$protectionPath = $root . '/public/uploads/.htaccess';

$required = [
    $productsPath,
    $deletionPath,
    $storagePath,
    $protectionPath,
];

foreach ($required as $file) {
    if (!is_file($file)) {
        fwrite(STDERR, '[FAIL] Missing file: ' . $file . PHP_EOL);
        exit(1);
    }
}

$products = file_get_contents($productsPath);
$deletion = file_get_contents($deletionPath);
$storage = file_get_contents($storagePath);
$protection = file_get_contents($protectionPath);

$checks = [
    'ProductImage namespace import exists' =>
        str_contains($products, 'use QMenuFy\\Core\\ProductImage;'),

    'Product image upload calls the imported class' =>
        str_contains($products, 'ProductImage::store('),

    'Product image deletion calls the imported class' =>
        str_contains($products, 'ProductImage::delete('),

    'Restaurant deletion validates upload area names' =>
        str_contains($deletion, "['products', 'logos']"),

    'Restaurant deletion rejects public directory symlinks' =>
        str_contains($deletion, 'is_link($public)'),

    'Restaurant deletion rejects uploads directory symlinks' =>
        str_contains($deletion, 'is_link($uploads)'),

    'Restaurant deletion rejects product or logo parent symlinks' =>
        str_contains($deletion, 'is_link($areaDirectory)'),

    'Restaurant directory canonical path is verified' =>
        str_contains($deletion, 'realpath($directory)') &&
        str_contains($deletion, '$directoryReal !== $expected'),

    'Nested symlinks are unlinked rather than traversed' =>
        str_contains($deletion, 'is_link($path)') &&
        str_contains($deletion, '@unlink($path)'),

    'QR parent directory symlinks are rejected' =>
        str_contains($deletion, 'is_link($qrDirectory)'),

    'QR directory canonical path is verified' =>
        str_contains($deletion, 'realpath($qrDirectory)') &&
        str_contains($deletion, '$qrReal !=='),

    'Database transaction commits before file cleanup' =>
        strpos($deletion, '$pdo->commit()') <
        strpos($deletion, 'self::removeOwnedDirectory('),

    'Upload storage continues rejecting symbolic links' =>
        str_contains($storage, 'is_link($publicRoot)') &&
        str_contains($storage, 'is_link($uploadsRoot)') &&
        str_contains($storage, 'is_link($areaDirectory)') &&
        str_contains($storage, 'is_link($restaurantDirectory)'),

    'PHP executable extensions are denied by Apache' =>
        str_contains($protection, 'php[0-9]*') &&
        str_contains($protection, 'Require all denied'),

    'Script-like extensions are denied by Apache' =>
        str_contains($protection, 'phtml') &&
        str_contains($protection, 'phar') &&
        str_contains($protection, 'cgi') &&
        str_contains($protection, 'pl') &&
        str_contains($protection, 'py') &&
        str_contains($protection, 'sh'),

    'Directory listing and CGI execution are disabled' =>
        str_contains($protection, 'Options -Indexes -ExecCGI'),
];

$failed = false;

foreach ($checks as $name => $passed) {
    echo ($passed ? '[PASS] ' : '[FAIL] ') . $name . PHP_EOL;

    if (!$passed) {
        $failed = true;
    }
}

echo "----------------------------------------\n";
echo count($checks) . " checks executed.\n";

if ($failed) {
    echo "SECURITY HARDENING TEST FAILED.\n";
    exit(1);
}

echo "ALL SECURITY HARDENING TESTS PASSED.\n";
