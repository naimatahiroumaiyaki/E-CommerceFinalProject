/*
 * AI Contribution: 40%
 * Independent Contribution: 60%
 *
 * AI-assisted sections:
 * - Assistance with secure order retrieval and session validation.
 * - Debugging Paystack and cash-on-delivery payment status logic.
 * - Assistance with conditional delivery and pickup information.
 * - Guidance on displaying payment records and order totals.
 * - Assistance with responsive CSS styling.
 *
 * Independently developed:
 * - Order confirmation page structure and layout.
 * - Customer order details and product summary display.
 * - Confirmation messages and navigation.
 */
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

// Only show the confirmation for the customer's most recently placed order.
if (empty($_SESSION['user_id']) || empty($_SESSION['last_order_number'])) {
    header('Location: ' . $baseUrl . '/index.php');
    exit;
}

$userId = (int)$_SESSION['user_id'];
$orderNumber = $_SESSION['last_order_number'];

$database = new Database();
$connection = $database->getConnection();
$order = (new OrderController($connection))->confirmation($orderNumber, $userId);

if (!$order) {
    unset($_SESSION['last_order_number']);
    header('Location: ' . $baseUrl . '/index.php');
    exit;
}

$items = $order['items'];

$paymentLabels = [
    'mobile_money' => 'Mobile Money',
    'card' => 'Card',
    'cash' => 'Cash'
];

$fulfilmentLabels = [
    'delivery' => 'Home Delivery',
    'pickup' => 'Physical Pickup'
];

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

$paymentStatusLabels = [
    'pending' => 'Pending',
    'successful' => 'Successful',
    'failed' => 'Failed',
    'cancelled' => 'Cancelled',
    'refunded' => 'Refunded'
];

$orderStatus = $statusLabels[$order['order_status']]
    ?? $order['order_status'];

$paymentStatus = $paymentStatusLabels[$order['payment_status'] ?? '']
    ?? ($order['payment_status'] ?? 'Unavailable');
$deliveryPayment = null;
foreach ($order['payments'] as $candidatePayment) {
    if ($candidatePayment['payment_gateway'] === 'cash_on_delivery') {
        $deliveryPayment = $candidatePayment;
        break;
    }
}
$paymentMethodLabel = $paymentLabels[$order['payment_method'] ?? '']
    ?? ($order['payment_method'] ?? 'Unavailable');
if (
    ($order['payment']['payment_gateway'] ?? '') === 'paystack' &&
    ($order['payment_status'] ?? '') === 'pending'
) {
    $paymentMethodLabel = 'Paystack (Card or Mobile Money)';
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Order Confirmation | Bintu Évora Fragrances</title>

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
    max-width: 850px;
    margin: 45px auto;
    padding: 0 20px;
}

.confirmation {
    background: white;
    padding: 40px;
    text-align: center;
}

.checkmark {
    width: 65px;
    height: 65px;
    margin: 0 auto 20px;
    border-radius: 50%;
    background: #e8f0e7;
    color: #47734d;
    display: grid;
    place-items: center;
    font-size: 30px;
}

h1 {
    font: 500 42px 'Cormorant Garamond', serif;
    margin: 10px 0;
}

.intro {
    color: #887b70;
    font-size: 12px;
    line-height: 1.8;
}

.order-number {
    margin: 25px 0;
    padding: 18px;
    background: #f8f5f0;
}

.order-number small {
    display: block;
    color: #887b70;
    font-size: 10px;
    letter-spacing: 2px;
    margin-bottom: 8px;
}

.order-number strong {
    font-size: 17px;
    letter-spacing: 1px;
}

.details {
    margin-top: 35px;
    text-align: left;
}

h2 {
    font: 26px 'Cormorant Garamond', serif;
    margin-bottom: 15px;
}

.detail-row {
    display: flex;
    justify-content: space-between;
    gap: 15px;
    padding: 14px 0;
    border-bottom: 1px solid #eee7df;
    font-size: 12px;
}

.detail-row span:first-child {
    color: #887b70;
}

.status {
    color: #a77b3d;
    font-weight: 600;
}

.items {
    margin-top: 35px;
    text-align: left;
}

.item {
    display: flex;
    justify-content: space-between;
    gap: 15px;
    padding: 15px 0;
    border-bottom: 1px solid #eee7df;
    font-size: 12px;
}

.total {
    font-size: 15px;
    font-weight: 600;
}

.delivery-address {
    background: #f8f5f0;
    padding: 18px;
    margin-top: 20px;
    font-size: 12px;
    line-height: 1.8;
    text-align: left;
}

.button {
    display: inline-block;
    margin-top: 30px;
    padding: 16px 30px;
    background: #291a13;
    color: white;
    font-size: 10px;
    letter-spacing: 2px;
}

.button:hover {
    background: #a77b3d;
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

@media(max-width: 600px) {
    header {
        padding: 18px 5%;
    }

    nav {
        gap: 12px;
        font-size: 10px;
    }

    .confirmation {
        padding: 25px 18px;
    }

    h1 {
        font-size: 34px;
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
        <?php renderLogoutButton($baseUrl); ?>
    </nav>
</header>

<main class="container">

<section class="confirmation">

    <div class="checkmark">✓</div>

    <h1>Thank You for Your Order!</h1>

    <p class="intro">
        Your order has been received. Payment and fulfilment status are shown below.
        Thank you for shopping with Bintu Évora Fragrances.
    </p>

    <p class="intro">
        Need help? Call <a href="tel:<?= e(preg_replace('/\s+/', '', APP_SUPPORT_PHONE)); ?>"><?= e(APP_SUPPORT_PHONE); ?></a>
        or email <a href="mailto:<?= e(APP_SUPPORT_EMAIL); ?>"><?= e(APP_SUPPORT_EMAIL); ?></a>.
    </p>

    <div class="order-number">
        <small>YOUR ORDER NUMBER</small>
        <strong><?= e($order['order_number']); ?></strong>
    </div>

    <div class="details">

        <h2>Order Details</h2>

        <div class="detail-row">
            <span>Order Date</span>
            <strong><?= date('d M Y, h:i A', strtotime($order['created_at'])); ?></strong>
        </div>

        <div class="detail-row">
            <span>Order Status</span>
            <strong class="status"><?= e($orderStatus); ?></strong>
        </div>

        <div class="detail-row">
            <span>Fulfilment</span>
            <strong><?= e($fulfilmentLabels[$order['fulfilment_method']] ?? $order['fulfilment_method']); ?></strong>
        </div>

        <div class="detail-row">
            <span>Payment Method</span>
            <strong><?= e($paymentMethodLabel); ?></strong>
        </div>

        <div class="detail-row">
            <span>Payment Status</span>
            <strong class="status"><?= e($paymentStatus); ?></strong>
        </div>
        <?php if ($order['payment']): ?>
            <div class="detail-row">
                <span>Paystack amount</span>
                <strong>
                    GHS <?= number_format((float) $order['payment']['amount'], 2); ?>
                    (<?= e($paymentStatus); ?>)
                </strong>
            </div>
        <?php endif; ?>
        <?php if ($deliveryPayment): ?>
            <div class="detail-row">
                <span>Delivery fee payment</span>
                <strong>
                    <?php if ($deliveryPayment['payment_status'] === 'successful'): ?>
                        Paid to the delivery person
                    <?php elseif (in_array($deliveryPayment['payment_status'], ['cancelled', 'refunded'], true)): ?>
                        <?= e(ucfirst($deliveryPayment['payment_status'])); ?>
                    <?php else: ?>
                        GHS <?= number_format((float) $deliveryPayment['amount'], 2); ?>
                        due in cash when your order arrives
                    <?php endif; ?>
                </strong>
            </div>
        <?php endif; ?>

    </div>

    <?php if ($order['fulfilment_method'] === 'delivery'): ?>
        <div class="delivery-address">
            <strong>Delivery Information</strong><br>
            <?= e($order['recipient_name']); ?><br>
            <?= e($order['phone']); ?><br>
            <?= e($order['address_line']); ?><br>
            <?= e($order['city']); ?>,
            <?= e($order['region']); ?>
            <?php if (!empty($order['delivery_notes'])): ?>
                <br><strong>Delivery instructions:</strong><br>
                <?= nl2br(e($order['delivery_notes'])); ?>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="delivery-address">
            <strong>Physical Pickup</strong><br>
            Collect from Nima Market, Accra, between 9:00 AM and 5:00 PM.
            Please wait until your order is ready for pickup.
        </div>
    <?php endif; ?>

    <div class="items">

        <h2>Items Ordered</h2>

        <?php foreach ($items as $item): ?>
            <div class="item">
                <span>
                    <?= e($item['product_name_snapshot']); ?>
                    × <?= (int)$item['quantity']; ?>
                </span>

                <strong>
                    GHS <?= number_format((float)$item['line_total'], 2); ?>
                </strong>
            </div>
        <?php endforeach; ?>

        <div class="detail-row">
            <span>Subtotal</span>
            <strong>GHS <?= number_format((float)$order['subtotal'], 2); ?></strong>
        </div>

        <div class="detail-row">
            <span>Delivery Fee</span>
            <strong>GHS <?= number_format((float)$order['delivery_fee'], 2); ?></strong>
        </div>

        <div class="detail-row total">
            <span>Total Amount</span>
            <strong>GHS <?= number_format((float)$order['total_amount'], 2); ?></strong>
        </div>

    </div>

    <a href="<?= e($baseUrl . '/views/products/catalogue.php'); ?>"
       class="button">
        CONTINUE SHOPPING
    </a>

</section>

</main>

<footer>
    © <?= date('Y'); ?> BINTU ÉVORA FRAGRANCES. ALL RIGHTS RESERVED.
</footer>

</body>
</html>
