<?php

declare(strict_types=1);

return [
    'enabled' => false,

    // SMTP server details
    'host' => 'smtp.example.com',
    'port' => 587,

    // tls = STARTTLS, ssl = implicit TLS, none = unencrypted
    'encryption' => 'tls',

    'username' => 'info@qmenufy.com',
    'password' => 'YOUR_SMTP_PASSWORD',

    // Sender identity
    'from_email' => 'info@qmenufy.com',
    'from_name' => 'QMenuFy',
];
