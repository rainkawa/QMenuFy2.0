<?php

declare(strict_types=1);

return [
    'description' => 'Add product diet labels',

    'up' => static function (PDO $pdo): void {
        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS product_diet_labels (
                product_id BIGINT UNSIGNED NOT NULL,
                label_code VARCHAR(40) NOT NULL,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

                PRIMARY KEY (product_id, label_code),

                CONSTRAINT fk_product_diet_labels_product
                    FOREIGN KEY (product_id)
                    REFERENCES products(id)
                    ON DELETE CASCADE,

                INDEX idx_product_diet_labels_code (label_code)
            ) ENGINE=InnoDB
              DEFAULT CHARSET=utf8mb4
              COLLATE=utf8mb4_unicode_ci"
        );
    },
];
