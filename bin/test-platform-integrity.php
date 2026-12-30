<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$page = file_get_contents($root . '/public/platform/index.php');
$adminCreator = file_get_contents($root . '/bin/create-admin.php');

if ($page === false || $adminCreator === false) {
    fwrite(STDERR, "A required platform file could not be read.\n");
    exit(1);
}

$checks = [
    'CLI admin creation checks password hash failure' =>
        str_contains($adminCreator, 'if ($passwordHash === false)') &&
        str_contains($adminCreator, 'Password could not be secured.'),

    'CLI admin password hash is generated before database connection' =>
        strpos($adminCreator, '$passwordHash = password_hash($password, PASSWORD_DEFAULT);') !== false &&
        strpos($adminCreator, '$passwordHash = password_hash($password, PASSWORD_DEFAULT);') <
        strpos($adminCreator, '$pdo = Database::connection();'),

    'CLI admin insert uses verified password hash' =>
        str_contains($adminCreator, "'password_hash' => \$passwordHash") &&
        !str_contains($adminCreator, "'password_hash' => password_hash(\$password, PASSWORD_DEFAULT)"),

    'Restaurant creation enforces minimum password length' =>
        str_contains($page, "Password must contain at least 12 characters."),

    'Restaurant creation enforces bcrypt 72-byte limit' =>
        str_contains($page, "PASSWORD_DEFAULT === PASSWORD_BCRYPT") &&
        str_contains($page, "strlen(\$password) > 72"),

    'Restaurant creation hashes password before transaction' =>
        strpos($page, '$passwordHash = password_hash($password, PASSWORD_DEFAULT);') !== false &&
        strpos($page, '$passwordHash = password_hash($password, PASSWORD_DEFAULT);') <
        strpos($page, '$pdo->beginTransaction();'),

    'Restaurant creation handles password hash failure' =>
        str_contains($page, "if (\$passwordHash === false)") &&
        str_contains($page, 'Password could not be secured.'),

    'Restaurant insert uses verified password hash' =>
        str_contains($page, "'password_hash' => \$passwordHash") &&
        !str_contains($page, "'password_hash' => password_hash(\$password, PASSWORD_DEFAULT)"),

    'Restaurant creation commits before notification' =>
        strpos($page, '$pdo->commit();') <
        strpos($page, 'Your QMenuFy restaurant account is ready'),

    'Restaurant creation notification is isolated' =>
        str_contains($page, 'QMenuFy restaurant creation notification failed:') &&
        str_contains($page, 'catch (Throwable $notificationException)'),

    'Restaurant creation success redirect remains available' =>
        str_contains($page, "header('Location: /platform/?created=1');"),

    'Restaurant status update commits before notification lookup' =>
        strpos($page, '$pdo->commit();') <
        strpos($page, '$notificationQuery = $pdo->prepare('),

    'Restaurant status notification is isolated' =>
        str_contains($page, 'QMenuFy restaurant status notification failed:'),

    'Restaurant status success redirect remains available' =>
        str_contains($page, "rawurlencode(\$newStatus)"),

    'Restaurant status notification remains specific' =>
        str_contains($page, 'QMenuFy account status updated'),
];

$passed = 0;
$failed = 0;

echo "========================================\n";
echo " QMenuFy PLATFORM INTEGRITY TEST\n";
echo "========================================\n";

foreach ($checks as $name => $result) {
    if ($result) {
        echo "[PASS] {$name}\n";
        $passed++;
    } else {
        echo "[FAIL] {$name}\n";
        $failed++;
    }
}

echo "----------------------------------------\n";
echo "Passed: {$passed}\n";
echo "Failed: {$failed}\n";
echo "Total:  " . count($checks) . "\n";

exit($failed === 0 ? 0 : 1);
