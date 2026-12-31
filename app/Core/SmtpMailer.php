<?php

declare(strict_types=1);

namespace QMenuFy\Core;

use RuntimeException;

final class SmtpMailer
{
    private static function writeAll($socket, string $data): void
    {
        $length = strlen($data);
        $offset = 0;

        while ($offset < $length) {
            $written = fwrite($socket, substr($data, $offset));

            if ($written === false || $written === 0) {
                throw new RuntimeException('SMTP data could not be fully sent.');
            }

            $offset += $written;
        }
    }

    private static function read($socket, array $expected): string
    {
        $response = '';
        $responseCode = null;
        $lineCount = 0;

        do {
            $line = fgets($socket, 515);

            if ($line === false) {
                $metadata = stream_get_meta_data($socket);

                if (!empty($metadata['timed_out'])) {
                    throw new RuntimeException('SMTP server response timed out.');
                }

                throw new RuntimeException('SMTP server closed the connection unexpectedly.');
            }

            $lineCount++;

            if (
                $lineCount > 100 ||
                !preg_match('/^(\d{3})([ -])/', $line, $matches)
            ) {
                throw new RuntimeException('Invalid SMTP server response.');
            }

            $lineCode = (int) $matches[1];

            if ($responseCode === null) {
                $responseCode = $lineCode;
            } elseif ($responseCode !== $lineCode) {
                throw new RuntimeException('Inconsistent SMTP multiline response.');
            }

            $response .= $line;
            $separator = $matches[2];
        } while ($separator === '-');

        if (!in_array($responseCode, $expected, true)) {
            throw new RuntimeException(
                'Unexpected SMTP response code: ' . $responseCode
            );
        }

        return $response;
    }

    private static function command(
        $socket,
        string $command,
        array $expected
    ): string {
        self::writeAll($socket, $command . "\r\n");

        return self::read($socket, $expected);
    }

    public static function loginUrl(): string
    {
        $configPath = dirname(__DIR__, 2) . '/config/app.php';

        if (!is_file($configPath) || !is_readable($configPath)) {
            throw new RuntimeException('Application URL configuration is unavailable.');
        }

        $appConfig = require $configPath;

        if (!is_array($appConfig)) {
            throw new RuntimeException('Application URL configuration is invalid.');
        }

        $baseUrl = rtrim(
            trim((string) ($appConfig['public_base_url'] ?? '')),
            '/'
        );

        $parts = $baseUrl !== '' ? parse_url($baseUrl) : false;

        if (
            !is_array($parts) ||
            strtolower((string) ($parts['scheme'] ?? '')) !== 'https' ||
            strtolower((string) ($parts['host'] ?? '')) !== 'qmenufy.com' ||
            isset($parts['user']) ||
            isset($parts['pass']) ||
            isset($parts['port']) ||
            isset($parts['query']) ||
            isset($parts['fragment']) ||
            (isset($parts['path']) && $parts['path'] !== '')
        ) {
            throw new RuntimeException(
                'Email links require the official HTTPS QMenuFy domain.'
            );
        }

        return 'https://qmenufy.com/login.php';
    }

    public static function send(
        array $config,
        string $recipient,
        string $subject,
        string $body
    ): void {
        $host = trim((string) ($config['host'] ?? ''));
        $port = (int) ($config['port'] ?? 587);
        $encryption = (string) ($config['encryption'] ?? 'tls');
        $username = (string) ($config['username'] ?? '');
        $password = (string) ($config['password'] ?? '');
        $fromEmail = trim((string) ($config['from_email'] ?? ''));
        $fromName = trim((string) ($config['from_name'] ?? 'QMenuFy'));

        $appConfig = require dirname(__DIR__, 2) . '/config/app.php';
        $officialSender = is_array($appConfig)
            ? strtolower(trim((string) ($appConfig['support']['email'] ?? '')))
            : '';

        if (
            $officialSender === '' ||
            strtolower($fromEmail) !== $officialSender ||
            $fromName !== 'QMenuFy'
        ) {
            throw new RuntimeException(
                'SMTP sender must use the official QMenuFy email identity.'
            );
        }

        if (
            $host === '' ||
            $port < 1 ||
            $port > 65535 ||
            !in_array($encryption, ['tls', 'ssl', 'none'], true) ||
            !filter_var($recipient, FILTER_VALIDATE_EMAIL) ||
            !filter_var($fromEmail, FILTER_VALIDATE_EMAIL)
        ) {
            throw new RuntimeException('SMTP configuration or recipient is invalid.');
        }

        if (
            preg_match('/[\r\n]/', $host . $fromEmail . $fromName . $recipient) ||
            preg_match('/[\r\n]/', $subject)
        ) {
            throw new RuntimeException('Invalid SMTP header value.');
        }

        if (($username === '') !== ($password === '')) {
            throw new RuntimeException(
                'SMTP username and password must both be configured.'
            );
        }

        if ($username !== '' && $encryption === 'none') {
            throw new RuntimeException(
                'SMTP authentication requires TLS or SSL.'
            );
        }

        $remote = ($encryption === 'ssl' ? 'ssl://' : 'tcp://') .
            $host . ':' . $port;

        $context = stream_context_create([
            'ssl' => [
                'verify_peer' => true,
                'verify_peer_name' => true,
                'allow_self_signed' => false,
            ],
        ]);

        $socket = @stream_socket_client(
            $remote,
            $errorCode,
            $errorMessage,
            15,
            STREAM_CLIENT_CONNECT,
            $context
        );

        if ($socket === false) {
            throw new RuntimeException('Could not connect to SMTP server.');
        }

        stream_set_timeout($socket, 15);

        try {
            self::read($socket, [220]);

            $hostname = gethostname() ?: 'localhost';

            self::command($socket, 'EHLO ' . $hostname, [250]);

            if ($encryption === 'tls') {
                self::command($socket, 'STARTTLS', [220]);

                $crypto = stream_socket_enable_crypto(
                    $socket,
                    true,
                    STREAM_CRYPTO_METHOD_TLS_CLIENT
                );

                if ($crypto !== true) {
                    throw new RuntimeException('SMTP TLS negotiation failed.');
                }

                self::command($socket, 'EHLO ' . $hostname, [250]);
            }

            if ($username !== '') {
                self::command($socket, 'AUTH LOGIN', [334]);
                self::command($socket, base64_encode($username), [334]);
                self::command($socket, base64_encode($password), [235]);
            }

            self::command($socket, 'MAIL FROM:<' . $fromEmail . '>', [250]);
            self::command($socket, 'RCPT TO:<' . $recipient . '>', [250, 251]);
            self::command($socket, 'DATA', [354]);

            $encodedSubject = '=?UTF-8?B?' .
                base64_encode($subject) . '?=';

            $encodedName = '=?UTF-8?B?' .
                base64_encode($fromName) . '?=';

            $headers = [
                'Date: ' . date(DATE_RFC2822),
                'From: ' . $encodedName . ' <' . $fromEmail . '>',
                'To: <' . $recipient . '>',
                'Subject: ' . $encodedSubject,
                'MIME-Version: 1.0',
                'Content-Type: text/plain; charset=UTF-8',
                'Content-Transfer-Encoding: base64',
            ];

            $normalizedBody = str_replace(
                ["\r\n", "\r"],
                "\n",
                $body
            );

            $normalizedBody = str_replace("\n", "\r\n", $normalizedBody);

            $message = implode("\r\n", $headers) .
                "\r\n\r\n" .
                chunk_split(base64_encode($normalizedBody), 76, "\r\n");

            $message = preg_replace('/(?m)^\./', '..', $message);

            self::writeAll($socket, $message . "\r\n.\r\n");

            // A successful DATA command is not enough: the server must
            // explicitly confirm that it accepted the complete message.
            self::read($socket, [250]);

            // The server has already accepted the message.
            // QUIT is best-effort and must not turn success into failure.
            try {
                self::command($socket, 'QUIT', [221]);
            } catch (\Throwable) {
                // Ignore shutdown errors after successful message acceptance.
            }
        } finally {
            fclose($socket);
        }
    }

    public static function notify(
        string $recipient,
        string $subject,
        string $body
    ): bool {
        $configPath = dirname(__DIR__, 2) . '/config/mail.php';

        if (!is_file($configPath) || !is_readable($configPath)) {
            return false;
        }

        try {
            $config = require $configPath;

            if (!is_array($config) || empty($config['enabled'])) {
                return false;
            }

            self::send($config, $recipient, $subject, $body);

            return true;
        } catch (\Throwable $exception) {
            error_log(
                'QMenuFy SMTP notification failed: ' .
                $exception->getMessage()
            );

            return false;
        }
    }
}
