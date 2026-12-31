<?php

declare(strict_types=1);

echo "========================================\n";
echo " QMenuFy 2.1.0 PRODUCT IMAGE TEST\n";
echo "========================================\n";

$root = dirname(__DIR__);

$servicePath = $root . '/app/Core/ProductImage.php';
$adminPath = $root . '/public/admin/products.php';
$menuPath = $root . '/public/menu.php';
$bootstrapPath = $root . '/app/bootstrap.php';

$required = [
    $servicePath,
    $adminPath,
    $menuPath,
    $bootstrapPath,
];

foreach ($required as $file) {
    if (!is_file($file)) {
        fwrite(STDERR, '[FAIL] Missing file: ' . $file . PHP_EOL);
        exit(1);
    }
}

$service = file_get_contents($servicePath);
$admin = file_get_contents($adminPath);
$menu = file_get_contents($menuPath);
$bootstrap = file_get_contents($bootstrapPath);

$checks = [
    'Image service registered in bootstrap' =>
        str_contains($bootstrap, 'Core/ProductImage.php'),

    'Only JPEG PNG and WebP accepted' =>
        str_contains($service, "'image/jpeg'") &&
        str_contains($service, "'image/png'") &&
        str_contains($service, "'image/webp'"),

    'Upload size is limited to 3 MB' =>
        str_contains($service, 'MAX_BYTES = 3145728'),

    'Uploaded file MIME is inspected' =>
        str_contains($service, 'finfo(FILEINFO_MIME_TYPE)'),

    'Image structure is validated' =>
        str_contains($service, 'getimagesize($tmp)'),

    'Random filenames are generated' =>
        str_contains($service, 'bin2hex(random_bytes(16))'),

    'Upload uses move_uploaded_file' =>
        str_contains($service, 'move_uploaded_file'),

    'Image path is scoped by restaurant' =>
        str_contains($service, "'/uploads/products/' . \$restaurantId"),

    'Image upload action exists' =>
        str_contains($admin, "if (\$action === 'upload_image')"),

    'Image removal action exists' =>
        str_contains($admin, "if (\$action === 'remove_image')"),

    'Image upload checks CSRF' =>
        str_contains($admin, 'Csrf::verify'),

    'Image upload is tenant-scoped' =>
        str_contains($admin, 'AND restaurant_id = :restaurant_id'),

    'Product list selects image path' =>
        str_contains($admin, 'p.image_path'),

    'Public menu selects image path' =>
        str_contains($menu, 'p.image_path'),

    'Public menu renders image safely' =>
        str_contains($menu, 'class="product-media"') &&
        str_contains($menu, 'src="<?= menu_e($product[\'image_path\']) ?>"') &&
        str_contains($menu, 'alt="<?= menu_e($product[\'name\']) ?>"'),

    'Image deletion validates filename' =>
        str_contains($service, "preg_match('/^[a-f0-9]{32}\\.(jpg|png|webp)$/"),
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
    echo "PRODUCT IMAGE TEST FAILED.\n";
    exit(1);
}

echo "ALL PRODUCT IMAGE TESTS PASSED.\n";
