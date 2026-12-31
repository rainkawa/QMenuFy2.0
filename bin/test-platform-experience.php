<?php

declare(strict_types=1);

echo "========================================\n";
echo " QMenuFy 2.4.4 PLATFORM EXPERIENCE TEST\n";
echo "========================================\n";

$root = dirname(__DIR__);
$page = file_get_contents($root . '/public/platform/index.php');
$edit = file_get_contents($root . '/public/platform/edit.php');
$config = file_get_contents($root . '/config/app.php');
$schema = file_get_contents($root . '/database/schema.sql');

$checks = [
    'Application version is 2.4.4.10' =>
        str_contains($config, "'version' => '2.4.4.10'"),
    'Restaurant search remains available' =>
        str_contains($page, 'id="restaurant-search"'),
    'Restaurant status filter remains available' =>
        str_contains($page, 'id="restaurant-status"'),
    'Restaurant creation remains available' =>
        str_contains($page, 'create_restaurant'),
    'Restaurant status management remains available' =>
        str_contains($page, 'change_status'),
    'QR generation remains available' =>
        str_contains($page, '/platform/qr.php'),
    'Restaurant creation timestamp is loaded' =>
        str_contains($page, 'r.created_at'),
    'Restaurant update timestamp is loaded' =>
        str_contains($page, 'r.updated_at AS restaurant_updated_at'),
    'Manager status is loaded' =>
        str_contains($page, 'u.status AS manager_status'),
    'Manager creation timestamp is loaded' =>
        str_contains($page, 'u.created_at AS manager_created_at'),
    'Manager update timestamp is loaded' =>
        str_contains($page, 'u.updated_at AS manager_updated_at'),
    'Manager last login is loaded' =>
        str_contains($page, 'u.last_login_at AS manager_last_login_at'),
    'Manager account status is displayed' =>
        str_contains($page, 'Manager account:'),
    'Restaurant creation date is displayed' =>
        str_contains($page, 'Restaurant created:'),
    'Restaurant update date is displayed' =>
        str_contains($page, 'Restaurant updated:'),
    'Manager account creation date is displayed' =>
        str_contains($page, 'Manager account created:'),
    'Manager account update date is displayed' =>
        str_contains($page, 'Manager account updated:'),
    'Manager last login is displayed' =>
        str_contains($page, 'Manager last login:'),
    'Never logged in state is supported' =>
        str_contains($page, 'Never'),
    'Suspension notification is specific' =>
        str_contains($page, 'Restaurant and manager account suspended successfully.'),
    'Activation notification is specific' =>
        str_contains($page, 'Restaurant and manager account activated successfully.'),
    'Status notification uses new status parameter' =>
        str_contains($page, 'rawurlencode($newStatus)'),
    'Edit page loads restaurant timestamps' =>
        str_contains($edit, 'r.created_at AS restaurant_created_at') &&
        str_contains($edit, 'r.updated_at AS restaurant_updated_at'),
    'Edit page loads manager status' =>
        str_contains($edit, 'u.status AS manager_status'),
    'Edit page loads manager last login' =>
        str_contains($edit, 'u.last_login_at AS manager_last_login_at'),
    'Edit page displays account overview' =>
        str_contains($edit, 'Account overview'),
    'Edit page displays restaurant status' =>
        str_contains($edit, 'Restaurant status'),
    'Edit page displays manager status' =>
        str_contains($edit, 'Manager account status'),
    'Edit page displays timestamps' =>
        str_contains($edit, 'Restaurant last updated') &&
        str_contains($edit, 'Manager account created'),
    'Edit page displays manager update timestamp' =>
        str_contains($edit, 'Manager account last updated'),
    'Edit page displays last login' =>
        str_contains($edit, 'Manager last login'),
    'Restaurant timestamp schema exists' =>
        str_contains($schema, 'updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP'),
    'Manager timestamp schema exists' =>
        str_contains($schema, 'last_login_at TIMESTAMP NULL'),
    'CSRF verification remains enabled' =>
        str_contains($page, 'Csrf::verify') &&
        str_contains($edit, 'Csrf::verify'),
    'Platform role remains enforced' =>
        str_contains($page, "Auth::hasRole('platform_admin')") &&
        str_contains($edit, "Auth::hasRole('platform_admin')"),
    'HTML output remains escaped' =>
        str_contains($page, 'htmlspecialchars') &&
        str_contains($edit, 'htmlspecialchars'),
    'No public registration endpoint introduced' =>
        !is_file($root . '/public/register.php'),
    'Single manager database constraint exists' =>
        str_contains(
            file_get_contents($root . '/database/migrations/20261230_010000_enforce_single_restaurant_manager.php'),
            'ADD UNIQUE KEY uq_users_restaurant_role'
        ),
    'Duplicate manager database error is handled' =>
        str_contains($page, 'Each restaurant can have only one manager account.'),
];

$passed = 0;
$failed = 0;

foreach ($checks as $name => $result) {
    echo ($result ? '[PASS] ' : '[FAIL] ') . $name . PHP_EOL;
    $result ? $passed++ : $failed++;
}

echo "----------------------------------------\n";
echo "Passed: {$passed}\n";
echo "Failed: {$failed}\n";

if ($failed > 0) {
    echo "PLATFORM EXPERIENCE TEST FAILED.\n";
    exit(1);
}

echo "ALL PLATFORM EXPERIENCE TESTS PASSED.\n";
