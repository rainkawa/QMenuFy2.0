<?php

declare(strict_types=1);

namespace QMenuFy\Core;

use RuntimeException;

final class QrCode
{
    public const MIME_TYPE = 'image/png';
    public const SIZE = 1200;

    private const QUIET_ZONE = 4;

    public static function generate(
        string $data,
        string $targetPath
    ): void {
        if ($data === '' || strlen($data) > 255) {
            throw new RuntimeException('Invalid QR data.');
        }

        $library = dirname(__DIR__) .
            '/ThirdParty/phpqrcode.php';

        if (!is_file($library)) {
            throw new RuntimeException('QR encoder library is missing.');
        }

        $previousErrorReporting = error_reporting();

        try {
            error_reporting(
                $previousErrorReporting & ~E_DEPRECATED & ~E_USER_DEPRECATED
            );

            require_once $library;

            if (!class_exists('QRcode')) {
                throw new RuntimeException('QR encoder could not be loaded.');
            }

            $matrix = \QRcode::text(
                $data,
                false,
                QR_ECLEVEL_H,
                1,
                0
            );
        } finally {
            error_reporting($previousErrorReporting);
        }

        if (!is_array($matrix) || $matrix === []) {
            throw new RuntimeException('QR matrix generation failed.');
        }

        $moduleCount = count($matrix);

        foreach ($matrix as $row) {
            if (
                !is_string($row) ||
                strlen($row) !== $moduleCount ||
                preg_match('/[^01]/', $row)
            ) {
                throw new RuntimeException('Invalid QR matrix.');
            }
        }

        $totalModules = $moduleCount + (self::QUIET_ZONE * 2);
        $scale = intdiv(self::SIZE, $totalModules);

        if ($scale < 4) {
            throw new RuntimeException(
                'QR data is too large for print-ready output.'
            );
        }

        $activeSize = $totalModules * $scale;
        $offset = intdiv(self::SIZE - $activeSize, 2);
        $rightPadding = self::SIZE - $offset - $activeSize;

        $raw = '';

        for ($y = 0; $y < self::SIZE; $y++) {
            $line = "\x00";

            if ($y < $offset || $y >= ($offset + $activeSize)) {
                $line .= str_repeat("\xFF", self::SIZE * 3);
                $raw .= $line;
                continue;
            }

            $moduleY = intdiv($y - $offset, $scale) -
                self::QUIET_ZONE;

            $line .= str_repeat("\xFF", $offset * 3);

            for (
                $moduleX = -self::QUIET_ZONE;
                $moduleX < $moduleCount + self::QUIET_ZONE;
                $moduleX++
            ) {
                $black = (
                    $moduleY >= 0 &&
                    $moduleY < $moduleCount &&
                    $moduleX >= 0 &&
                    $moduleX < $moduleCount &&
                    $matrix[$moduleY][$moduleX] === '1'
                );

                $pixel = $black ? "\x00" : "\xFF";

                $line .= str_repeat($pixel, $scale * 3);
            }

            $line .= str_repeat("\xFF", $rightPadding * 3);

            $raw .= $line;
        }

        $compressed = gzcompress($raw, 9);

        if ($compressed === false) {
            throw new RuntimeException('PNG compression failed.');
        }

        $chunk = static function (
            string $type,
            string $content
        ): string {
            return
                pack('N', strlen($content)) .
                $type .
                $content .
                pack('N', crc32($type . $content));
        };

        $header = pack(
            'NNCCCCC',
            self::SIZE,
            self::SIZE,
            8,
            2,
            0,
            0,
            0
        );

        $png =
            "\x89PNG\r\n\x1a\n" .
            $chunk('IHDR', $header) .
            $chunk('IDAT', $compressed) .
            $chunk('IEND', '');

        $directory = dirname($targetPath);
        $projectRoot = realpath(dirname(__DIR__, 2));
        $directoryReal = realpath($directory);

        if (
            $projectRoot === false ||
            $directoryReal === false ||
            !is_dir($directory) ||
            is_link($directory)
        ) {
            throw new RuntimeException('QR storage directory is unsafe.');
        }

        $projectPrefix = rtrim(
            $projectRoot,
            DIRECTORY_SEPARATOR
        ) . DIRECTORY_SEPARATOR;

        if (!str_starts_with($directoryReal, $projectPrefix)) {
            throw new RuntimeException(
                'QR storage directory is outside the project.'
            );
        }

        $cursor = $directory;

        while ($cursor !== dirname($cursor)) {
            if (is_link($cursor)) {
                throw new RuntimeException(
                    'QR storage path contains a symbolic link.'
                );
            }

            if ($cursor === $projectRoot) {
                break;
            }

            $cursor = dirname($cursor);
        }

        if ($cursor !== $projectRoot) {
            throw new RuntimeException(
                'QR storage path is not rooted in the project.'
            );
        }

        if (is_link($targetPath)) {
            throw new RuntimeException('Invalid QR target.');
        }

        $temporary = $targetPath .
            '.' . bin2hex(random_bytes(8)) . '.tmp';

        $written = file_put_contents(
            $temporary,
            $png,
            LOCK_EX
        );

        if ($written !== strlen($png)) {
            @unlink($temporary);
            throw new RuntimeException('QR file could not be written.');
        }

        if (!rename($temporary, $targetPath)) {
            @unlink($temporary);
            throw new RuntimeException('QR file could not be activated.');
        }

        @chmod($targetPath, 0644);
    }
}
