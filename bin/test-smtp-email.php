<?php

declare(strict_types=1);

echo "========================================\n";
echo " QMenuFy 2.3.26 SMTP EMAIL TEST\n";
echo "========================================\n";

$root = dirname(__DIR__);

$mailer = file_get_contents($root . '/app/Core/SmtpMailer.php');
$bootstrap = file_get_contents($root . '/app/bootstrap.php');
$example = file_get_contents($root . '/config/mail.example.php');
$ignore = file_get_contents($root . '/.gitignore');
$page = file_get_contents($root . '/public/platform/email.php');
$platform = file_get_contents($root . '/public/platform/index.php');
$reset = file_get_contents($root . '/public/platform/reset-password.php');
$check = file_get_contents($root . '/bin/check.php');

$checks = [
    'SMTP mailer class exists' =>
        is_file($root . '/app/Core/SmtpMailer.php'),

    'SMTP mailer uses namespace' =>
        str_contains($mailer, 'namespace QMenuFy\\Core;'),

    'SMTP mailer validates recipient email' =>
        str_contains($mailer, 'filter_var($recipient, FILTER_VALIDATE_EMAIL)'),

    'SMTP mailer validates sender email' =>
        str_contains($mailer, 'filter_var($fromEmail, FILTER_VALIDATE_EMAIL)'),

    'SMTP supports STARTTLS' =>
        str_contains($mailer, "'tls'") &&
        str_contains($mailer, 'STARTTLS'),

    'SMTP supports implicit SSL' =>
        str_contains($mailer, 'ssl://'),

    'SMTP supports optional authentication' =>
        str_contains($mailer, 'AUTH LOGIN'),

    'SMTP verifies TLS certificates' =>
        str_contains($mailer, "'verify_peer' => true") &&
        str_contains($mailer, "'verify_peer_name' => true"),

    'SMTP uses connection timeout' =>
        str_contains($mailer, 'stream_socket_client(') &&
        str_contains($mailer, '15,'),

    'SMTP message uses UTF-8 encoding' =>
        str_contains($mailer, 'charset=UTF-8'),

    'SMTP message encodes subject' =>
        str_contains($mailer, 'base64_encode($subject)'),

    'SMTP message dot-stuffs content' =>
        str_contains($mailer, "preg_replace('/(?m)^\\./'"),

    'SMTP configuration is read from local file' =>
        str_contains($mailer, "'/config/mail.php'"),

    'Disabled SMTP does not send messages' =>
        str_contains($mailer, "empty(\$config['enabled'])"),

    'Notification failures are logged' =>
        str_contains($mailer, 'error_log('),

    'Notification failures return false' =>
        str_contains($mailer, 'return false;'),

    'Mailer is loaded by application bootstrap' =>
        str_contains($bootstrap, "Core/SmtpMailer.php"),

    'Example SMTP configuration exists' =>
        is_file($root . '/config/mail.example.php'),

    'SMTP example is disabled by default' =>
        str_contains($example, "'enabled' => false"),

    'SMTP example supports encryption setting' =>
        str_contains($example, "'encryption' => 'tls'"),

    'SMTP example uses official QMenuFy sender address' =>
        str_contains($example, "'from_email' => 'info@qmenufy.com'"),

    'SMTP example uses QMenuFy sender name' =>
        str_contains($example, "'from_name' => 'QMenuFy'"),

    'SMTP mailer enforces official sender email' =>
        str_contains($mailer, "strtolower(\$fromEmail) !== \$officialSender"),

    'SMTP mailer enforces QMenuFy sender name' =>
        str_contains($mailer, "\$fromName !== 'QMenuFy'"),

    'SMTP mailer provides official login URL' =>
        str_contains($mailer, "return 'https://qmenufy.com/login.php';"),

    'SMTP login URL rejects non-official domains' =>
        str_contains($mailer, "!== 'qmenufy.com'"),

    'SMTP credentials are excluded from Git' =>
        str_contains($ignore, '/config/mail.php'),

    'SMTP test page requires platform administrator' =>
        str_contains($page, "Auth::hasRole('platform_admin')"),

    'SMTP test page verifies CSRF' =>
        str_contains($page, 'Csrf::verify'),

    'SMTP test page validates recipient' =>
        str_contains($page, 'FILTER_VALIDATE_EMAIL'),

    'SMTP test page does not display SMTP password' =>
        !str_contains($page, "\$mailConfig['password']"),

    'Platform dashboard links to SMTP test page' =>
        str_contains($platform, 'href="/platform/email.php"'),

    'Restaurant creation sends account notification' =>
        str_contains($platform, "Your QMenuFy restaurant account is ready"),

    'Restaurant status changes send notifications' =>
        str_contains($platform, 'QMenuFy account status updated'),

    'Password reset sends security notification' =>
        str_contains($reset, 'Your QMenuFy password was changed'),

    'Password reset notification includes official login URL' =>
        str_contains($reset, 'SmtpMailer::loginUrl()'),

    'Restaurant creation email includes official login URL' =>
        str_contains($platform, 'SmtpMailer::loginUrl()'),

    'Restaurant status email includes official login URL' =>
        str_contains($platform, 'Sign in: '),

    'System check registers SMTP mailer' =>
        str_contains($check, "'SMTP mailer' => 'app/Core/SmtpMailer.php'"),

    'System check registers SMTP test page' =>
        str_contains($check, "'SMTP test page' => 'public/platform/email.php'"),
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
    echo "SMTP EMAIL TEST FAILED.\n";
    exit(1);
}

echo "ALL SMTP EMAIL TESTS PASSED.\n";
