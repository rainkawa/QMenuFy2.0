<?php

declare(strict_types=1);

echo "========================================\n";
echo " QMenuFy 2.4.4 MANAGEMENT TEST\n";
echo "========================================\n";

$root = dirname(__DIR__);

$editPath = $root . '/public/platform/edit.php';
$platformPath = $root . '/public/platform/index.php';
$configPath = $root . '/config/app.php';

foreach ([$editPath, $platformPath, $configPath] as $file) {
    if (!is_file($file)) {
        fwrite(STDERR, "[FAIL] Missing file: {$file}\n");
        exit(1);
    }
}

$edit = file_get_contents($editPath);
$platform = file_get_contents($platformPath);
$config = file_get_contents($configPath);

$checks = [
    'Application version is 2.4.4.10' =>
        str_contains($config, "'version' => '2.4.4.10'"),

    'Management page exists' =>
        is_file($editPath),

    'Platform role is required' =>
        str_contains($edit, "Auth::hasRole('platform_admin')"),

    'Restaurant ID is validated' =>
        str_contains($edit, 'FILTER_VALIDATE_INT'),

    'Restaurant lookup is ID-scoped' =>
        str_contains($edit, 'WHERE r.id = :id'),

    'Manager lookup is restaurant-scoped' =>
        str_contains($edit, 'u.restaurant_id = r.id'),

    'CSRF verification is enabled' =>
        str_contains($edit, 'Csrf::verify'),

    'Restaurant name can be updated' =>
        str_contains($edit, 'SET name = :name'),

    'Restaurant description can be updated' =>
        str_contains($edit, 'description = :description'),

    'Restaurant phone can be updated' =>
        str_contains($edit, 'phone = :phone'),

    'Restaurant address can be updated' =>
        str_contains($edit, 'address = :address'),

    'Default language is validated' =>
        str_contains($edit, "['sq', 'en', 'tr', 'de']"),

    'Manager name can be updated' =>
        str_contains($edit, 'manager_name'),

    'Manager email can be updated' =>
        str_contains($edit, 'manager_email'),

    'Duplicate manager email is checked' =>
        str_contains($edit, 'id <> :manager_id'),

    'Password change is optional' =>
        str_contains($edit, "if (\$password !== '')"),

    'Password is securely hashed' =>
        str_contains($edit, 'password_hash('),

    'Password minimum length is enforced' =>
        str_contains($edit, 'strlen($password) < 12'),

    'Bcrypt password byte limit is enforced in manager editing' =>
        str_contains($edit, 'PASSWORD_DEFAULT === PASSWORD_BCRYPT') &&
        str_contains($edit, 'strlen($password) > 72'),

    'Manager edit password hash failure is handled' =>
        str_contains($edit, '$passwordHash === false'),

    'Optional manager password input has bcrypt-compatible limit' =>
        str_contains($edit, 'name="password"') &&
        str_contains($edit, 'maxlength="72"'),

    'Manager update is restaurant-scoped' =>
        str_contains($edit, 'AND restaurant_id = :restaurant_id'),

    'Database transaction is used' =>
        str_contains($edit, '$pdo->beginTransaction()') &&
        str_contains($edit, '$pdo->commit()') &&
        str_contains($edit, '$pdo->rollBack()'),

    'Public slug remains read-only' =>
        str_contains($edit, 'id="slug"') &&
        str_contains($edit, 'readonly') &&
        !str_contains($edit, 'name="slug"'),

    'HTML output is escaped' =>
        str_contains($edit, 'htmlspecialchars'),

    'Edit link exists in platform dashboard' =>
        str_contains($platform, '/platform/edit.php?id='),

    'Existing restaurant creation remains available' =>
        str_contains($platform, 'value="create_restaurant"'),

    'Existing status management remains available' =>
        str_contains($platform, 'value="change_status"'),

    'Existing QR management remains available' =>
        str_contains($platform, '/platform/qr.php'),

    'Single-manager migration exists' =>
        is_file($root . '/database/migrations/20261230_010000_enforce_single_restaurant_manager.php'),

    'Migration checks existing duplicate managers' =>
        str_contains(
            file_get_contents($root . '/database/migrations/20261230_010000_enforce_single_restaurant_manager.php'),
            'HAVING COUNT(*) > 1'
        ),

    'Migration refuses unsafe duplicate data' =>
        str_contains(
            file_get_contents($root . '/database/migrations/20261230_010000_enforce_single_restaurant_manager.php'),
            'Existing duplicate manager assignments'
        ),

    'Migration adds unique restaurant-role constraint' =>
        str_contains(
            file_get_contents($root . '/database/migrations/20261230_010000_enforce_single_restaurant_manager.php'),
            'uq_users_restaurant_role'
        ),

    'Fresh installation migration enforces single manager' =>
        str_contains(
            file_get_contents($root . '/database/migrations/20261230_010000_enforce_single_restaurant_manager.php'),
            'ADD UNIQUE KEY uq_users_restaurant_role'
        ),

    'Platform handles duplicate manager constraint' =>
        str_contains($platform, 'Each restaurant can have only one manager account.'),
];


$passwordPath = $root . '/public/admin/password.php';
$passwordPage = is_file($passwordPath)
    ? file_get_contents($passwordPath)
    : '';

$checks['Self-service password page exists'] =
    is_file($passwordPath);

$checks['Password page requires restaurant role'] =
    str_contains($passwordPage, "Auth::hasRole('restaurant')");

$checks['Password page verifies CSRF'] =
    str_contains($passwordPage, 'Csrf::verify');

$checks['Current password is verified'] =
    str_contains($passwordPage, 'password_verify($currentPassword');

$checks['New password minimum length is enforced'] =
    str_contains($passwordPage, 'strlen($newPassword) < 12');

$checks['New password maximum length is enforced'] =
    str_contains($passwordPage, 'strlen($newPassword) > 72');

$checks['New password confirmation is checked'] =
    str_contains($passwordPage, 'hash_equals($newPassword, $confirmPassword)');

$checks['New password must differ from current password'] =
    str_contains($passwordPage, 'password_verify($newPassword');

$checks['New password is securely hashed'] =
    str_contains($passwordPage, 'password_hash($newPassword');

$checks['Password update is scoped to own restaurant account'] =
    str_contains($passwordPage, 'WHERE id = :user_id') &&
    str_contains($passwordPage, 'AND restaurant_id = :restaurant_id') &&
    str_contains($passwordPage, 'AND role = "restaurant"');

$checks['Password update protects against concurrent changes'] =
    str_contains($passwordPage, 'AND password_hash = :current_hash');

$checks['Session ID is regenerated after password change'] =
    str_contains($passwordPage, 'session_regenerate_id(true)');

$checks['Dashboard links to password page'] =
    str_contains($platform, '/admin/password.php') ||
    str_contains(
        file_get_contents($root . '/public/admin/index.php'),
        '/admin/password.php'
    );

$checks['Application version is 2.4.4.10'] =
    str_contains($config, "'version' => '2.4.4.10'");


$accountPath = $root . '/public/admin/account.php';
$accountPage = is_file($accountPath)
    ? file_get_contents($accountPath)
    : '';

$adminDashboard = file_get_contents($root . '/public/admin/index.php');
$systemCheck = file_get_contents($root . '/bin/check.php');

$checks['Account management page exists'] =
    is_file($accountPath);

$checks['Account page requires restaurant role'] =
    str_contains($accountPage, "Auth::hasRole('restaurant')");

$checks['Account page verifies CSRF'] =
    str_contains($accountPage, 'Csrf::verify');

$checks['Account lookup is scoped to own user'] =
    str_contains($accountPage, 'WHERE id = :user_id') &&
    str_contains($accountPage, 'AND restaurant_id = :restaurant_id') &&
    str_contains($accountPage, 'AND role = "restaurant"');

$checks['Account name validation is enforced'] =
    str_contains($accountPage, 'mb_strlen($name) > 120');

$checks['Email format validation is enforced'] =
    str_contains($accountPage, 'FILTER_VALIDATE_EMAIL');

$checks['Email length validation is enforced'] =
    str_contains($accountPage, 'strlen($email) > 190');

$checks['Current password is required'] =
    str_contains($accountPage, '$currentPassword ===');

$checks['Current password is verified'] =
    str_contains($accountPage, 'password_verify(');

$checks['Duplicate email address is checked'] =
    str_contains($accountPage, 'id <> :user_id');

$checks['Account update is scoped to own restaurant user'] =
    str_contains($accountPage, 'WHERE id = :user_id') &&
    str_contains($accountPage, 'AND restaurant_id = :restaurant_id') &&
    str_contains($accountPage, 'AND status = "active"');

$checks['Account update protects against concurrent changes'] =
    str_contains($accountPage, 'AND password_hash = :current_hash') &&
    str_contains($accountPage, 'AND name = :current_name') &&
    str_contains($accountPage, 'AND email = :current_email');

$checks['Session ID is regenerated after account update'] =
    str_contains($accountPage, 'session_regenerate_id(true)');

$checks['CSRF token is regenerated after account update'] =
    str_contains($accountPage, 'Csrf::regenerate()');

$checks['Account page escapes HTML output'] =
    str_contains($accountPage, 'htmlspecialchars');

$checks['Dashboard links to account management'] =
    str_contains($adminDashboard, '/admin/account.php');

$checks['System check includes account management page'] =
    str_contains($systemCheck, "'Restaurant account management' => 'public/admin/account.php'");

$checks['Application version is 2.4.4.10'] =
    str_contains($config, "'version' => '2.4.4.10'");

$failed = false;

foreach ($checks as $name => $passed) {
    echo ($passed ? '[PASS] ' : '[FAIL] ') . $name . PHP_EOL;

    if (!$passed) {
        $failed = true;
    }
}

echo "----------------------------------------\n";

if ($failed) {
    echo "MANAGEMENT TEST FAILED.\n";
    exit(1);
}

echo "RESULT: " . count($checks) . "/" . count($checks) . " PASSED\n";
