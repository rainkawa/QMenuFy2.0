<?php

declare(strict_types=1);

return [
    'description' => 'Add product ingredients',

    'up' => static function (PDO $pdo): void {
        $pdo->exec(
            "ALTER TABLE products
                ADD COLUMN ingredients TEXT NULL
                    AFTER description"
        );
    },
];
