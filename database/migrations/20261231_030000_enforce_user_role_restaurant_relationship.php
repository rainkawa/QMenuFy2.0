<?php

declare(strict_types=1);

return [
    'description' => 'Enforce user role and restaurant relationship',

    'up' => static function (PDO $pdo): void {
        // Never silently repair or delete invalid existing users.
        $invalidUsers = $pdo->query(
            "SELECT id, role, restaurant_id
             FROM users
             WHERE
                (role = 'platform_admin' AND restaurant_id IS NOT NULL)
                OR
                (role = 'restaurant' AND restaurant_id IS NULL)
             ORDER BY id
             LIMIT 20"
        )->fetchAll(PDO::FETCH_ASSOC);

        if ($invalidUsers !== []) {
            $details = [];

            foreach ($invalidUsers as $user) {
                $details[] = sprintf(
                    'user_id=%s, role=%s, restaurant_id=%s',
                    $user['id'],
                    $user['role'],
                    $user['restaurant_id'] ?? 'NULL'
                );
            }

            throw new RuntimeException(
                'Cannot enforce user role and restaurant relationship. '
                . 'Existing invalid users require manual review. '
                . 'First 20 records: '
                . implode('; ', $details)
            );
        }

        // CHECK constraints must be enforced by the database engine.
        $serverVersion = (string) $pdo->query(
            'SELECT VERSION()'
        )->fetchColumn();

        if (stripos($serverVersion, 'mariadb') !== false) {
            $supportedVersion = preg_match(
                '/(\d+\.\d+\.\d+)-MariaDB/i',
                $serverVersion,
                $versionParts
            );

            $minimumVersion = '10.5.0';
            $engineName = 'MariaDB';
        } else {
            $supportedVersion = preg_match(
                '/^(\d+\.\d+\.\d+)/',
                $serverVersion,
                $versionParts
            );

            $minimumVersion = '8.0.16';
            $engineName = 'MySQL';
        }

        if (
            $supportedVersion !== 1 ||
            version_compare($versionParts[1] ?? '0.0.0', $minimumVersion, '<')
        ) {
            throw new RuntimeException(
                'Enforced CHECK constraints require MariaDB 10.5+ '
                . 'or MySQL 8.0.16+. Detected database: '
                . $serverVersion
            );
        }

        $constraintName = 'chk_users_role_restaurant';

        $constraintCheck = $pdo->prepare(
            "SELECT COUNT(*)
             FROM information_schema.table_constraints
             WHERE constraint_schema = DATABASE()
               AND table_name = 'users'
               AND constraint_name = :constraint_name
               AND constraint_type = 'CHECK'"
        );

        $constraintCheck->execute([
            'constraint_name' => $constraintName,
        ]);

        if ((int) $constraintCheck->fetchColumn() > 0) {
            $definitionCheck = $pdo->prepare(
                "SELECT check_clause
                 FROM information_schema.check_constraints
                 WHERE constraint_schema = DATABASE()
                   AND constraint_name = :constraint_name"
            );

            $definitionCheck->execute([
                'constraint_name' => $constraintName,
            ]);

            $definition = $definitionCheck->fetchColumn();

            $normalized = strtolower(
                preg_replace('/[\s`()]/', '', (string) $definition)
            );

            $requiredParts = [
                "role='platform_admin'",
                'restaurant_idisnull',
                "role='restaurant'",
                'restaurant_idisnotnull',
            ];

            foreach ($requiredParts as $part) {
                if (!str_contains($normalized, $part)) {
                    throw new RuntimeException(
                        'Existing user role CHECK constraint has an '
                        . 'unexpected definition. Manual review is required.'
                    );
                }
            }

            return;
        }

        $pdo->exec(
            "ALTER TABLE users
             ADD CONSTRAINT chk_users_role_restaurant
             CHECK (
                (role = 'platform_admin' AND restaurant_id IS NULL)
                OR
                (role = 'restaurant' AND restaurant_id IS NOT NULL)
             )"
        );
    },
];
