/*
 * AI Contribution: 55%
 * Independent Contribution: 45%
 *
 * AI-assisted sections:
 * - Assistance with checkout processing and cart synchronization.
 * - Debugging Paystack integration and payment availability checks.
 * - Assistance with dynamic delivery fee calculations using JavaScript.
 * - Guidance on wholesale pricing, session validation, and error handling.
 * - Assistance with responsive checkout styling.
 *
 * Independently developed:
 * - Checkout page structure and customer information fields.
 * - Delivery and pickup options.
 * - Order summary layout and checkout requirements.
 */
<?php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../includes/customer_cart.php';
require_once __DIR__ . '/../../includes/logout_button.php';
require_once __DIR__ . '/../../controllers/CheckoutController.php';
require_once __DIR__ . '/../../services/DeliveryPolicy.php';

$baseUrl = rtrim(APP_BASE_URL, '/');
$cartUrl = $baseUrl . '/views/cart/cart.php';
$loginUrl = $baseUrl . '/views/auth/login.php';

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

if (empty($_SESSION['user_id'])) {
    header('Location: ' . $loginUrl);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require __DIR__ . '/../../controllers/checkout.php';
    exit;
}

if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$database = new Database();
$connection = $database->getConnection();
$checkoutController = new CheckoutController($connection);
$paystackAvailable = paystackIsConfigured();

$userId = (int)$_SESSION['user_id'];
$error = (string) ($_SESSION['checkout_error'] ?? '');
unset($_SESSION['checkout_error']);

try {
    synchronizeCustomerCart($connection);
} catch (Throwable $exception) {
    error_log('Checkout cart synchronization error: ' . $exception->getMessage());
    $error = 'Unable to load your order. Please try again.';
}

if (empty($_SESSION['cart'])) {
    header('Location: ' . $cartUrl);
    exit;
}

$user = $checkoutController->findCustomer($userId);

if (!$user) {
    session_destroy();
    header('Location: ' . $loginUrl);
    exit;
}

$isWholesale = $user['customer_type'] === 'wholesale'
    && $user['wholesale_status'] === 'approved';

try {
    [$items, $subtotal] = $checkoutController->cartSummary(
        $_SESSION['cart'],
        $isWholesale
    );
} catch (DomainException $exception) {
    $items = [];
    $subtotal = 0;
    $error = $exception->getMessage();
} catch (Throwable $exception) {
    error_log('Checkout cart load error: ' . $exception->getMessage());
    $items = [];
    $subtotal = 0;
    $error = 'Unable to load your order. Please try again.';
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Checkout | Bintu Évora Fragrances</title>

<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;500;600;700&family=Montserrat:wght@400;500;600&display=swap" rel="stylesheet">

<style>
* { box-sizing: border-box; }

body {
    margin: 0;
    background: #f8f5f0;
    color: #2c211c;
    font-family: 'Montserrat', sans-serif;
}

a { color: inherit; text-decoration: none; }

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

nav { display: flex; gap: 25px; font-size: 12px; }

.container {
    max-width: 1100px;
    margin: 45px auto;
    padding: 0 25px;
}

h1 { font: 500 42px 'Cormorant Garamond', serif; }

h2 { font: 27px 'Cormorant Garamond', serif; }

.checkout-layout {
    display: grid;
    grid-template-columns: 1fr 340px;
    gap: 30px;
    align-items: start;
}

.panel {
    background: white;
    padding: 28px;
    margin-bottom: 20px;
}

label {
    display: block;
    font-size: 11px;
    margin-bottom: 8px;
}

input, textarea, select {
    width: 100%;
    padding: 13px;
    border: 1px solid #d8cec1;
    background: #fff;
    margin-bottom: 18px;
    font: 12px 'Montserrat', sans-serif;
}

textarea { resize: vertical; }

input[readonly] { background: #f4f0e9; }

.choice {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 14px;
    border: 1px solid #e5ddd3;
    margin-bottom: 12px;
    cursor: pointer;
    font-size: 12px;
}

.choice input {
    width: auto;
    margin: 0;
}

.hidden { display: none; }

.row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 15px;
}

.summary-row {
    display: flex;
    justify-content: space-between;
    gap: 10px;
    padding: 13px 0;
    border-bottom: 1px solid #eee7df;
    font-size: 12px;
}

.total { font-weight: 600; font-size: 14px; }

.button {
    width: 100%;
    display: block;
    border: none;
    padding: 16px;
    background: #291a13;
    color: white;
    font-size: 10px;
    letter-spacing: 2px;
    cursor: pointer;
    margin-top: 20px;
}

.button:hover { background: #a77b3d; }

.message {
    padding: 14px;
    margin-bottom: 20px;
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
}

@media(max-width: 800px) {
    .checkout-layout { grid-template-columns: 1fr; }
    .row { grid-template-columns: 1fr; }
    nav { gap: 12px; font-size: 10px; }
}
</style>
</head>

<body>

<div class="topbar">DISCOVER YOUR SIGNATURE SCENT</div>

<header>
    <a href="<?= e($baseUrl . '/index.php'); ?>" class="logo">
        BINTU ÉVORA
        <small>FRAGRANCES</small>
    </a>

    <nav>
        <a href="<?= e($baseUrl . '/index.php'); ?>">Home</a>
        <a href="<?= e($baseUrl . '/views/products/catalogue.php'); ?>">Collections</a>
        <a href="<?= e($cartUrl); ?>">Shopping Bag</a>
        <?php renderLogoutButton($baseUrl); ?>
    </nav>
</header>

<main class="container">

<h1>Checkout</h1>
<p>Complete your details to place your order.</p>

<?php if ($error): ?>
    <div class="message"><?= e($error); ?></div>
<?php endif; ?>

<div class="checkout-layout">

<form method="POST" action="<?= e($baseUrl . '/controllers/checkout.php'); ?>"
      class="panel" id="checkoutForm">

    <input type="hidden" name="csrf_token"
           value="<?= e(generateCsrfToken()); ?>">
    <?php if ($paystackAvailable): ?>
        <input type="hidden" name="payment_method" value="paystack">
    <?php endif; ?>

    <h2>Customer Information</h2>

    <div class="row">
        <div>
            <label>First Name</label>
            <input type="text" value="<?= e($user['first_name']); ?>" readonly>
        </div>

        <div>
            <label>Last Name</label>
            <input type="text" value="<?= e($user['last_name']); ?>" readonly>
        </div>
    </div>

    <label>Email Address</label>
    <input type="email" value="<?= e($user['email']); ?>" readonly>

    <h2>Fulfilment Method</h2>

    <label class="choice">
        <input type="radio" name="fulfilment_method"
               value="delivery" checked>
        Home Delivery
    </label>

    <label class="choice">
        <input type="radio" name="fulfilment_method"
               value="pickup">
        Physical Pickup
    </label>

    <p style="font-size:11px;color:#887b70;line-height:1.7;">
        Pick up from Nima Market, Accra, between 9:00 AM and 5:00 PM.
    </p>

    <div id="deliveryFields">
        <h2>Delivery Information</h2>

        <label>Recipient Name</label>
        <input type="text" name="recipient_name"
               value="<?= e($user['first_name'] . ' ' . $user['last_name']); ?>"
               maxlength="160">

        <label>Phone Number</label>
        <input type="tel" name="phone"
               value="<?= e($user['phone']); ?>" maxlength="25">

        <label>Address</label>
        <input type="text" name="address_line"
               placeholder="House number, street or area" maxlength="255">

        <div class="row">
            <div>
                <label for="city">City</label>
                <input type="text" id="city" name="city" maxlength="100">
            </div>

            <div>
                <label for="region">Region</label>
                <select id="region" name="region">
                    <option value="">Select your region</option>
                    <?php foreach (DeliveryPolicy::regionFees() as $regionName => $fee): ?>
                        <option value="<?= e($regionName); ?>">
                            <?= e($regionName); ?> - GHS <?= number_format($fee, 2); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <label for="delivery_notes">Location and delivery instructions</label>
        <textarea id="delivery_notes" name="delivery_notes" rows="3"
                  maxlength="500"
                  placeholder="Landmarks, gate details, or directions for the delivery person"></textarea>
        <p style="font-size:11px;color:#887b70;line-height:1.7;">
            Delivery usually takes up to one day, depending on location.
            See our <a href="<?= e($baseUrl . '/views/policies/store_policy.php'); ?>"
                       style="text-decoration:underline;">delivery and returns policy</a>.
        </p>
    </div>

    <h2>Product Payment</h2>
    <p style="font-size:11px;color:#887b70;line-height:1.7;">
        <?php if ($paystackAvailable): ?>
            Products are paid online through Paystack. Secure checkout offers
            card and Mobile Money, including Telecel when enabled and available.
            Available options depend on your Paystack account and transaction.
            Payment is confirmed before the order is processed.
        <?php else: ?>
            Online product payment is temporarily unavailable. Please try again later.
        <?php endif; ?>
    </p>

    <div id="deliveryFeeOptions">
        <h2>When would you like to pay the delivery fee?</h2>
        <label class="choice">
            <input type="radio" name="delivery_fee_timing"
                   value="before_delivery" checked>
            Add the delivery fee to my online payment
        </label>
        <label class="choice">
            <input type="radio" name="delivery_fee_timing"
                   value="on_delivery">
            Pay the delivery fee in cash when my order arrives
        </label>
        <p style="font-size:11px;color:#887b70;line-height:1.7;">
            Products must be paid online. If you choose to pay the delivery fee
            on arrival, only the product subtotal is charged through Paystack;
            the delivery fee is collected separately in cash at delivery.
        </p>
    </div>

    <h2>Order Notes</h2>

    <textarea name="customer_notes" rows="3" maxlength="500"
              placeholder="Anything else we should know about your order?"></textarea>

    <button class="button" type="submit" <?= $paystackAvailable ? '' : 'disabled'; ?>>
        PLACE ORDER
    </button>

</form>

<aside class="panel">

    <h2>Your Order</h2>

    <?php foreach ($items as $item): ?>
        <div class="summary-row">
            <span>
                <?= e($item['product_name']); ?>
                × <?= (int)$item['quantity']; ?>
            </span>

            <span>
                GHS <?= number_format($item['line_total'], 2); ?>
            </span>
        </div>
    <?php endforeach; ?>

    <div class="summary-row">
        <span>Subtotal</span>
        <span>GHS <?= number_format($subtotal, 2); ?></span>
    </div>

    <div class="summary-row">
        <span>Delivery Fee</span>
        <span id="deliveryFeeValue">Select region</span>
    </div>

    <div class="summary-row">
        <span>Order Total</span>
        <span id="orderTotalValue">GHS <?= number_format($subtotal, 2); ?></span>
    </div>

    <div class="summary-row total">
        <span>Pay Online Now</span>
        <span id="payNowValue">GHS <?= number_format($subtotal, 2); ?></span>
    </div>

    <div class="summary-row">
        <span>Delivery Fee Due on Arrival</span>
        <span id="deliveryDueValue">GHS 0.00</span>
    </div>

    <a href="<?= e($cartUrl); ?>"
       style="display:block;margin-top:20px;font-size:11px;text-decoration:underline;">
        Return to shopping bag
    </a>

</aside>

</div>
</main>

<footer>
    © <?= date('Y'); ?> BINTU ÉVORA FRAGRANCES. ALL RIGHTS RESERVED.
</footer>

<script>
const fulfilmentOptions =
    document.querySelectorAll('input[name="fulfilment_method"]');

const deliveryFields = document.getElementById('deliveryFields');
const regionSelect = document.getElementById('region');
const deliveryFeeOptions = document.getElementById('deliveryFeeOptions');
const deliveryFeeTimingOptions =
    document.querySelectorAll('input[name="delivery_fee_timing"]');
const deliveryFeeValue = document.getElementById('deliveryFeeValue');
const orderTotalValue = document.getElementById('orderTotalValue');
const payNowValue = document.getElementById('payNowValue');
const deliveryDueValue = document.getElementById('deliveryDueValue');
const subtotal = <?= json_encode($subtotal, JSON_THROW_ON_ERROR); ?>;
const deliveryFees = <?= json_encode(
    DeliveryPolicy::regionFees(),
    JSON_THROW_ON_ERROR
); ?>;

function updateDeliveryFields() {
    const selected = document.querySelector(
        'input[name="fulfilment_method"]:checked'
    );

    const isDelivery = selected && selected.value === 'delivery';

    deliveryFields.classList.toggle('hidden', !isDelivery);
    deliveryFeeOptions.classList.toggle('hidden', !isDelivery);

    deliveryFields.querySelectorAll('input').forEach(input => {
        input.required = isDelivery;
    });
    regionSelect.required = isDelivery;
    regionSelect.disabled = !isDelivery;
    deliveryFeeTimingOptions.forEach(option => {
        option.required = isDelivery;
        option.disabled = !isDelivery;
    });

    const fee = isDelivery ? deliveryFees[regionSelect.value] : 0;
    const feeAmount = fee === undefined ? 0 : Number(fee);
    const selectedTiming = document.querySelector(
        'input[name="delivery_fee_timing"]:checked'
    );
    const payFeeNow = !isDelivery ||
        !selectedTiming ||
        selectedTiming.value === 'before_delivery';
    const amountToPayNow = subtotal + (payFeeNow ? feeAmount : 0);

    deliveryFeeValue.textContent = fee === undefined
        ? (isDelivery ? 'Select region' : 'GHS 0.00')
        : 'GHS ' + feeAmount.toFixed(2);
    orderTotalValue.textContent = 'GHS ' +
        (subtotal + feeAmount).toFixed(2);
    payNowValue.textContent = 'GHS ' + amountToPayNow.toFixed(2);
    deliveryDueValue.textContent = 'GHS ' +
        (isDelivery && !payFeeNow ? feeAmount : 0).toFixed(2);
}

fulfilmentOptions.forEach(option => {
    option.addEventListener('change', updateDeliveryFields);
});
regionSelect.addEventListener('change', updateDeliveryFields);
deliveryFeeTimingOptions.forEach(option => {
    option.addEventListener('change', updateDeliveryFields);
});

updateDeliveryFields();
</script>

</body>
</html>
