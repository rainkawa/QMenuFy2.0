<?php

declare(strict_types=1);

namespace QMenuFy\Core;

use PDO;
use RuntimeException;
use Throwable;

final class RestaurantDeletion
{
    public static function delete(PDO $pdo, int $restaurantId): void
    {
        if ($restaurantId < 1) {
            throw new RuntimeException('Invalid restaurant ID.');
        }

        $pdo->beginTransaction();

        try {
            $restaurantQuery = $pdo->prepare(
                'SELECT id
                 FROM restaurants
                 WHERE id = :id
                 LIMIT 1
                 FOR UPDATE'
            );

            $restaurantQuery->execute(['id' => $restaurantId]);

            if (!$restaurantQuery->fetch()) {
                throw new RuntimeException('Restaurant not found.');
            }

            // Products must be removed before categories because the
            // product-to-category foreign key uses ON DELETE RESTRICT.
            $deleteProducts = $pdo->prepare(
                'DELETE FROM products WHERE restaurant_id = :id'
            );
            $deleteProducts->execute(['id' => $restaurantId]);

            $deleteCategories = $pdo->prepare(
                'DELETE FROM categories WHERE restaurant_id = :id'
            );
            $deleteCategories->execute(['id' => $restaurantId]);

            // The user-to-restaurant foreign key also uses RESTRICT.
            $deleteManager = $pdo->prepare(
                'DELETE FROM users
                 WHERE restaurant_id = :id
                   AND role = "restaurant"'
            );
            $deleteManager->execute(['id' => $restaurantId]);

            $deleteRestaurant = $pdo->prepare(
                'DELETE FROM restaurants WHERE id = :id'
            );
            $deleteRestaurant->execute(['id' => $restaurantId]);

            if ($deleteRestaurant->rowCount() !== 1) {
                throw new RuntimeException('Restaurant deletion failed.');
            }

            $pdo->commit();
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            throw $exception;
        }

        // Files are removed only after the database transaction succeeds.
        $root = dirname(__DIR__, 2);

        // Owned storage paths: '/public/uploads/products/' and '/public/uploads/logos/'.
        self::removeOwnedDirectory($root, 'products', $restaurantId);
        self::removeOwnedDirectory($root, 'logos', $restaurantId);
        self::removeRestaurantQr($root, $restaurantId);
    }

    /**
     * Resolve an upload area only when every parent directory is a real
     * directory and its canonical path matches the expected project path.
     */
    private static function safeUploadArea(
        string $root,
        string $area
    ): ?string {
        if (!in_array($area, ['products', 'logos'], true)) {
            return null;
        }

        $public = $root . '/public';
        $uploads = $public . '/uploads';
        $areaDirectory = $uploads . '/' . $area;

        if (
            is_link($public) ||
            !is_dir($public) ||
            is_link($uploads) ||
            !is_dir($uploads) ||
            is_link($areaDirectory) ||
            !is_dir($areaDirectory)
        ) {
            return null;
        }

        $publicReal = realpath($public);
        $uploadsReal = realpath($uploads);
        $areaReal = realpath($areaDirectory);

        if (
            $publicReal === false ||
            $uploadsReal === false ||
            $areaReal === false ||
            $uploadsReal !== $publicReal . DIRECTORY_SEPARATOR . 'uploads' ||
            $areaReal !== $uploadsReal . DIRECTORY_SEPARATOR . $area
        ) {
            return null;
        }

        return $areaReal;
    }

    private static function removeOwnedDirectory(
        string $root,
        string $area,
        int $restaurantId
    ): void {
        if ($restaurantId < 1) {
            return;
        }

        $areaDirectory = self::safeUploadArea($root, $area);

        if ($areaDirectory === null) {
            return;
        }

        $directory = $areaDirectory . DIRECTORY_SEPARATOR . $restaurantId;

        // Unlink a restaurant-directory symlink itself; never traverse it.
        if (is_link($directory)) {
            @unlink($directory);
            return;
        }

        if (!is_dir($directory)) {
            return;
        }

        $directoryReal = realpath($directory);
        $expected = $areaDirectory . DIRECTORY_SEPARATOR . $restaurantId;

        if ($directoryReal === false || $directoryReal !== $expected) {
            return;
        }

        self::removeDirectoryContents($directoryReal);
        @rmdir($directoryReal);
    }

    private static function removeDirectoryContents(string $directory): void
    {
        if (is_link($directory) || !is_dir($directory)) {
            return;
        }

        $items = @scandir($directory);

        if (!is_array($items)) {
            return;
        }

        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }

            $path = $directory . DIRECTORY_SEPARATOR . $item;

            // A symlink is unlinked as a link. Its target is never traversed.
            if (is_link($path) || is_file($path)) {
                @unlink($path);
                continue;
            }

            if (is_dir($path)) {
                self::removeDirectoryContents($path);

                if (!is_link($path)) {
                    @rmdir($path);
                }
            }
        }
    }

    private static function removeRestaurantQr(
        string $root,
        int $restaurantId
    ): void {
        if ($restaurantId < 1) {
            return;
        }

        $public = $root . '/public';
        $uploads = $public . '/uploads';
        $qrDirectory = $uploads . '/qr';

        // Every parent must be a real directory, not a symbolic link.
        if (
            is_link($public) ||
            !is_dir($public) ||
            is_link($uploads) ||
            !is_dir($uploads) ||
            is_link($qrDirectory) ||
            !is_dir($qrDirectory)
        ) {
            return;
        }

        $publicReal = realpath($public);
        $uploadsReal = realpath($uploads);
        $qrReal = realpath($qrDirectory);

        if (
            $publicReal === false ||
            $uploadsReal === false ||
            $qrReal === false ||
            $uploadsReal !== $publicReal . DIRECTORY_SEPARATOR . 'uploads' ||
            $qrReal !== $uploadsReal . DIRECTORY_SEPARATOR . 'qr'
        ) {
            return;
        }

        $qrPath = $qrReal . DIRECTORY_SEPARATOR
            . 'restaurant-' . $restaurantId . '.png';

        // If the QR file itself is a symlink, remove only the link.
        if (is_link($qrPath) || is_file($qrPath)) {
            @unlink($qrPath);
        }
    }
}
