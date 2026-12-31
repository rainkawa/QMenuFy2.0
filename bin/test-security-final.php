<?php

declare(strict_types=1);

echo "========================================\n";
echo " QMenuFy 2.4.4.8 SECURITY FINAL TEST\n";
echo "========================================\n";

$root = dirname(__DIR__);

$files = [
    'bootstrap' => $root . '/app/bootstrap.php',
    'auth' => $root . '/app/Core/Auth.php',
    'csrf' => $root . '/app/Core/Csrf.php',
    'login' => $root . '/public/login.php',
    'logout' => $root . '/public/logout.php',
    'platform' => $root . '/public/platform/index.php',
    'admin' => $root . '/public/admin/index.php',
    'storage' => $root . '/app/Core/UploadStorage.php',
    'product' => $root . '/app/Core/ProductImage.php',
    'logo' => $root . '/app/Core/RestaurantLogo.php',
    'uploads' => $root . '/public/uploads/.htaccess',
    'config' => $root . '/config/app.php',
    'install' => $root . '/INSTALL.md',
];

$sources = [];

foreach ($files as $name => $path) {
    if (!is_file($path) || !is_readable($path)) {
        fwrite(STDERR, "[FAIL] Required security file unavailable: {$name}\n");
        exit(1);
    }

    $content = file_get_contents($path);

    if (!is_string($content)) {
        fwrite(STDERR, "[FAIL] Cannot read security file: {$name}\n");
        exit(1);
    }

    $sources[$name] = $content;
}

$checks = [
    'Release version is 2.4.4.10' =>
        str_contains($sources['config'], "'version' => '2.4.4.10'"),

    'Content Security Policy is configured' =>
        str_contains($sources['bootstrap'], 'Content-Security-Policy:'),

    'Pages cannot be embedded in frames' =>
        str_contains($sources['bootstrap'], "frame-ancestors 'none'"),

    'Executable embedded objects are disabled' =>
        str_contains($sources['bootstrap'], "object-src 'none'"),

    'Base URL injection is restricted' =>
        str_contains($sources['bootstrap'], "base-uri 'self'"),

    'Form submissions are restricted to same origin' =>
        str_contains($sources['bootstrap'], "form-action 'self'"),

    'Legacy cross-domain policy is disabled' =>
        str_contains($sources['bootstrap'], 'X-Permitted-Cross-Domain-Policies: none'),

    'MIME sniffing protection remains enabled' =>
        str_contains($sources['bootstrap'], 'X-Content-Type-Options: nosniff'),

    'Clickjacking protection remains enabled' =>
        str_contains($sources['bootstrap'], 'X-Frame-Options: DENY'),

    'Referrer policy remains enabled' =>
        str_contains($sources['bootstrap'], 'Referrer-Policy: strict-origin-when-cross-origin'),

    'Permissions policy remains enabled' =>
        str_contains($sources['bootstrap'], 'Permissions-Policy:'),

    'HSTS is only sent over HTTPS' =>
        str_contains($sources['bootstrap'], 'if ($isHttps)') &&
        str_contains($sources['bootstrap'], 'Strict-Transport-Security: max-age=31536000'),

    'Strict session mode is enabled' =>
        str_contains($sources['bootstrap'], "session.use_strict_mode', '1'"),

    'Cookie-only sessions are enforced' =>
        str_contains($sources['bootstrap'], "session.use_only_cookies', '1'"),

    'URL-based session IDs are disabled' =>
        str_contains($sources['bootstrap'], "session.use_trans_sid', '0'"),

    'Session cookies are HttpOnly' =>
        str_contains($sources['bootstrap'], "'httponly' => true"),

    'Session cookie SameSite policy is configured' =>
        str_contains($sources['bootstrap'], "'samesite' => 'Lax'"),

    'Session cookie Secure flag follows HTTPS' =>
        str_contains($sources['bootstrap'], "'secure' => " . chr(36) . "isHttps"),

    'Session ID is regenerated after authentication' =>
        str_contains($sources['auth'], 'session_regenerate_id(true)'),

    'Session inactivity timeout is enforced' =>
        str_contains($sources['auth'], 'SESSION_TIMEOUT = 1800'),

    'Session activity is validated' =>
        str_contains($sources['auth'], 'time() - $lastActivity'),

    'User permissions are revalidated from database' =>
        str_contains($sources['auth'], 'SELECT') &&
        str_contains($sources['auth'], 'user_status'),

    'Inactive users are rejected' =>
        str_contains($sources['auth'], "user_status'] !== 'active'"),

    'Inactive restaurants are rejected' =>
        str_contains($sources['auth'], "restaurant_status'] !== 'active'"),

    'Unsupported roles are rejected' =>
        str_contains($sources['auth'], "'platform_admin', 'restaurant'"),

    'Logout clears session data' =>
        str_contains($sources['auth'], '$_SESSION = [];'),

    'Logout destroys the session' =>
        str_contains($sources['auth'], 'session_destroy()'),

    'CSRF tokens use cryptographic randomness' =>
        str_contains($sources['csrf'], 'random_bytes(32)'),

    'CSRF comparison uses constant-time verification' =>
        str_contains($sources['csrf'], 'hash_equals'),

    'CSRF tokens rotate after login' =>
        str_contains($sources['auth'], 'Csrf::regenerate()'),

    'Login verifies CSRF tokens' =>
        str_contains($sources['login'], 'Csrf::verify'),

    'Login uses rate limiting' =>
        str_contains($sources['login'], 'LoginRateLimiter::beginAttempt'),

    'Logout only accepts POST requests' =>
        str_contains($sources['logout'], "REQUEST_METHOD'] !== 'POST'"),

    'Logout verifies CSRF tokens' =>
        str_contains($sources['logout'], 'Csrf::verify'),

    'Platform panel requires administrator role' =>
        str_contains($sources['platform'], "Auth::hasRole('platform_admin')"),

    'Restaurant panel requires restaurant role' =>
        str_contains($sources['admin'], "Auth::hasRole('restaurant')"),

    'Upload storage restricts allowed directories' =>
        str_contains($sources['storage'], "'products'") &&
        str_contains($sources['storage'], "'logos'"),

    'Upload storage rejects symbolic links' =>
        str_contains($sources['storage'], 'is_link($uploadsRoot)') &&
        str_contains($sources['storage'], 'is_link($areaDirectory)') &&
        str_contains($sources['storage'], 'is_link($restaurantDirectory)'),

    'Upload storage validates canonical paths' =>
        str_contains($sources['storage'], 'realpath($uploadsRoot)') &&
        str_contains($sources['storage'], 'realpath($restaurantDirectory)'),

    'Product images require genuine uploaded files' =>
        str_contains($sources['product'], 'is_uploaded_file($tmp)'),

    'Product images validate MIME types' =>
        str_contains($sources['product'], 'finfo(FILEINFO_MIME_TYPE)'),

    'Product images enforce upload size limits' =>
        str_contains($sources['product'], 'MAX_BYTES = 3145728'),

    'Product image names are randomly generated' =>
        str_contains($sources['product'], 'random_bytes(16)'),

    'Restaurant logos require genuine uploaded files' =>
        str_contains($sources['logo'], 'is_uploaded_file($tmp)'),

    'Restaurant logos validate MIME types' =>
        str_contains($sources['logo'], 'finfo(FILEINFO_MIME_TYPE)'),

    'Restaurant logos enforce upload size limits' =>
        str_contains($sources['logo'], 'MAX_BYTES = 2097152'),

    'Upload directory listing is disabled' =>
        str_contains($sources['uploads'], 'Options -Indexes'),

    'CGI execution is disabled in uploads' =>
        str_contains($sources['uploads'], '-ExecCGI'),

    'PHP and script extensions are denied in uploads' =>
        str_contains($sources['uploads'], 'php[0-9]*') &&
        str_contains($sources['uploads'], 'phtml') &&
        str_contains($sources['uploads'], 'phar') &&
        str_contains($sources['uploads'], 'Require all denied'),

    'PHP upload handlers are removed' =>
        str_contains($sources['uploads'], 'RemoveHandler'),

    'Production document root security is documented' =>
        str_contains($sources['install'], "point to the project's `public/`") &&
        str_contains($sources['install'], 'Do not expose the project root'),

    'Upload execution restrictions are documented' =>
        str_contains($sources['install'], 'Do not allow PHP execution inside upload directories'),
];

$passed = 0;
$failed = 0;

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
echo "Passed: {$passed} | Failed: {$failed}\n";

if ($failed > 0) {
    echo "SECURITY FINAL TEST FAILED.\n";
    exit(1);
}

echo "ALL SECURITY FINAL TESTS PASSED.\n";
