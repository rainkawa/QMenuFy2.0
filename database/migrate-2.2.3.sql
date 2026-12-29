-- QMenuFy 2.2.3
-- Restaurant currency and public menu display settings.
-- MariaDB supports ADD COLUMN IF NOT EXISTS.

ALTER TABLE restaurants
    ADD COLUMN IF NOT EXISTS currency_code CHAR(3) NOT NULL DEFAULT 'EUR',
    ADD COLUMN IF NOT EXISTS currency_position ENUM('before', 'after') NOT NULL DEFAULT 'after',
    ADD COLUMN IF NOT EXISTS price_format ENUM('us', 'eu', 'space') NOT NULL DEFAULT 'eu',
    ADD COLUMN IF NOT EXISTS price_decimal_places TINYINT UNSIGNED NOT NULL DEFAULT 2,
    ADD COLUMN IF NOT EXISTS show_product_images TINYINT(1) NOT NULL DEFAULT 1,
    ADD COLUMN IF NOT EXISTS show_contact_info TINYINT(1) NOT NULL DEFAULT 1;
