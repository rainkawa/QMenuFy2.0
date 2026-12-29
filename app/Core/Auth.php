<?php

declare(strict_types=1);

namespace QMenuFy\Core;

use PDO;

final class Auth
{
    public static function attempt(string $email, string $password): bool
    {
        $pdo = Database::connection();

        $statement = $pdo->prepare(
            'SELECT id, restaurant_id, name, email,
                    password_hash, role, status
             FROM users
             WHERE email = :email
             LIMIT 1'
        );

        $statement->execute([
            'email' => mb_strtolower(trim($email)),
        ]);

        $user = $statement->fetch();

        if (
            !$user ||
            $user['status'] !== 'active' ||
            !password_verify($password, $user['password_hash'])
        ) {
            return false;
        }

        session_regenerate_id(true);

        $_SESSION['user'] = [
            'id' => (int) $user['id'],
            'restaurant_id' => $user['restaurant_id'] !== null
                ? (int) $user['restaurant_id']
                : null,
            'name' => $user['name'],
            'email' => $user['email'],
            'role' => $user['role'],
        ];

        $update = $pdo->prepare(
            'UPDATE users SET last_login_at = CURRENT_TIMESTAMP
             WHERE id = :id'
        );

        $update->execute([
            'id' => $user['id'],
        ]);

        return true;
    }

    public static function check(): bool
    {
        return isset($_SESSION['user']['id']);
    }

    public static function user(): ?array
    {
        return self::check() ? $_SESSION['user'] : null;
    }

    public static function hasRole(string $role): bool
    {
        return self::check() &&
            ($_SESSION['user']['role'] ?? null) === $role;
    }

    public static function logout(): void
    {
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();

            setcookie(
                session_name(),
                '',
                [
                    'expires' => time() - 42000,
                    'path' => $params['path'],
                    'domain' => $params['domain'],
                    'secure' => $params['secure'],
                    'httponly' => $params['httponly'],
                    'samesite' => 'Lax',
                ]
            );
        }

        session_destroy();
    }
}
