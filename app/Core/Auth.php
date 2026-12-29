<?php

declare(strict_types=1);

namespace QMenuFy\Core;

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

        if (
            $user['role'] === 'restaurant' &&
            $user['restaurant_id'] === null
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
            'UPDATE users
             SET last_login_at = CURRENT_TIMESTAMP
             WHERE id = :id'
        );

        $update->execute(['id' => $user['id']]);

        return true;
    }

    public static function check(): bool
    {
        if (empty($_SESSION['user']['id'])) {
            return false;
        }

        try {
            $statement = Database::connection()->prepare(
                'SELECT
                    u.id,
                    u.restaurant_id,
                    u.name,
                    u.email,
                    u.role,
                    u.status AS user_status,
                    r.status AS restaurant_status
                 FROM users u
                 LEFT JOIN restaurants r
                    ON r.id = u.restaurant_id
                 WHERE u.id = :id
                 LIMIT 1'
            );

            $statement->execute([
                'id' => (int) $_SESSION['user']['id'],
            ]);

            $user = $statement->fetch();

            if (
                !$user ||
                $user['user_status'] !== 'active' ||
                !in_array($user['role'], ['platform_admin', 'restaurant'], true)
            ) {
                unset($_SESSION['user']);
                return false;
            }

            if ($user['role'] === 'restaurant') {
                if (
                    $user['restaurant_id'] === null ||
                    $user['restaurant_status'] !== 'active'
                ) {
                    unset($_SESSION['user']);
                    return false;
                }
            }

            $_SESSION['user'] = [
                'id' => (int) $user['id'],
                'restaurant_id' => $user['restaurant_id'] !== null
                    ? (int) $user['restaurant_id']
                    : null,
                'name' => $user['name'],
                'email' => $user['email'],
                'role' => $user['role'],
            ];

            return true;
        } catch (\Throwable $exception) {
            error_log($exception->getMessage());
            unset($_SESSION['user']);
            return false;
        }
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
