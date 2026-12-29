<?php

declare(strict_types=1);

namespace QMenuFy\Core;

use RuntimeException;

final class RestaurantLogo
{
    public const MAX_BYTES = 2097152;

    private const MIME_EXTENSIONS = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    public static function store(array $file, int $restaurantId): string
    {
        if ($restaurantId < 1) {
            throw new RuntimeException('Invalid restaurant.');
        }

        $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;

        if ($error !== UPLOAD_ERR_OK) {
            throw new RuntimeException(
                $error === UPLOAD_ERR_NO_FILE
                    ? 'Choose a logo image first.'
                    : 'Logo upload failed.'
            );
        }

        $tmp = $file['tmp_name'] ?? '';
        $size = (int) ($file['size'] ?? 0);

        if (
            !is_string($tmp) ||
            $tmp === '' ||
            !is_uploaded_file($tmp) ||
            $size < 1 ||
            $size > self::MAX_BYTES
        ) {
            throw new RuntimeException('Logo must be smaller than 2 MB.');
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($tmp);

        if (!is_string($mime) || !isset(self::MIME_EXTENSIONS[$mime])) {
            throw new RuntimeException(
                'Only JPG, PNG and WebP logos are allowed.'
            );
        }

        $imageInfo = @getimagesize($tmp);

        if (
            $imageInfo === false ||
            !isset($imageInfo['mime']) ||
            $imageInfo['mime'] !== $mime ||
            (int) ($imageInfo[0] ?? 0) < 1 ||
            (int) ($imageInfo[1] ?? 0) < 1 ||
            (int) ($imageInfo[0] ?? 0) > 3000 ||
            (int) ($imageInfo[1] ?? 0) > 3000
        ) {
            throw new RuntimeException('The uploaded logo is not a valid image.');
        }

        $directory = dirname(__DIR__, 2)
            . '/public/uploads/logos/' . $restaurantId;

        if (
            !is_dir($directory) &&
            !mkdir($directory, 0755, true) &&
            !is_dir($directory)
        ) {
            throw new RuntimeException('Unable to create logo directory.');
        }

        $extension = self::MIME_EXTENSIONS[$mime];
        $filename = bin2hex(random_bytes(16)) . '.' . $extension;
        $destination = $directory . '/' . $filename;

        if (!move_uploaded_file($tmp, $destination)) {
            throw new RuntimeException('Unable to save logo.');
        }

        return '/uploads/logos/' . $restaurantId . '/' . $filename;
    }

    public static function delete(?string $path, int $restaurantId): void
    {
        if ($restaurantId < 1 || !is_string($path) || $path === '') {
            return;
        }

        $prefix = '/uploads/logos/' . $restaurantId . '/';

        if (!str_starts_with($path, $prefix)) {
            return;
        }

        $filename = substr($path, strlen($prefix));

        if (
            $filename === '' ||
            basename($filename) !== $filename ||
            !preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/', $filename)
        ) {
            return;
        }

        $file = dirname(__DIR__, 2)
            . '/public/uploads/logos/' . $restaurantId . '/' . $filename;

        if (is_file($file) && !is_link($file)) {
            @unlink($file);
        }
    }
}
