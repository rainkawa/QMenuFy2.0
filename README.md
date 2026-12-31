# QMenuFy 2.4.4.10

## Release 2.4.4.10

Final release audit, version consistency, CI verification and 2.5.0 launch readiness.


QMenuFy is a lightweight QR digital menu platform for restaurants.

## Installation and updates

See [INSTALL.md](INSTALL.md) for fresh installation, production deployment, database migration and update instructions.

## Technology

- PHP 8.1 or newer
- MariaDB
- PDO
- HTML, CSS and Vanilla JavaScript

## Features

- Platform-managed restaurant accounts
- Restaurant-specific public menu URLs
- Canonical URLs and multilingual hreflang metadata
- Open Graph and Twitter Card social previews
- XML sitemap and robots.txt validation
- Locally generated QR codes
- Print-ready 1200 × 1200 PNG QR files
- QR generation restricted to platform administrators
- Restaurant-specific QR downloads
- Product and category management
- Product and category search in restaurant administration
- Copyable public restaurant menu links in the restaurant dashboard
- Duplicate products with copied translations and independent images
- Product images
- Restaurant logo upload, display and removal
- Restaurant-specific currency and price formatting
- Product image visibility settings
- Public menu contact information visibility settings
- Albanian, English, Turkish and German translations
- Restaurant-specific data isolation
- Restaurant manager self-service password changes
- Restaurant manager self-service account details management
- WhatsApp and email support
- Official email identity: QMenuFy <info@qmenufy.com>
- SMTP sender identity validation
- Official HTTPS login links in account notifications

## QR generation

QR codes are generated locally by the bundled PHP QR Code encoder.

- No external QR generation API is used.
- QR content uses the configured HTTPS public URL.
- Error correction level: H.
- PNG output: 1200 × 1200 pixels.
- Four-module quiet zone is included.
- QR generation is available only to platform administrators.
- Restaurant accounts can only download their existing QR code.

The bundled PHP QR Code library is distributed under the GNU LGPL version 3.
Its license is included at `app/ThirdParty/LICENSE`.

## Requirements

- PHP 8.1 or newer
- MariaDB 10.5+ or MySQL 8.0.16+
- PDO MySQL extension
- Fileinfo extension
- Mbstring extension
- Zlib extension
- Apache with mod_rewrite, or compatible web server

## Development

From the project root:

    php -S 127.0.0.1:8000 -t public public/router.php

Open:

    http://127.0.0.1:8000

## Database setup

1. Create a MariaDB database.
2. Import `database/schema.sql`.
3. Copy `config/database.example.php` to `config/database.php`.
4. Set the database credentials in `config/database.php`.

The real `config/database.php` file must never be committed.

## Database migrations

Check migration status:

    php bin/migrate.php status

Apply pending migrations:

    php bin/migrate.php up

New database changes must be added as versioned PHP migration files
inside `database/migrations/`. Applied migration files must never be edited.
Back up the database before production updates. The migration runner does
not automatically execute legacy one-off migration scripts.

The initial `database/schema.sql` remains the fresh-install schema.

## Database backup and restore

Create a database backup:

    php bin/backup-database.php

Restore a selected backup after reviewing it:

    php bin/restore-database.php BACKUP_FILENAME.sql --confirm=DATABASE_NAME

Backups are stored in `storage/backups/`, outside the public directory and excluded from Git. Restore replaces existing database tables and data.

## 2.5.0 launch readiness

Release 2.4.4.10 is the final pre-launch audit. Before the 2.5.0 launch,
verify the production domain and HTTPS, database credentials, SMTP delivery,
administrator access, restaurant isolation, public menu URLs, QR downloads,
upload permissions and independent database/file backups.

Do not treat passing automated tests as a substitute for verifying the
actual production hosting environment.

## Public URL configuration

Set `public_base_url` in `config/app.php` to the HTTPS origin.

Official QMenuFy domain:

    'public_base_url' => 'https://qmenufy.com',

The canonical host is `qmenufy.com` without the `www` prefix.
Do not include a path, query string or fragment.

The configured public URL is used for canonical metadata, sitemap
entries and restaurant QR menu links. DNS and hosting activation are
not required for local development, but public QR links will only
be reachable after the domain is connected to the production server.

## Production deployment

- Point the web server document root to the `public/` directory.
- Enable HTTPS.
- Enable Apache rewrite rules if using Apache.
- Configure PHP error logging.
- Set `environment` to `production` in `config/app.php`.
- Set the correct `public_base_url`.
- Keep `config/database.php` outside version control.
- Ensure the project root `storage/` directory is writable by PHP.
- Ensure `public/uploads/` is writable by PHP.
- Never expose the project root, database credentials or log files publicly.
- Configure regular database and uploaded-file backups.

For Nginx, configure equivalent clean URL routing and deny PHP execution in upload directories. `.htaccess` is not read by Nginx.

## Login protection

Failed login attempts are rate-limited per IP and email combination.
Rate limit data is stored in the project-level `storage/` directory, outside `public/`.

## Support

WhatsApp: +383 49 317 381

Email: info@qmenufy.com

## Version history

### 2.4.x

- **2.4.0** — Database and installation validation.
- **2.4.1** — Application integrity checks.
- **2.4.2** — Security and filesystem hardening.
- **2.4.3** — Visual and content review.
- **2.4.4** — Final tests and release validation.
- **2.4.4.1** — Documentation consistency and release history corrections.
- **2.4.4.2** — Enforce user role and restaurant relationships at database level.
- **2.4.4.3** — SMTP response validation, reliable socket writes and email header protection.
- **2.4.4.4** — GitHub Actions CI automation and branch protection guidance.
- **2.4.4.5** — Official qmenufy.com domain, production application identity and configuration validation.
- **2.4.4.6** — Canonical metadata, multilingual hreflang, social previews and strict sitemap/robots domain validation.
- **2.4.4.7** — Official SMTP sender identity, email validation and consistent QMenuFy login links.
- **2.4.4.8** — HTTP security headers, session protection and upload security verification.
- **2.4.4.9** — Database integrity checks, migration validation and protected backup/restore commands.
- **2.4.4.10** — Final release audit, version consistency, documentation and 2.5.0 readiness.

### 2.3.x

- **2.3.1–2.3.27** — Application feature development, restaurant management,
  public menu improvements, product and category functionality, security,
  support, legal pages and system management.
- **2.3.1** — Application version alignment and stale version reference cleanup.
- **2.3.2** — System environment and configuration checks.
- **2.3.3** — Centralized database migration runner and upgrade tracking.
- **2.3.4** — Installation and update guide.
- **2.3.5** — One restaurant manager per restaurant.
- **2.3.6** — Product and category restaurant ownership enforcement.
- **2.3.7** — Atomic login attempt reservations and concurrent brute-force protection.
- **2.3.8** — Restaurant manager password management.
- **2.3.9** — Restaurant manager account details management.
- **2.3.10** — Product and category search.
- **2.3.11** — Copy public restaurant menu link.
- **2.3.12** — Product duplication with translations and independent image copies.
