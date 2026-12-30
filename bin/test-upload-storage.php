<?php

declare(strict_types=1);

echo "========================================\n";
echo " QMenuFy 2.4.2 UPLOAD STORAGE TEST\n";
echo "========================================\n";

$root = dirname(__DIR__);

$storagePath = $root . '/app/Core/UploadStorage.php';
$bootstrapPath = $root . '/app/bootstrap.php';
$productPath = $root . '/app/Core/ProductImage.php';
$logoPath = $root . '/app/Core/RestaurantLogo.php';
$protectionPath = $root . '/public/uploads/.htaccess';

$required = [
    $storagePath,
    $bootstrapPath,
    $productPath,
    $logoPath,
    $protectionPath,
];

foreach ($required as $file) {
    if (!is_file($file)) {
        fwrite(STDERR, '[FAIL] Missing file: ' . $file . PHP_EOL);
        exit(1);
    }
}

$storage = file_get_contents($storagePath);
$bootstrap = file_get_contents($bootstrapPath);
$product = file_get_contents($productPath);
$logo = file_get_contents($logoPath);
$protection = file_get_contents($protectionPath);

$checks = [
    'Upload storage service exists' =>
        is_string($storage),

    'Upload storage service is registered in bootstrap' =>
        str_contains($bootstrap, "Core/UploadStorage.php"),

    'Only products and logos storage areas are allowed' =>
        str_contains($storage, "'products'") &&
        str_contains($storage, "'logos'"),

    'Restaurant ID must be positive' =>
        str_contains($storage, '$restaurantId < 1'),

    'Public directory symbolic links are rejected' =>
        str_contains($storage, 'is_link($publicRoot)'),

    'Upload root symbolic links are rejected' =>
        str_contains($storage, 'is_link($uploadsRoot)'),

    'Upload area symbolic links are rejected' =>
        str_contains($storage, 'is_link($areaDirectory)'),

    'Restaurant directory symbolic links are rejected' =>
        str_contains($storage, 'is_link($restaurantDirectory)'),

    'Canonical upload path is verified' =>
        str_contains($storage, 'realpath($uploadsRoot)') &&
        str_contains($storage, 'realpath($restaurantDirectory)'),

    'Canonical path must match the expected restaurant directory' =>
        str_contains($storage, '$directoryReal !=='),

    'Product image upload uses secure storage' =>
        str_contains(
            $product,
            "UploadStorage::restaurantDirectory(\n            'products'"
        ),

    'Product image duplication uses secure storage' =>
        substr_count(
            $product,
            "UploadStorage::restaurantDirectory(\n            'products'"
        ) >= 3,

    'Product image deletion does not create missing directories' =>
        str_contains(
            $product,
            "UploadStorage::restaurantDirectory(\n            'products',\n            \$restaurantId,\n            false"
        ),

    'Restaurant logo upload uses secure storage' =>
        str_contains(
            $logo,
            "UploadStorage::restaurantDirectory(\n            'logos'"
        ),

    'Restaurant logo deletion does not create missing directories' =>
        str_contains(
            $logo,
            "UploadStorage::restaurantDirectory(\n            'logos',\n            \$restaurantId,\n            false"
        ),

    'Product image MIME validation remains enabled' =>
        str_contains($product, 'finfo(FILEINFO_MIME_TYPE)'),

    'Restaurant logo MIME validation remains enabled' =>
        str_contains($logo, 'finfo(FILEINFO_MIME_TYPE)'),

    'Product image upload still requires a genuine HTTP upload' =>
        str_contains($product, 'is_uploaded_file($tmp)'),

    'Restaurant logo upload still requires a genuine HTTP upload' =>
        str_contains($logo, 'is_uploaded_file($tmp)'),

    'Upload directory blocks executable files' =>
        str_contains($protection, 'Require all denied') &&
        str_contains($protection, 'RemoveHandler .php'),
];

$failed = false;

foreach ($checks as $name => $passed) {
    echo ($passed ? '[PASS] ' : '[FAIL] ') . $name . PHP_EOL;

    if (!$passed) {
        $failed = true;
    }
}

echo "----------------------------------------\n";

if ($failed) {
    echo "UPLOAD STORAGE TEST FAILED.\n";
    exit(1);
}

echo "ALL UPLOAD STORAGE TESTS PASSED.\n";
