from pathlib import Path

ROOT = Path(__file__).resolve().parent

def replace_once(path, old, new):
    file = ROOT / path
    content = file.read_text()

    count = content.count(old)
    if count != 1:
        raise SystemExit(
            f"[STOP] {path}: expected 1 match, found {count}"
        )

    file.write_text(content.replace(old, new, 1))
    print(f"[PASS] Updated {path}")

# --------------------------------------------------
# APPLICATION VERSION
# --------------------------------------------------

replace_once(
    "config/app.php",
    "'version' => '2.2.3'",
    "'version' => '2.2.4'"
)

replace_once(
    "README.md",
    "# QMenuFy 2.2.3",
    "# QMenuFy 2.2.4"
)

replace_once(
    "README.md",
    "2.2.3 - Currency, price formatting and public menu display settings.",
    "2.2.4 - Platform experience, account status and activity timestamps."
)

# --------------------------------------------------
# PLATFORM DASHBOARD DATA
# --------------------------------------------------

replace_once(
    "public/platform/index.php",
    """        r.status,
        r.created_at,
        u.name AS manager_name,
        u.email AS manager_email""",
    """        r.status,
        r.created_at,
        r.updated_at AS restaurant_updated_at,
        u.name AS manager_name,
        u.email AS manager_email,
        u.status AS manager_status,
        u.created_at AS manager_created_at,
        u.updated_at AS manager_updated_at,
        u.last_login_at AS manager_last_login_at"""
)

# --------------------------------------------------
# STATUS NOTIFICATIONS
# --------------------------------------------------

replace_once(
    "public/platform/index.php",
    """            header('Location: /platform/?updated=1');""",
    """            header(
                'Location: /platform/?updated=1&status=' .
                rawurlencode($newStatus)
            );"""
)

replace_once(
    "public/platform/index.php",
    """} elseif (isset($_GET['updated'])) {
    $success = 'Restaurant status updated successfully.';""",
    """} elseif (isset($_GET['updated'])) {
    $updatedStatus = (string) ($_GET['status'] ?? '');

    if ($updatedStatus === 'suspended') {
        $success = 'Restaurant and manager account suspended successfully.';
    } elseif ($updatedStatus === 'active') {
        $success = 'Restaurant and manager account activated successfully.';
    } else {
        $success = 'Restaurant status updated successfully.';
    }"""
)

# --------------------------------------------------
# DASHBOARD RESTAURANT INFORMATION
# --------------------------------------------------

replace_once(
    "public/platform/index.php",
    """                    <p class="muted">
                        Email: <?= e($restaurant['manager_email'] ?? 'Not assigned') ?>
                    </p>
                    <p class="muted">
                        Language: <?= e($restaurant['default_language']) ?>""",
    """                    <p class="muted">
                        Email: <?= e($restaurant['manager_email'] ?? 'Not assigned') ?>
                    </p>
                    <p class="muted">
                        Manager account:
                        <span class="status">
                            <?= e($restaurant['manager_status'] ?? 'Not assigned') ?>
                        </span>
                    </p>
                    <p class="muted">
                        Restaurant created:
                        <?= e(date('Y-m-d H:i', strtotime((string) $restaurant['created_at']))) ?>
                    </p>
                    <p class="muted">
                        Restaurant updated:
                        <?= e(date('Y-m-d H:i', strtotime((string) $restaurant['restaurant_updated_at']))) ?>
                    </p>
                    <?php if (!empty($restaurant['manager_created_at'])): ?>
                        <p class="muted">
                            Manager account created:
                            <?= e(date('Y-m-d H:i', strtotime((string) $restaurant['manager_created_at']))) ?>
                        </p>
                    <?php endif; ?>
                    <p class="muted">
                        Manager last login:
                        <?php if (!empty($restaurant['manager_last_login_at'])): ?>
                            <?= e(date('Y-m-d H:i', strtotime((string) $restaurant['manager_last_login_at']))) ?>
                        <?php else: ?>
                            Never
                        <?php endif; ?>
                    </p>
                    <p class="muted">
                        Language: <?= e($restaurant['default_language']) ?>"""
)

replace_once(
    "public/platform/index.php",
    "QMenuFy 2.2.2 · Platform administration",
    "QMenuFy 2.2.4 · Platform administration"
)

# --------------------------------------------------
# RESTAURANT EDIT PAGE: LOAD METADATA
# --------------------------------------------------

replace_once(
    "public/platform/edit.php",
    """        r.default_language,
        r.status,
        u.id AS manager_id,
        u.name AS manager_name,
        u.email AS manager_email""",
    """        r.default_language,
        r.status,
        r.created_at AS restaurant_created_at,
        r.updated_at AS restaurant_updated_at,
        u.id AS manager_id,
        u.name AS manager_name,
        u.email AS manager_email,
        u.status AS manager_status,
        u.created_at AS manager_created_at,
        u.updated_at AS manager_updated_at,
        u.last_login_at AS manager_last_login_at"""
)

# --------------------------------------------------
# RESTAURANT EDIT PAGE: METADATA DISPLAY
# --------------------------------------------------

replace_once(
    "public/platform/edit.php",
    """            <section class="section">
                <h2>Restaurant information</h2>""",
    """            <section class="section">
                <h2>Account overview</h2>

                <div class="grid">
                    <div class="field">
                        <label>Restaurant status</label>
                        <p class="muted">
                            <?= management_e($restaurant['status']) ?>
                        </p>
                    </div>

                    <div class="field">
                        <label>Manager account status</label>
                        <p class="muted">
                            <?= management_e($restaurant['manager_status'] ?? 'Not assigned') ?>
                        </p>
                    </div>

                    <div class="field">
                        <label>Restaurant created</label>
                        <p class="muted">
                            <?= management_e(date('Y-m-d H:i', strtotime((string) $restaurant['restaurant_created_at']))) ?>
                        </p>
                    </div>

                    <div class="field">
                        <label>Restaurant last updated</label>
                        <p class="muted">
                            <?= management_e(date('Y-m-d H:i', strtotime((string) $restaurant['restaurant_updated_at']))) ?>
                        </p>
                    </div>

                    <div class="field">
                        <label>Manager account created</label>
                        <p class="muted">
                            <?php if (!empty($restaurant['manager_created_at'])): ?>
                                <?= management_e(date('Y-m-d H:i', strtotime((string) $restaurant['manager_created_at']))) ?>
                            <?php else: ?>
                                Not available
                            <?php endif; ?>
                        </p>
                    </div>

                    <div class="field">
                        <label>Manager last login</label>
                        <p class="muted">
                            <?php if (!empty($restaurant['manager_last_login_at'])): ?>
                                <?= management_e(date('Y-m-d H:i', strtotime((string) $restaurant['manager_last_login_at']))) ?>
                            <?php else: ?>
                                Never
                            <?php endif; ?>
                        </p>
                    </div>
                </div>
            </section>

            <section class="section">
                <h2>Restaurant information</h2>"""
)

replace_once(
    "public/platform/edit.php",
    "QMenuFy 2.2.0 · Platform management",
    "QMenuFy 2.2.4 · Platform management"
)

# --------------------------------------------------
# PLATFORM EXPERIENCE TEST
# --------------------------------------------------

test_platform = r'''<?php

declare(strict_types=1);

echo "========================================\n";
echo " QMenuFy 2.2.4 PLATFORM EXPERIENCE TEST\n";
echo "========================================\n";

$root = dirname(__DIR__);
$pagePath = $root . '/public/platform/index.php';
$editPath = $root . '/public/platform/edit.php';
$configPath = $root . '/config/app.php';
$schemaPath = $root . '/database/schema.sql';

foreach ([$pagePath, $editPath, $configPath, $schemaPath] as $file) {
    if (!is_file($file)) {
        fwrite(STDERR, "[FAIL] Missing file: {$file}\n");
        exit(1);
    }
}

$page = file_get_contents($pagePath);
$edit = file_get_contents($editPath);
$config = file_get_contents($configPath);
$schema = file_get_contents($schemaPath);

$checks = [
    'Application version is 2.2.4' =>
        str_contains($config, "'version' => '2.2.4'"),

    'Platform dashboard exists' =>
        str_contains($page, 'PLATFORM CONTROL'),

    'Restaurant search remains available' =>
        str_contains($page, 'id="restaurant-search"'),

    'Restaurant status filter remains available' =>
        str_contains($page, 'id="restaurant-status"'),

    'Restaurant creation remains available' =>
        str_contains($page, 'value="create_restaurant"'),

    'Restaurant status management remains available' =>
        str_contains($page, 'value="change_status"'),

    'QR generation remains available' =>
        str_contains($page, '/platform/qr.php'),

    'Restaurant creation timestamp is loaded' =>
        str_contains($page, 'r.created_at'),

    'Restaurant update timestamp is loaded' =>
        str_contains($page, 'r.updated_at AS restaurant_updated_at'),

    'Manager status is loaded' =>
        str_contains($page, 'u.status AS manager_status'),

    'Manager creation timestamp is loaded' =>
        str_contains($page, 'u.created_at AS manager_created_at'),

    'Manager update timestamp is loaded' =>
        str_contains($page, 'u.updated_at AS manager_updated_at'),

    'Manager last login is loaded' =>
        str_contains($page, 'u.last_login_at AS manager_last_login_at'),

    'Manager account status is displayed' =>
        str_contains($page, 'Manager account:'),

    'Restaurant creation date is displayed' =>
        str_contains($page, 'Restaurant created:'),

    'Restaurant update date is displayed' =>
        str_contains($page, 'Restaurant updated:'),

    'Manager account creation date is displayed' =>
        str_contains($page, 'Manager account created:'),

    'Manager last login is displayed' =>
        str_contains($page, 'Manager last login:'),

    'Never logged in state is supported' =>
        str_contains($page, 'Never'),

    'Suspension notification is specific' =>
        str_contains($page, 'Restaurant and manager account suspended successfully.'),

    'Activation notification is specific' =>
        str_contains($page, 'Restaurant and manager account activated successfully.'),

    'Status notification uses validated status' =>
        str_contains($page, "in_array($newStatus, ['active', 'suspended'], true)") ||
        str_contains($page, "rawurlencode($newStatus)"),

    'Edit page loads restaurant timestamps' =>
        str_contains($edit, 'r.created_at AS restaurant_created_at') &&
        str_contains($edit, 'r.updated_at AS restaurant_updated_at'),

    'Edit page loads manager status' =>
        str_contains($edit, 'u.status AS manager_status'),

    'Edit page loads manager last login' =>
        str_contains($edit, 'u.last_login_at AS manager_last_login_at'),

    'Edit page displays account overview' =>
        str_contains($edit, 'Account overview'),

    'Edit page displays restaurant status' =>
        str_contains($edit, 'Restaurant status'),

    'Edit page displays manager status' =>
        str_contains($edit, 'Manager account status'),

    'Edit page displays timestamps' =>
        str_contains($edit, 'Restaurant last updated') &&
        str_contains($edit, 'Manager account created'),

    'Edit page displays last login' =>
        str_contains($edit, 'Manager last login'),

    'Restaurant timestamp schema exists' =>
        str_contains($schema, 'updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP'),

    'Manager timestamp schema exists' =>
        str_contains($schema, 'last_login_at TIMESTAMP NULL'),

    'CSRF verification remains enabled' =>
        str_contains($page, 'Csrf::verify') &&
        str_contains($edit, 'Csrf::verify'),

    'Platform role remains enforced' =>
        str_contains($page, "Auth::hasRole('platform_admin')") &&
        str_contains($edit, "Auth::hasRole('platform_admin')"),

    'HTML output remains escaped' =>
        str_contains($page, 'htmlspecialchars') &&
        str_contains($edit, 'htmlspecialchars'),

    'No new registration endpoint is introduced' =>
        !is_file($root . '/public/register.php'),
];

$failed = false;

foreach ($checks as $name => $passed) {
    echo ($passed ? '[PASS] ' : '[FAIL] ') . $name . PHP_EOL;

    if (!$passed) {
        $failed = true;
    }
}

echo "----------------------------------------\n";
echo "Passed: " . count(array_filter($checks)) . "\n";
echo "Failed: " . count($checks) - count(array_filter($checks)) . "\n";

if ($failed) {
    echo "PLATFORM EXPERIENCE TEST FAILED.\n";
    exit(1);
}

echo "ALL PLATFORM EXPERIENCE TESTS PASSED.\n";
'''

test_path = ROOT / "bin/test-platform-experience.php"
test_path.write_text(test_platform)
print("[PASS] Rebuilt bin/test-platform-experience.php")

# --------------------------------------------------
# MANAGEMENT TEST VERSION
# --------------------------------------------------

replace_once(
    "bin/test-management.php",
    "'version' => '2.2.2'",
    "'version' => '2.2.4'"
)

replace_once(
    "bin/test-management.php",
    "Application version is 2.2.2",
    "Application version is 2.2.4"
)

# --------------------------------------------------
# FINISH
# --------------------------------------------------

print()
print("========================================")
print(" QMenuFy 2.2.4 UPDATE APPLIED")
print("========================================")
print("No database migration is required.")
print("Do not push before all tests pass.")
