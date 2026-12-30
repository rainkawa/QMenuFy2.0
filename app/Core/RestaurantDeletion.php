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

        self::removeOwnedDirectory(
            $root . '/public/uploads/products/' . $restaurantId
        );

        self::removeOwnedDirectory(
            $root . '/public/uploads/logos/' . $restaurantId
        );

        $qrPath = $root . '/public/uploads/qr/restaurant-'
            . $restaurantId . '.png';

        if (is_file($qrPath) || is_link($qrPath)) {
            @unlink($qrPath);
        }
    }

    private static function removeOwnedDirectory(string $directory): void
    {
        if (is_link($directory)) {
            @unlink($directory);
            return;
        }

        if (!is_dir($directory)) {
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

            if (is_link($path) || is_file($path)) {
                @unlink($path);
                continue;
            }

            if (is_dir($path)) {
                self::removeOwnedDirectory($path);
            }
        }

        @rmdir($directory);
    }
}
