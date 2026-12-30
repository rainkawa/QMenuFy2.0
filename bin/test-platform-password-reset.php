<?php

declare(strict_types=1);

echo "============================================\n";
echo " QMenuFy 2.3.24 MANAGER PASSWORD RESET TEST\n";
echo "============================================\n";

$root = dirname(__DIR__);
$endpoint = file_get_contents($root . '/public/platform/reset-password.php');
$edit = file_get_contents($root . '/public/platform/edit.php');
$schema = file_get_contents($root . '/database/schema.sql');

$checks = [
    'Dedicated password reset endpoint exists' =>
        is_file($root . '/public/platform/reset-password.php'),
    'Endpoint requires platform administrator role' =>
        str_contains($endpoint, "Auth::hasRole('platform_admin')"),
    'Endpoint rejects non-POST requests' =>
        str_contains($endpoint, "\$_SERVER['REQUEST_METHOD'] !== 'POST'"),
    'Endpoint verifies CSRF token' =>
        str_contains($endpoint, 'Csrf::verify($token)'),
    'Restaurant ID is validated' =>
        str_contains($endpoint, "\$_POST['restaurant_id']") &&
        str_contains($endpoint, 'FILTER_VALIDATE_INT'),
    'Password input must be a string' =>
        str_contains($endpoint, 'is_string($newPassword)'),
    'Password confirmation must be a string' =>
        str_contains($endpoint, 'is_string($confirmPassword)'),
    'Password minimum length is 12 characters' =>
        str_contains($endpoint, 'strlen($newPassword) < 12'),
    'Bcrypt password byte limit is enforced' =>
        str_contains($endpoint, 'PASSWORD_DEFAULT === PASSWORD_BCRYPT') &&
        str_contains($endpoint, 'strlen($newPassword) > 72'),

    'Password hash failure is handled' =>
        str_contains($endpoint, '$passwordHash === false'),
    'Password confirmation is compared safely' =>
        str_contains($endpoint, 'hash_equals($newPassword, $confirmPassword)'),
    'Manager lookup is scoped to restaurant' =>
        str_contains($endpoint, 'WHERE restaurant_id = :restaurant_id'),
    'Manager lookup only selects restaurant role' =>
        str_contains($endpoint, 'AND role = "restaurant"'),
    'Manager row is locked during reset' =>
        str_contains($endpoint, 'FOR UPDATE'),
    'Password is stored using password_hash' =>
        str_contains($endpoint, 'password_hash(') &&
        str_contains($endpoint, 'PASSWORD_DEFAULT'),
    'Update is scoped to manager ID and restaurant' =>
        str_contains($endpoint, 'WHERE id = :manager_id') &&
        str_contains($endpoint, 'AND restaurant_id = :restaurant_id'),
    'Update cannot target platform administrator role' =>
        str_contains($endpoint, 'AND role = "restaurant"'),
    'Database transaction is committed' =>
        str_contains($endpoint, '$pdo->commit()'),
    'Database transaction is rolled back on failure' =>
        str_contains($endpoint, '$pdo->rollBack()'),
    'Success redirects without exposing password' =>
        str_contains($endpoint, '&password_reset=1') &&
        !str_contains($endpoint, 'new_password='),

    'Password reset commits before notification' =>
        strpos($endpoint, '$pdo->commit()') <
        strpos($endpoint, '$notificationQuery ='),

    'Notification failure is isolated after password reset' =>
        str_contains($endpoint, 'QMenuFy password reset notification failed') &&
        str_contains($endpoint, '$notificationException->getMessage()') &&
        str_contains($endpoint, '&password_reset=1'),
    'Edit page contains separate reset form' =>
        str_contains($edit, 'action="/platform/reset-password.php"'),
    'Reset form includes CSRF token' =>
        str_contains($edit, 'name="_csrf_token"'),
    'Reset form includes restaurant ID' =>
        str_contains($edit, 'name="restaurant_id"'),
    'Reset form requires password confirmation' =>
        str_contains($edit, 'name="confirm_password"') &&
        str_contains($edit, 'required'),

    'Reset form applies bcrypt-compatible input limit' =>
        str_contains($edit, 'name="new_password"') &&
        str_contains($edit, 'name="confirm_password"') &&
        substr_count($edit, 'maxlength="72"') >= 2,
    'Reset form is hidden when manager is missing' =>
        str_contains($edit, "\$restaurant['manager_id'] !== null"),
    'Password reset success message is displayed' =>
        str_contains($edit, 'Restaurant manager password was reset successfully.'),
    'Password reset errors are displayed safely' =>
        str_contains($edit, '$passwordResetError') &&
        str_contains($edit, 'management_e($passwordResetError)'),
    'Existing optional manager password editing remains available' =>
        str_contains($edit, 'name="password"') &&
        str_contains($edit, 'New password (optional)'),
    'Manager role is part of the database schema' =>
        str_contains($schema, "'restaurant'"),
];

$passed = 0;
$failed = 0;

foreach ($checks as $name => $result) {
    echo ($result ? '[PASS] ' : '[FAIL] ') . $name . PHP_EOL;
    $result ? $passed++ : $failed++;
}

echo "--------------------------------------------\n";
echo "Passed: {$passed}\n";
echo "Failed: {$failed}\n";

if ($failed > 0) {
    echo "MANAGER PASSWORD RESET TEST FAILED.\n";
    exit(1);
}

echo "ALL MANAGER PASSWORD RESET TESTS PASSED.\n";
