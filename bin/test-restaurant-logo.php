<?php

declare(strict_types=1);

echo "========================================\n";
echo " QMenuFy 2.2.5 RESTAURANT LOGO TEST\n";
echo "========================================\n";

$root = dirname(__DIR__);

$servicePath = $root . '/app/Core/RestaurantLogo.php';
$bootstrapPath = $root . '/app/bootstrap.php';
$settingsPath = $root . '/public/admin/settings.php';
$menuPath = $root . '/public/menu.php';
$schemaPath = $root . '/database/schema.sql';
$configPath = $root . '/config/app.php';
$gitignorePath = $root . '/.gitignore';
$uploadProtectionPath = $root . '/public/uploads/.htaccess';

$required = [
    $servicePath,
    $bootstrapPath,
    $settingsPath,
    $menuPath,
    $schemaPath,
    $configPath,
    $gitignorePath,
    $uploadProtectionPath,
];

foreach ($required as $file) {
    if (!is_file($file)) {
        fwrite(STDERR, '[FAIL] Missing file: ' . $file . PHP_EOL);
        exit(1);
    }
}

$service = file_get_contents($servicePath);
$bootstrap = file_get_contents($bootstrapPath);
$settings = file_get_contents($settingsPath);
$menu = file_get_contents($menuPath);
$schema = file_get_contents($schemaPath);
$config = file_get_contents($configPath);
$gitignore = file_get_contents($gitignorePath);
$uploadProtection = file_get_contents($uploadProtectionPath);

$checks = [
    'Application version is 2.4.4.10' =>
        str_contains($config, "'version' => '2.4.4.10'"),

    'Logo service exists' =>
        is_file($servicePath),

    'Logo service is registered in bootstrap' =>
        str_contains($bootstrap, "Core/RestaurantLogo.php"),

    'Restaurant logo database column already exists' =>
        str_contains($schema, 'logo_path VARCHAR(255) NULL'),

    'Only JPEG PNG and WebP are accepted' =>
        str_contains($service, "'image/jpeg'") &&
        str_contains($service, "'image/png'") &&
        str_contains($service, "'image/webp'"),

    'Logo upload limit is 2 MB' =>
        str_contains($service, 'MAX_BYTES = 2097152'),

    'Uploaded file MIME is inspected' =>
        str_contains($service, 'finfo(FILEINFO_MIME_TYPE)'),

    'Image structure is validated' =>
        str_contains($service, 'getimagesize($tmp)'),

    'Maximum image dimensions are checked' =>
        str_contains($service, '> 3000'),

    'Uploaded file must be a real HTTP upload' =>
        str_contains($service, 'is_uploaded_file($tmp)'),

    'Random filenames are generated' =>
        str_contains($service, 'bin2hex(random_bytes(16))'),

    'Upload uses move_uploaded_file' =>
        str_contains($service, 'move_uploaded_file'),

    'Logo paths are restaurant-scoped' =>
        str_contains($service, "'/uploads/logos/' . \$restaurantId"),

    'Logo deletion validates restaurant path' =>
        str_contains($service, "\$prefix = '/uploads/logos/' . \$restaurantId . '/'"),

    'Logo deletion validates filename' =>
        str_contains($service, "preg_match('/^[a-f0-9]{32}\\.(jpg|png|webp)$/"),

    'Logo deletion rejects symbolic links' =>
        str_contains($service, '!is_link($file)'),

    'Restaurant settings require restaurant role' =>
        str_contains($settings, "Auth::hasRole('restaurant')"),

    'Restaurant settings use authenticated restaurant ID' =>
        str_contains($settings, "\$user['restaurant_id']"),

    'Logo upload action exists' =>
        str_contains($settings, "'upload_logo'"),

    'Logo removal action exists' =>
        str_contains($settings, "'remove_logo'"),

    'Logo upload uses multipart form' =>
        str_contains($settings, 'enctype="multipart/form-data"'),

    'Logo upload verifies CSRF' =>
        str_contains($settings, 'Csrf::verify'),

    'Logo upload uses RestaurantLogo service' =>
        str_contains($settings, 'RestaurantLogo::store'),

    'Logo removal uses RestaurantLogo service' =>
        str_contains($settings, 'RestaurantLogo::delete'),

    'Logo database update is restaurant-scoped' =>
        str_contains($settings, 'WHERE id = :restaurant_id'),

    'Logo can be previewed in settings' =>
        str_contains($settings, 'class="logo-preview"'),

    'Public menu selects logo_path' =>
        preg_match(
            '/SELECT\\s+(.*?)\\s+FROM\\s+restaurants/is',
            $menu,
            $menuSelect
        ) === 1
        && str_contains($menuSelect[1], 'logo_path'),

    'Public menu renders restaurant logo' =>
        str_contains($menu, 'class="restaurant-logo"'),

    'Public logo output is escaped' =>
        str_contains($menu, "menu_e(\$restaurant['logo_path'])"),

    'Uploaded logos are ignored by Git' =>
        str_contains($gitignore, '/public/uploads/logos/*'),

    'Upload directory blocks executable files' =>
        str_contains($uploadProtection, 'RemoveHandler .php'),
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
    echo "RESTAURANT LOGO TEST FAILED.\n";
    exit(1);
}

echo "ALL RESTAURANT LOGO TESTS PASSED.\n";
