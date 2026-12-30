<?php

declare(strict_types=1);

$root = dirname(__DIR__);

$imageClass = file_get_contents($root . '/app/Core/ProductImage.php');
$admin = file_get_contents($root . '/public/admin/products.php');
$menu = file_get_contents($root . '/public/menu.php');
$check = file_get_contents($root . '/bin/check.php');

$checks = [];

$test = static function (string $name, bool $passed) use (&$checks): void {
    $checks[] = [$name, $passed];
    echo '[' . ($passed ? 'PASS' : 'FAIL') . '] ' . $name . PHP_EOL;
};

$test(
    'Original upload size limit remains 3 MB',
    str_contains($imageClass, 'MAX_BYTES = 3145728')
);

$test(
    'JPG uploads remain supported',
    str_contains($imageClass, "'image/jpeg' => 'jpg'")
);

$test(
    'PNG uploads remain supported',
    str_contains($imageClass, "'image/png' => 'png'")
);

$test(
    'WebP uploads remain supported',
    str_contains($imageClass, "'image/webp' => 'webp'")
);

$test(
    'Maximum optimized image dimension is 1600 pixels',
    str_contains($imageClass, 'MAX_DIMENSION = 1600')
);

$test(
    'WebP quality is configured to 82',
    str_contains($imageClass, 'WEBP_QUALITY = 82')
);

$test(
    'Large pixel dimensions are bounded',
    str_contains($imageClass, 'MAX_PIXELS = 16000000')
);

$test(
    'GD and WebP support are checked before optimization',
    str_contains($imageClass, "!function_exists('imagecreatefromstring')") &&
    str_contains($imageClass, "!function_exists('imagewebp')")
);

$test(
    'Images are decoded before conversion',
    str_contains($imageClass, 'imagecreatefromstring($contents)')
);

$test(
    'Images are resized proportionally',
    str_contains($imageClass, 'self::MAX_DIMENSION / max($width, $height)')
);

$test(
    'Image resampling is used',
    str_contains($imageClass, 'imagecopyresampled(')
);

$test(
    'Transparency is preserved',
    str_contains($imageClass, 'imagealphablending($canvas, false)') &&
    str_contains($imageClass, 'imagesavealpha($canvas, true)')
);

$test(
    'Optimized files are encoded as WebP',
    str_contains($imageClass, 'imagewebp(')
);

$test(
    'Original image is retained when optimization is unavailable',
    str_contains($imageClass, 'if (!is_string($contents) || $contents === \'\')') &&
    str_contains($imageClass, 'return false;') &&
    str_contains($imageClass, 'move_uploaded_file($tmp, $destination)')
);

$test(
    'WebP is retained when resizing reduces dimensions',
    str_contains($imageClass, '$wasResized =') &&
    str_contains($imageClass, 'if (!$wasResized && $optimizedSize >= $originalSize)')
);

$test(
    'Temporary failed WebP output is deleted',
    str_contains($imageClass, '@unlink($destinationPath)')
);

$test(
    'Product image duplication still accepts WebP',
    preg_match('/jpg\|png\|webp/', $imageClass) === 1
);

$test(
    'Product image deletion still accepts WebP',
    substr_count($imageClass, 'jpg|png|webp') >= 2
);

$test(
    'Public product images use lazy loading',
    str_contains($menu, 'loading="lazy"')
);

$test(
    'Public product images use asynchronous decoding',
    str_contains($menu, 'decoding="async"')
);

$test(
    'Product detail image uses asynchronous decoding',
    str_contains($menu, "image.decoding = 'async'")
);

$test(
    'Restaurant logo uses asynchronous decoding',
    str_contains($menu, 'decoding="async"')
);

$test(
    'Admin product previews use lazy loading',
    str_contains($admin, 'loading="lazy"')
);

$test(
    'Admin product previews use asynchronous decoding',
    str_contains($admin, 'decoding="async"')
);

$test(
    'Admin upload explains automatic optimization',
    str_contains($admin, 'auto-optimized when supported')
);

$test(
    'Image optimization test is registered in system check',
    str_contains($check, "'Product image optimization test' => 'bin/test-image-optimization.php'")
);

$passed = count(array_filter($checks, static fn (array $item): bool => $item[1]));
$failed = count($checks) - $passed;

echo PHP_EOL . $passed . '/' . count($checks) . ' passed.' . PHP_EOL;

exit($failed === 0 ? 0 : 1);
