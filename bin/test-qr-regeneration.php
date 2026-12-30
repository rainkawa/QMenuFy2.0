<?php

declare(strict_types=1);

echo "========================================\n";
echo " QMenuFy 2.3.23 QR REGENERATION TEST\n";
echo "========================================\n";

$root = dirname(__DIR__);

$endpoint = file_get_contents($root . '/public/platform/qr.php');
$platform = file_get_contents($root . '/public/platform/index.php');
$download = file_get_contents($root . '/public/admin/qr.php');
$service = file_get_contents($root . '/app/Core/QrCode.php');

$checks = [
    'Platform QR endpoint requires platform administrator' =>
        str_contains($endpoint, "Auth::hasRole('platform_admin')"),

    'QR endpoint requires POST request' =>
        str_contains($endpoint, "\$_SERVER['REQUEST_METHOD'] !== 'POST'"),

    'QR endpoint verifies CSRF token' =>
        str_contains($endpoint, 'Csrf::verify'),

    'QR endpoint validates explicit action' =>
        str_contains($endpoint, "in_array(\$qrAction, ['generate', 'regenerate'], true)"),

    'Only generate and regenerate actions are accepted' =>
        str_contains($endpoint, "['generate', 'regenerate']"),

    'QR target is scoped to restaurant ID' =>
        str_contains($endpoint, "'/restaurant-' . (int) \$restaurantId . '.png'"),

    'Symbolic link QR targets are rejected' =>
        str_contains($endpoint, 'is_link($target)'),

    'Existing QR cannot be overwritten by generate action' =>
        str_contains($endpoint, "\$qrAction === 'generate' && \$qrExists"),

    'Regeneration is rejected when QR does not exist' =>
        str_contains($endpoint, "\$qrAction === 'regenerate' && !\$qrExists"),

    'Existing QR requires explicit regenerate action' =>
        str_contains($endpoint, 'Use the regenerate action.'),

    'Missing QR requires generate action' =>
        str_contains($endpoint, 'Generate it first.'),

    'Suspended restaurants cannot generate QR' =>
        str_contains($endpoint, "\$restaurant['status'] !== 'active'"),

    'QR URL uses the configured public URL' =>
        str_contains($endpoint, 'PublicUrl::menuUrl'),

    'QR generation runs after action validation' =>
        strpos($endpoint, 'QrCode::generate') >
        strpos($endpoint, "\$qrAction === 'regenerate' && !\$qrExists"),

    'Platform form submits explicit QR action' =>
        str_contains($platform, 'name="qr_action"'),

    'Platform form selects action based on QR existence' =>
        str_contains($platform, "\$qrExists ? 'regenerate' : 'generate'"),

    'Existing QR displays regenerate control' =>
        str_contains($platform, 'Regenerate 1200 × 1200 QR'),

    'Missing QR displays generate control' =>
        str_contains($platform, 'Generate 1200 × 1200 QR'),

    'QR replacement requires user confirmation' =>
        str_contains($platform, 'Generate or replace this restaurant QR code?'),

    'Restaurant QR download remains role-protected' =>
        str_contains($download, "Auth::hasRole('restaurant')"),

    'Restaurant can download only its own QR' =>
        str_contains($download, "\$user['restaurant_id']"),

    'QR output remains 1200 pixels' =>
        str_contains($service, 'SIZE = 1200'),

    'QR writes to a temporary file first' =>
        str_contains($service, "'.' . bin2hex(random_bytes(8)) . '.tmp'"),

    'QR replacement uses atomic rename' =>
        str_contains($service, 'rename($temporary, $targetPath)'),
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
    echo "QR REGENERATION TEST FAILED.\n";
    exit(1);
}

echo "ALL QR REGENERATION TESTS PASSED.\n";
