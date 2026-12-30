<?php

declare(strict_types=1);

return [
    'description' => 'Enforce product and category restaurant ownership',

    'up' => static function (PDO $pdo): void {
        // Never silently repair or delete existing mismatched data.
        $invalid = $pdo->query(
            "SELECT
                p.id,
                p.restaurant_id,
                p.category_id,
                c.restaurant_id AS category_restaurant_id
             FROM products p
             INNER JOIN categories c
                ON c.id = p.category_id
             WHERE p.restaurant_id <> c.restaurant_id
             ORDER BY p.id
             LIMIT 20"
        )->fetchAll(PDO::FETCH_ASSOC);

        if ($invalid !== []) {
            $details = [];

            foreach ($invalid as $row) {
                $details[] = sprintf(
                    'product_id=%s, product_restaurant=%s, category_id=%s, category_restaurant=%s',
                    $row['id'],
                    $row['restaurant_id'],
                    $row['category_id'],
                    $row['category_restaurant_id']
                );
            }

            throw new RuntimeException(
                'Cannot enforce product/category ownership. '
                . 'Existing cross-restaurant relationships require manual review: '
                . implode('; ', $details)
            );
        }

        // Add the referenced composite unique key if it is not present.
        $indexCheck = $pdo->prepare(
            "SELECT COUNT(*)
             FROM information_schema.statistics
             WHERE table_schema = DATABASE()
               AND table_name = 'categories'
               AND index_name = 'uq_categories_restaurant_id'"
        );
        $indexCheck->execute();

        if ((int) $indexCheck->fetchColumn() === 0) {
            $pdo->exec(
                'ALTER TABLE categories
                 ADD UNIQUE KEY uq_categories_restaurant_id
                 (restaurant_id, id)'
            );
        }

        // Remove the old category-only foreign key if it still exists.
        $oldForeignKeyCheck = $pdo->prepare(
            "SELECT COUNT(*)
             FROM information_schema.table_constraints
             WHERE constraint_schema = DATABASE()
               AND table_name = 'products'
               AND constraint_name = 'fk_products_category'
               AND constraint_type = 'FOREIGN KEY'"
        );
        $oldForeignKeyCheck->execute();

        if ((int) $oldForeignKeyCheck->fetchColumn() > 0) {
            $pdo->exec(
                'ALTER TABLE products
                 DROP FOREIGN KEY fk_products_category'
            );
        }

        // Add the composite relationship if it is not already present.
        $newForeignKeyCheck = $pdo->prepare(
            "SELECT COUNT(*)
             FROM information_schema.table_constraints
             WHERE constraint_schema = DATABASE()
               AND table_name = 'products'
               AND constraint_name = 'fk_products_category_restaurant'
               AND constraint_type = 'FOREIGN KEY'"
        );
        $newForeignKeyCheck->execute();

        if ((int) $newForeignKeyCheck->fetchColumn() === 0) {
            $pdo->exec(
                'ALTER TABLE products
                 ADD CONSTRAINT fk_products_category_restaurant
                 FOREIGN KEY (restaurant_id, category_id)
                 REFERENCES categories (restaurant_id, id)
                 ON DELETE RESTRICT
                 ON UPDATE CASCADE'
            );
        }
    },
];
