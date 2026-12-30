<?php

declare(strict_types=1);

namespace QMenuFy\Core;

use RuntimeException;

final class ProductImage
{
    public const MAX_BYTES = 3145728;
    public const MAX_DIMENSION = 1600;
    public const WEBP_QUALITY = 82;

    private const MAX_PIXELS = 16000000;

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

        $width = (int) ($imageInfo[0] ?? 0);
        $height = (int) ($imageInfo[1] ?? 0);

        if (
            $imageInfo === false ||
            !isset($imageInfo['mime']) ||
            $imageInfo['mime'] !== $mime ||
            $width < 1 ||
            $height < 1 ||
            $width > 8000 ||
            $height > 8000 ||
            ($width * $height) > self::MAX_PIXELS
        ) {
            throw new RuntimeException('The uploaded file is not a valid image.');
        }

        $directory = dirname(__DIR__, 2)
            . '/public/uploads/products/' . $restaurantId;

        if (
            !is_dir($directory) &&
            !mkdir($directory, 0755, true) &&
            !is_dir($directory)
        ) {
            throw new RuntimeException('Unable to create image directory.');
        }

        $filename = bin2hex(random_bytes(16));

        $optimizedPath = $directory . '/' . $filename . '.webp';

        if (
            self::optimizeToWebp(
                $tmp,
                $optimizedPath,
                $width,
                $height,
                $size
            )
        ) {
            return '/uploads/products/' . $restaurantId . '/'
                . $filename . '.webp';
        }

        $extension = self::MIME_EXTENSIONS[$mime];
        $destination = $directory . '/' . $filename . '.' . $extension;

        if (!move_uploaded_file($tmp, $destination)) {
            throw new RuntimeException('Unable to save uploaded image.');
        }

        return '/uploads/products/' . $restaurantId . '/'
            . $filename . '.' . $extension;
    }

    private static function optimizeToWebp(
        string $sourcePath,
        string $destinationPath,
        int $width,
        int $height,
        int $originalSize
    ): bool {
        if (
            !function_exists('imagecreatefromstring') ||
            !function_exists('imagewebp') ||
            !function_exists('imagecreatetruecolor') ||
            !function_exists('imagecopyresampled')
        ) {
            return false;
        }

        $contents = @file_get_contents($sourcePath);

        if (!is_string($contents) || $contents === '') {
            return false;
        }

        $source = @imagecreatefromstring($contents);
        unset($contents);

        if ($source === false) {
            return false;
        }

        $scale = min(
            1,
            self::MAX_DIMENSION / max($width, $height)
        );

        $targetWidth = max(1, (int) round($width * $scale));
        $targetHeight = max(1, (int) round($height * $scale));

        $canvas = imagecreatetruecolor(
            $targetWidth,
            $targetHeight
        );

        if ($canvas === false) {
            imagedestroy($source);
            return false;
        }

        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);

        $transparent = imagecolorallocatealpha(
            $canvas,
            0,
            0,
            0,
            127
        );

        imagefilledrectangle(
            $canvas,
            0,
            0,
            $targetWidth,
            $targetHeight,
            $transparent
        );

        $copied = imagecopyresampled(
            $canvas,
            $source,
            0,
            0,
            0,
            0,
            $targetWidth,
            $targetHeight,
            $width,
            $height
        );

        $saved = false;

        if ($copied) {
            $saved = @imagewebp(
                $canvas,
                $destinationPath,
                self::WEBP_QUALITY
            );
        }

        imagedestroy($source);
        imagedestroy($canvas);

        if (!$saved || !is_file($destinationPath)) {
            if (is_file($destinationPath)) {
                @unlink($destinationPath);
            }

            return false;
        }

        $optimizedSize = filesize($destinationPath);

        if (!is_int($optimizedSize) || $optimizedSize < 1) {
            @unlink($destinationPath);
            return false;
        }

        $wasResized =
            $targetWidth < $width ||
            $targetHeight < $height;

        if (!$wasResized && $optimizedSize >= $originalSize) {
            @unlink($destinationPath);
            return false;
        }

        return true;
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
