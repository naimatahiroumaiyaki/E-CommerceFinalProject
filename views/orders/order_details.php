/*
 * AI Contribution: 45%
 * Independent Contribution: 55%
 *
 * AI-assisted sections:
 * - Assistance with secure order retrieval and user validation.
 * - Debugging Paystack payment retry conditions and status handling.
 * - Assistance with cash-on-delivery payment logic.
 * - Guidance on conditional delivery information and responsive CSS.
 *
 * Independently developed:
 * - Order details page structure and layout.
 * - Product information and order summary display.
 * - Customer support details and navigation.
 */
<?php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/csrf.php';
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
$orderId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$orderId) {
    header('Location: ' . $baseUrl . '/views/orders/order_history.php');
    exit;
}

$database = new Database();
$connection = $database->getConnection();
$order = (new OrderController($connection))->details($orderId, $userId);

if (!$order) {
    header('Location: ' . $baseUrl . '/views/orders/order_history.php');
    exit;
}

$items = $order['items'];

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

$paymentLabels = [
    'mobile_money' => 'Mobile Money',
    'card' => 'Card',
    'cash' => 'Cash'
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
$canRetryPaystack = $order['order_status'] === 'pending_payment'
    && ($order['payment']['payment_gateway'] ?? '') === 'paystack'
    && in_array(
        $order['payment_status'] ?? '',
        ['failed', 'cancelled'],
        true
    );

?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Order Details | Bintu Évora Fragrances</title>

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

.container {
    max-width: 1000px;
    margin: 45px auto;
    padding: 0 25px;
}

h1 {
    font: 500 42px 'Cormorant Garamond', serif;
    margin-bottom: 8px;
}

h2 {
    font: 26px 'Cormorant Garamond', serif;
    margin-top: 0;
}

.subtitle {
    color: #887b70;
    font-size: 12px;
    margin-bottom: 30px;
}

.panel {
    background: white;
    padding: 28px;
    margin-bottom: 20px;
}

.order-heading {
    display: flex;
    justify-content: space-between;
    gap: 15px;
    align-items: center;
    flex-wrap: wrap;
}

.order-number {
    font-size: 13px;
    font-weight: 600;
}

.order-date {
    font-size: 11px;
    color: #887b70;
    margin-top: 8px;
}

.status {
    padding: 9px 14px;
    background: #f8eedc;
    color: #9a7132;
    border-radius: 20px;
    font-size: 10px;
}

.info-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 25px;
}

.info-label {
    color: #887b70;
    font-size: 10px;
    margin-bottom: 8px;
}

.info-value {
    font-size: 12px;
    line-height: 1.8;
}

.product-row {
    display: flex;
    justify-content: space-between;
    gap: 15px;
    padding: 17px 0;
    border-bottom: 1px solid #eee7df;
    font-size: 12px;
}

.product-name {
    font-weight: 600;
}

.product-description {
    color: #887b70;
    margin-top: 7px;
    font-size: 11px;
}

.summary-row {
    display: flex;
    justify-content: space-between;
    gap: 15px;
    padding: 14px 0;
    border-bottom: 1px solid #eee7df;
    font-size: 12px;
}

.total {
    font-size: 15px;
    font-weight: 600;
}

.address {
    background: #f8f5f0;
    padding: 18px;
    font-size: 12px;
    line-height: 1.9;
}

.notes {
    font-size: 12px;
    color: #887b70;
    line-height: 1.8;
}

.button {
    display: inline-block;
    padding: 15px 25px;
    background: #291a13;
    color: white;
    font-size: 10px;
    letter-spacing: 2px;
    margin-top: 10px;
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
}

@media(max-width: 650px) {
    header {
        padding: 18px 5%;
    }

    nav {
        gap: 12px;
        font-size: 10px;
    }

    .info-grid {
        grid-template-columns: 1fr;
    }

    .panel {
        padding: 20px;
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

<h1>Order Details</h1>

<p class="subtitle">
    Review the details of your purchase.
</p>

<p class="subtitle">
    Need help? Call <a href="tel:<?= e(preg_replace('/\s+/', '', APP_SUPPORT_PHONE)); ?>"><?= e(APP_SUPPORT_PHONE); ?></a>
    or email <a href="mailto:<?= e(APP_SUPPORT_EMAIL); ?>"><?= e(APP_SUPPORT_EMAIL); ?></a>.
</p>

<section class="panel">

    <div class="order-heading">
        <div>
            <div class="order-number">
                <?= e($order['order_number']); ?>
            </div>

            <div class="order-date">
                Placed on
                <?= date('d M Y, h:i A', strtotime($order['created_at'])); ?>
            </div>
        </div>

        <span class="status">
            <?= e($orderStatus); ?>
        </span>
    </div>

</section>

<section class="panel">

    <h2>Products Ordered</h2>

    <?php foreach ($items as $item): ?>

        <div class="product-row">

            <div>
                <div class="product-name">
                    <?= e($item['product_name_snapshot']); ?>
                </div>

                <div class="product-description">
                    Quantity: <?= (int)$item['quantity']; ?>
                    × GHS <?= number_format((float)$item['unit_price'], 2); ?>
                </div>
            </div>

            <strong>
                GHS <?= number_format((float)$item['line_total'], 2); ?>
            </strong>

        </div>

    <?php endforeach; ?>

    <div class="summary-row">
        <span>Subtotal</span>
        <strong>
            GHS <?= number_format((float)$order['subtotal'], 2); ?>
        </strong>
    </div>

    <div class="summary-row">
        <span>Delivery Fee</span>
        <strong>
            GHS <?= number_format((float)$order['delivery_fee'], 2); ?>
        </strong>
    </div>

    <div class="summary-row total">
        <span>Total Amount</span>
        <strong>
            GHS <?= number_format((float)$order['total_amount'], 2); ?>
        </strong>
    </div>

</section>

<section class="panel">

    <h2>Payment Information</h2>
    <?php if ($canRetryPaystack): ?>
        <form method="POST" action="<?= e($baseUrl . '/controllers/payment.php'); ?>">
            <input type="hidden" name="csrf_token"
                   value="<?= e(generateCsrfToken()); ?>">
            <input type="hidden" name="order_id" value="<?= (int) $order['order_id']; ?>">
            <button class="button" type="submit">Try payment again</button>
        </form>
    <?php endif; ?>

    <div class="info-grid">

        <div>
            <div class="info-label">PAYMENT METHOD</div>

            <div class="info-value">
                <?= e($paymentMethodLabel); ?>
            </div>
        </div>

        <div>
            <div class="info-label">PAYMENT STATUS</div>

            <div class="info-value">
                <?= e($paymentStatus); ?>
            </div>
        </div>
        <?php if ($order['payment']): ?>
            <div>
                <div class="info-label">PAYSTACK AMOUNT</div>
                <div class="info-value">
                    GHS <?= number_format((float) $order['payment']['amount'], 2); ?>
                    (<?= e($paymentStatus); ?>)
                </div>
            </div>
        <?php endif; ?>
        <?php if ($deliveryPayment): ?>
            <div>
                <div class="info-label">DELIVERY FEE PAYMENT</div>
                <div class="info-value">
                    <?php if ($deliveryPayment['payment_status'] === 'successful'): ?>
                        Paid to the delivery person
                    <?php elseif (in_array($deliveryPayment['payment_status'], ['cancelled', 'refunded'], true)): ?>
                        <?= e(ucfirst($deliveryPayment['payment_status'])); ?>
                    <?php else: ?>
                        GHS <?= number_format((float) $deliveryPayment['amount'], 2); ?>
                        due in cash when your order arrives
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>

    </div>

</section>

<section class="panel">

    <h2>Fulfilment Information</h2>

    <div class="info-grid">

        <div>
            <div class="info-label">FULFILMENT METHOD</div>

            <div class="info-value">
                <?= e(ucwords(str_replace('_', ' ', $order['fulfilment_method']))); ?>
            </div>
        </div>

        <?php if ($order['fulfilment_method'] === 'delivery'): ?>

            <div>
                <div class="info-label">DELIVERY ADDRESS</div>

                <div class="address">
                    <strong><?= e($order['recipient_name']); ?></strong><br>
                    <?= e($order['phone']); ?><br>
                    <?= e($order['address_line']); ?><br>
                    <?= e($order['city']); ?>,
                    <?= e($order['region']); ?>
                    <?php if (!empty($order['delivery_notes'])): ?>
                        <br><strong>Delivery instructions:</strong><br>
                        <?= nl2br(e($order['delivery_notes'])); ?>
                    <?php endif; ?>
                </div>
            </div>

        <?php else: ?>

            <div>
                <div class="info-label">PICKUP</div>

                <div class="info-value">
                    Collect from Nima Market, Accra, between 9:00 AM and
                    5:00 PM. Please wait until your order is ready for pickup.
                </div>
            </div>

        <?php endif; ?>

    </div>

</section>

<?php if (!empty($order['customer_notes'])): ?>

    <section class="panel">
        <h2>Additional Notes</h2>

        <p class="notes">
            <?= nl2br(e($order['customer_notes'])); ?>
        </p>
    </section>

<?php endif; ?>

<a class="button"
   href="<?= e($baseUrl . '/views/orders/order_history.php'); ?>">
    BACK TO MY ORDERS
</a>

<a class="button"
   href="<?= e($baseUrl . '/views/reviews/submit_review.php'); ?>">
    WRITE A PRODUCT REVIEW
</a>

</main>

<footer>
    © <?= date('Y'); ?> BINTU ÉVORA FRAGRANCES. ALL RIGHTS RESERVED.
</footer>

</body>
</html>
