<?php

declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

use QMenuFy\Core\Database;

$command = $argv[1] ?? 'status';

if (!in_array($command, ['status', 'up', 'help'], true)) {
    fwrite(STDERR, "Usage: php bin/migrate.php [status|up|help]\n");
    exit(1);
}

if ($command === 'help') {
    echo "QMenuFy database migration manager\n\n";
    echo "  php bin/migrate.php status  Show migration status\n";
    echo "  php bin/migrate.php up      Apply pending migrations\n";
    echo "  php bin/migrate.php help    Show this help\n";
    exit(0);
}

$root = dirname(__DIR__);
$migrationsDirectory = $root . '/database/migrations';
$trackingTable = 'schema_migrations';
$lockName = 'qmenufy_schema_migrations';
$lockAcquired = false;

try {
    $pdo = Database::connection();

    // Serialize the complete migration-up process.
    // Acquire the lock before creating or reading migration tracking data.
    if ($command === 'up') {
        $lockStatement = $pdo->prepare('SELECT GET_LOCK(?, 10)');
        $lockStatement->execute([$lockName]);

        if ((int) $lockStatement->fetchColumn() !== 1) {
            throw new RuntimeException(
                'Could not acquire migration lock. Another migration may be running.'
            );
        }

        $lockAcquired = true;
    }

    if (!is_dir($migrationsDirectory)) {
        throw new RuntimeException(
            'Migration directory does not exist: database/migrations'
        );
    }

    $files = glob($migrationsDirectory . '/*.php') ?: [];
    sort($files, SORT_STRING);

    $migrations = [];

    foreach ($files as $file) {
        $name = basename($file);

        if (
            strlen($name) > 190 ||
            !preg_match(
                '/^(\d{8})_(\d{6})_[a-z0-9_]+\.php$/',
                $name,
                $filenameParts
            )
        ) {
            throw new RuntimeException(
                'Invalid migration filename: ' . $name
            );
        }

        $timestampText = $filenameParts[1] . '_' . $filenameParts[2];
        $timestamp = DateTimeImmutable::createFromFormat(
            '!Ymd His',
            $filenameParts[1] . ' ' . $filenameParts[2]
        );

        if (
            $timestamp === false ||
            $timestamp->format('Ymd_His') !== $timestampText
        ) {
            throw new RuntimeException(
                'Invalid migration timestamp: ' . $name
            );
        }

        $definition = require $file;

        if (
            !is_array($definition) ||
            !isset($definition['description']) ||
            !is_string($definition['description']) ||
            trim($definition['description']) === '' ||
            mb_strlen($definition['description'], 'UTF-8') > 255 ||
            !isset($definition['up']) ||
            !is_callable($definition['up'])
        ) {
            throw new RuntimeException(
                'Invalid migration definition: ' . $name
            );
        }

        $checksum = hash_file('sha256', $file);

        if (!is_string($checksum)) {
            throw new RuntimeException(
                'Could not calculate migration checksum: ' . $name
            );
        }

        $migrations[$name] = [
            'path' => $file,
            'checksum' => $checksum,
            'description' => $definition['description'],
            'up' => $definition['up'],
        ];
    }

    if ($command === 'up') {
        $requiredSchemaTables = [
            'restaurants',
            'users',
            'categories',
            'products',
            'product_translations',
            'category_translations',
        ];

        $placeholders = implode(
            ', ',
            array_fill(0, count($requiredSchemaTables), '?')
        );

        $schemaStatement = $pdo->prepare(
            "SELECT table_name
             FROM information_schema.tables
             WHERE table_schema = DATABASE()
               AND table_name IN ({$placeholders})"
        );

        $schemaStatement->execute($requiredSchemaTables);

        $existingSchemaTables = $schemaStatement->fetchAll(PDO::FETCH_COLUMN);
        $missingSchemaTables = array_values(
            array_diff($requiredSchemaTables, $existingSchemaTables)
        );

        if ($missingSchemaTables !== []) {
            throw new RuntimeException(
                'Initial database schema is incomplete. Import '
                . 'database/schema.sql before running migrations. Missing tables: '
                . implode(', ', $missingSchemaTables)
            );
        }
    }

    $tableCheck = $pdo->prepare(
        "SELECT COUNT(*)
         FROM information_schema.tables
         WHERE table_schema = DATABASE()
           AND table_name = ?"
    );
    $tableCheck->execute([$trackingTable]);

    $trackingTableExists = (int) $tableCheck->fetchColumn() > 0;

    if ($command === 'status' && !$trackingTableExists) {
        echo "Migration tracking is not initialized.\n";
        echo "Run: php bin/migrate.php up\n";
        echo "No application tables were changed.\n";
    } else {
        if ($command === 'up') {
            $pdo->exec(
                "CREATE TABLE IF NOT EXISTS schema_migrations (
                    migration_name VARCHAR(190) NOT NULL PRIMARY KEY,
                    checksum CHAR(64) NOT NULL,
                    description VARCHAR(255) NOT NULL,
                    applied_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
                ) ENGINE=InnoDB
                  DEFAULT CHARSET=utf8mb4
                  COLLATE=utf8mb4_unicode_ci"
            );
        }

        // This read happens only after the migration lock is acquired.
        $appliedRows = $pdo
            ->query(
                "SELECT migration_name, checksum, description, applied_at
                 FROM schema_migrations
                 ORDER BY migration_name"
            )
            ->fetchAll(PDO::FETCH_ASSOC);

        $applied = [];

        foreach ($appliedRows as $row) {
            $applied[$row['migration_name']] = $row;
        }

        $missingFiles = array_diff(
            array_keys($applied),
            array_keys($migrations)
        );

        if ($missingFiles !== []) {
            throw new RuntimeException(
                'Applied migration file is missing: ' .
                implode(', ', $missingFiles)
            );
        }

        if ($command === 'status') {
            echo "====================================\n";
            echo " QMenuFy DATABASE MIGRATIONS\n";
            echo "====================================\n";

            $pending = 0;
            $completed = 0;

            foreach ($migrations as $name => $migration) {
                if (isset($applied[$name])) {
                    if (!hash_equals(
                        $applied[$name]['checksum'],
                        $migration['checksum']
                    )) {
                        throw new RuntimeException(
                            'Modified applied migration: ' . $name
                        );
                    }

                    echo "[APPLIED] {$name} - {$migration['description']}\n";
                    $completed++;
                } else {
                    echo "[PENDING] {$name} - {$migration['description']}\n";
                    $pending++;
                }
            }

            if ($migrations === []) {
                echo "No migration files found.\n";
            }

            echo "------------------------------------\n";
            echo "APPLIED: {$completed} | PENDING: {$pending}\n";
        } else {
            $appliedCount = 0;

            foreach ($migrations as $name => $migration) {
                if (isset($applied[$name])) {
                    if (!hash_equals(
                        $applied[$name]['checksum'],
                        $migration['checksum']
                    )) {
                        throw new RuntimeException(
                            'Applied migration was modified: ' . $name
                        );
                    }

                    echo "[SKIP] {$name} already applied.\n";
                    continue;
                }

                echo "[RUN] {$name} - {$migration['description']}\n";

                $migration['up']($pdo);

                $insert = $pdo->prepare(
                    "INSERT INTO schema_migrations
                        (migration_name, checksum, description)
                     VALUES
                        (:name, :checksum, :description)"
                );

                $insert->execute([
                    ':name' => $name,
                    ':checksum' => $migration['checksum'],
                    ':description' => $migration['description'],
                ]);

                echo "[PASS] {$name}\n";
                $appliedCount++;
            }

            echo "------------------------------------\n";

            if ($appliedCount === 0) {
                echo "No pending migrations.\n";
            } else {
                echo "Applied migrations: {$appliedCount}\n";
            }
        }
    }
} catch (Throwable $exception) {
    fwrite(STDERR, "[FAIL] " . $exception->getMessage() . "\n");
    fwrite(
        STDERR,
        "If a migration failed during execution, inspect the database before retrying.\n"
    );
    $exitCode = 1;
} finally {
    if ($lockAcquired && isset($pdo)) {
        try {
            $release = $pdo->prepare('SELECT RELEASE_LOCK(?)');
            $release->execute([$lockName]);

            if ((int) $release->fetchColumn() !== 1) {
                fwrite(STDERR, "[WARNING] Migration lock release was not confirmed.\n");
                $exitCode = 1;
            }
        } catch (Throwable $releaseException) {
            fwrite(
                STDERR,
                "[WARNING] Could not release migration lock: " .
                $releaseException->getMessage() . "\n"
            );
            $exitCode = 1;
        }
    }
}

if (isset($exitCode)) {
    exit($exitCode);
}
