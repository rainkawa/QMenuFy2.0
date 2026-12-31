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

$pdo = Database::connection();
$error = null;
$success = null;

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Csrf::verify($_POST['_csrf_token'] ?? null)) {
        http_response_code(403);
        exit('Invalid security token.');
    }

    $action = $_POST['action'] ?? '';

    try {
        if ($action === 'create_restaurant') {
            $restaurantName = trim((string) ($_POST['restaurant_name'] ?? ''));
            $slug = strtolower(trim((string) ($_POST['slug'] ?? '')));
            $description = trim((string) ($_POST['description'] ?? ''));
            $phone = trim((string) ($_POST['phone'] ?? ''));
            $address = trim((string) ($_POST['address'] ?? ''));
            $defaultLanguage = (string) ($_POST['default_language'] ?? 'sq');

            $managerName = trim((string) ($_POST['manager_name'] ?? ''));
            $email = strtolower(trim((string) ($_POST['email'] ?? '')));
            $password = (string) ($_POST['password'] ?? '');

            if (
                $restaurantName === '' ||
                strlen($restaurantName) > 150
            ) {
                throw new RuntimeException('Invalid restaurant name.');
            }

            if (!\QMenuFy\Core\PublicUrl::isValidSlug($slug)) {
                throw new RuntimeException(
                    'Slug must contain lowercase letters, numbers and hyphens.'
                );
            }

            if (
                $managerName === '' ||
                mb_strlen($managerName) > 120
            ) {
                throw new RuntimeException('Invalid manager name.');
            }

            if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
                throw new RuntimeException('Invalid email address.');
            }

            if (strlen($password) < 12) {
                throw new RuntimeException(
                    'Password must contain at least 12 characters.'
                );
            }

            if (
                PASSWORD_DEFAULT === PASSWORD_BCRYPT &&
                strlen($password) > 72
            ) {
                throw new RuntimeException(
                    'Bcrypt passwords cannot exceed 72 bytes.'
                );
            }

            if (!in_array($defaultLanguage, ['sq', 'en', 'tr', 'de'], true)) {
                throw new RuntimeException('Invalid default language.');
            }

            if (strlen($description) > 10000 || strlen($phone) > 30 || strlen($address) > 255) {
                throw new RuntimeException('One or more fields are too long.');
            }

            $passwordHash = password_hash($password, PASSWORD_DEFAULT);

            if ($passwordHash === false) {
                throw new RuntimeException(
                    'Password could not be secured.'
                );
            }

            $pdo->beginTransaction();

            $restaurantCheck = $pdo->prepare(
                'SELECT id FROM restaurants WHERE slug = :slug LIMIT 1'
            );
            $restaurantCheck->execute(['slug' => $slug]);

            if ($restaurantCheck->fetch()) {
                throw new RuntimeException('This restaurant slug is already in use.');
            }

            $userCheck = $pdo->prepare(
                'SELECT id FROM users WHERE email = :email LIMIT 1'
            );
            $userCheck->execute(['email' => $email]);

            if ($userCheck->fetch()) {
                throw new RuntimeException('This email address is already registered.');
            }

            $restaurantInsert = $pdo->prepare(
                'INSERT INTO restaurants
                    (name, slug, description, phone, address, default_language, status)
                 VALUES
                    (:name, :slug, :description, :phone, :address, :language, "active")'
            );

            $restaurantInsert->execute([
                'name' => $restaurantName,
                'slug' => $slug,
                'description' => $description !== '' ? $description : null,
                'phone' => $phone !== '' ? $phone : null,
                'address' => $address !== '' ? $address : null,
                'language' => $defaultLanguage,
            ]);

            $restaurantId = (int) $pdo->lastInsertId();

            $userInsert = $pdo->prepare(
                'INSERT INTO users
                    (restaurant_id, name, email, password_hash, role, status)
                 VALUES
                    (:restaurant_id, :name, :email, :password_hash, "restaurant", "active")'
            );

            $userInsert->execute([
                'restaurant_id' => $restaurantId,
                'name' => $managerName,
                'email' => $email,
                'password_hash' => $passwordHash,
            ]);

            $pdo->commit();

            try {
                \QMenuFy\Core\SmtpMailer::notify(
                    $email,
                    'Your QMenuFy restaurant account is ready',
                    "Hello {$managerName},\n\n"
                    . "Your restaurant account for {$restaurantName} has been created.\n"
                    . "Login: " . \QMenuFy\Core\SmtpMailer::loginUrl() . "\n\n"
                    . "Use the initial password provided to you by the platform administrator.\n"
                    . "For security, your password is not included in this email.\n\n"
                    . "QMenuFy support: info@qmenufy.com"
                );
            } catch (Throwable $notificationException) {
                error_log(
                    'QMenuFy restaurant creation notification failed: ' .
                    $notificationException->getMessage()
                );
            }

            header('Location: /platform/?created=1');
            exit;
        }

        if ($action === 'delete_restaurant') {
            $restaurantId = filter_var(
                $_POST['restaurant_id'] ?? null,
                FILTER_VALIDATE_INT
            );

            if (!$restaurantId || $restaurantId < 1) {
                throw new RuntimeException('Invalid restaurant ID.');
            }

            \QMenuFy\Core\RestaurantDeletion::delete(
                $pdo,
                (int) $restaurantId
            );

            header('Location: /platform/?deleted=1');
            exit;
        }

        if ($action === 'change_status') {
            $restaurantId = filter_var(
                $_POST['restaurant_id'] ?? null,
                FILTER_VALIDATE_INT
            );

            $newStatus = (string) ($_POST['status'] ?? '');

            if (!$restaurantId || !in_array($newStatus, ['active', 'suspended'], true)) {
                throw new RuntimeException('Invalid restaurant status request.');
            }

            $pdo->beginTransaction();

            $updateRestaurant = $pdo->prepare(
                'UPDATE restaurants SET status = :status WHERE id = :id'
            );

            $updateRestaurant->execute([
                'status' => $newStatus,
                'id' => $restaurantId,
            ]);

            if ($updateRestaurant->rowCount() === 0) {
                $exists = $pdo->prepare(
                    'SELECT id FROM restaurants WHERE id = :id'
                );
                $exists->execute(['id' => $restaurantId]);

                if (!$exists->fetch()) {
                    throw new RuntimeException('Restaurant not found.');
                }
            }

            $updateUsers = $pdo->prepare(
                'UPDATE users
                 SET status = :status
                 WHERE restaurant_id = :restaurant_id
                   AND role = "restaurant"'
            );

            $updateUsers->execute([
                'status' => $newStatus,
                'restaurant_id' => $restaurantId,
            ]);

            $pdo->commit();

            try {
                $notificationQuery = $pdo->prepare(
                    'SELECT u.email, u.name, r.name AS restaurant_name
                     FROM users u
                     INNER JOIN restaurants r ON r.id = u.restaurant_id
                     WHERE u.restaurant_id = :restaurant_id
                       AND u.role = "restaurant"
                     LIMIT 1'
                );
                $notificationQuery->execute([
                    'restaurant_id' => $restaurantId,
                ]);
                $notificationManager = $notificationQuery->fetch();

                if ($notificationManager) {
                    $statusMessage = $newStatus === 'suspended'
                        ? 'Your restaurant account has been suspended. Please contact QMenuFy support if you need assistance.'
                        : 'Your restaurant account has been activated. You can sign in and continue managing your menu.';

                    \QMenuFy\Core\SmtpMailer::notify(
                        (string) $notificationManager['email'],
                        'QMenuFy account status updated',
                        "Hello {$notificationManager['name']},\n\n"
                        . "{$statusMessage}\n\n"
                        . "Restaurant: {$notificationManager['restaurant_name']}\n"
                        . "Sign in: " . \QMenuFy\Core\SmtpMailer::loginUrl() . "\n"
                        . "QMenuFy support: info@qmenufy.com"
                    );
                }
            } catch (Throwable $notificationException) {
                error_log(
                    'QMenuFy restaurant status notification failed: ' .
                    $notificationException->getMessage()
                );
            }

            header(
                'Location: /platform/?updated=1&status=' .
                rawurlencode($newStatus)
            );
            exit;
        }

        throw new RuntimeException('Unknown action.');
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        if ($exception instanceof PDOException) {
            error_log($exception->getMessage());

            $driverCode = (int) ($exception->errorInfo[1] ?? 0);

            if ($driverCode === 1062) {
                $error = 'This restaurant or manager account already exists. '
                    . 'Each restaurant can have only one manager account.';
            } else {
                $error = 'Database operation failed. Check the supplied information.';
            }
        } else {
            $error = $exception->getMessage();
        }
    }
}

if (isset($_GET['created'])) {
    $success = 'Restaurant and manager account created successfully.';
} elseif (isset($_GET['updated'])) {
    $updatedStatus = (string) ($_GET['status'] ?? '');

    if ($updatedStatus === 'suspended') {
        $success = 'Restaurant and manager account suspended successfully.';
    } elseif ($updatedStatus === 'active') {
        $success = 'Restaurant and manager account activated successfully.';
    } else {
        $success = 'Restaurant status updated successfully.';
    }
} elseif (isset($_GET['qr']) && $_GET['qr'] === 'generated') {
    $success = 'QR code generated successfully.';
} elseif (isset($_GET['deleted'])) {
    $success = 'Restaurant and all associated data were permanently deleted.';
}

$restaurants = $pdo->query(
    'SELECT
        r.id,
        r.name,
        r.slug,
        r.phone,
        r.address,
        r.default_language,
        r.status,
        r.created_at,
        r.updated_at AS restaurant_updated_at,
        u.name AS manager_name,
        u.email AS manager_email,
        u.status AS manager_status,
        u.created_at AS manager_created_at,
        u.updated_at AS manager_updated_at,
        u.last_login_at AS manager_last_login_at
     FROM restaurants r
     LEFT JOIN users u
        ON u.restaurant_id = r.id
        AND u.role = "restaurant"
     ORDER BY r.id DESC'
)->fetchAll();

// Statistics are calculated from the complete restaurant collection.
$total = count($restaurants);
$active = count(array_filter(
    $restaurants,
    static fn(array $restaurant): bool => $restaurant['status'] === 'active'
));
$suspended = count(array_filter(
    $restaurants,
    static fn(array $restaurant): bool => $restaurant['status'] === 'suspended'
));

// Search and status filtering affect the displayed list only.
$search = trim((string) ($_GET['q'] ?? ''));
$statusFilter = (string) ($_GET['status'] ?? 'all');

if (!in_array($statusFilter, ['all', 'active', 'suspended'], true)) {
    $statusFilter = 'all';
}

$restaurants = array_values(array_filter(
    $restaurants,
    static function (array $restaurant) use ($search, $statusFilter): bool {
        if (
            $statusFilter !== 'all' &&
            $restaurant['status'] !== $statusFilter
        ) {
            return false;
        }

        if ($search === '') {
            return true;
        }

        $searchable = [
            $restaurant['name'] ?? '',
            $restaurant['slug'] ?? '',
            $restaurant['manager_name'] ?? '',
            $restaurant['manager_email'] ?? '',
        ];

        foreach ($searchable as $value) {
            if (mb_stripos((string) $value, $search) !== false) {
                return true;
            }
        }

        return false;
    }
));

$user = Auth::user();
$csrfToken = Csrf::token();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Platform - QMenuFy</title>
    <link rel="stylesheet" href="/assets/css/app.css">
    <style>
        .panel { padding: 28px 0 50px; }
        .panel-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
        }
        .panel-header h1 {
            font-size: 32px;
            letter-spacing: -1px;
        }
        .muted { color: #9999aa; font-size: 13px; }
        .stats {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 14px;
            margin: 24px 0;
        }
        .toolbar {
            display: grid;
            grid-template-columns: minmax(0, 1fr) 180px auto;
            gap: 10px;
            align-items: end;
            margin: 18px 0 22px;
        }
        .toolbar .field { margin: 0; }
        .toolbar input, .toolbar select {
            width: 100%;
            min-width: 0;
            padding: 11px;
            border: 1px solid #383349;
            border-radius: 8px;
            background: #09090f;
            color: white;
            font: inherit;
        }
        .toolbar button, .reset-link {
            display: inline-block;
            padding: 11px 15px;
            border: 1px solid #51436e;
            border-radius: 8px;
            background: #211a32;
            color: #ddd6fe;
            text-decoration: none;
            font-weight: 700;
            cursor: pointer;
            text-align: center;
        }
        .menu-link {
            display: inline-block;
            margin: 5px 0;
            color: #c4b5fd;
            text-decoration: underline;
            overflow-wrap: anywhere;
        }
        .result-count {
            margin: 12px 0;
            color: #9999aa;
            font-size: 12px;
        }
        .stat, .section {
            border: 1px solid #29253a;
            border-radius: 12px;
            background: #11101a;
            padding: 20px;
        }
        .stat strong {
            display: block;
            margin-top: 8px;
            font-size: 28px;
        }
        .section { margin-top: 20px; }
        .section h2 { font-size: 20px; margin-top: 0; }
        .field { margin: 14px 0; }
        .field label {
            display: block;
            margin-bottom: 7px;
            color: #c4b5fd;
            font-size: 13px;
        }
        .field input, .field textarea, .field select {
            width: 100%;
            padding: 12px;
            border: 1px solid #383349;
            border-radius: 8px;
            background: #09090f;
            color: white;
            font: inherit;
        }
        .field textarea { min-height: 75px; resize: vertical; }
        .grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 0 14px;
        }
        .primary, .small-button {
            padding: 12px 17px;
            border: 0;
            border-radius: 8px;
            background: #8b5cf6;
            color: white;
            font-weight: 700;
            cursor: pointer;
        }
        .small-button {
            padding: 8px 11px;
            font-size: 12px;
        }
        .danger { background: #713b48; }
        .success, .error {
            margin: 16px 0;
            padding: 13px;
            border-radius: 8px;
            font-size: 13px;
        }
        .success { border: 1px solid #286044; color: #86efac; }
        .error { border: 1px solid #713b48; color: #fca5a5; }
        .restaurant {
            padding: 17px 0;
            border-top: 1px solid #29253a;
        }
        .restaurant:first-of-type { border-top: 0; }
        .restaurant h3 { margin: 0 0 7px; font-size: 17px; }
        .restaurant p { margin: 5px 0; }
        .status {
            display: inline-block;
            padding: 5px 9px;
            border: 1px solid #51436e;
            border-radius: 20px;
            color: #c4b5fd;
            font-size: 11px;
        }
        .actions { margin-top: 12px; }
        .actions form { display: inline-block; }
        .logout {
            background: transparent;
            color: #c4b5fd;
            border: 1px solid #51436e;
            padding: 9px 13px;
            border-radius: 8px;
        }
        @media(max-width: 700px) {
            .toolbar {
                grid-template-columns: 1fr;
            }
        }
        @media(max-width: 560px) {
            .grid { grid-template-columns: 1fr; }
            .stats {
                grid-template-columns: 1fr;
                gap: 8px;
            }
            .stat { padding: 14px; }
            .section { padding: 16px; }
        }
    </style>
</head>
<body>
<main class="container">
    <a class="brand" href="/" aria-label="QMenuFy homepage">QMenuFy</a>

    <section class="panel">
        <div class="panel-header">
            <div>
                <p class="eyebrow">PLATFORM CONTROL</p>
                <h1>Dashboard</h1>
                <p class="muted">
                    Signed in as <?= e($user['name']) ?>
                </p>
            </div>

            <div class="header-actions">
                <a class="small-button" href="/platform/health.php">
                    System health
                </a>
                <a class="small-button" href="/platform/email.php">
                    SMTP email
                </a>
                <form method="POST" action="/logout.php">
                    <input type="hidden" name="_csrf_token" value="<?= e($csrfToken) ?>">
                    <button class="logout" type="submit">Sign out</button>
                </form>
            </div>
        </div>

        <?php if ($success !== null): ?>
            <div class="success"><?= e($success) ?></div>
        <?php endif; ?>

        <?php if ($error !== null): ?>
            <div class="error"><?= e($error) ?></div>
        <?php endif; ?>

        <div class="stats">
            <div class="stat">
                <span class="muted">Total restaurants</span>
                <strong><?= $total ?></strong>
            </div>
            <div class="stat">
                <span class="muted">Active restaurants</span>
                <strong><?= $active ?></strong>
            </div>
            <div class="stat">
                <span class="muted">Suspended restaurants</span>
                <strong><?= $suspended ?></strong>
            </div>
        </div>

        <section class="section">
            <h2>Support</h2>
            <p class="muted">Contact QMenuFy support via WhatsApp or email.</p>
            <p><a class="menu-link" href="/support.php">Open support center</a></p>
        </section>
        <section class="section">
            <h2>Create restaurant</h2>
            <p class="muted">
                Create a restaurant and its manager account together.
            </p>

            <form method="POST" action="/platform/">
                <input type="hidden" name="_csrf_token" value="<?= e($csrfToken) ?>">
                <input type="hidden" name="action" value="create_restaurant">

                <div class="grid">
                    <div class="field">
                        <label for="restaurant_name">Restaurant name *</label>
                        <input id="restaurant_name" name="restaurant_name"
                               maxlength="150" required>
                    </div>

                    <div class="field">
                        <label for="slug">Public menu slug *</label>
                        <input id="slug" name="slug" maxlength="180"
                               pattern="[a-z0-9]+(-[a-z0-9]+)*"
                               placeholder="example-restaurant" required>
                    </div>

                    <div class="field">
                        <label for="manager_name">Manager name *</label>
                        <input id="manager_name" name="manager_name"
                               maxlength="120" required>
                    </div>

                    <div class="field">
                        <label for="email">Manager email *</label>
                        <input id="email" name="email" type="email"
                               maxlength="190" required>
                    </div>

                    <div class="field">
                        <label for="password">Initial password *</label>
                        <input id="password" name="password" type="password"
                               minlength="12" autocomplete="new-password" required>
                    </div>

                    <div class="field">
                        <label for="default_language">Default language</label>
                        <select id="default_language" name="default_language">
                            <option value="sq">Albanian</option>
                            <option value="en">English</option>
                            <option value="tr">Turkish</option>
                            <option value="de">German</option>
                        </select>
                    </div>
                </div>

                <div class="field">
                    <label for="phone">Phone</label>
                    <input id="phone" name="phone" maxlength="30">
                </div>

                <div class="field">
                    <label for="address">Address</label>
                    <input id="address" name="address" maxlength="255">
                </div>

                <div class="field">
                    <label for="description">Description</label>
                    <textarea id="description" name="description"
                              maxlength="10000"></textarea>
                </div>

                <button class="primary" type="submit">
                    Create restaurant
                </button>
            </form>
        </section>

        <section class="section">
            <h2>Restaurants</h2>
            <p class="muted">Manage existing restaurant accounts.</p>

            <form class="toolbar" method="GET" action="/platform/">
                <div class="field">
                    <label for="restaurant-search">Search restaurants</label>
                    <input
                        id="restaurant-search"
                        type="search"
                        name="q"
                        value="<?= e($search) ?>"
                        maxlength="190"
                        placeholder="Name, slug, manager or email"
                    >
                </div>

                <div class="field">
                    <label for="restaurant-status">Status</label>
                    <select id="restaurant-status" name="status">
                        <option value="all" <?= $statusFilter === 'all' ? 'selected' : '' ?>>
                            All restaurants
                        </option>
                        <option value="active" <?= $statusFilter === 'active' ? 'selected' : '' ?>>
                            Active
                        </option>
                        <option value="suspended" <?= $statusFilter === 'suspended' ? 'selected' : '' ?>>
                            Suspended
                        </option>
                    </select>
                </div>

                <div>
                    <button type="submit">Apply filters</button>
                    <?php if ($search !== '' || $statusFilter !== 'all'): ?>
                        <a class="reset-link" href="/platform/">Reset</a>
                    <?php endif; ?>
                </div>
            </form>

            <p class="result-count">
                Showing <?= count($restaurants) ?> of <?= $total ?> restaurants
            </p>

            <?php if (!$restaurants): ?>
                <p class="muted">
                    <?php if ($search !== '' || $statusFilter !== 'all'): ?>
                        No restaurants match the selected search or filter.
                    <?php else: ?>
                        No restaurants have been created yet.
                    <?php endif; ?>
                </p>
            <?php endif; ?>

            <?php foreach ($restaurants as $restaurant): ?>
                <article class="restaurant">
                    <h3><?= e($restaurant['name']) ?></h3>
                    <p class="muted">
                        ID: <?= (int) $restaurant['id'] ?>
                        · Slug: <?= e($restaurant['slug']) ?>
                    </p>
                    <p>
                        <a
                            class="menu-link"
                            href="<?= e('/' . rawurlencode((string) $restaurant['slug'])) ?>"
                            target="_blank"
                            rel="noopener noreferrer"
                        >Open public menu: /<?= e($restaurant['slug']) ?></a>
                    </p>
                    <p class="muted">
                        Manager: <?= e($restaurant['manager_name'] ?? 'Not assigned') ?>
                    </p>
                    <p class="muted">
                        Email: <?= e($restaurant['manager_email'] ?? 'Not assigned') ?>
                    </p>
                    <p class="muted">
                        Manager account:
                        <span class="status">
                            <?= e($restaurant['manager_status'] ?? 'Not assigned') ?>
                        </span>
                    </p>
                    <p class="muted">
                        Restaurant created:
                        <?= e(date('Y-m-d H:i', strtotime((string) $restaurant['created_at']))) ?>
                    </p>
                    <p class="muted">
                        Restaurant updated:
                        <?= e(date('Y-m-d H:i', strtotime((string) $restaurant['restaurant_updated_at']))) ?>
                    </p>
                    <?php if (!empty($restaurant['manager_created_at'])): ?>
                        <p class="muted">
                            Manager account created:
                            <?= e(date('Y-m-d H:i', strtotime((string) $restaurant['manager_created_at']))) ?>
                        </p>
                    <?php endif; ?>
                    <?php if (!empty($restaurant['manager_updated_at'])): ?>
                        <p class="muted">
                            Manager account updated:
                            <?= e(date('Y-m-d H:i', strtotime((string) $restaurant['manager_updated_at']))) ?>
                        </p>
                    <?php endif; ?>
                    <p class="muted">
                        Manager last login:
                        <?php if (!empty($restaurant['manager_last_login_at'])): ?>
                            <?= e(date('Y-m-d H:i', strtotime((string) $restaurant['manager_last_login_at']))) ?>
                        <?php else: ?>
                            Never
                        <?php endif; ?>
                    </p>
                    <p class="muted">
                        Language: <?= e($restaurant['default_language']) ?>
                        <?php if ($restaurant['phone']): ?>
                            · Phone: <?= e($restaurant['phone']) ?>
                        <?php endif; ?>
                    </p>
                    <p>
                        <span class="status"><?= e($restaurant['status']) ?></span>
                    </p>

                    <p>
                        <a class="menu-link"
                           href="/platform/edit.php?id=<?= (int) $restaurant['id'] ?>">
                            Edit restaurant and manager
                        </a>
                    </p>

                    <div class="actions">
                        <?php
                        $qrPath = dirname(__DIR__) .
                            '/uploads/qr/restaurant-' .
                            (int) $restaurant['id'] . '.png';
                        $qrExists = is_file($qrPath) && !is_link($qrPath);
                        ?>

                        <?php if ($qrExists): ?>
                            <p class="muted">QR code: generated · 1200 × 1200 pixels</p>
                            <a href="/uploads/qr/restaurant-<?= (int) $restaurant['id'] ?>.png"
                               download="qmenufy-restaurant-<?= (int) $restaurant['id'] ?>-qr-1200.png">Download print-ready PNG</a>
                            <p>
                                <a href="/uploads/qr/restaurant-<?= (int) $restaurant['id'] ?>.png"
                                   target="_blank" rel="noopener">Preview QR</a>
                            </p>
                        <?php else: ?>
                            <p class="muted">QR code: not generated</p>
                        <?php endif; ?>

                        <?php if ($restaurant['status'] === 'active'): ?>
                            <form method="POST" action="/platform/qr.php"
                                  onsubmit="return confirm('Generate or replace this restaurant QR code? Existing printed QR codes will remain valid only if the menu URL stays unchanged. Continue?');">
                                <input type="hidden" name="_csrf_token"
                                       value="<?= e($csrfToken) ?>">
                                <input type="hidden" name="restaurant_id"
                                       value="<?= (int) $restaurant['id'] ?>">
                                <input type="hidden" name="qr_action"
                                       value="<?= $qrExists ? 'regenerate' : 'generate' ?>">
                                <button class="small-button" type="submit">
                                    <?= $qrExists ? 'Regenerate 1200 × 1200 QR' : 'Generate 1200 × 1200 QR' ?>
                                </button>
                            </form>
                        <?php endif; ?>

                        <form method="POST" action="/platform/">
                            <input type="hidden" name="_csrf_token" value="<?= e($csrfToken) ?>">
                            <input type="hidden" name="action" value="change_status">
                            <input type="hidden" name="restaurant_id"
                                   value="<?= (int) $restaurant['id'] ?>">

                            <?php if ($restaurant['status'] === 'active'): ?>
                                <input type="hidden" name="status" value="suspended">
                                <button class="small-button danger" type="submit">
                                    Suspend
                                </button>
                            <?php else: ?>
                                <input type="hidden" name="status" value="active">
                                <button class="small-button" type="submit">
                                    Activate
                                </button>
                            <?php endif; ?>
                        </form>

                        <form method="POST"
                              action="/platform/"
                              onsubmit="return confirm('PERMANENT DELETION\n\nThis will permanently delete this restaurant, its manager account, products, categories, translations, uploaded images and QR code.\n\nThis action cannot be undone. Continue?');">
                            <input type="hidden" name="_csrf_token"
                                   value="<?= e($csrfToken) ?>">
                            <input type="hidden" name="action"
                                   value="delete_restaurant">
                            <input type="hidden" name="restaurant_id"
                                   value="<?= (int) $restaurant['id'] ?>">
                            <button class="small-button danger" type="submit">
                                Permanently delete
                            </button>
                        </form>
                    </div>
                </article>
            <?php endforeach; ?>
        </section>
    </section>

    <footer>QMenuFy · Platform administration · <a href="/privacy.php">Privacy</a> · <a href="/terms.php">Terms</a></footer>
</main>
</body>
</html>
