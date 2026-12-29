from pathlib import Path
import re
import sys

ROOT = Path(__file__).resolve().parent

def read(path):
    p = ROOT / path
    if not p.is_file():
        raise RuntimeError(f"[STOP] Missing file: {path}")
    return p.read_text(encoding="utf-8")

def write(path, content):
    (ROOT / path).write_text(content, encoding="utf-8")
    print(f"[PASS] Updated: {path}")

def replace_once(content, old, new, label):
    count = content.count(old)
    if count != 1:
        raise RuntimeError(
            f"[STOP] {label}: expected exactly 1 occurrence, found {count}"
        )
    return content.replace(old, new, 1)

# --------------------------------------------------
# 1. Application version
# --------------------------------------------------

path = "config/app.php"
s = read(path)
s = replace_once(
    s,
    "'version' => '2.2.4'",
    "'version' => '2.2.4.1'",
    "Application version"
)
write(path, s)

# --------------------------------------------------
# 2. Platform dashboard: manager updated timestamp
# --------------------------------------------------

path = "public/platform/index.php"
s = read(path)

old = """                    <?php endif; ?>
                    <p class="muted">
                        Manager last login:"""

new = """                    <?php endif; ?>
                    <?php if (!empty($restaurant['manager_updated_at'])): ?>
                        <p class="muted">
                            Manager account updated:
                            <?= e(date('Y-m-d H:i', strtotime((string) $restaurant['manager_updated_at']))) ?>
                        </p>
                    <?php endif; ?>
                    <p class="muted">
                        Manager last login:"""

s = replace_once(
    s, old, new,
    "Platform manager updated timestamp display"
)

s = replace_once(
    s,
    "<footer>QMenuFy 2.2.4 · Platform administration",
    "<footer>QMenuFy 2.2.4.1 · Platform administration",
    "Platform footer version"
)

write(path, s)

# --------------------------------------------------
# 3. Platform edit page: manager updated timestamp
# --------------------------------------------------

path = "public/platform/edit.php"
s = read(path)

old = """                    <div class="field">
                        <label>Manager last login</label>"""

new = """                    <div class="field">
                        <label>Manager account last updated</label>
                        <p class="muted">
                            <?php if (!empty($restaurant['manager_updated_at'])): ?>
                                <?= management_e(date('Y-m-d H:i', strtotime((string) $restaurant['manager_updated_at']))) ?>
                            <?php else: ?>
                                Not available
                            <?php endif; ?>
                        </p>
                    </div>

                    <div class="field">
                        <label>Manager last login</label>"""

s = replace_once(
    s, old, new,
    "Edit page manager updated timestamp display"
)

s = replace_once(
    s,
    "<footer>QMenuFy 2.2.4 · Platform management</footer>",
    "<footer>QMenuFy 2.2.4.1 · Platform management</footer>",
    "Edit page footer version"
)

write(path, s)

# --------------------------------------------------
# 4. Support footer
# --------------------------------------------------

path = "public/support.php"
s = read(path)

s = replace_once(
    s,
    "<footer>QMenuFy 2.1.7 · Support</footer>",
    "<footer>QMenuFy 2.2.4.1 · Support</footer>",
    "Support footer version"
)

write(path, s)

# --------------------------------------------------
# 5. Platform experience regression test
# --------------------------------------------------

path = "bin/test-platform-experience.php"
s = read(path)

s = replace_once(
    s,
    "QMenuFy 2.2.4 PLATFORM EXPERIENCE TEST",
    "QMenuFy 2.2.4.1 PLATFORM EXPERIENCE TEST",
    "Platform test heading"
)

s = replace_once(
    s,
    "'Application version is 2.2.4'",
    "'Application version is 2.2.4.1'",
    "Platform test version label"
)

s = replace_once(
    s,
    """str_contains($config, "'version' => '2.2.4'")""",
    """str_contains($config, "'version' => '2.2.4.1'")""",
    "Platform test version assertion"
)

s = replace_once(
    s,
    """    'Manager account creation date is displayed' =>
        str_contains($page, 'Manager account created:'),""",
    """    'Manager account creation date is displayed' =>
        str_contains($page, 'Manager account created:'),
    'Manager account update date is displayed' =>
        str_contains($page, 'Manager account updated:'),""",
    "Dashboard manager update display test"
)

s = replace_once(
    s,
    """    'Edit page displays timestamps' =>
        str_contains($edit, 'Restaurant last updated') &&
        str_contains($edit, 'Manager account created'),""",
    """    'Edit page displays timestamps' =>
        str_contains($edit, 'Restaurant last updated') &&
        str_contains($edit, 'Manager account created'),
    'Edit page displays manager update timestamp' =>
        str_contains($edit, 'Manager account last updated'),""",
    "Edit page manager update display test"
)

# Use a single-quoted PHP literal to prevent variable interpolation.
s = replace_once(
    s,
    """str_contains($page, "rawurlencode(\\$newStatus)")""",
    """str_contains($page, 'rawurlencode($newStatus)')""",
    "Status notification assertion"
)

write(path, s)

# --------------------------------------------------
# 6. README
# --------------------------------------------------

path = "README.md"
s = read(path)

s = replace_once(
    s,
    "# QMenuFy 2.2.4\n",
    "# QMenuFy 2.2.4.1\n",
    "README heading"
)

s = replace_once(
    s,
    "2.2.4 - Platform experience, account status and activity timestamps.",
    "2.2.4.1 - Platform account activity details, timestamp display and maintenance fixes.",
    "README release description"
)

write(path, s)

# --------------------------------------------------
# 7. Update current application-version assertions
#    in all existing test files.
# --------------------------------------------------

updated_tests = []

for p in sorted((ROOT / "bin").glob("test-*.php")):
    s = p.read_text(encoding="utf-8")
    original = s

    s = s.replace(
        "'version' => '2.2.4'",
        "'version' => '2.2.4.1'"
    )

    s = s.replace(
        "'Application version is 2.2.4'",
        "'Application version is 2.2.4.1'"
    )

    s = s.replace(
        "QMenuFy 2.2.4 PLATFORM EXPERIENCE TEST",
        "QMenuFy 2.2.4.1 PLATFORM EXPERIENCE TEST"
    )

    s = s.replace(
        "QMenuFy 2.2.4 CATEGORY MENU REGRESSION TEST",
        "QMenuFy 2.2.4.1 CATEGORY MENU REGRESSION TEST"
    )

    s = s.replace(
        "QMenuFy 2.2.4 MENU DISPLAY SETTINGS REGRESSION TEST",
        "QMenuFy 2.2.4.1 MENU DISPLAY SETTINGS REGRESSION TEST"
    )

    if s != original:
        p.write_text(s, encoding="utf-8")
        updated_tests.append(p.name)
        print(f"[PASS] Updated test version: {p.name}")

print("[INFO] Test files updated:", len(updated_tests))

# --------------------------------------------------
# 8. Verify version references
# --------------------------------------------------

config = read("config/app.php")
if "'version' => '2.2.4.1'" not in config:
    raise RuntimeError("[STOP] Application version verification failed.")

dashboard = read("public/platform/index.php")
edit = read("public/platform/edit.php")
support = read("public/support.php")
test = read("bin/test-platform-experience.php")

required = [
    (dashboard, 'Manager account updated:', "Dashboard manager timestamp"),
    (edit, 'Manager account last updated', "Edit manager timestamp"),
    (support, 'QMenuFy 2.2.4.1 · Support', "Support version"),
    (test, "str_contains($page, 'rawurlencode($newStatus)')", "Safe status assertion"),
    (test, "Manager account update date is displayed", "Dashboard timestamp test"),
    (test, "Edit page displays manager update timestamp", "Edit timestamp test"),
]

for content, needle, label in required:
    if needle not in content:
        raise RuntimeError(f"[STOP] Verification failed: {label}")
    print(f"[PASS] Verified: {label}")

print()
print("========================================")
print(" QMenuFy 2.2.4.1 UPDATE COMPLETE")
print("========================================")
print("No database migration required.")
print("No database credentials modified.")
print("Do not commit this helper script.")
