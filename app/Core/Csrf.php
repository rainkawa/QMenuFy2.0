<?php

declare(strict_types=1);

namespace QMenuFy\Core;

final class Csrf
{
    public static function token(): string
    {
        if (
            !isset($_SESSION['_csrf_token']) ||
            !is_string($_SESSION['_csrf_token']) ||
            strlen($_SESSION['_csrf_token']) !== 64
        ) {
            self::regenerate();
        }

        return $_SESSION['_csrf_token'];
    }

    public static function regenerate(): string
    {
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));

        return $_SESSION['_csrf_token'];
    }

    public static function verify(?string $token): bool
    {
        if (
            !is_string($token) ||
            !isset($_SESSION['_csrf_token']) ||
            !is_string($_SESSION['_csrf_token'])
        ) {
            return false;
        }

        return hash_equals($_SESSION['_csrf_token'], $token);
    }
}
