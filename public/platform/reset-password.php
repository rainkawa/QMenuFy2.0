<?php

declare(strict_types=1);

require dirname(__DIR__, 2) . '/app/bootstrap.php';

use QMenuFy\Core\Auth;
use QMenuFy\Core\Csrf;
use QMenuFy\Core\Database;

if (!Auth::hasRole('platform_admin')) {
    if (Auth::check()) {
        http_response_code(403);
        exit('Access denied.');
    }

    header('Location: /login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Method not allowed.');
}

$token = $_POST['_csrf_token'] ?? null;

if (!is_string($token) || !Csrf::verify($token)) {
    http_response_code(403);
    exit('Invalid security token.');
}

$restaurantId = filter_var(
    $_POST['restaurant_id'] ?? null,
    FILTER_VALIDATE_INT
);

if (!$restaurantId || $restaurantId < 1) {
    http_response_code(400);
    exit('Invalid restaurant ID.');
}

$newPassword = $_POST['new_password'] ?? null;
$confirmPassword = $_POST['confirm_password'] ?? null;

if (!is_string($newPassword) || !is_string($confirmPassword)) {
    header(
        'Location: /platform/edit.php?id=' .
        $restaurantId . '&password_error=invalid'
    );
    exit;
}

if (
    strlen($newPassword) < 12 ||
    (
        PASSWORD_DEFAULT === PASSWORD_BCRYPT &&
        strlen($newPassword) > 72
    )
) {
    header(
        'Location: /platform/edit.php?id=' .
        $restaurantId . '&password_error=length'
    );
    exit;
}

if (!hash_equals($newPassword, $confirmPassword)) {
    header(
        'Location: /platform/edit.php?id=' .
        $restaurantId . '&password_error=mismatch'
    );
    exit;
}

$pdo = Database::connection();

try {
    $pdo->beginTransaction();

    $manager = $pdo->prepare(
        'SELECT id
         FROM users
         WHERE restaurant_id = :restaurant_id
           AND role = "restaurant"
         ORDER BY id ASC
         LIMIT 1
         FOR UPDATE'
    );

    $manager->execute([
        'restaurant_id' => $restaurantId,
    ]);

    $managerId = $manager->fetchColumn();

    if (!$managerId) {
        $pdo->rollBack();

        header(
            'Location: /platform/edit.php?id=' .
            $restaurantId . '&password_error=no_manager'
        );
        exit;
    }

    $passwordHash = password_hash($newPassword, PASSWORD_DEFAULT);

    if ($passwordHash === false) {
        throw new RuntimeException('Unable to secure the new password.');
    }

    $update = $pdo->prepare(
        'UPDATE users
         SET password_hash = :password_hash,
             session_version = session_version + 1
         WHERE id = :manager_id
           AND restaurant_id = :restaurant_id
           AND role = "restaurant"'
    );

    $update->execute([
        'password_hash' => $passwordHash,
        'manager_id' => (int) $managerId,
        'restaurant_id' => $restaurantId,
    ]);

    $pdo->commit();

    try {
        $notificationQuery = $pdo->prepare(
            'SELECT name, email
             FROM users
             WHERE id = :manager_id
               AND restaurant_id = :restaurant_id
               AND role = "restaurant"
             LIMIT 1'
        );
        $notificationQuery->execute([
            'manager_id' => (int) $managerId,
            'restaurant_id' => $restaurantId,
        ]);
        $managerAccount = $notificationQuery->fetch();

        if ($managerAccount) {
            \QMenuFy\Core\SmtpMailer::notify(
                (string) $managerAccount['email'],
                'Your QMenuFy password was changed',
                "Hello {$managerAccount['name']},\n\n"
                . "The password for your QMenuFy account has been reset by the platform administrator.\n"
                . "Sign in to your account: " . \QMenuFy\Core\SmtpMailer::loginUrl() . "\n\n"
                . "If you did not expect this change, contact QMenuFy support immediately.\n"
                . "QMenuFy support: info@qmenufy.com"
            );
        }
    } catch (Throwable $notificationException) {
        error_log(
            'QMenuFy password reset notification failed: ' .
            $notificationException->getMessage()
        );
    }

    header(
        'Location: /platform/edit.php?id=' .
        $restaurantId . '&password_reset=1'
    );
    exit;
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log($exception->getMessage());

    header(
        'Location: /platform/edit.php?id=' .
        $restaurantId . '&password_error=failed'
    );
    exit;
}
