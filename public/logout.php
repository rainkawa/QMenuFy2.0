<?php

declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

use QMenuFy\Core\Auth;
use QMenuFy\Core\Csrf;

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Method not allowed.');
}

if (!Csrf::verify($_POST['_csrf_token'] ?? null)) {
    http_response_code(403);
    exit('Invalid security token.');
}

Auth::logout();

header('Location: /');
exit;
