<?php

declare(strict_types=1);

return [
    'enabled' => false,

    // SMTP server details
    'host' => 'smtp.example.com',
    'port' => 587,

    // tls = STARTTLS, ssl = implicit TLS, none = unencrypted
    'encryption' => 'tls',

    'username' => 'your-email@example.com',
    'password' => 'YOUR_SMTP_PASSWORD',

    // Sender identity
    'from_email' => 'your-email@example.com',
    'from_name' => 'QMenuFy',
];
