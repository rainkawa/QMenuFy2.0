<?php

declare(strict_types=1);

require dirname(__DIR__) . '/app/Core/PublicUrl.php';
require dirname(__DIR__) . '/app/Core/QrCode.php';

use QMenuFy\Core\PublicUrl;
use QMenuFy\Core\QrCode;

echo "========================================\n";
echo " QMenuFy 2.2.1.1 LOCAL QR TEST\n";
echo "========================================\n";

$root = dirname(__DIR__);

$platformQr = $root . '/public/platform/qr.php';
$restaurantQr = $root . '/public/admin/qr.php';
$platform = $root . '/public/platform/index.php';
$admin = $root . '/public/admin/index.php';
$bootstrap = $root . '/app/bootstrap.php';
$config = $root . '/config/app.php';
$library = $root . '/app/ThirdParty/phpqrcode.php';
$license = $root . '/app/ThirdParty/LICENSE';
$service = $root . '/app/Core/QrCode.php';

$platformCode = file_get_contents($platformQr);
$restaurantCode = file_get_contents($restaurantQr);
$platformPage = file_get_contents($platform);
$adminPage = file_get_contents($admin);
$bootstrapCode = file_get_contents($bootstrap);
$configCode = file_get_contents($config);
$serviceCode = file_get_contents($service);
$gitignoreCode = file_get_contents($root . '/.gitignore');


$passed = 0;
$failed = 0;

function check(string $name, bool $result): void
{
    global $passed, $failed;

    echo ($result ? '[PASS] ' : '[FAIL] ') . $name . PHP_EOL;

    if ($result) {
        $passed++;
    } else {
        $failed++;
    }
}

check('Application version is 2.2.1.1',
    str_contains($configCode, "'version' => '2.2.1.1'"));

check('Local QR encoder library exists', is_file($library));
check('QR encoder license exists', is_file($license));

check('QR service exists', is_file($service));
check('QR service is registered in bootstrap',
    str_contains($bootstrapCode, "Core/QrCode.php"));

check('Platform QR endpoint requires platform role',
    str_contains($platformCode, "Auth::hasRole('platform_admin')"));

check('Platform QR endpoint requires POST',
    str_contains($platformCode, "\$_SERVER['REQUEST_METHOD'] !== 'POST'"));

check('Platform QR endpoint verifies CSRF',
    str_contains($platformCode, 'Csrf::verify'));

check('Restaurant lookup is ID-scoped',
    str_contains($platformCode, 'WHERE id = :id'));

check('Suspended restaurants are rejected',
    str_contains($platformCode, "!== 'active'"));

check('Configured public URL is used',
    str_contains($platformCode, 'PublicUrl::menuUrl'));

check('Local QR service is used',
    str_contains($platformCode, 'QrCode::generate'));

check('External QR API is removed',
    !str_contains($platformCode, 'api.qrserver.com'));

check('External HTTP request is removed',
    !str_contains($platformCode, 'file_get_contents('));

check('PNG MIME type is configured',
    str_contains($serviceCode, "image/png"));

check('PNG output is 1200 x 1200',
    str_contains($serviceCode, 'SIZE = 1200'));

check('High error correction is used',
    str_contains($serviceCode, 'QR_ECLEVEL_H'));

check('Four-module quiet zone is included',
    str_contains($serviceCode, 'QUIET_ZONE = 4'));

check('Restaurant QR download requires restaurant role',
    str_contains($restaurantCode, "Auth::hasRole('restaurant')"));

check('Restaurant download uses own restaurant ID',
    str_contains($restaurantCode, "\$user['restaurant_id']"));

check('Restaurant panel only downloads QR',
    str_contains($adminPage, '/admin/qr.php'));

check('Platform panel can generate QR',
    str_contains($platformPage, '/platform/qr.php'));

check('Generated QR PNG files are ignored by Git',
    str_contains($gitignoreCode, '/public/uploads/qr/*.png'));

check('Temporary QR files are ignored by Git',
    str_contains($gitignoreCode, '/public/uploads/qr/*.tmp'));

check('Restaurant dashboard footer shows current version',
    str_contains($adminPage, 'QMenuFy 2.2.1.1 · Restaurant administration'));

check('Platform dashboard footer shows current version',
    str_contains($platformPage, 'QMenuFy 2.2.1.1 · Platform administration'));

check('Platform page offers print-ready download',
    str_contains($platformPage, 'download='));

$testDirectory = $root . '/storage/qr-test';

if (
    !is_dir($testDirectory) &&
    !mkdir($testDirectory, 0700, true) &&
    !is_dir($testDirectory)
) {
    check('Test storage directory can be created', false);
} else {
    check('Test storage directory can be created', true);

    $testFile = $testDirectory .
        '/qr-' . bin2hex(random_bytes(8)) . '.png';

    try {
        $testUrl = PublicUrl::menuUrl(
            'test-restaurant',
            'https://example.com'
        );

        QrCode::generate($testUrl, $testFile);

        check('Local QR generation succeeds', is_file($testFile));

        $info = is_file($testFile)
            ? getimagesize($testFile)
            : false;

        check('Generated file is a valid PNG',
            is_array($info) &&
            ($info['mime'] ?? '') === 'image/png');

        check('Generated PNG width is 1200',
            is_array($info) && $info[0] === 1200);

        check('Generated PNG height is 1200',
            is_array($info) && $info[1] === 1200);

        check('Generated PNG has valid signature',
            is_file($testFile) &&
            file_get_contents($testFile, false, null, 0, 8)
                === "\x89PNG\r\n\x1a\n");

        check('Generated PNG has non-zero file size',
            is_file($testFile) && filesize($testFile) > 1000);
    } catch (Throwable $exception) {
        check('Local QR generation succeeds', false);
        echo '[ERROR] ' . $exception->getMessage() . PHP_EOL;
    } finally {
        if (is_file($testFile)) {
            unlink($testFile);
        }

        @rmdir($testDirectory);
    }
}

echo "----------------------------------------\n";
echo "Passed: $passed\n";
echo "Failed: $failed\n";
echo "========================================\n";

if ($failed > 0) {
    exit(1);
}

echo "ALL LOCAL QR TESTS PASSED.\n";
