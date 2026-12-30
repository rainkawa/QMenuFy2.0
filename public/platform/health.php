<?php

declare(strict_types=1);

require dirname(__DIR__, 2) . '/app/bootstrap.php';

use QMenuFy\Core\Auth;
use QMenuFy\Core\Database;

if (!Auth::hasRole('platform_admin')) {
    if (Auth::check()) {
        http_response_code(403);
        exit('Access denied.');
    }

    header('Location: /login.php');
    exit;
}

function health_e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

$root = dirname(__DIR__, 2);
$checks = [];

$addCheck = static function (
    string $name,
    string $status,
    string $details
) use (&$checks): void {
    $checks[] = [
        'name' => $name,
        'status' => $status,
        'details' => $details,
    ];
};

$addCheck(
    'PHP version',
    version_compare(PHP_VERSION, '8.1.0', '>=')
        ? 'PASS'
        : 'FAIL',
    'Detected: ' . PHP_VERSION . ' · Required: 8.1 or newer'
);

$requiredExtensions = [
    'PDO' => 'pdo',
    'PDO MySQL' => 'pdo_mysql',
    'Fileinfo' => 'fileinfo',
    'Mbstring' => 'mbstring',
    'Zlib' => 'zlib',
];

foreach ($requiredExtensions as $label => $extension) {
    $loaded = extension_loaded($extension);

    $addCheck(
        $label . ' extension',
        $loaded ? 'PASS' : 'FAIL',
        $loaded ? 'Extension is loaded.' : 'Required extension is missing.'
    );
}

$addCheck(
    'GD image support',
    extension_loaded('gd') ? 'PASS' : 'WARN',
    extension_loaded('gd')
        ? 'GD is available for image processing.'
        : 'GD is unavailable. Image uploads use the original-format fallback.'
);

$appConfigPath = $root . '/config/app.php';
$appConfigValid = false;

try {
    if (is_file($appConfigPath) && is_readable($appConfigPath)) {
        $appConfig = require $appConfigPath;

        $appConfigValid = is_array($appConfig) &&
            isset($appConfig['name'], $appConfig['version']) &&
            is_string($appConfig['name']) &&
            is_string($appConfig['version']) &&
            $appConfig['name'] !== '' &&
            $appConfig['version'] !== '';
    }
} catch (Throwable) {
    $appConfigValid = false;
}

$addCheck(
    'Application configuration',
    $appConfigValid ? 'PASS' : 'FAIL',
    $appConfigValid
        ? 'Application configuration is readable and valid.'
        : 'Application configuration is missing or invalid.'
);

$databaseConfigPath = $root . '/config/database.php';
$databaseConfigExists = is_file($databaseConfigPath) &&
    is_readable($databaseConfigPath);

$addCheck(
    'Local database configuration',
    $databaseConfigExists ? 'PASS' : 'WARN',
    $databaseConfigExists
        ? 'Local database configuration file is present.'
        : 'Local database configuration file is missing or unreadable.'
);

try {
    Database::connection();

    $addCheck(
        'Database connection',
        'PASS',
        'A database connection was established successfully.'
    );
} catch (Throwable $exception) {
    error_log('QMenuFy health check database connection failed: ' .
        $exception->getMessage());

    $addCheck(
        'Database connection',
        'FAIL',
        'Connection failed. Check MariaDB status and local credentials.'
    );
}

$migrationsPath = $root . '/database/migrations';

$migrationsReady = is_dir($migrationsPath) &&
    is_readable($migrationsPath);

$addCheck(
    'Database migrations directory',
    $migrationsReady ? 'PASS' : 'FAIL',
    $migrationsReady
        ? 'Migration directory exists and is readable.'
        : 'Migration directory is missing or unreadable.'
);

$uploadsPath = $root . '/public/uploads';

$uploadsReady = is_dir($uploadsPath) &&
    is_readable($uploadsPath) &&
    is_writable($uploadsPath);

$addCheck(
    'Uploads directory',
    $uploadsReady ? 'PASS' : 'FAIL',
    $uploadsReady
        ? 'Uploads directory is readable and writable.'
        : 'Uploads directory is missing or lacks required permissions.'
);

$requiredPaths = [
    'Application bootstrap' => 'app/bootstrap.php',
    'Database schema' => 'database/schema.sql',
    'Public menu' => 'public/menu.php',
    'Platform dashboard' => 'public/platform/index.php',
    'Product management' => 'public/admin/products.php',
];

foreach ($requiredPaths as $label => $relativePath) {
    $exists = is_file($root . '/' . $relativePath) &&
        is_readable($root . '/' . $relativePath);

    $addCheck(
        $label,
        $exists ? 'PASS' : 'FAIL',
        $exists
            ? 'Required file exists and is readable.'
            : 'Required file is missing or unreadable.'
    );
}

$passes = count(array_filter(
    $checks,
    static fn(array $check): bool => $check['status'] === 'PASS'
));

$warnings = count(array_filter(
    $checks,
    static fn(array $check): bool => $check['status'] === 'WARN'
));

$failures = count(array_filter(
    $checks,
    static fn(array $check): bool => $check['status'] === 'FAIL'
));

$user = Auth::user();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>System health - QMenuFy</title>
    <link rel="stylesheet" href="/assets/css/app.css">
    <style>
        .health-page { max-width: 900px; margin: 0 auto; padding: 28px 16px 50px; }
        .health-header { display:flex; justify-content:space-between; align-items:center; gap:16px; flex-wrap:wrap; }
        .health-header h1 { font-size:30px; }
        .health-summary { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:12px; margin:24px 0; }
        .health-stat { padding:16px; border:1px solid #333344; border-radius:10px; }
        .health-stat strong { display:block; font-size:25px; margin-top:5px; }
        .health-list { display:grid; gap:10px; }
        .health-item { display:flex; justify-content:space-between; align-items:center; gap:16px; padding:15px; border:1px solid #333344; border-radius:10px; }
        .health-item p { margin:5px 0 0; color:#9999aa; font-size:13px; }
        .health-status { font-size:12px; font-weight:700; padding:6px 10px; border-radius:6px; white-space:nowrap; }
        .health-status.PASS { color:#8ee0a7; background:#173b29; }
        .health-status.WARN { color:#f0ce7a; background:#3d321b; }
        .health-status.FAIL { color:#ff9292; background:#421f25; }
        .health-note { color:#9999aa; font-size:13px; margin-top:20px; }
        .health-back { display:inline-block; margin-top:22px; }
        @media(max-width:560px) {
            .health-summary { grid-template-columns:1fr; }
            .health-item { align-items:flex-start; }
        }
    </style>
</head>
<body>
<main class="health-page">
    <div class="health-header">
        <div>
            <p class="eyebrow">PLATFORM CONTROL</p>
            <h1>System health</h1>
            <p class="muted">
                Read-only system diagnostics · Signed in as
                <?= health_e($user['name'] ?? 'Platform administrator') ?>
            </p>
        </div>
        <a class="button" href="/platform/">Back to platform</a>
    </div>

    <section class="health-summary">
        <div class="health-stat">
            <span class="muted">Passed</span>
            <strong><?= $passes ?></strong>
        </div>
        <div class="health-stat">
            <span class="muted">Warnings</span>
            <strong><?= $warnings ?></strong>
        </div>
        <div class="health-stat">
            <span class="muted">Failed</span>
            <strong><?= $failures ?></strong>
        </div>
    </section>

    <section class="panel">
        <h2>Diagnostic results</h2>

        <div class="health-list">
            <?php foreach ($checks as $check): ?>
                <article class="health-item">
                    <div>
                        <strong><?= health_e($check['name']) ?></strong>
                        <p><?= health_e($check['details']) ?></p>
                    </div>
                    <span class="health-status <?= health_e($check['status']) ?>">
                        <?= health_e($check['status']) ?>
                    </span>
                </article>
            <?php endforeach; ?>
        </div>

        <p class="health-note">
            This report does not modify application files or database records.
            Sensitive configuration values are never displayed.
        </p>

        <a class="health-back" href="/platform/">Return to platform dashboard</a>
    </section>
</main>
</body>
</html>
