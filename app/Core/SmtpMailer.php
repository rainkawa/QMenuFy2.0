<?php

declare(strict_types=1);

namespace QMenuFy\Core;

use RuntimeException;

final class SmtpMailer
{
    private static function read($socket): string
    {
        $response = '';

        while (($line = fgets($socket, 515)) !== false) {
            $response .= $line;

            if (strlen($line) < 4 || $line[3] === ' ') {
                break;
            }
        }

        if ($response === '' || !preg_match('/^(\d{3})/', $response, $matches)) {
            throw new RuntimeException('Invalid SMTP server response.');
        }

        $code = (int) $matches[1];

        if ($code < 200 || $code >= 400) {
            throw new RuntimeException('SMTP server rejected a command.');
        }

        return $response;
    }

    private static function command($socket, string $command, array $expected): string
    {
        if (fwrite($socket, $command . "\r\n") === false) {
            throw new RuntimeException('SMTP command could not be sent.');
        }

        $response = self::read($socket);
        $code = (int) substr($response, 0, 3);

        if (!in_array($code, $expected, true)) {
            throw new RuntimeException('Unexpected SMTP response.');
        }

        return $response;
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

        if (preg_match('/[\r\n]/', $host . $fromEmail . $fromName . $recipient)) {
            throw new RuntimeException('Invalid SMTP header value.');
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
            self::read($socket);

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

            $message = implode("\r\n", $headers) .
                "\r\n\r\n" .
                chunk_split(base64_encode($body), 76, "\r\n");

            $message = preg_replace('/(?m)^\./', '..', $message);

            if (fwrite($socket, $message . "\r\n.\r\n") === false) {
                throw new RuntimeException('SMTP message could not be sent.');
            }

            self::read($socket);
            self::command($socket, 'QUIT', [221]);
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
            error_log('QMenuFy SMTP notification failed: ' .
                $exception->getMessage());

            return false;
        }
    }
}
