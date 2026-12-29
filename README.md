# QMenuFy 2.0

Lightweight QR digital menu platform.

## Technology
- PHP 8+
- MariaDB
- PDO
- HTML, CSS and Vanilla JavaScript

## Development server

Run from the project root:

    php -S 127.0.0.1:8000 -t public public/router.php

Open http://127.0.0.1:8000

## Restaurant menu URLs

Restaurant menus use clean URLs:
https://example.com/restaurant-slug

Apache hosting uses public/.htaccess.
The PHP development server uses public/router.php.

## Public URL configuration

Set public_base_url in config/app.php to the HTTPS origin.
Do not include a path, query string or fragment.

## Database

Configure config/database.php.
Start MariaDB and import database/schema.sql.

## Version

2.0.10 - QR and clean URL completion.
