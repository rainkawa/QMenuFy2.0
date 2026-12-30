<?php

declare(strict_types=1);

return [
    'description' => 'Add product allergen information',

    'up' => static function (PDO $pdo): void {
        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS product_allergens (
                product_id BIGINT UNSIGNED NOT NULL,
                allergen_code VARCHAR(40) NOT NULL,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

                PRIMARY KEY (product_id, allergen_code),

                CONSTRAINT fk_product_allergens_product
                    FOREIGN KEY (product_id)
                    REFERENCES products(id)
                    ON DELETE CASCADE,

                INDEX idx_product_allergens_code (allergen_code)
            ) ENGINE=InnoDB
              DEFAULT CHARSET=utf8mb4
              COLLATE=utf8mb4_unicode_ci"
        );
    },
];
