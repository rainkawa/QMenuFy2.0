<?php

declare(strict_types=1);

return [
    'description' => 'Add featured product flag',

    'up' => static function (PDO $pdo): void {
        $pdo->exec(
            "ALTER TABLE products
                ADD COLUMN is_featured TINYINT UNSIGNED NOT NULL DEFAULT 0
                    AFTER is_available,
                ADD INDEX idx_products_restaurant_featured
                    (restaurant_id, is_available, is_featured)"
        );
    },
];
