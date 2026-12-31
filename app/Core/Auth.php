<?php

declare(strict_types=1);

namespace QMenuFy\Core;

final class Auth
{
    private const SESSION_TIMEOUT = 1800;

    public static function attempt(string $email, string $password): bool
    {
        $pdo = Database::connection();

        $statement = $pdo->prepare(
            'SELECT id, restaurant_id, name, email,
                    password_hash, role, status, session_version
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
            !in_array($user['role'], ['platform_admin', 'restaurant'], true) ||
            (
                $user['role'] === 'restaurant' &&
                $user['restaurant_id'] === null
            ) ||
            (
                $user['role'] === 'platform_admin' &&
                $user['restaurant_id'] !== null
            )
        ) {
            return false;
        }

        if (
            $user['role'] === 'restaurant' &&
            !self::isRestaurantActive($pdo, (int) $user['restaurant_id'])
        ) {
            return false;
        }

        if (!session_regenerate_id(true)) {
            return false;
        }

        Csrf::regenerate();

        $_SESSION['last_activity'] = time();

        $_SESSION['user'] = [
            'id' => (int) $user['id'],
            'restaurant_id' => $user['restaurant_id'] !== null
                ? (int) $user['restaurant_id']
                : null,
            'name' => $user['name'],
            'email' => $user['email'],
            'role' => $user['role'],
            'session_version' => (int) $user['session_version'],
        ];

        try {
            $update = $pdo->prepare(
                'UPDATE users
                 SET last_login_at = CURRENT_TIMESTAMP
                 WHERE id = :id'
            );

            $update->execute(['id' => $user['id']]);
        } catch (\Throwable $exception) {
            // Login success must not depend on this optional timestamp.
            error_log($exception->getMessage());
        }

        return true;
    }

    private static function isRestaurantActive(
        \PDO $pdo,
        int $restaurantId
    ): bool {
        $statement = $pdo->prepare(
            'SELECT status
             FROM restaurants
             WHERE id = :id
             LIMIT 1'
        );

        $statement->execute(['id' => $restaurantId]);

        return $statement->fetchColumn() === 'active';
    }

    public static function check(): bool
    {
        if (empty($_SESSION['user']['id'])) {
            return false;
        }

        $lastActivity = $_SESSION['last_activity'] ?? null;

        if (
            !is_int($lastActivity) ||
            $lastActivity > time() ||
            (time() - $lastActivity) > self::SESSION_TIMEOUT
        ) {
            self::logout();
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
                    u.session_version,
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
                !isset($_SESSION['user']['session_version']) ||
                (int) $_SESSION['user']['session_version'] !==
                    (int) $user['session_version'] ||
                $user['user_status'] !== 'active' ||
                !in_array(
                    $user['role'],
                    ['platform_admin', 'restaurant'],
                    true
                )
            ) {
                self::logout();
                return false;
            }

            if (
                $user['role'] === 'restaurant' &&
                (
                    $user['restaurant_id'] === null ||
                    $user['restaurant_status'] !== 'active'
                )
            ) {
                self::logout();
                return false;
            }

            if (
                $user['role'] === 'platform_admin' &&
                $user['restaurant_id'] !== null
            ) {
                self::logout();
                return false;
            }

            $_SESSION['user'] = [
                'id' => (int) $user['id'],
                'restaurant_id' => $user['restaurant_id'] !== null
                    ? (int) $user['restaurant_id']
                    : null,
                'name' => $user['name'],
                'email' => $user['email'],
                'role' => $user['role'],
                'session_version' => (int) $user['session_version'],
            ];

            $_SESSION['last_activity'] = time();

            return true;
        } catch (\Throwable $exception) {
            error_log($exception->getMessage());
            self::logout();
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
                    'httponly' => true,
                    'samesite' => 'Lax',
                ]
            );
        }

        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
    }
}
