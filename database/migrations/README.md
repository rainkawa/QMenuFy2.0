# QMenuFy Database Migrations

All new database changes must use this directory.

## Filename format

Use:

    YYYYMMDD_HHMMSS_short_description.php

Example:

    20261230_120000_add_product_sku.php

## Migration structure

Each migration must return an array containing a description and an
`up` callback that receives the PDO connection.

Example:

    <?php

    declare(strict_types=1);

    return [
        'description' => 'Add SKU field to products',

        'up' => static function (PDO $pdo): void {
            $pdo->exec(
                "ALTER TABLE products
                 ADD COLUMN sku VARCHAR(80) NULL"
            );
        },
    ];

Import PDO with `use PDO;` if using the PDO type declaration.

## Commands

Check migration status:

    php bin/migrate.php status

Apply pending migrations:

    php bin/migrate.php up

Show help:

    php bin/migrate.php help

## Rules

- Never edit a migration after it has been applied.
- New migration files must use a timestamp prefix that is unique among
  new migrations. Existing applied files with a shared timestamp must not
  be renamed; the runner sorts complete filenames deterministically.
- Create a new migration for every later database change.
- Never run old one-off migration scripts automatically.
- Do not delete migration files that have already been applied.
- Back up the database before applying production migrations.
- MariaDB DDL statements may commit implicitly; do not assume a failed
  migration can be rolled back automatically.
- If a migration fails, inspect and repair the database before retrying.
- The migration runner records a SHA-256 checksum and detects modified
  applied migration files.
- The migration runner uses a database advisory lock to prevent
  simultaneous migration runs.

The existing `database/schema.sql` remains the initial database schema.
The legacy migration scripts remain available for historical installations
and are not executed by the new migration runner.

## Database backup and restore

Create a database backup from the project root:

    php bin/backup-database.php

Backups are written to `storage/backups/` with restrictive file
permissions. The backup directory is excluded from Git.

Restore only after reviewing the selected backup. Restore replaces
existing tables and data in the configured database.

    php bin/restore-database.php BACKUP_FILENAME.sql --confirm=DATABASE_NAME

Replace the filename and database name with their exact values.
The restore command refuses to run without explicit database confirmation.

Keep an independent copy of important backups outside the application server.
