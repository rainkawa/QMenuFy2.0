# QMenuFy 2.4.4.10 Installation and Update Guide

This document describes fresh installation, production deployment and safe
updates for QMenuFy.

## 1. Server requirements

- PHP 8.1 or newer
- MariaDB 10.5+ or MySQL 8.0.16+
- PDO and PDO MySQL extensions
- Fileinfo extension
- Mbstring extension
- Zlib extension
- Apache with mod_rewrite, or an equivalent web server
- HTTPS enabled for production

Run the system check after configuring the application:

    php bin/check.php

## 2. Fresh installation

### Step 1: Upload the application

Upload the project files to your server.

Configure the web server document root to point to the project's `public/`
directory. Do not expose the project root as the public document root.

### Step 2: Create the database

Create an empty MariaDB database and a dedicated database user.

The configured database account must have the permissions required by
the application and by the migration runner. The current deployment
configuration uses the same database account for application access
and migrations, so it must also be able to create and alter tables.

### Step 3: Configure the database connection

Copy:

    config/database.example.php

to:

    config/database.php

Set the correct host, port, database name, username, password and charset.

The real `config/database.php` contains private credentials. Never commit
it to version control or place it inside the public web directory.

### Step 4: Import the initial schema

Import:

    database/schema.sql

into the newly created empty database.

Do not import this initial schema over an existing production database.

### Step 5: Configure the public URL

Open `config/app.php` and set `public_base_url` to the HTTPS origin.

QMenuFy uses this official canonical address:

    'public_base_url' => 'https://qmenufy.com',

Do not add `www`, a path, query string or fragment.

The application environment must be:

    'environment' => 'production',

The configured public URL is used for canonical metadata, sitemap
entries and restaurant QR menu links. The domain does not need to be
active for local development. Local testing continues through the
local development URL; QR links use the configured official domain
and become publicly reachable after DNS and hosting are configured.

### Step 6: Prepare writable directories

Create the required directories if they do not already exist:

    mkdir -p storage public/uploads

Ensure PHP can write to:

- `storage/`
- `public/uploads/`

Use the least permissive ownership and permissions that work with the
server's PHP process. Do not make the entire project world-writable.

### Step 7: Initialize migration tracking

Run:

    php bin/migrate.php up

Then verify:

    php bin/migrate.php status

The migration runner records applied migration files.

For a fresh installation, import `database/schema.sql` before running
pending migrations. Do not import the initial schema again when updating
an existing database.

### Step 8: Create the platform administrator

Use the CLI administrator creation command:

    php bin/create-admin.php

Follow the prompts. Use a strong, unique password.

Do not create administrator accounts by manually inserting password
values into the database.

### Step 9: Verify the installation

Run:

    php bin/check.php

Also verify the following in a browser:

- Homepage loads over HTTPS.
- `https://qmenufy.com/robots.txt` returns the robots directives.
- `https://qmenufy.com/sitemap.xml` returns a valid XML sitemap.
- Homepage and legal pages expose canonical and social metadata.
- Restaurant menu pages expose canonical and language-alternate URLs.
- Login and logout work.
- Platform administrator can sign in.
- Platform administrator can create and manage a restaurant.
- Restaurant manager can sign in.
- Restaurant public menu URL loads.
- QR generation and restaurant QR download work.
- Product images and restaurant logos upload correctly.
- Privacy, terms and support pages load.

## 3. Updating an existing installation

### Step 1: Back up the database

Create an application-managed backup from the project root:

    php bin/backup-database.php

The SQL file is stored in `storage/backups/`. Keep a separate copy outside the server.

Create a complete database backup before updating.

Example using `mysqldump`:

    mysqldump -u DB_USER -p DB_NAME > qmenufy-backup.sql

Replace `DB_USER` and `DB_NAME` with the actual database username and name.

Confirm that the backup file exists and is not empty.

### Step 2: Back up uploaded files and local configuration

Back up:

- `public/uploads/`
- `config/database.php`
- Any server-specific configuration changes

Keep backups outside the public web directory.

### Step 3: Update application files

Deploy the new release files without overwriting the server's local
`config/database.php`.

Do not delete existing uploaded files or the `storage/` directory.

If using Git, review the release changes before updating the production
working copy.

### Step 4: Apply database migrations

From the project root, run:

    php bin/migrate.php status

Review pending migrations, then run:

    php bin/migrate.php up

Verify again:

    php bin/migrate.php status

Do not manually execute migration files that are already managed by the
migration runner.

Never edit a migration file after it has been applied. Create a new
migration for subsequent database changes.

To restore a backup, use the exact filename and configured database name. This replaces existing database tables and data:

    php bin/restore-database.php BACKUP_FILENAME.sql --confirm=DATABASE_NAME

Review the backup before restoring. Do not restore an untrusted SQL file.

### Step 5: Run system checks

Run:

    php bin/check.php

Resolve any FAIL results before making the updated application available.

WARN results should be reviewed, especially database connection and
directory configuration warnings.

### Step 6: Verify the updated application

Test login, platform management, restaurant management, public menus,
QR downloads, image uploads and support/legal pages.

Review the PHP error log for unexpected errors.

## 4. Migration safety

- Always back up the database before production migrations.
- User role CHECK constraints require MariaDB 10.5+ or MySQL 8.0.16+.
- Run migration commands from the project root.
- Do not delete applied migration files.
- Do not modify applied migration files.
- Do not run historical one-off migration scripts automatically.
- MariaDB/MySQL DDL operations may commit implicitly.
- If a migration fails, inspect the database before attempting it again.
- Keep the migration tracking table `schema_migrations`.

The migration runner uses SHA-256 checksums and a database advisory lock.
These protections do not replace database backups.

## 5. Web server and security

- Serve only the `public/` directory.
- Enable HTTPS.
- Configure clean URL routing for the selected web server.
- Do not expose `.env`, configuration files, SQL dumps, logs or backups.
- Do not allow PHP execution inside upload directories.
- Keep PHP and MariaDB updated.
- Use strong administrator passwords.
- Restrict filesystem permissions.
- Configure regular database and uploaded-file backups.

Apache reads the project's `.htaccess` rules when `AllowOverride` is
configured appropriately. Nginx does not read `.htaccess`; configure
equivalent routing and access restrictions in the Nginx server block.

## 6. Security verification

Run the security checks from the project root:

    php bin/test-security.php
    php bin/test-security-hardening.php
    php bin/test-upload-storage.php
    php bin/test-security-final.php

The application applies these protections:

- Strict, cookie-only PHP sessions.
- HttpOnly and SameSite session cookies.
- Secure session cookies when HTTPS is active.
- Session ID regeneration after successful login.
- Session inactivity timeout and database-backed account status checks.
- Cryptographically random CSRF tokens with constant-time verification.
- Role checks for platform and restaurant administration.
- Login attempt rate limiting.
- HTTP security headers, including Content Security Policy restrictions.
- HTTPS-only HSTS response headers.
- MIME validation, size limits and randomized filenames for image uploads.
- Symbolic-link and canonical-path checks for upload storage.
- Apache restrictions against executable files inside uploads.

The production web document root must point to `public/`.
Do not expose configuration files, database backups or the project root.

The included `.htaccess` upload restrictions apply to Apache.
For Nginx, configure equivalent restrictions in the server configuration;
Nginx does not read `.htaccess` files.

These automated checks verify application source and configuration.
They do not replace a production penetration test, HTTPS inspection,
server permission review or a properly configured Nginx/Apache deployment.

## 7. Troubleshooting

### Database connection fails

Check that MariaDB is running and that `config/database.php` contains
the correct connection details. Confirm that the configured database
user has the required permissions.

### Migration command fails

Read the complete error message. Inspect the affected database tables
before retrying. Do not delete migration tracking records to bypass an
error.

### Uploads fail

Check that `public/uploads/` exists and is writable by the PHP process.
Also verify PHP upload limits and available disk space.

### Clean URLs fail

Check Apache rewrite configuration or the equivalent Nginx routing rules.
Confirm that the web server document root points to `public/`.

## 8. Local development

From the project root:

    php -S 127.0.0.1:8000 -t public public/router.php

Open:

    http://127.0.0.1:8000

Use a development database and never expose the local development server
directly to the public internet.

The application configuration keeps the official public URL set to
`https://qmenufy.com`, even during local development. This does not
redirect local requests or require the domain to resolve. Generated
public QR links use the official domain and will work after production
DNS and hosting configuration are completed.


## SMTP email configuration

Copy the example configuration:

    cp config/mail.example.php config/mail.php

Edit the private `config/mail.php` file and configure the SMTP provider:

- `enabled` must be set to `true` when SMTP is ready.
- Set the SMTP host and port supplied by the email provider.
- Use `tls` for STARTTLS or `ssl` for implicit TLS.
- Set the SMTP username and password.
- Keep the sender identity exactly as follows:

      'from_email' => 'info@qmenufy.com',
      'from_name' => 'QMenuFy',

The SMTP account must be authorized by the provider to send mail as
`info@qmenufy.com`. The application rejects a different sender address
or sender name.

Keep `config/mail.php` private. Never commit SMTP credentials.

The platform administrator can send a test message from the SMTP email
page after signing in. The page does not display the SMTP password.

Account creation, account status and password-change notifications use
the official HTTPS login address:

    https://qmenufy.com/login.php

The application does not generate password-reset tokens or public
password-reset links in this release.

## SMTP reliability verification

Run the local SMTP protocol tests without sending an email:

    php bin/test-smtp-mailer.php

The SMTP client verifies server response codes, multiline responses,
socket write completion, connection timeouts and final message acceptance.
TLS certificate and hostname verification remain enabled.

Keep `config/mail.php` private. Never commit SMTP credentials.


## GitHub Actions CI

The repository includes an automated GitHub Actions workflow:

    .github/workflows/ci.yml

The workflow runs on pushes and pull requests targeting `main`, and can
also be started manually from the GitHub Actions tab.

It checks:

- PHP syntax for all tracked PHP files.
- SMTP reliability tests.
- SMTP email identity tests.
- Application system checks.
- Compatibility with PHP 8.1 and PHP 8.5.

The CI environment does not contain production database credentials.
Database connection checks are therefore not production integration tests.

## Branch protection

See:

    .github/BRANCH_PROTECTION.md

Branch protection must be enabled separately in GitHub repository settings.

## 9. Database backup and restore

Create a database backup:

    php bin/backup-database.php

Backups are stored in `storage/backups/`, outside the public document root.
The backup command uses the configured database credentials and a
transactional dump for InnoDB tables.

Restore a backup:

    php bin/restore-database.php BACKUP_FILENAME.sql --confirm=DATABASE_NAME

The confirmation value must exactly match the database name in
`config/database.php`. Restore replaces existing tables and data.
Always preserve an independent backup before restoring.

The application does not automatically schedule backups or upload them
to an external storage provider. Configure off-server backup retention
separately.

## 10. Final release readiness

Before deploying the 2.5.0 production release, verify each item:

- Confirm `config/app.php` identifies the application as QMenuFy.
- Confirm the application version matches the deployed release.
- Confirm the canonical public URL is `https://qmenufy.com`.
- Confirm DNS resolves to the intended production server.
- Confirm HTTPS is valid and HTTP requests are redirected appropriately by the web server.
- Confirm the document root points only to `public/`.
- Confirm `config/database.php` and `config/mail.php` remain private.
- Confirm SMTP can deliver mail from `info@qmenufy.com`.
- Confirm a platform administrator can sign in.
- Confirm restaurant managers can access only their assigned restaurant.
- Confirm public restaurant menus and QR links resolve on the production domain.
- Confirm image uploads and download permissions work.
- Create a database backup and an independent copy of uploaded files.
- Verify the latest GitHub Actions workflow passes on PHP 8.1 and PHP 8.5.
- Review server error logs after production smoke tests.

Automated source tests do not prove DNS, hosting, TLS, SMTP provider,
filesystem ownership or production database permissions are configured
correctly. Verify those directly on the production environment.
