
<?php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/logout_button.php';
require_once __DIR__ . '/../../controllers/OrderController.php';

$baseUrl = rtrim(APP_BASE_URL, '/');

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

if (empty($_SESSION['user_id'])) {
    header('Location: ' . $baseUrl . '/views/auth/login.php');
    exit;
}

$userId = (int)$_SESSION['user_id'];

$database = new Database();
$connection = $database->getConnection();

$orders = [];
$error = '';

try {
    $orders = (new OrderController($connection))->history($userId);
} catch (Throwable $exception) {
    error_log('My Orders error: ' . $exception->getMessage());
    $error = 'We could not load your orders. Please try again.';
}

$statusLabels = [
    'pending_payment' => 'Pending Payment',
    'paid' => 'Paid',
    'processing' => 'Processing',
    'ready_for_pickup' => 'Ready for Pickup',
    'shipped' => 'Shipped',
    'completed' => 'Completed',
    'cancelled' => 'Cancelled',
    'refunded' => 'Refunded'
];

function statusClass($status) {
    return match ($status) {
        'completed', 'paid' => 'success',
        'cancelled', 'refunded' => 'danger',
        'pending_payment' => 'pending',
        default => 'processing'
    };
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>My Orders | Bintu Évora Fragrances</title>

<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;500;600;700&family=Montserrat:wght@400;500;600&display=swap" rel="stylesheet">

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    background: #f8f5f0;
    color: #2c211c;
    font-family: 'Montserrat', sans-serif;
}

a {
    color: inherit;
    text-decoration: none;
}

.topbar {
    background: #211510;
    color: #e9d7b0;
    text-align: center;
    padding: 10px;
    font-size: 11px;
    letter-spacing: 2px;
}

header {
    background: white;
    padding: 20px 7%;
    display: flex;
    justify-content: space-between;
    align-items: center;
    border-bottom: 1px solid #e9e0d5;
}

.logo {
    font: 700 28px 'Cormorant Garamond', serif;
    letter-spacing: 3px;
}

.logo small {
    display: block;
    font: 9px 'Montserrat', sans-serif;
    text-align: center;
    letter-spacing: 3px;
}

nav {
    display: flex;
    gap: 25px;
    font-size: 12px;
}

nav a:hover {
    color: #a77b3d;
}

.container {
    max-width: 1050px;
    margin: 45px auto;
    padding: 0 25px;
}

h1 {
    font: 500 42px 'Cormorant Garamond', serif;
    margin-bottom: 8px;
}

.subtitle {
    color: #887b70;
    font-size: 12px;
    margin-bottom: 35px;
}

.order-card {
    background: white;
    padding: 25px;
    margin-bottom: 18px;
    border: 1px solid #eee7df;
}

.order-top {
    display: flex;
    justify-content: space-between;
    gap: 15px;
    align-items: center;
    padding-bottom: 18px;
    border-bottom: 1px solid #eee7df;
}

.order-number {
    font-size: 13px;
    font-weight: 600;
}

.order-date {
    color: #887b70;
    font-size: 11px;
    margin-top: 7px;
}

.status {
    display: inline-block;
    padding: 8px 12px;
    font-size: 10px;
    border-radius: 20px;
}

.success {
    background: #e8f0e7;
    color: #47734d;
}

.pending {
    background: #f8eedc;
    color: #9a7132;
}

.processing {
    background: #e8edf5;
    color: #526c91;
}

.danger {
    background: #f4e6e3;
    color: #963e35;
}

.order-details {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 20px;
    padding: 22px 0;
}

.detail-label {
    color: #887b70;
    font-size: 10px;
    margin-bottom: 8px;
}

.detail-value {
    font-size: 13px;
    font-weight: 600;
}

.order-bottom {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding-top: 15px;
    border-top: 1px solid #eee7df;
}

.total {
    font: 600 22px 'Cormorant Garamond', serif;
}

.view-button {
    background: #291a13;
    color: white;
    padding: 12px 20px;
    font-size: 10px;
    letter-spacing: 1px;
}

.view-button:hover {
    background: #a77b3d;
}

.empty {
    background: white;
    padding: 60px 20px;
    text-align: center;
}

.empty h2 {
    font: 30px 'Cormorant Garamond', serif;
}

.empty p {
    color: #887b70;
    font-size: 12px;
}

.shop-button {
    display: inline-block;
    margin-top: 20px;
    padding: 15px 25px;
    background: #291a13;
    color: white;
    font-size: 10px;
    letter-spacing: 2px;
}

.message {
    padding: 15px;
    background: #f4e6e3;
    color: #963e35;
    font-size: 12px;
}

footer {
    margin-top: 70px;
    padding: 30px;
    background: #211510;
    color: #d7c7b5;
    text-align: center;
    font-size: 10px;
    letter-spacing: 1px;
}

@media(max-width: 650px) {
    header {
        padding: 18px 5%;
    }

    nav {
        gap: 12px;
        font-size: 10px;
    }

    .order-top,
    .order-bottom {
        align-items: flex-start;
        flex-direction: column;
    }

    .order-details {
        grid-template-columns: 1fr 1fr;
    }
}
</style>
</head>

<body>

<div class="topbar">
    DISCOVER YOUR SIGNATURE SCENT
</div>

<header>
    <a href="<?= e($baseUrl . '/index.php'); ?>" class="logo">
        BINTU ÉVORA
        <small>FRAGRANCES</small>
    </a>

    <nav>
        <a href="<?= e($baseUrl . '/index.php'); ?>">Home</a>
        <a href="<?= e($baseUrl . '/views/products/catalogue.php'); ?>">Collections</a>
        <a href="<?= e($baseUrl . '/views/orders/order_history.php'); ?>">My Orders</a>
        <?php renderLogoutButton($baseUrl); ?>
    </nav>
</header>

<main class="container">

    <h1>My Orders</h1>

    <p class="subtitle">
        View your purchases and follow the progress of your orders.
    </p>

    <p class="subtitle">
        Need help? Call <a href="tel:<?= e(preg_replace('/\s+/', '', APP_SUPPORT_PHONE)); ?>"><?= e(APP_SUPPORT_PHONE); ?></a>
        or email <a href="mailto:<?= e(APP_SUPPORT_EMAIL); ?>"><?= e(APP_SUPPORT_EMAIL); ?></a>.
    </p>

    <p class="subtitle">
        <a href="<?= e($baseUrl . '/views/reviews/submit_review.php'); ?>">
            Share a review for a product you purchased
        </a>
    </p>

    <?php if ($error): ?>

        <div class="message"><?= e($error); ?></div>

    <?php elseif (empty($orders)): ?>

        <section class="empty">
            <h2>No Orders Yet</h2>

            <p>
                You haven't placed any orders with us yet.
                Explore our fragrance collection to get started.
            </p>

            <a href="<?= e($baseUrl . '/views/products/catalogue.php'); ?>"
               class="shop-button">
                EXPLORE COLLECTIONS
            </a>
        </section>

    <?php else: ?>

        <?php foreach ($orders as $order): ?>

            <article class="order-card">

                <div class="order-top">

                    <div>
                        <div class="order-number">
                            <?= e($order['order_number']); ?>
                        </div>

                        <div class="order-date">
                            Placed on
                            <?= date('d M Y', strtotime($order['created_at'])); ?>
                        </div>
                    </div>

                    <span class="status <?= e(statusClass($order['order_status'])); ?>">
                        <?= e($statusLabels[$order['order_status']]
                            ?? $order['order_status']); ?>
                    </span>

                </div>

                <div class="order-details">

                    <div>
                        <div class="detail-label">ITEMS</div>
                        <div class="detail-value">
                            <?= (int)$order['total_quantity']; ?> item(s)
                        </div>
                    </div>

                    <div>
                        <div class="detail-label">FULFILMENT</div>
                        <div class="detail-value">
                            <?= e(ucwords(str_replace('_', ' ', $order['fulfilment_method']))); ?>
                        </div>
                    </div>

                    <div>
                        <div class="detail-label">ORDER DATE</div>
                        <div class="detail-value">
                            <?= date('d M Y', strtotime($order['created_at'])); ?>
                        </div>
                    </div>

                </div>

                <div class="order-bottom">

                    <div>
                        <div class="detail-label">TOTAL AMOUNT</div>

                        <div class="total">
                            GHS <?= number_format((float)$order['total_amount'], 2); ?>
                        </div>
                    </div>

                    <a class="view-button"
                       href="<?= e($baseUrl . '/views/orders/order_details.php?id=' . (int)$order['order_id']); ?>">
                        VIEW ORDER
                    </a>

                </div>

            </article>

        <?php endforeach; ?>

    <?php endif; ?>

</main>

<footer>
    © <?= date('Y'); ?> BINTU ÉVORA FRAGRANCES. ALL RIGHTS RESERVED.
</footer>

</body>
</html>
