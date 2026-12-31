<?php

declare(strict_types=1);

echo "========================================\n";
echo " QMenuFy 2.2.5 SECURITY TEST\n";
echo "========================================\n";

$root = dirname(__DIR__);

$authPath = $root . '/app/Core/Auth.php';
$csrfPath = $root . '/app/Core/Csrf.php';
$bootstrapPath = $root . '/app/bootstrap.php';
$loginPath = $root . '/public/login.php';
$logoutPath = $root . '/public/logout.php';
$platformPath = $root . '/public/platform/index.php';
$adminPath = $root . '/public/admin/index.php';
$configPath = $root . '/config/app.php';
$translationsPath = $root . '/public/admin/translations.php';
$restaurantQrPath = $root . '/public/admin/qr.php';
$platformQrPath = $root . '/public/platform/qr.php';
$qrCodePath = $root . '/app/Core/QrCode.php';

$translations = file_get_contents($translationsPath);
$restaurantQr = file_get_contents($restaurantQrPath);
$platformQr = file_get_contents($platformQrPath);
$qrCode = file_get_contents($qrCodePath);

$auth = file_get_contents($authPath);
$csrf = file_get_contents($csrfPath);
$bootstrap = file_get_contents($bootstrapPath);
$login = file_get_contents($loginPath);
$logout = file_get_contents($logoutPath);
$platform = file_get_contents($platformPath);
$admin = file_get_contents($adminPath);
$config = file_get_contents($configPath);

$checks = [
    'Auth class exists' =>
        str_contains($auth, 'final class Auth'),
    'Session ID regenerated after login' =>
        str_contains($auth, 'session_regenerate_id(true)'),
    'Session inactivity timeout exists' =>
        str_contains($auth, 'SESSION_TIMEOUT = 1800'),
    'Session activity timestamp is checked' =>
        str_contains($auth, 'time() - $lastActivity'),
    'Session activity timestamp is refreshed' =>
        str_contains($auth, "\$_SESSION['last_activity'] = time()"),
    'Only supported roles are accepted' =>
        str_contains($auth, "'platform_admin', 'restaurant'"),
    'Inactive users are rejected' =>
        str_contains($auth, "user_status'] !== 'active'"),
    'Inactive restaurants are rejected' =>
        str_contains($auth, "restaurant_status'] !== 'active'"),
    'Restaurant login checks restaurant status' =>
        str_contains($auth, 'isRestaurantActive'),
    'Platform admin login rejects restaurant assignment' =>
        (
            ($attemptStart = strpos($auth, 'public static function attempt(')) !== false &&
            ($attemptEnd = strpos($auth, 'private static function isRestaurantActive(')) !== false &&
            $attemptEnd > $attemptStart &&
            str_contains(
                substr($auth, $attemptStart, $attemptEnd - $attemptStart),
                "\$user['role'] === 'platform_admin'"
            ) &&
            str_contains(
                substr($auth, $attemptStart, $attemptEnd - $attemptStart),
                "\$user['restaurant_id'] !== null"
            )
        ),
    'Session data is cleared on logout' =>
        str_contains($auth, '$_SESSION = [];'),
    'Session is destroyed on logout' =>
        str_contains($auth, 'session_destroy()'),
    'CSRF tokens use cryptographic randomness' =>
        str_contains($csrf, 'random_bytes(32)'),
    'CSRF tokens are compared safely' =>
        str_contains($csrf, 'hash_equals'),
    'CSRF token regeneration exists' =>
        str_contains($csrf, 'function regenerate()'),
    'CSRF token rotates after login' =>
        str_contains($auth, 'Csrf::regenerate()'),
    'Strict session mode is enabled' =>
        str_contains($bootstrap, "session.use_strict_mode', '1'"),
    'Only cookie sessions are enabled' =>
        str_contains($bootstrap, "session.use_only_cookies', '1'"),
    'URL-based session IDs are disabled' =>
        str_contains($bootstrap, "session.use_trans_sid', '0'"),
    'HttpOnly session cookies are enabled' =>
        str_contains($bootstrap, "'httponly' => true"),
    'SameSite cookie policy exists' =>
        str_contains($bootstrap, "'samesite' => 'Lax'"),
    'Secure cookie policy follows HTTPS' =>
        str_contains($bootstrap, "'secure' => \$isHttps"),
    'MIME sniffing protection exists' =>
        str_contains($bootstrap, 'X-Content-Type-Options: nosniff'),
    'Clickjacking protection exists' =>
        str_contains($bootstrap, 'X-Frame-Options: DENY'),
    'Referrer policy exists' =>
        str_contains($bootstrap, 'Referrer-Policy: strict-origin-when-cross-origin'),
    'Permissions policy exists' =>
        str_contains($bootstrap, 'Permissions-Policy:'),
    'HSTS is only enabled on HTTPS' =>
        str_contains($bootstrap, 'if ($isHttps)') &&
        str_contains($bootstrap, 'Strict-Transport-Security: max-age=31536000'),
    'Login still verifies CSRF' =>
        str_contains($login, 'Csrf::verify'),
    'Logout only accepts POST' =>
        str_contains($logout, "\$_SERVER['REQUEST_METHOD'] !== 'POST'"),
    'Logout verifies CSRF' =>
        str_contains($logout, 'Csrf::verify'),
    'Platform access requires platform role' =>
        str_contains($platform, "Auth::hasRole('platform_admin')"),
    'Restaurant panel requires restaurant role' =>
        str_contains($admin, "Auth::hasRole('restaurant')"),
    'Translation writes verify item ownership' =>
        str_contains($translations, 'SELECT id') &&
        str_contains($translations, 'AND restaurant_id = :restaurant_id') &&
        str_contains($translations, '$ownership->execute(['),
    'Translation writes use a database transaction' =>
        str_contains($translations, 'beginTransaction()'),
    'Product translations are scoped to restaurant' =>
        str_contains($translations, 'WHERE p.restaurant_id = :restaurant_id'),
    'Category translations are scoped to restaurant' =>
        str_contains($translations, 'WHERE c.restaurant_id = :restaurant_id'),
    'Restaurant QR download requires restaurant role' =>
        str_contains($restaurantQr, "Auth::hasRole('restaurant')"),
    'Restaurant QR download uses session restaurant ID' =>
        str_contains($restaurantQr, '$restaurantId = (int) $user[\'restaurant_id\']'),
    'Platform QR generation requires platform role' =>
        str_contains($platformQr, "Auth::hasRole('platform_admin')"),
    'Platform QR generation only accepts POST' =>
        str_contains($platformQr, '$_SERVER[\'REQUEST_METHOD\'] !== \'POST\''),
    'Platform QR generation verifies CSRF' =>
        str_contains($platformQr, 'Csrf::verify'),
    'Platform QR generation rejects suspended restaurants' =>
        str_contains($platformQr, "status'] !== 'active'"),
    'QR generation rejects symbolic link targets' =>
        str_contains($qrCode, 'is_link($targetPath)'),
    'QR generation uses random temporary filenames' =>
        str_contains($qrCode, 'random_bytes'),
    'QR generation activates files atomically' =>
        str_contains($qrCode, 'rename($temporary, $targetPath)'),
    'Application version is 2.4.4.10' =>
        str_contains($config, "'version' => '2.4.4.10'"),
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
    echo "SECURITY TEST FAILED.\n";
    exit(1);
}

echo "ALL SECURITY TESTS PASSED.\n";
