<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/app/Core/LoginRateLimiter.php';

use QMenuFy\Core\LoginRateLimiter;

echo "========================================\n";
echo " QMenuFy 2.3.12 LOGIN RATE LIMIT TEST\n";
echo "========================================\n";

$ip = '192.0.2.77';
$ipKey = LoginRateLimiter::ipKey($ip);

$mainEmail = 'rate-limit-main-' . getmypid() . '-' . time() . '@example.test';
$mainKey = LoginRateLimiter::key($mainEmail, $ip);

$ipTestKeys = [];
$checks = [];

try {
    $allowed = 0;

    for ($i = 0; $i < 5; $i++) {
        if (LoginRateLimiter::beginAttempt($mainKey, $ipKey) === 0) {
            $allowed++;
        }
    }

    $checks['Five email/IP reservations are allowed'] = $allowed === 5;

    $sixth = LoginRateLimiter::beginAttempt($mainKey, $ipKey);
    $checks['Sixth email/IP reservation is blocked'] = $sixth > 0;

    for ($i = 0; $i < 5; $i++) {
        LoginRateLimiter::finishAttempt($mainKey, $ipKey, false);
    }

    $checks['Email/IP limit activates after five failures'] =
        LoginRateLimiter::remaining($mainKey) > 0;

    for ($i = 0; $i < 15; $i++) {
        $email = 'rate-limit-ip-' . getmypid() . '-' . time() . '-' . $i . '@example.test';
        $key = LoginRateLimiter::key($email, $ip);
        $ipTestKeys[] = $key;

        $wait = LoginRateLimiter::beginAttempt($key, $ipKey);

        if ($wait > 0) {
            break;
        }

        LoginRateLimiter::finishAttempt($key, $ipKey, false);
    }

    $checks['IP-wide limit activates after twenty failures'] =
        LoginRateLimiter::remainingIp($ipKey) > 0;

} catch (Throwable $exception) {
    fwrite(STDERR, '[ERROR] ' . $exception->getMessage() . PHP_EOL);
    $checks['Unexpected exception'] = false;
} finally {
    LoginRateLimiter::clear($mainKey);

    foreach ($ipTestKeys as $key) {
        LoginRateLimiter::clear($key);
    }

    LoginRateLimiter::clearIp($ipKey);
}

$failed = false;

foreach ($checks as $name => $passed) {
    echo ($passed ? '[PASS] ' : '[FAIL] ') . $name . PHP_EOL;

    if (!$passed) {
        $failed = true;
    }
}

echo "----------------------------------------\n";

if ($failed) {
    echo "LOGIN RATE LIMIT TEST FAILED.\n";
    exit(1);
}

echo 'RESULT: ' . count($checks) . '/' . count($checks) . " PASSED\n";
