<?php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../includes/logout_button.php';
require_once __DIR__ . '/../../controllers/AccountController.php';

$baseUrl = rtrim(APP_BASE_URL, '/');
$loginUrl = $baseUrl . '/views/auth/login.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ' . $loginUrl);
    exit;
}

$db = new Database();
$conn = $db->getConnection();
$accountController = new AccountController($conn);

$userId = (int) $_SESSION['user_id'];
$message = '';
$error = '';

$user = $accountController->profile($userId);

if (!$user) {
    session_destroy();
    header('Location: ' . $loginUrl);
    exit;
}

// Update profile
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Your session has expired. Please refresh the page and try again.';
    } else {
        try {
            $accountController->updateProfile($userId, $_POST);
            $user = $accountController->profile($userId);
            $message = 'Your profile has been updated.';
            $_SESSION['user_name'] = $user['first_name'] . ' ' . $user['last_name'];
        } catch (DomainException $exception) {
            $error = $exception->getMessage();
        } catch (Throwable $exception) {
            error_log('Profile update error: ' . $exception->getMessage());
            $error = 'Unable to update your profile. Please check your details and try again.';
        }
    }
}

$addresses = $user['addresses'] ?? [];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile | Bintu Évora Fragrances</title>

    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: Arial, sans-serif;
            background: #f8f5f0;
            color: #33251e;
        }

        .page {
            max-width: 1050px;
            margin: 50px auto;
            padding: 20px;
        }

        .heading {
            margin-bottom: 30px;
        }

        .heading h1 {
            font-family: Georgia, serif;
            font-size: 34px;
            margin-bottom: 8px;
        }

        .heading p {
            color: #81736a;
        }

        .profile-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            margin-top: 18px;
        }

        .profile-actions a {
            display: inline-block;
            padding: 11px 16px;
            border: 1px solid #4a3025;
            border-radius: 5px;
            color: #4a3025;
            font-size: 14px;
            text-decoration: none;
        }

        .profile-actions a:hover {
            background: #4a3025;
            color: #fff;
        }

        .profile-layout {
            display: grid;
            grid-template-columns: 260px 1fr;
            gap: 25px;
        }

        .sidebar, .content-card {
            background: #fff;
            padding: 25px;
            border-radius: 10px;
            border: 1px solid #e9dfd5;
        }

        .avatar {
            width: 75px;
            height: 75px;
            border-radius: 50%;
            background: #4a3025;
            color: #e4c28b;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: Georgia, serif;
            font-size: 28px;
            margin-bottom: 15px;
        }

        .sidebar h3 {
            margin-bottom: 5px;
        }

        .sidebar p {
            color: #81736a;
            font-size: 13px;
            overflow-wrap: anywhere;
        }

        .nav-links {
            margin-top: 30px;
            display: grid;
            gap: 15px;
        }

        .nav-links a {
            text-decoration: none;
            color: #4a3025;
            font-size: 14px;
        }

        .nav-links a:hover {
            color: #a47a42;
        }

        .content-card {
            margin-bottom: 22px;
        }

        .content-card h2 {
            font-family: Georgia, serif;
            font-size: 23px;
            margin-bottom: 22px;
        }

        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 18px;
        }

        .field {
            margin-bottom: 18px;
        }

        .field label {
            display: block;
            font-size: 13px;
            margin-bottom: 8px;
            font-weight: bold;
        }

        .field input {
            width: 100%;
            padding: 13px;
            border: 1px solid #ded3c8;
            border-radius: 5px;
            outline: none;
            font-size: 14px;
        }

        .field input:focus {
            border-color: #9b7041;
        }

        .field input:disabled {
            background: #f3f0ec;
            color: #777;
        }

        .btn {
            background: #4a3025;
            color: #fff;
            border: none;
            padding: 13px 23px;
            border-radius: 5px;
            cursor: pointer;
        }

        .btn:hover {
            background: #684936;
        }

        .message {
            padding: 13px;
            background: #e9f5e9;
            color: #28632d;
            margin-bottom: 18px;
            border-radius: 5px;
        }

        .error {
            padding: 13px;
            background: #fce9e7;
            color: #a32b21;
            margin-bottom: 18px;
            border-radius: 5px;
        }

        .address {
            padding: 17px 0;
            border-bottom: 1px solid #eee5dc;
            line-height: 1.7;
            font-size: 14px;
        }

        .address:last-child {
            border-bottom: none;
        }

        .default-label {
            display: inline-block;
            background: #f3eadb;
            color: #76532e;
            padding: 3px 9px;
            border-radius: 20px;
            font-size: 11px;
            margin-left: 6px;
        }

        .account-info {
            line-height: 2;
            font-size: 14px;
        }

        @media (max-width: 700px) {
            .profile-layout {
                grid-template-columns: 1fr;
            }

            .form-grid {
                grid-template-columns: 1fr;
                gap: 0;
            }

            .page {
                margin: 20px auto;
            }
        }
    </style>
</head>

<body>

<div class="page">

    <div class="heading">
        <h1>My Profile</h1>
        <p>Manage your personal information and account details.</p>
        <div class="profile-actions">
            <a href="<?= htmlspecialchars($baseUrl . '/views/products/catalogue.php', ENT_QUOTES, 'UTF-8') ?>">Back to collection</a>
            <a href="<?= htmlspecialchars($baseUrl . '/views/cart/cart.php', ENT_QUOTES, 'UTF-8') ?>">Shopping bag</a>
        </div>
    </div>

    <div class="profile-layout">

        <aside class="sidebar">
            <div class="avatar">
                <?= strtoupper(substr($user['first_name'], 0, 1)) ?>
            </div>

            <h3>
                <?= htmlspecialchars($user['first_name'] . ' ' . $user['last_name']) ?>
            </h3>

            <p><?= htmlspecialchars($user['email']) ?></p>

            <div class="nav-links">
                <a href="<?= htmlspecialchars($baseUrl . '/views/account/profile.php', ENT_QUOTES, 'UTF-8') ?>">My Profile</a>
                <a href="<?= htmlspecialchars($baseUrl . '/views/orders/order_history.php', ENT_QUOTES, 'UTF-8') ?>">My Orders</a>
                <a href="<?= htmlspecialchars($baseUrl . '/views/cart/cart.php', ENT_QUOTES, 'UTF-8') ?>">Shopping Cart</a>
                <a href="<?= htmlspecialchars($baseUrl . '/views/auth/wholesale_application.php', ENT_QUOTES, 'UTF-8') ?>">Wholesale Account</a>
                <a href="<?= htmlspecialchars($baseUrl . '/views/products/catalogue.php', ENT_QUOTES, 'UTF-8') ?>">Continue Shopping</a>
                <?php renderLogoutButton($baseUrl); ?>
            </div>
        </aside>

        <main>

            <section class="content-card">
                <h2>Personal Information</h2>

                <?php if ($message): ?>
                    <div class="message">
                        <?= htmlspecialchars($message) ?>
                    </div>
                <?php endif; ?>

                <?php if ($error): ?>
                    <div class="error">
                        <?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>

                <form method="POST">
                    <input type="hidden" name="csrf_token"
                           value="<?= htmlspecialchars(generateCsrfToken(), ENT_QUOTES, 'UTF-8') ?>">

                    <div class="form-grid">

                        <div class="field">
                            <label>First Name</label>
                            <input
                                type="text"
                                name="first_name"
                                maxlength="80"
                                value="<?= htmlspecialchars($user['first_name']) ?>"
                                required
                            >
                        </div>

                        <div class="field">
                            <label>Last Name</label>
                            <input
                                type="text"
                                name="last_name"
                                maxlength="80"
                                value="<?= htmlspecialchars($user['last_name']) ?>"
                                required
                            >
                        </div>

                    </div>

                    <div class="field">
                        <label>Email Address</label>
                        <input
                            type="email"
                            value="<?= htmlspecialchars($user['email']) ?>"
                            disabled
                        >
                    </div>

                    <div class="field">
                        <label>Phone Number</label>
                        <input
                            type="tel"
                            name="phone"
                            maxlength="25"
                            value="<?= htmlspecialchars($user['phone'] ?? '') ?>"
                        >
                    </div>

                    <button type="submit" class="btn">
                        Save Changes
                    </button>

                </form>
            </section>

            <section class="content-card">
                <h2>Account Information</h2>

                <div class="account-info">
                    <p>
                        <strong>Account Type:</strong>
                        <?= htmlspecialchars(ucfirst($user['customer_type'])) ?>
                    </p>

                    <p>
                        <strong>Wholesale Status:</strong>
                        <?= htmlspecialchars(ucfirst(str_replace('_', ' ', $user['wholesale_status']))) ?>
                    </p>

                    <p>
                        <strong>Member Since:</strong>
                        <?= date('d M Y', strtotime($user['created_at'])) ?>
                    </p>
                </div>
            </section>

            <section class="content-card">
                <h2>Saved Addresses</h2>

                <?php if (!empty($addresses)): ?>

                    <?php foreach ($addresses as $address): ?>

                        <div class="address">

                            <strong>
                                <?= htmlspecialchars($address['recipient_name']) ?>
                            </strong>

                            <?php if ($address['is_default']): ?>
                                <span class="default-label">Default</span>
                            <?php endif; ?>

                            <p><?= htmlspecialchars($address['phone']) ?></p>
                            <p><?= htmlspecialchars($address['address_line']) ?></p>

                            <p>
                                <?= htmlspecialchars($address['city']) ?>,
                                <?= htmlspecialchars($address['region'] ?? '') ?>
                            </p>

                        </div>

                    <?php endforeach; ?>

                <?php else: ?>

                    <p>You have not saved any delivery addresses yet.</p>

                <?php endif; ?>

            </section>

        </main>

    </div>

</div>

</body>
</html>

<?php
$stmt->close();
$conn->close();
?>