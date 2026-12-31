<?php

declare(strict_types=1);


return [
    'description' => 'Add session version for password-change invalidation',

    'up' => static function (PDO $pdo): void {
        $statement = $pdo->prepare(
            "SELECT COUNT(*)
             FROM information_schema.columns
             WHERE table_schema = DATABASE()
               AND table_name = 'users'
               AND column_name = 'session_version'"
        );

        $statement->execute();

        if ((int) $statement->fetchColumn() === 0) {
            $pdo->exec(
                "ALTER TABLE users
                 ADD COLUMN session_version BIGINT UNSIGNED
                 NOT NULL DEFAULT 1
                 AFTER password_hash"
            );
        }
    },
];
