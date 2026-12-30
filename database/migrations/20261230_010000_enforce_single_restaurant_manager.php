<?php

declare(strict_types=1);


return [
    'description' => 'Enforce one restaurant manager per restaurant',

    'up' => static function (PDO $pdo): void {
        $duplicates = $pdo->query(
            "SELECT restaurant_id, COUNT(*) AS manager_count
             FROM users
             WHERE role = 'restaurant'
               AND restaurant_id IS NOT NULL
             GROUP BY restaurant_id
             HAVING COUNT(*) > 1
             ORDER BY restaurant_id"
        )->fetchAll(PDO::FETCH_ASSOC);

        if ($duplicates !== []) {
            $details = [];

            foreach ($duplicates as $duplicate) {
                $details[] = sprintf(
                    'restaurant_id=%s (%s managers)',
                    $duplicate['restaurant_id'],
                    $duplicate['manager_count']
                );
            }

            throw new RuntimeException(
                'Cannot enforce one manager per restaurant. '
                . 'Existing duplicate manager assignments must be '
                . 'reviewed manually before retrying: '
                . implode('; ', $details)
            );
        }

        $pdo->exec(
            'ALTER TABLE users
             ADD UNIQUE KEY uq_users_restaurant_role
             (restaurant_id, role)'
        );
    },
];
