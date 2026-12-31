<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$checks = [];

function check(string $label, bool $condition): void
{
    global $checks;
    $checks[] = [$label, $condition];
    echo ($condition ? '[PASS] ' : '[FAIL] ') . $label . PHP_EOL;
}

$app = require $root . '/config/app.php';
$privacyPath = $root . '/public/privacy.php';
$termsPath = $root . '/public/terms.php';

check('Application version is 2.4.4.10', ($app['version'] ?? null) === '2.4.4.10');
check('Privacy page exists', is_file($privacyPath));
check('Terms page exists', is_file($termsPath));

$privacy = is_file($privacyPath) ? file_get_contents($privacyPath) : '';
$terms = is_file($termsPath) ? file_get_contents($termsPath) : '';
$home = file_get_contents($root . '/public/index.php');
$restaurant = file_get_contents($root . '/public/admin/index.php');
$platform = file_get_contents($root . '/public/platform/index.php');

check('Privacy page uses application bootstrap', str_contains($privacy, "app/bootstrap.php"));
check('Terms page uses application bootstrap', str_contains($terms, "app/bootstrap.php"));
check('Privacy page has privacy title', str_contains($privacy, '<h1>Privacy Policy</h1>'));
check('Terms page has terms title', str_contains($terms, '<h1>Terms of Service</h1>'));
check('Privacy page explains collected information', str_contains($privacy, 'Information We Handle'));
check('Privacy page explains data use', str_contains($privacy, 'How Information Is Used'));
check('Privacy page includes contact email', str_contains($privacy, 'info@qmenufy.com'));
check('Terms page explains service scope', str_contains($terms, 'The Service'));
check('Terms page explains restaurant responsibilities', str_contains($terms, 'Restaurant Responsibilities'));
check('Terms page explains QR code rules', str_contains($terms, 'QR Codes'));
check('Terms page includes contact email', str_contains($terms, 'info@qmenufy.com'));
check('Privacy page links to terms', str_contains($privacy, '/terms.php'));
check('Terms page links to privacy', str_contains($terms, '/privacy.php'));
check('Homepage links to legal pages', str_contains($home, '/privacy.php') && str_contains($home, '/terms.php'));
check('Restaurant panel links to legal pages', str_contains($restaurant, '/privacy.php') && str_contains($restaurant, '/terms.php'));
check('Platform panel links to legal pages', str_contains($platform, '/privacy.php') && str_contains($platform, '/terms.php'));
check('Legal pages do not add registration', !str_contains($privacy, 'register.php') && !str_contains($terms, 'register.php'));

$failed = count(array_filter($checks, static fn(array $item): bool => !$item[1]));

echo PHP_EOL . '======================================' . PHP_EOL;
echo 'RESULT: ' . (count($checks) - $failed) . '/' . count($checks) . ' PASSED' . PHP_EOL;
echo '======================================' . PHP_EOL;

exit($failed === 0 ? 0 : 1);
