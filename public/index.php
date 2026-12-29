<?php

declare(strict_types=1);

$app = require dirname(__DIR__) . '/app/bootstrap.php';

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="QMenuFy digital QR menu platform.">
    <title>QMenuFy 2.0</title>
    <link rel="stylesheet" href="/assets/css/app.css">
</head>
<body>
    <main class="container">
        <div class="brand">QMenuFy<span>2.0</span></div>

        <section class="welcome">
            <p class="eyebrow">DIGITAL MENU PLATFORM</p>
            <h1>Welcome to QMenuFy.</h1>
            <p class="description">
                A simple and modern digital menu platform.
            </p>
            <div class="status">
                <span class="status-dot"></span>
                Application is running
            </div>
        </section>

        <footer>
            QMenuFy 2.0.0
        </footer>
    </main>
</body>
</html>
