<?php

declare(strict_types=1);

echo "========================================\n";
echo " QMenuFy EMAIL IDENTITY TEST\n";
echo "========================================\n";

$root = dirname(__DIR__);

$app = file_get_contents($root . '/config/app.php');
$mailExample = file_get_contents($root . '/config/mail.example.php');
$mailer = file_get_contents($root . '/app/Core/SmtpMailer.php');
$platform = file_get_contents($root . '/public/platform/index.php');
$reset = file_get_contents($root . '/public/platform/reset-password.php');
$emailPage = file_get_contents($root . '/public/platform/email.php');
$ignore = file_get_contents($root . '/.gitignore');

$checks = [
    'Application name is QMenuFy' =>
        str_contains($app, "'name' => 'QMenuFy'"),

    'Application uses official HTTPS domain' =>
        str_contains($app, "'public_base_url' => 'https://qmenufy.com'"),

    'Official support email is configured' =>
        str_contains($app, "'email' => 'info@qmenufy.com'"),

    'SMTP example uses official sender address' =>
        str_contains($mailExample, "'from_email' => 'info@qmenufy.com'"),

    'SMTP example uses official sender name' =>
        str_contains($mailExample, "'from_name' => 'QMenuFy'"),

    'SMTP remains disabled in example configuration' =>
        str_contains($mailExample, "'enabled' => false"),

    'SMTP credentials remain private' =>
        str_contains($ignore, '/config/mail.php'),

    'Mailer exposes a centralized login URL' =>
        str_contains($mailer, 'public static function loginUrl()'),

    'Login URL uses official HTTPS domain' =>
        str_contains($mailer, "return 'https://qmenufy.com/login.php';"),

    'Login URL rejects alternate hosts' =>
        str_contains($mailer, "!== 'qmenufy.com'"),

    'Login URL rejects URL credentials' =>
        str_contains($mailer, "isset(\$parts['user'])") &&
        str_contains($mailer, "isset(\$parts['pass'])"),

    'Login URL rejects custom ports' =>
        str_contains($mailer, "isset(\$parts['port'])"),

    'Mailer enforces official sender email' =>
        str_contains($mailer, "strtolower(\$fromEmail) !== \$officialSender"),

    'Mailer enforces QMenuFy sender name' =>
        str_contains($mailer, "\$fromName !== 'QMenuFy'"),

    'Restaurant account email uses centralized login URL' =>
        str_contains($platform, 'SmtpMailer::loginUrl()'),

    'Password reset notification uses centralized login URL' =>
        str_contains($reset, 'SmtpMailer::loginUrl()'),

    'Account status email includes official login URL' =>
        str_contains($platform, 'Sign in: '),

    'Password reset email includes support address' =>
        str_contains($reset, 'QMenuFy support: info@qmenufy.com'),

    'SMTP page displays official sender identity' =>
        str_contains($emailPage, 'QMenuFy &lt;info@qmenufy.com&gt;'),

    'SMTP page does not expose SMTP password' =>
        !str_contains($emailPage, "\$mailConfig['password']"),

    'SMTP sender identity is covered by email test' =>
        is_file($root . '/bin/test-smtp-email.php'),
];

$passed = 0;
$failed = 0;

foreach ($checks as $name => $result) {
    echo ($result ? '[PASS] ' : '[FAIL] ') . $name . PHP_EOL;
    $result ? $passed++ : $failed++;
}

echo "----------------------------------------\n";
echo "Passed: {$passed} | Failed: {$failed}\n";

if ($failed > 0) {
    echo "EMAIL IDENTITY TEST FAILED.\n";
    exit(1);
}

echo "ALL EMAIL IDENTITY TESTS PASSED.\n";
