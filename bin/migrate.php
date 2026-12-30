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

try {
    $pdo = Database::connection();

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

        if (!preg_match(
            '/^\d{8}_\d{6}_[a-z0-9_]+\.php$/',
            $name
        )) {
            throw new RuntimeException(
                'Invalid migration filename: ' . $name
            );
        }

        $definition = require $file;

        if (
            !is_array($definition) ||
            !isset($definition['description']) ||
            !is_string($definition['description']) ||
            !isset($definition['up']) ||
            !is_callable($definition['up'])
        ) {
            throw new RuntimeException(
                'Invalid migration definition: ' . $name
            );
        }

        $migrations[$name] = [
            'path' => $file,
            'checksum' => hash_file('sha256', $file),
            'description' => $definition['description'],
            'up' => $definition['up'],
        ];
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
        exit(0);
    }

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

    if ($command === 'up') {
        $lockName = 'qmenufy_schema_migrations';
        $lockStatement = $pdo->prepare('SELECT GET_LOCK(?, 10)');
        $lockStatement->execute([$lockName]);

        if ((int) $lockStatement->fetchColumn() !== 1) {
            throw new RuntimeException(
                'Could not acquire migration lock. Another migration may be running.'
            );
        }
    }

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
                    echo "[ERROR] Modified applied migration: {$name}\n";
                    exit(1);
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
        exit(0);
    }

    try {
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
    } finally {
        $release = $pdo->prepare('SELECT RELEASE_LOCK(?)');
        $release->execute([$lockName]);
    }
} catch (Throwable $exception) {
    fwrite(STDERR, "[FAIL] " . $exception->getMessage() . "\n");
    fwrite(
        STDERR,
        "If a migration failed during execution, inspect the database before retrying.\n"
    );
    exit(1);
}
