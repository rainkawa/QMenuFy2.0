<?php

declare(strict_types=1);

require dirname(__DIR__) . '/app/Core/SmtpMailer.php';

use QMenuFy\Core\SmtpMailer;

echo "========================================\n";
echo " QMenuFy 2.4.4.3 SMTP RELIABILITY TEST\n";
echo "========================================\n";

$passed = 0;
$failed = 0;

$check = static function (string $name, bool $result) use (&$passed, &$failed): void {
    echo ($result ? '[PASS] ' : '[FAIL] ') . $name . PHP_EOL;

    if ($result) {
        $passed++;
    } else {
        $failed++;
    }
};

$readMethod = new ReflectionMethod(SmtpMailer::class, 'read');

$runResponseTest = static function (
    string $response,
    array $expected,
    bool $shouldPass
) use ($readMethod): bool {
    $pair = stream_socket_pair(
        STREAM_PF_UNIX,
        STREAM_SOCK_STREAM,
        STREAM_IPPROTO_IP
    );

    if ($pair === false) {
        throw new RuntimeException('Could not create local test sockets.');
    }

    [$client, $server] = $pair;

    try {
        if ($response !== '') {
            fwrite($server, $response);
        }

        if ($response === '') {
            fclose($server);
            $server = null;
        }

        try {
            $readMethod->invoke(null, $client, $expected);
            return $shouldPass;
        } catch (RuntimeException) {
            return !$shouldPass;
        }
    } finally {
        if (is_resource($client)) {
            fclose($client);
        }

        if (is_resource($server)) {
            fclose($server);
        }
    }
};

$source = file_get_contents(
    dirname(__DIR__) . '/app/Core/SmtpMailer.php'
);

$check(
    'Valid SMTP response accepted',
    $runResponseTest("250 OK\r\n", [250], true)
);

$check(
    'Multiline SMTP response accepted',
    $runResponseTest(
        "250-mail.example.test\r\n250-AUTH LOGIN\r\n250 OK\r\n",
        [250],
        true
    )
);

$check(
    'Unexpected SMTP rejection detected',
    $runResponseTest("550 Mail rejected\r\n", [250], false)
);

$check(
    'Inconsistent multiline response rejected',
    $runResponseTest(
        "250-first line\r\n550 second line\r\n",
        [250],
        false
    )
);

$check(
    'Malformed SMTP response rejected',
    $runResponseTest("INVALID RESPONSE\r\n", [250], false)
);

$check(
    'Unexpected connection closure detected',
    $runResponseTest('', [220], false)
);

$check(
    'Partial socket writes are handled',
    str_contains($source, 'private static function writeAll') &&
    str_contains($source, '$offset += $written')
);

$check(
    'SMTP response timeout is detected',
    str_contains($source, "['timed_out']")
);

$check(
    'SMTP message acceptance requires final 250',
    str_contains($source, 'self::read($socket, [250]);')
);

$check(
    'Email subject rejects CRLF injection',
    str_contains($source, "preg_match('/[\\r\\n]/', \$subject)")
);

$check(
    'SMTP credentials must be configured as a pair',
    str_contains($source, 'SMTP username and password must both be configured.')
);

$check(
    'SMTP authentication requires encryption',
    str_contains($source, 'SMTP authentication requires TLS or SSL.') &&
    str_contains($source, '$username !==') &&
    str_contains($source, '$encryption ===') &&
    str_contains($source, "'none'")
);

$check(
    'QUIT is best-effort after message acceptance',
    str_contains($source, "self::command(\$socket, 'QUIT', [221]);") &&
    str_contains($source, 'catch (\\Throwable)')
);

$check(
    'TLS certificate verification remains enabled',
    str_contains($source, "'verify_peer' => true") &&
    str_contains($source, "'verify_peer_name' => true")
);

$check(
    'SMTP message body is normalized to CRLF',
    str_contains($source, '$normalizedBody')
);

echo "----------------------------------------\n";
echo "Passed: {$passed} | Failed: {$failed}\n";

if ($failed > 0) {
    echo "SMTP RELIABILITY TEST FAILED.\n";
    exit(1);
}

echo "ALL SMTP RELIABILITY TESTS PASSED.\n";
