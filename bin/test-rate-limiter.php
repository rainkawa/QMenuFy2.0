<?php

declare(strict_types=1);

require dirname(__DIR__) . '/app/Core/LoginRateLimiter.php';

use QMenuFy\Core\LoginRateLimiter;

echo "========================================\n";
echo " QMenuFy RATE LIMITER TEST\n";
echo "========================================\n";

$checks = [];

$emailKey = LoginRateLimiter::key(
    'test-' . bin2hex(random_bytes(8)) . '@example.invalid',
    '192.0.2.10'
);

$ipKey = LoginRateLimiter::ipKey(
    '192.0.2.' . random_int(20, 200)
);

try {
    $checks['New email/IP key starts unrestricted'] =
        LoginRateLimiter::remaining($emailKey) === 0;

    for ($i = 0; $i < 4; $i++) {
        LoginRateLimiter::failed($emailKey);
    }

    $checks['Four failures do not block account key'] =
        LoginRateLimiter::remaining($emailKey) === 0;

    LoginRateLimiter::failed($emailKey);

    $checks['Fifth failure blocks account key'] =
        LoginRateLimiter::remaining($emailKey) > 0;

    LoginRateLimiter::clear($emailKey);

    $checks['Clearing account key removes its block'] =
        LoginRateLimiter::remaining($emailKey) === 0;

    for ($i = 0; $i < 19; $i++) {
        LoginRateLimiter::failedIp($ipKey);
    }

    $checks['Nineteen IP failures do not block IP'] =
        LoginRateLimiter::remainingIp($ipKey) === 0;

    LoginRateLimiter::failedIp($ipKey);

    $checks['Twentieth IP failure blocks IP'] =
        LoginRateLimiter::remainingIp($ipKey) > 0;

    LoginRateLimiter::clearIp($ipKey);

    $checks['Clearing IP key removes its block'] =
        LoginRateLimiter::remainingIp($ipKey) === 0;

    $checks['Storage directory exists'] =
        is_dir(dirname(__DIR__) . '/storage/rate-limit');

    $checks['Single JSON storage exists'] =
        is_file(dirname(__DIR__) . '/storage/rate-limit/attempts.json');

    $checks['Storage file permissions are restricted'] =
        (fileperms(dirname(__DIR__) . '/storage/rate-limit/attempts.json') & 0777) === 0600;

    $checks['Lock file exists'] =
        is_file(dirname(__DIR__) . '/storage/rate-limit/attempts.lock');

} finally {
    LoginRateLimiter::clear($emailKey);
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
    echo "RATE LIMITER TEST FAILED.\n";
    exit(1);
}

echo "ALL RATE LIMITER TESTS PASSED.\n";
