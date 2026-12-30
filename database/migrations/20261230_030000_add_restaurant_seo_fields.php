<?php

declare(strict_types=1);

return [
    'description' => 'Add restaurant menu SEO fields',

    'up' => static function (PDO $pdo): void {
        $columns = [
            'seo_title' => 'VARCHAR(180) NULL',
            'seo_description' => 'VARCHAR(320) NULL',
        ];

        foreach ($columns as $column => $definition) {
            $check = $pdo->prepare(
                "SELECT COUNT(*)
                 FROM information_schema.columns
                 WHERE table_schema = DATABASE()
                   AND table_name = 'restaurants'
                   AND column_name = :column"
            );

            $check->execute(['column' => $column]);

            if ((int) $check->fetchColumn() === 0) {
                $pdo->exec(
                    "ALTER TABLE restaurants
                     ADD COLUMN {$column} {$definition}"
                );
            }
        }
    },
];
