from pathlib import Path

def replace_once(path, old, new):
    p = Path(path)
    s = p.read_text()
    count = s.count(old)
    if count != 1:
        raise SystemExit(
            f"[STOP] {path}: expected 1 match, found {count}\n"
            f"Missing or changed source block:\n{old[:180]}"
        )
    p.write_text(s.replace(old, new, 1))
    print(f"[UPDATED] {path}")

# --------------------------------------------------
# DATABASE SCHEMA
# --------------------------------------------------

migration = """-- QMenuFy 2.2.3
-- Restaurant currency and public menu display settings.
-- MariaDB supports ADD COLUMN IF NOT EXISTS.

ALTER TABLE restaurants
    ADD COLUMN IF NOT EXISTS currency_code CHAR(3) NOT NULL DEFAULT 'EUR',
    ADD COLUMN IF NOT EXISTS currency_position ENUM('before', 'after') NOT NULL DEFAULT 'after',
    ADD COLUMN IF NOT EXISTS price_format ENUM('us', 'eu', 'space') NOT NULL DEFAULT 'eu',
    ADD COLUMN IF NOT EXISTS price_decimal_places TINYINT UNSIGNED NOT NULL DEFAULT 2,
    ADD COLUMN IF NOT EXISTS show_product_images TINYINT(1) NOT NULL DEFAULT 1,
    ADD COLUMN IF NOT EXISTS show_contact_info TINYINT(1) NOT NULL DEFAULT 1;
"""

Path("database/migrate-2.2.3.sql").write_text(migration)
print("[CREATED] database/migrate-2.2.3.sql")

replace_once(
    "database/schema.sql",
    "    logo_path VARCHAR(255) NULL,\n",
    """    logo_path VARCHAR(255) NULL,
    currency_code CHAR(3) NOT NULL DEFAULT 'EUR',
    currency_position ENUM('before', 'after') NOT NULL DEFAULT 'after',
    price_format ENUM('us', 'eu', 'space') NOT NULL DEFAULT 'eu',
    price_decimal_places TINYINT UNSIGNED NOT NULL DEFAULT 2,
    show_product_images TINYINT(1) NOT NULL DEFAULT 1,
    show_contact_info TINYINT(1) NOT NULL DEFAULT 1,
"""
)

# --------------------------------------------------
# APPLICATION VERSION
# --------------------------------------------------

replace_once(
    "config/app.php",
    "'version' => '2.2.2'",
    "'version' => '2.2.3'"
)

# --------------------------------------------------
# RESTAURANT SETTINGS: DATABASE QUERY
# --------------------------------------------------

replace_once(
    "public/admin/settings.php",
    """        logo_path,
        phone,
        address,
        default_language,
        status,""",
    """        logo_path,
        phone,
        address,
        default_language,
        currency_code,
        currency_position,
        price_format,
        price_decimal_places,
        show_product_images,
        show_contact_info,
        status,"""
)

# --------------------------------------------------
# RESTAURANT SETTINGS: POST INPUTS
# --------------------------------------------------

replace_once(
    "public/admin/settings.php",
    """    $language = (string) ($_POST['default_language'] ?? '');

    try {""",
    """    $language = (string) ($_POST['default_language'] ?? '');
    $currencyCode = (string) ($_POST['currency_code'] ?? '');
    $currencyPosition = (string) ($_POST['currency_position'] ?? '');
    $priceFormat = (string) ($_POST['price_format'] ?? '');
    $priceDecimals = (int) ($_POST['price_decimal_places'] ?? -1);
    $showProductImages = (string) ($_POST['show_product_images'] ?? '0') === '1' ? 1 : 0;
    $showContactInfo = (string) ($_POST['show_contact_info'] ?? '0') === '1' ? 1 : 0;

    try {"""
)

replace_once(
    "public/admin/settings.php",
    """        if (!in_array($language, ['sq', 'en', 'tr', 'de'], true)) {
            throw new RuntimeException('Invalid language selection.');
        }

        $update = $pdo->prepare(""",
    """        if (!in_array($language, ['sq', 'en', 'tr', 'de'], true)) {
            throw new RuntimeException('Invalid language selection.');
        }

        $supportedCurrencies = [
            'EUR', 'USD', 'GBP', 'CHF', 'RSD', 'ALL', 'MKD', 'TRY'
        ];

        if (!in_array($currencyCode, $supportedCurrencies, true)) {
            throw new RuntimeException('Invalid currency selection.');
        }

        if (!in_array($currencyPosition, ['before', 'after'], true)) {
            throw new RuntimeException('Invalid currency position.');
        }

        if (!in_array($priceFormat, ['us', 'eu', 'space'], true)) {
            throw new RuntimeException('Invalid price format.');
        }

        if (!in_array($priceDecimals, [0, 2], true)) {
            throw new RuntimeException('Invalid decimal setting.');
        }

        $update = $pdo->prepare("""
)

replace_once(
    "public/admin/settings.php",
    """                 address = :address,
                 default_language = :language
             WHERE id = :restaurant_id""",
    """                 address = :address,
                 default_language = :language,
                 currency_code = :currency_code,
                 currency_position = :currency_position,
                 price_format = :price_format,
                 price_decimal_places = :price_decimal_places,
                 show_product_images = :show_product_images,
                 show_contact_info = :show_contact_info
             WHERE id = :restaurant_id"""
)

replace_once(
    "public/admin/settings.php",
    """            'address' => $address !== '' ? $address : null,
            'language' => $language,
            'restaurant_id' => $restaurantId,""",
    """            'address' => $address !== '' ? $address : null,
            'language' => $language,
            'currency_code' => $currencyCode,
            'currency_position' => $currencyPosition,
            'price_format' => $priceFormat,
            'price_decimal_places' => $priceDecimals,
            'show_product_images' => $showProductImages,
            'show_contact_info' => $showContactInfo,
            'restaurant_id' => $restaurantId,"""
)

replace_once(
    "public/admin/settings.php",
    """        $restaurant['default_language'] = $language;
    }
}""",
    """        $restaurant['default_language'] = $language;
        $restaurant['currency_code'] = $currencyCode;
        $restaurant['currency_position'] = $currencyPosition;
        $restaurant['price_format'] = $priceFormat;
        $restaurant['price_decimal_places'] = $priceDecimals;
        $restaurant['show_product_images'] = $showProductImages;
        $restaurant['show_contact_info'] = $showContactInfo;
    }
}"""
)

# --------------------------------------------------
# RESTAURANT SETTINGS: FORM FIELDS
# --------------------------------------------------

replace_once(
    "public/admin/settings.php",
    """                <button class="primary" type="submit">Save settings</button>
            </form>""",
    """                <div class="field">
                    <label for="currency_code">Menu currency</label>
                    <select id="currency_code" name="currency_code">
                        <?php foreach ([
                            'EUR' => 'EUR - Euro (€)',
                            'USD' => 'USD - US Dollar ($)',
                            'GBP' => 'GBP - British Pound (£)',
                            'CHF' => 'CHF - Swiss Franc (CHF)',
                            'RSD' => 'RSD - Serbian Dinar (дин.)',
                            'ALL' => 'ALL - Albanian Lek (L)',
                            'MKD' => 'MKD - Macedonian Denar (ден.)',
                            'TRY' => 'TRY - Turkish Lira (₺)',
                        ] as $code => $label): ?>
                            <option value="<?= settings_e($code) ?>"
                                <?= ($restaurant['currency_code'] ?? 'EUR') === $code ? 'selected' : '' ?>>
                                <?= settings_e($label) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="field">
                    <label for="currency_position">Currency position</label>
                    <select id="currency_position" name="currency_position">
                        <option value="before"
                            <?= ($restaurant['currency_position'] ?? 'after') === 'before' ? 'selected' : '' ?>>
                            Before price (€ 12.00)
                        </option>
                        <option value="after"
                            <?= ($restaurant['currency_position'] ?? 'after') === 'after' ? 'selected' : '' ?>>
                            After price (12.00 €)
                        </option>
                    </select>
                </div>

                <div class="field">
                    <label for="price_format">Price number format</label>
                    <select id="price_format" name="price_format">
                        <option value="us"
                            <?= ($restaurant['price_format'] ?? 'eu') === 'us' ? 'selected' : '' ?>>
                            1,234.56
                        </option>
                        <option value="eu"
                            <?= ($restaurant['price_format'] ?? 'eu') === 'eu' ? 'selected' : '' ?>>
                            1.234,56
                        </option>
                        <option value="space"
                            <?= ($restaurant['price_format'] ?? 'eu') === 'space' ? 'selected' : '' ?>>
                            1 234,56
                        </option>
                    </select>
                </div>

                <div class="field">
                    <label for="price_decimal_places">Decimal places</label>
                    <select id="price_decimal_places" name="price_decimal_places">
                        <option value="2"
                            <?= (int) ($restaurant['price_decimal_places'] ?? 2) === 2 ? 'selected' : '' ?>>
                            2 decimal places
                        </option>
                        <option value="0"
                            <?= (int) ($restaurant['price_decimal_places'] ?? 2) === 0 ? 'selected' : '' ?>>
                            No decimal places
                        </option>
                    </select>
                </div>

                <div class="field">
                    <label>
                        <input type="hidden" name="show_product_images" value="0">
                        <input type="checkbox" name="show_product_images" value="1"
                            <?= !empty($restaurant['show_product_images']) ? 'checked' : '' ?>>
                        Show product images on public menu
                    </label>
                </div>

                <div class="field">
                    <label>
                        <input type="hidden" name="show_contact_info" value="0">
                        <input type="checkbox" name="show_contact_info" value="1"
                            <?= !empty($restaurant['show_contact_info']) ? 'checked' : '' ?>>
                        Show phone and address on public menu
                    </label>
                </div>

                <button class="primary" type="submit">Save settings</button>
            </form>"""
)

replace_once(
    "public/admin/settings.php",
    "QMenuFy 2.2.2 · Restaurant settings",
    "QMenuFy 2.2.3 · Restaurant settings"
)

# --------------------------------------------------
# PUBLIC MENU: LOAD SETTINGS
# --------------------------------------------------

replace_once(
    "public/menu.php",
    """        id, name, slug, description, logo_path,
        phone, address, default_language""",
    """        id, name, slug, description, logo_path,
        phone, address, default_language,
        currency_code, currency_position, price_format,
        price_decimal_places, show_product_images, show_contact_info"""
)

# --------------------------------------------------
# PUBLIC MENU: PRICE FORMATTER
# --------------------------------------------------

replace_once(
    "public/menu.php",
    """$t = $translations[$language];

$categoryQuery = $pdo->prepare(""",
    """$t = $translations[$language];

$currencySymbols = [
    'EUR' => '€',
    'USD' => '$',
    'GBP' => '£',
    'CHF' => 'CHF',
    'RSD' => 'дин.',
    'ALL' => 'L',
    'MKD' => 'ден.',
    'TRY' => '₺',
];

$currencyCode = (string) ($restaurant['currency_code'] ?? 'EUR');

if (!isset($currencySymbols[$currencyCode])) {
    $currencyCode = 'EUR';
}

$currencySymbol = $currencySymbols[$currencyCode];

$priceFormats = [
    'us' => ['decimal' => '.', 'thousands' => ','],
    'eu' => ['decimal' => ',', 'thousands' => '.'],
    'space' => ['decimal' => ',', 'thousands' => ' '],
];

$priceFormat = (string) ($restaurant['price_format'] ?? 'eu');

if (!isset($priceFormats[$priceFormat])) {
    $priceFormat = 'eu';
}

$priceSeparators = $priceFormats[$priceFormat];
$priceDecimals = (int) ($restaurant['price_decimal_places'] ?? 2);

if (!in_array($priceDecimals, [0, 2], true)) {
    $priceDecimals = 2;
}

$categoryQuery = $pdo->prepare("""
)

# --------------------------------------------------
# PUBLIC MENU: PRODUCT IMAGE VISIBILITY
# --------------------------------------------------

replace_once(
    "public/menu.php",
    """                                    <?php if (!empty($product['image_path'])): ?>""",
    """                                    <?php if (
                                        !empty($restaurant['show_product_images']) &&
                                        !empty($product['image_path'])
                                    ): ?>"""
)

# --------------------------------------------------
# PUBLIC MENU: CONTACT VISIBILITY
# --------------------------------------------------

replace_once(
    "public/menu.php",
    """        <?php if (!empty($restaurant['address'])): ?>
            <p class="address"><?= menu_e($restaurant['address']) ?></p>
        <?php endif; ?>""",
    """        <?php if (
            !empty($restaurant['show_contact_info']) &&
            !empty($restaurant['address'])
        ): ?>
            <p class="address"><?= menu_e($restaurant['address']) ?></p>
        <?php endif; ?>"""
)

replace_once(
    "public/menu.php",
    """    <?php if (!empty($restaurant['phone'])): ?>
        <section class="contact">""",
    """    <?php if (
        !empty($restaurant['show_contact_info']) &&
        !empty($restaurant['phone'])
    ): ?>
        <section class="contact">"""
)

# --------------------------------------------------
# PUBLIC MENU: DISPLAY FORMATTED PRICE
# --------------------------------------------------

replace_once(
    "public/menu.php",
    """                                    <div class="price">
                                        <?= menu_e(number_format(
                                            (float) $product['price'],
                                            2,
                                            '.',
                                            ''
                                        )) ?>
                                    </div>""",
    """                                    <?php
                                    $formattedPrice = number_format(
                                        (float) $product['price'],
                                        $priceDecimals,
                                        $priceSeparators['decimal'],
                                        $priceSeparators['thousands']
                                    );

                                    $displayPrice = ($restaurant['currency_position'] ?? 'after') === 'before'
                                        ? $currencySymbol . ' ' . $formattedPrice
                                        : $formattedPrice . ' ' . $currencySymbol;
                                    ?>
                                    <div class="price">
                                        <?= menu_e($displayPrice) ?>
                                    </div>"""
)

# --------------------------------------------------
# TESTS
# --------------------------------------------------

test = r'''<?php

declare(strict_types=1);

echo "========================================\n";
echo " QMenuFy 2.2.3 MENU DISPLAY SETTINGS TEST\n";
echo "========================================\n";

$root = dirname(__DIR__);

$settingsPath = $root . '/public/admin/settings.php';
$menuPath = $root . '/public/menu.php';
$configPath = $root . '/config/app.php';
$schemaPath = $root . '/database/schema.sql';
$migrationPath = $root . '/database/migrate-2.2.3.sql';

foreach ([$settingsPath, $menuPath, $configPath, $schemaPath, $migrationPath] as $file) {
    if (!is_file($file)) {
        fwrite(STDERR, "[FAIL] Missing file: {$file}\n");
        exit(1);
    }
}

$settings = file_get_contents($settingsPath);
$menu = file_get_contents($menuPath);
$config = file_get_contents($configPath);
$schema = file_get_contents($schemaPath);
$migration = file_get_contents($migrationPath);

$checks = [
    'Application version is 2.2.3' =>
        str_contains($config, "'version' => '2.2.3'"),

    'Currency column exists in schema' =>
        str_contains($schema, 'currency_code CHAR(3)'),

    'Currency position column exists' =>
        str_contains($schema, 'currency_position'),

    'Price format column exists' =>
        str_contains($schema, 'price_format'),

    'Decimal places column exists' =>
        str_contains($schema, 'price_decimal_places'),

    'Product image visibility column exists' =>
        str_contains($schema, 'show_product_images'),

    'Contact visibility column exists' =>
        str_contains($schema, 'show_contact_info'),

    'Migration adds currency settings' =>
        str_contains($migration, 'ADD COLUMN IF NOT EXISTS currency_code'),

    'Migration preserves default EUR' =>
        str_contains($migration, "DEFAULT 'EUR'"),

    'Restaurant settings load currency fields' =>
        str_contains($settings, 'currency_code,'),

    'Restaurant settings validate currency' =>
        str_contains($settings, '$supportedCurrencies'),

    'EUR currency is supported' =>
        str_contains($settings, "'EUR'"),

    'USD currency is supported' =>
        str_contains($settings, "'USD'"),

    'GBP currency is supported' =>
        str_contains($settings, "'GBP'"),

    'CHF currency is supported' =>
        str_contains($settings, "'CHF'"),

    'RSD currency is supported' =>
        str_contains($settings, "'RSD'"),

    'ALL currency is supported' =>
        str_contains($settings, "'ALL'"),

    'MKD currency is supported' =>
        str_contains($settings, "'MKD'"),

    'TRY currency is supported' =>
        str_contains($settings, "'TRY'"),

    'Currency position is validated' =>
        str_contains($settings, "['before', 'after']"),

    'Price format is validated' =>
        str_contains($settings, "['us', 'eu', 'space']"),

    'Decimal places are validated' =>
        str_contains($settings, "[$" . "0, 2]"),

    'Product image visibility is saved' =>
        str_contains($settings, 'show_product_images = :show_product_images'),

    'Contact visibility is saved' =>
        str_contains($settings, 'show_contact_info = :show_contact_info'),

    'Settings update is restaurant-scoped' =>
        str_contains($settings, 'WHERE id = :restaurant_id'),

    'Settings update verifies CSRF' =>
        str_contains($settings, 'Csrf::verify'),

    'Public menu loads currency settings' =>
        str_contains($menu, 'currency_code, currency_position, price_format'),

    'Public menu formats prices' =>
        str_contains($menu, '$formattedPrice = number_format('),

    'Public menu renders currency' =>
        str_contains($menu, '$displayPrice'),

    'Public menu supports currency before price' =>
        str_contains($menu, "'before'"),

    'Public menu supports currency after price' =>
        str_contains($menu, "'after'"),

    'Product images respect visibility setting' =>
        str_contains($menu, "!empty($restaurant['show_product_images'])"),

    'Contact information respects visibility setting' =>
        str_contains($menu, "!empty($restaurant['show_contact_info'])"),

    'Product prices remain stored as numeric values' =>
        str_contains($schema, 'price DECIMAL(10,2)'),

    'No ordering feature is introduced' =>
        !str_contains($menu, 'order.php'),
];

$failed = false;

foreach ($checks as $name => $passed) {
    echo ($passed ? '[PASS] ' : '[FAIL] ') . $name . PHP_EOL;
    if (!$passed) {
        $failed = true;
    }
}

echo "----------------------------------------\n";

if ($failed) {
    echo "MENU DISPLAY SETTINGS TEST FAILED.\n";
    exit(1);
}

echo "Passed: " . count($checks) . PHP_EOL;
echo "ALL MENU DISPLAY SETTINGS TESTS PASSED.\n";
'''

Path("bin/test-menu-display-settings.php").write_text(test)
print("[CREATED] bin/test-menu-display-settings.php")

# Update existing settings test version.
replace_once(
    "bin/test-settings.php",
    "'version' => '2.2.2'",
    "'version' => '2.2.3'"
)

# --------------------------------------------------
# README
# --------------------------------------------------

replace_once(
    "README.md",
    "# QMenuFy 2.2.2",
    "# QMenuFy 2.2.3"
)

replace_once(
    "README.md",
    "- Restaurant logo upload, display and removal\n",
    """- Restaurant logo upload, display and removal
- Restaurant-specific currency and price formatting
- Product image visibility settings
- Public menu contact information visibility settings
"""
)

replace_once(
    "README.md",
    "2.2.2 - Restaurant logo upload, display and removal.",
    "2.2.3 - Currency, price formatting and public menu display settings."
)

print()
print("QMenuFy 2.2.3 source updates completed.")
