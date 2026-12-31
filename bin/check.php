<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$appConfigPath = $root . '/config/app.php';
$appConfig = null;

if (is_file($appConfigPath)) {
    try {
        $loadedConfig = require $appConfigPath;

        if (is_array($loadedConfig)) {
            $appConfig = $loadedConfig;
        }
    } catch (Throwable) {
        $appConfig = null;
    }
}

$version = (string) ($appConfig['version'] ?? 'unknown');

echo "====================================\n";
echo " QMenuFy {$version} SYSTEM CHECK\n";
echo "====================================\n";

$results = [];

$addResult = static function (
    string $status,
    string $name,
    string $details = ''
) use (&$results): void {
    $results[] = [
        'status' => $status,
        'name' => $name,
        'details' => $details,
    ];
};

$requiredFiles = [
    'Application bootstrap' => 'app/bootstrap.php',
    'Application configuration' => 'config/app.php',
    'Database example configuration' => 'config/database.example.php',
    'Database schema' => 'database/schema.sql',
    'Installation and update guide' => 'INSTALL.md',

    'Database class' => 'app/Core/Database.php',
    'Authentication class' => 'app/Core/Auth.php',
    'SMTP mailer' => 'app/Core/SmtpMailer.php',
    'SMTP mailer reliability test' => 'bin/test-smtp-mailer.php',
    'Application configuration test' => 'bin/test-app-config.php',
    'Public SEO metadata test' => 'bin/test-public-seo.php',
    'SMTP example configuration' => 'config/mail.example.php',
    'SMTP test page' => 'public/platform/email.php',
    'CSRF class' => 'app/Core/Csrf.php',
    'Public URL class' => 'app/Core/PublicUrl.php',
    'Product image class' => 'app/Core/ProductImage.php',
    'Restaurant deletion class' => 'app/Core/RestaurantDeletion.php',
    'Restaurant deletion test' => 'bin/test-restaurant-deletion.php',
    'Product image optimization test' => 'bin/test-image-optimization.php',
    'Restaurant logo class' => 'app/Core/RestaurantLogo.php',
    'Login rate limiter' => 'app/Core/LoginRateLimiter.php',
    'QR code class' => 'app/Core/QrCode.php',

    'Homepage' => 'public/index.php',
    'Login page' => 'public/login.php',
    'Logout endpoint' => 'public/logout.php',
    'Public menu page' => 'public/menu.php',
    'Browser compatibility test' => 'bin/test-browser-compatibility.php',
    'Visual and content test' => 'bin/test-visual-content.php',
    'Public menu router' => 'public/router.php',
    'Sitemap endpoint' => 'public/sitemap.php',
    'Robots endpoint' => 'public/robots.php',
    'Privacy page' => 'public/privacy.php',
    'Terms page' => 'public/terms.php',
    'Support page' => 'public/support.php',

    'Restaurant dashboard' => 'public/admin/index.php',
    'Public menu link copy test' => 'bin/test-menu-link.php',
    'Menu sharing test' => 'bin/test-menu-sharing.php',
    'Category management' => 'public/admin/categories.php',
    'Product and category search test' => 'bin/test-search.php',
    'Product management' => 'public/admin/products.php',
    'Product duplication test' => 'bin/test-product-duplicate.php',
    'Restaurant menu SEO test' => 'bin/test-menu-seo.php',
    'Restaurant sitemap test' => 'bin/test-sitemap.php',
    'Product details test' => 'bin/test-product-details.php',
    'Product allergen test' => 'bin/test-product-allergens.php',
    'Product diet label test' => 'bin/test-product-diet-labels.php',
    'Featured products test' => 'bin/test-product-featured.php',
    'Product ingredients test' => 'bin/test-product-ingredients.php',
    'Restaurant settings' => 'public/admin/settings.php',
    'Restaurant account management' => 'public/admin/account.php',
    'Restaurant translations' => 'public/admin/translations.php',
    'Restaurant QR download' => 'public/admin/qr.php',

    'Platform dashboard' => 'public/platform/index.php',
    'System health page' => 'public/platform/health.php',
    'System health test' => 'bin/test-system-health.php',
    'SMTP email test' => 'bin/test-smtp-email.php',
    'Email identity test' => 'bin/test-email-identity.php',
    'Security final test' => 'bin/test-security-final.php',
    'Security hardening test' => 'bin/test-security-hardening.php',
    'Security test' => 'bin/test-security.php',
    'Upload storage test' => 'bin/test-upload-storage.php',
    'Platform restaurant management' => 'public/platform/edit.php',
    'Platform manager password reset' => 'public/platform/reset-password.php',
    'Platform manager password reset test' => 'bin/test-platform-password-reset.php',
    'Platform QR generation' => 'public/platform/qr.php',
    'QR regeneration control test' => 'bin/test-qr-regeneration.php',

    'Apache rewrite configuration' => 'public/.htaccess',
    'Admin creation CLI' => 'bin/create-admin.php',
    'Database migration runner' => 'bin/migrate.php',
    'Database backup command' => 'bin/backup-database.php',
    'Database restore command' => 'bin/restore-database.php',
    'Database release test' => 'bin/test-database-release.php',
    'Release readiness test' => 'bin/test-release-readiness.php',
    'Database installation test' => 'bin/test-database-install.php',
    'Database relationship integrity test' => 'bin/test-relationship-integrity.php',
    'Database migration instructions' => 'database/migrations/README.md',
];

$missingFiles = [];

foreach ($requiredFiles as $name => $relativePath) {
    $exists = is_file($root . '/' . $relativePath);

    $addResult(
        $exists ? 'PASS' : 'FAIL',
        $name,
        $exists ? '' : $relativePath
    );

    if (!$exists) {
        $missingFiles[] = $relativePath;
    }
}

$migrationsDirectory = $root . '/database/migrations';

$addResult(
    is_dir($migrationsDirectory) && is_readable($migrationsDirectory)
        ? 'PASS'
        : 'FAIL',
    'Database migrations directory',
    is_dir($migrationsDirectory) && is_readable($migrationsDirectory)
        ? ''
        : 'database/migrations is missing or unreadable.'
);

$phpVersionOk = version_compare(PHP_VERSION, '8.1.0', '>=');

$addResult(
    $phpVersionOk ? 'PASS' : 'FAIL',
    'PHP version 8.1+',
    'Detected: ' . PHP_VERSION
);

$requiredExtensions = [
    'PDO' => 'pdo',
    'PDO MySQL driver' => 'pdo_mysql',
    'Fileinfo' => 'fileinfo',
    'Mbstring' => 'mbstring',
    'Zlib' => 'zlib',
];

foreach ($requiredExtensions as $name => $extension) {
    $loaded = extension_loaded($extension);

    $addResult(
        $loaded ? 'PASS' : 'FAIL',
        $name . ' extension',
        $loaded ? '' : 'Missing extension: ' . $extension
    );
}

$pdoMysqlAvailable = false;

if (class_exists(PDO::class)) {
    $pdoMysqlAvailable = in_array(
        'mysql',
        PDO::getAvailableDrivers(),
        true
    );
}

if ($pdoMysqlAvailable) {
    $addResult('PASS', 'PDO MySQL driver availability');
} else {
    $addResult(
        'FAIL',
        'PDO MySQL driver availability',
        'The mysql PDO driver is not available.'
    );
}

if (is_array($appConfig)) {
    $addResult('PASS', 'Application configuration can be loaded');

    $validVersion = isset($appConfig['version']) &&
        is_string($appConfig['version']) &&
        $appConfig['version'] !== '';

    $addResult(
        $validVersion ? 'PASS' : 'FAIL',
        'Application version configuration',
        $validVersion ? 'Version: ' . $version : 'Version is missing.'
    );
} else {
    $addResult(
        'FAIL',
        'Application configuration can be loaded',
        'config/app.php is missing or invalid.'
    );
}

$databaseConfigPath = $root . '/config/database.php';
$databaseConfigValid = false;

if (!is_file($databaseConfigPath)) {
    $addResult(
        'WARN',
        'Local database configuration',
        'Create config/database.php from config/database.example.php.'
    );
} else {
    try {
        $databaseConfig = require $databaseConfigPath;

        $requiredKeys = [
            'host',
            'port',
            'database',
            'username',
            'password',
            'charset',
        ];

        $databaseConfigValid = is_array($databaseConfig);

        if ($databaseConfigValid) {
            foreach ($requiredKeys as $key) {
                if (!array_key_exists($key, $databaseConfig)) {
                    $databaseConfigValid = false;
                    break;
                }
            }
        }

        if ($databaseConfigValid) {
            foreach (['host', 'database', 'username', 'password', 'charset'] as $key) {
                if (!is_string($databaseConfig[$key])) {
                    $databaseConfigValid = false;
                    break;
                }
            }
        }

        if ($databaseConfigValid) {
            $port = $databaseConfig['port'];

            $validPortType = is_int($port) ||
                (is_string($port) && ctype_digit($port));

            $databaseConfigValid =
                $validPortType &&
                (int) $port >= 1 &&
                (int) $port <= 65535 &&
                trim($databaseConfig['host']) !== '' &&
                trim($databaseConfig['database']) !== '' &&
                trim($databaseConfig['username']) !== '' &&
                $databaseConfig['charset'] === 'utf8mb4';
        }

        $addResult(
            $databaseConfigValid ? 'PASS' : 'FAIL',
            'Local database configuration',
            $databaseConfigValid
                ? 'Connection settings have valid types and values.'
                : 'Database configuration is invalid or incomplete.'
        );
    } catch (Throwable) {
        $addResult(
            'FAIL',
            'Local database configuration',
            'The configuration file could not be loaded.'
        );
    }
}

if ($databaseConfigValid && $pdoMysqlAvailable) {
    try {
        require_once $root . '/app/Core/Database.php';

        \QMenuFy\Core\Database::connection();

        $addResult('PASS', 'Database connection');
    } catch (Throwable) {
        $addResult(
            'WARN',
            'Database connection',
            'Connection failed. Check MariaDB status and credentials.'
        );
    }
} elseif (!$databaseConfigValid) {
    $addResult(
        'WARN',
        'Database connection',
        'Skipped because database configuration is not ready.'
    );
} else {
    $addResult(
        'WARN',
        'Database connection',
        'Skipped because PDO MySQL is unavailable.'
    );
}

$storagePath = $root . '/storage';

if (!is_dir($storagePath)) {
    $addResult(
        'FAIL',
        'Storage directory',
        'storage directory does not exist.'
    );
} elseif (!is_writable($storagePath)) {
    $addResult(
        'FAIL',
        'Storage directory',
        'storage is not writable by PHP.'
    );
} else {
    $addResult('PASS', 'Storage directory');
}

$uploadsPath = $root . '/public/uploads';

if (!is_dir($uploadsPath)) {
    $addResult(
        'WARN',
        'Upload directory',
        'public/uploads directory does not exist.'
    );
} elseif (!is_writable($uploadsPath)) {
    $addResult(
        'FAIL',
        'Upload directory',
        'public/uploads is not writable by PHP.'
    );
} else {
    $addResult('PASS', 'Upload directory');
}

echo "------------------------------------\n";

$failures = 0;
$warnings = 0;
$passes = 0;

foreach ($results as $result) {
    echo '[' . $result['status'] . '] ' . $result['name'];

    if ($result['details'] !== '') {
        echo ' - ' . $result['details'];
    }

    echo PHP_EOL;

    if ($result['status'] === 'FAIL') {
        $failures++;
    } elseif ($result['status'] === 'WARN') {
        $warnings++;
    } else {
        $passes++;
    }
}

echo "------------------------------------\n";
echo "PASS: {$passes} | WARN: {$warnings} | FAIL: {$failures}\n";

if ($failures > 0) {
    echo "System check failed.\n";
    exit(1);
}

if ($warnings > 0) {
    echo "System check completed with warnings.\n";
    exit(0);
}

echo "All system checks passed.\n";
exit(0);
