<?php

declare(strict_types=1);

echo "====================================\n";
echo " QMenuFy 2.0.10 SYSTEM CHECK\n";
echo "====================================\n";

$checks = [
    'PHP version 8.0+' => version_compare(PHP_VERSION, '8.0.0', '>='),
    'PDO extension' => extension_loaded('pdo'),
    'PDO MySQL driver' => in_array('mysql', PDO::getAvailableDrivers(), true),
    'Database class' => is_file(__DIR__ . '/../app/Core/Database.php'),
    'Authentication class' => is_file(__DIR__ . '/../app/Core/Auth.php'),
    'CSRF class' => is_file(__DIR__ . '/../app/Core/Csrf.php'),
    'Login page' => is_file(__DIR__ . '/../public/login.php'),
    'Logout endpoint' => is_file(__DIR__ . '/../public/logout.php'),
    'Platform dashboard' => is_file(__DIR__ . '/../public/platform/index.php'),
    'Restaurant dashboard' => is_file(__DIR__ . '/../public/admin/index.php'),
    'Category management page' => is_file(__DIR__ . '/../public/admin/categories.php'),
    'Product management page' => is_file(__DIR__ . '/../public/admin/products.php'),
    'Product management test' => is_file(__DIR__ . '/test-products.php'),
    'Public menu page' => is_file(__DIR__ . '/../public/menu.php'),
    'Public menu test' => is_file(__DIR__ . '/test-public-menu.php'),
    'Platform QR generation endpoint' => is_file(__DIR__ . '/../public/platform/qr.php'),
    'Restaurant QR download endpoint' => is_file(__DIR__ . '/../public/admin/qr.php'),
    'QR management test' => is_file(__DIR__ . '/test-qr.php'),
    'Public URL configuration test' => is_file(__DIR__ . '/test-public-base-url.php'),
    'Short URL test' => is_file(__DIR__ . '/test-short-urls.php'),
    'PHP router' => is_file(__DIR__ . '/../public/router.php'),
    'Apache rewrite' => is_file(__DIR__ . '/../public/.htaccess'),
    'Admin creation CLI' => is_file(__DIR__ . '/create-admin.php'),
    'Restaurant panel test' => is_file(__DIR__ . '/test-restaurant-panel.php'),
    'Category management test' => is_file(__DIR__ . '/test-categories.php'),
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
