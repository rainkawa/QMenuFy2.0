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

    $isTty = function_exists('posix_isatty') && posix_isatty(STDIN);

    if ($isTty) {
        shell_exec('stty -echo');
    }

    try {
        $value = trim((string) fgets(STDIN));
    } finally {
        if ($isTty) {
            shell_exec('stty echo');
            echo PHP_EOL;
        }
    }

    return $value;
}

echo "======================================\n";
echo " QMenuFy - CREATE PLATFORM ADMIN\n";
echo "======================================\n";

$name = ask("Full name: ");
$email = strtolower(ask("Email address: "));
$password = askHidden("Password (minimum 12 characters): ");
$confirmation = askHidden("Confirm password: ");

if ($name === '' || mb_strlen($name) > 120) {
    exit("[ERROR] Invalid name.\n");
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
    exit("[ERROR] Invalid email address.\n");
}

if (strlen($password) < 12) {
    exit("[ERROR] Password must contain at least 12 characters.\n");
}

if (!hash_equals($password, $confirmation)) {
    exit("[ERROR] Passwords do not match.\n");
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
        'password_hash' => password_hash($password, PASSWORD_DEFAULT),
    ]);

    echo "[PASS] Platform administrator created.\n";
    echo "ID: " . $pdo->lastInsertId() . "\n";
    echo "Email: " . $email . "\n";
} catch (Throwable $exception) {
    fwrite(STDERR, "[ERROR] " . $exception->getMessage() . "\n");
    exit(1);
}
