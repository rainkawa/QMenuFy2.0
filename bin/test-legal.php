<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$app = require $root . '/config/app.php';

$privacyPath = $root . '/public/privacy.php';
$termsPath = $root . '/public/terms.php';
$legalPath = $root . '/public/legal-page.php';

$checks = [
    'Application version is current' =>
        ($app['version'] ?? null) === '2.4.4.10',

    'Privacy route exists' =>
        is_file($privacyPath),

    'Terms route exists' =>
        is_file($termsPath),

    'Shared legal page renderer exists' =>
        is_file($legalPath),

    'Privacy route uses shared legal renderer' =>
        str_contains(file_get_contents($privacyPath), "legal-page.php"),

    'Terms route uses shared legal renderer' =>
        str_contains(file_get_contents($termsPath), "legal-page.php"),
];

$legal = is_file($legalPath) ? file_get_contents($legalPath) : '';

$requiredLegalContent = [
    'Privacy title and content' => 'Privacy Policy',
    'Privacy information section' => 'Information We Handle',
    'Privacy data use section' => 'How Information Is Used',
    'Terms title and content' => 'Terms of Service',
    'Terms service scope' => 'The Service',
    'Terms restaurant responsibilities' => 'Restaurant Responsibilities',
    'Terms QR code rules' => 'QR Codes',
    'Four legal languages' => "'sq' =>",
    'English legal language' => "'en' =>",
    'Turkish legal language' => "'tr' =>",
    'German legal language' => "'de' =>",
    'Shared legal footer' => 'legal-footer',
    'Legal pages use escaped output' => 'htmlspecialchars',
    'Legal pages use application bootstrap' => 'app/bootstrap.php',
];

foreach ($requiredLegalContent as $label => $needle) {
    $checks[$label] = str_contains($legal, $needle);
}

$home = file_get_contents($root . '/public/index.php');
$restaurant = file_get_contents($root . '/public/admin/index.php');
$platform = file_get_contents($root . '/public/platform/index.php');

$checks['Homepage links to legal pages'] =
    str_contains($home, '/privacy.php') &&
    str_contains($home, '/terms.php');

$checks['Restaurant panel links to legal pages'] =
    str_contains($restaurant, '/privacy.php') &&
    str_contains($restaurant, '/terms.php');

$checks['Platform panel links to legal pages'] =
    str_contains($platform, '/privacy.php') &&
    str_contains($platform, '/terms.php');

$failed = 0;

echo "========================================\n";
echo " QMenuFy LEGAL PAGES TEST\n";
echo "========================================\n";

foreach ($checks as $name => $passed) {
    echo ($passed ? '[PASS] ' : '[FAIL] ') . $name . PHP_EOL;
    if (!$passed) {
        $failed++;
    }
}

echo "----------------------------------------\n";
echo 'PASS: ' . (count($checks) - $failed)
    . ' | FAIL: ' . $failed . PHP_EOL;

exit($failed === 0 ? 0 : 1);
