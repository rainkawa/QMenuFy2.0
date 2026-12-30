<?php

declare(strict_types=1);

namespace QMenuFy\Core;

use RuntimeException;

final class ProductImage
{
    public const MAX_BYTES = 3145728;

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
                    ? 'Choose an image first.'
                    : 'Image upload failed.'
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
            throw new RuntimeException('Image must be smaller than 3 MB.');
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($tmp);

        if (!is_string($mime) || !isset(self::MIME_EXTENSIONS[$mime])) {
            throw new RuntimeException('Only JPG, PNG and WebP images are allowed.');
        }

        $imageInfo = @getimagesize($tmp);

        if (
            $imageInfo === false ||
            !isset($imageInfo['mime']) ||
            $imageInfo['mime'] !== $mime ||
            (int) ($imageInfo[0] ?? 0) < 1 ||
            (int) ($imageInfo[1] ?? 0) < 1 ||
            (int) ($imageInfo[0] ?? 0) > 8000 ||
            (int) ($imageInfo[1] ?? 0) > 8000
        ) {
            throw new RuntimeException('The uploaded file is not a valid image.');
        }

        $extension = self::MIME_EXTENSIONS[$mime];
        $directory = dirname(__DIR__, 2)
            . '/public/uploads/products/' . $restaurantId;

        if (
            !is_dir($directory) &&
            !mkdir($directory, 0755, true) &&
            !is_dir($directory)
        ) {
            throw new RuntimeException('Unable to create image directory.');
        }

        $filename = bin2hex(random_bytes(16)) . '.' . $extension;
        $destination = $directory . '/' . $filename;

        if (!move_uploaded_file($tmp, $destination)) {
            throw new RuntimeException('Unable to save uploaded image.');
        }

        return '/uploads/products/' . $restaurantId . '/' . $filename;
    }

    public static function duplicate(?string $path, int $restaurantId): ?string
    {
        if ($restaurantId < 1 || !is_string($path) || $path === '') {
            return null;
        }

        $prefix = '/uploads/products/' . $restaurantId . '/';

        if (!str_starts_with($path, $prefix)) {
            throw new RuntimeException('Product image path is invalid.');
        }

        $filename = substr($path, strlen($prefix));

        if (
            $filename === '' ||
            basename($filename) !== $filename ||
            !preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/', $filename)
        ) {
            throw new RuntimeException('Product image path is invalid.');
        }

        $directory = dirname(__DIR__, 2)
            . '/public/uploads/products/' . $restaurantId;
        $source = $directory . '/' . $filename;

        if (!is_file($source) || is_link($source)) {
            throw new RuntimeException('The source product image is unavailable.');
        }

        $extension = pathinfo($filename, PATHINFO_EXTENSION);
        $newFilename = bin2hex(random_bytes(16)) . '.' . $extension;
        $destination = $directory . '/' . $newFilename;

        if (!copy($source, $destination)) {
            throw new RuntimeException('Unable to duplicate product image.');
        }

        return $prefix . $newFilename;
    }

    public static function delete(?string $path, int $restaurantId): void
    {
        if ($restaurantId < 1 || !is_string($path) || $path === '') {
            return;
        }

        $prefix = '/uploads/products/' . $restaurantId . '/';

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
            . '/public/uploads/products/' . $restaurantId . '/' . $filename;

        if (is_file($file) && !is_link($file)) {
            @unlink($file);
        }
    }
}
