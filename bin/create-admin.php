<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit("This command can only run from CLI.\n");
}

require dirname(__DIR__) . '/app/bootstrap.php';

use QMenuFy\Core\Database;

function ask(string $label): string
{
    echo $label;
    return trim((string) fgets(STDIN));
}

function askHidden(string $label): string
{
    echo $label;

    $isTty = function_exists('stream_isatty') &&
        stream_isatty(STDIN);

    if (!$isTty) {
        return rtrim((string) fgets(STDIN), "\r\n");
    }

    if (!function_exists('shell_exec')) {
        throw new RuntimeException(
            'Cannot safely hide password input on this terminal.'
        );
    }

    $result = shell_exec(
        'stty -echo 2>/dev/null && printf QMENUFY_STTY_OK'
    );

    if ($result !== 'QMENUFY_STTY_OK') {
        shell_exec('stty echo 2>/dev/null');
        throw new RuntimeException(
            'Could not disable terminal password echo.'
        );
    }

    try {
        return rtrim((string) fgets(STDIN), "\r\n");
    } finally {
        shell_exec('stty echo 2>/dev/null');
        echo PHP_EOL;
    }
}

echo "======================================\n";
echo " QMenuFy - CREATE PLATFORM ADMIN\n";
echo "======================================\n";

$name = ask("Full name: ");
$email = strtolower(ask("Email address: "));
try {
    $password = askHidden("Password (minimum 12 characters): ");
    $confirmation = askHidden("Confirm password: ");
} catch (Throwable) {
    fwrite(STDERR, "[ERROR] Password input failed. Check terminal support.\n");
    exit(1);
}

if ($name === '' || mb_strlen($name) > 120) {
    exit("[ERROR] Invalid name.\n");
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
    exit("[ERROR] Invalid email address.\n");
}

if (mb_strlen($password, 'UTF-8') < 12) {
    exit("[ERROR] Password must contain at least 12 characters.\n");
}

if (
    PASSWORD_DEFAULT === PASSWORD_BCRYPT &&
    strlen($password) > 72
) {
    exit("[ERROR] Bcrypt passwords cannot exceed 72 bytes.\n");
}

if (!hash_equals($password, $confirmation)) {
    exit("[ERROR] Passwords do not match.\n");
}

$passwordHash = password_hash($password, PASSWORD_DEFAULT);

if ($passwordHash === false) {
    exit("[ERROR] Password could not be secured.\n");
}

try {
    $pdo = Database::connection();

    $check = $pdo->prepare(
        'SELECT id FROM users WHERE email = :email LIMIT 1'
    );

    $check->execute(['email' => $email]);

    if ($check->fetch()) {
        exit("[ERROR] This email address is already registered.\n");
    }

    $insert = $pdo->prepare(
        'INSERT INTO users
            (restaurant_id, name, email, password_hash, role, status)
         VALUES
            (NULL, :name, :email, :password_hash, "platform_admin", "active")'
    );

    $insert->execute([
        'name' => $name,
        'email' => $email,
        'password_hash' => $passwordHash,
    ]);

    echo "[PASS] Platform administrator created.\n";
    echo "ID: " . $pdo->lastInsertId() . "\n";
    echo "Email: " . $email . "\n";
} catch (Throwable $exception) {
    fwrite(STDERR, "[ERROR] " . $exception->getMessage() . "\n");
    exit(1);
}
