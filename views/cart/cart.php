/*
 * AI Contribution: 50%
 * Independent Contribution: 50%
 *
 * AI-assisted sections:
 * - Assistance with cart synchronization and session management.
 * - Debugging SQL queries and stock quantity validation.
 * - Assistance with wholesale pricing calculations and cart totals.
 * - Guidance on CSRF protection and database error handling.
 * - Assistance with responsive CSS styling.
 *
 * Independently developed:
 * - Shopping cart requirements and page structure.
 * - Product display and quantity adjustment interface.
 * - Order summary and checkout navigation.
 */
<?php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../includes/customer_cart.php';
require_once __DIR__ . '/../../includes/logout_button.php';

$baseUrl = rtrim(APP_BASE_URL, '/');
$catalogueUrl = $baseUrl . '/views/products/catalogue.php';
$cartActionUrl = $baseUrl . '/controllers/cart.php';

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function cartImage($path, $baseUrl) {
    $path = trim((string)$path);

    if ($path === '') return '';

    if (preg_match('#^https?://#i', $path)) return $path;

    return $baseUrl . '/' . ltrim($path, '/');
}

if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$message = '';
$error = '';

if (!empty($_SESSION['flash_message'])) {
    $message = (string) $_SESSION['flash_message'];
    $messageType = $_SESSION['flash_type'] ?? 'success';
    unset($_SESSION['flash_message'], $_SESSION['flash_type']);
}

// Load current product information from the database.
$items = [];
$subtotal = 0;
$databaseError = '';

if (!empty($_SESSION['user_id'])) {
    try {
        $cartDatabase = new Database();
        synchronizeCustomerCart($cartDatabase->getConnection());
    } catch (Throwable $exception) {
        error_log('Persistent cart load error: ' . $exception->getMessage());
        $databaseError = 'Unable to load your cart. Please try again.';
    }
}

$isWholesale = $databaseError === ''
    && ($_SESSION['customer_type'] ?? '') === 'wholesale'
    && ($_SESSION['wholesale_status'] ?? '') === 'approved';

if (!empty($_SESSION['cart']) && $databaseError === '') {
    try {
        $database = new Database();
        $connection = $database->getConnection();

        $stmt = $connection->prepare(
            "SELECT p.product_id, p.product_name, p.retail_price,
                    p.stock_quantity, p.image_path, b.brand_name
             FROM fp_products p
             JOIN fp_categories c ON c.category_id = p.category_id
             LEFT JOIN fp_brands b ON p.brand_id = b.brand_id
             WHERE p.product_id = ? AND p.is_active = 1 AND c.is_active = 1
             LIMIT 1"
        );

        foreach ($_SESSION['cart'] as $id => $quantity) {
            $id = (int)$id;
            $quantity = (int)$quantity;

            $stmt->bind_param('i', $id);
            $stmt->execute();

            $product = $stmt->get_result()->fetch_assoc();

            if (!$product) {
                unset($_SESSION['cart'][$id]);
                continue;
            }

            // Prevent cart quantities from exceeding current stock.
            $stock = (int)$product['stock_quantity'];

            if ($stock < 1) {
                unset($_SESSION['cart'][$id]);
                continue;
            }

            if ($quantity > $stock) {
                $quantity = $stock;
                $_SESSION['cart'][$id] = $stock;
            }

            $unitPrice = (float) $product['retail_price'];

            if ($isWholesale) {
                $priceStmt = $connection->prepare(
                    "SELECT unit_price
                     FROM fp_wholesale_prices
                     WHERE product_id = ? AND minimum_quantity <= ?
                     ORDER BY minimum_quantity DESC
                     LIMIT 1"
                );
                $priceStmt->bind_param('ii', $id, $quantity);
                $priceStmt->execute();
                $wholesalePrice = $priceStmt->get_result()->fetch_assoc();
                $priceStmt->close();

                if ($wholesalePrice) {
                    $unitPrice = min(
                        (float) $wholesalePrice['unit_price'],
                        $unitPrice
                    );
                }
            }

            $product['quantity'] = $quantity;
            $product['unit_price'] = $unitPrice;
            $product['line_total'] = $quantity * $unitPrice;

            $subtotal += $product['line_total'];
            $items[] = $product;
        }

        $stmt->close();

    } catch (Throwable $exception) {
        error_log('Cart error: ' . $exception->getMessage());
        $databaseError = 'Unable to load your cart. Please try again.';
    }
}

$cartCount = array_sum($_SESSION['cart']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shopping Bag | Bintu Évora Fragrances</title>

    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;500;600;700&family=Montserrat:wght@400;500;600&display=swap" rel="stylesheet">

    <style>
        * { box-sizing: border-box; }

        body {
            margin: 0;
            background: #f8f5f0;
            color: #2c211c;
            font-family: 'Montserrat', sans-serif;
        }

        a { text-decoration: none; color: inherit; }

        .topbar {
            background: #211510;
            color: #e9d7b0;
            padding: 10px;
            text-align: center;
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

        nav a:hover { color: #a77b3d; }

        .container {
            max-width: 1100px;
            margin: 50px auto;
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

        .message {
            padding: 13px;
            margin-bottom: 20px;
            background: #e8f0e7;
            color: #426b47;
            font-size: 12px;
        }

        .error {
            background: #f4e6e3;
            color: #963e35;
        }

        .cart-layout {
            display: grid;
            grid-template-columns: 1fr 320px;
            gap: 35px;
            align-items: start;
        }

        .cart-items, .summary {
            background: white;
            padding: 25px;
        }

        .cart-item {
            display: grid;
            grid-template-columns: 115px 1fr auto;
            gap: 20px;
            padding: 20px 0;
            border-bottom: 1px solid #eee7df;
            align-items: center;
        }

        .cart-item img {
            width: 115px;
            height: 125px;
            object-fit: contain;
            background: #f4f0e9;
            padding: 10px;
        }

        .placeholder {
            width: 115px;
            height: 125px;
            background: #f4f0e9;
            display: grid;
            place-items: center;
            color: #9b8b7d;
            font: 16px 'Cormorant Garamond', serif;
        }

        .brand {
            color: #a77b3d;
            font-size: 10px;
            letter-spacing: 2px;
            text-transform: uppercase;
        }

        .product-name {
            font: 22px 'Cormorant Garamond', serif;
            margin: 7px 0;
        }

        .unit-price {
            font-size: 12px;
            color: #887b70;
        }

        .quantity {
            width: 65px;
            padding: 9px;
            border: 1px solid #d8cec1;
        }

        .line-total {
            font-size: 13px;
            font-weight: 600;
            margin-top: 10px;
        }

        .remove {
            display: block;
            margin-top: 12px;
            background: none;
            border: none;
            padding: 0;
            color: #9b574c;
            font-size: 11px;
            cursor: pointer;
            text-decoration: underline;
        }

        .summary h2 {
            font: 25px 'Cormorant Garamond', serif;
            margin-top: 0;
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            padding: 15px 0;
            font-size: 12px;
            border-bottom: 1px solid #eee7df;
        }

        .total {
            font-weight: 600;
            font-size: 14px;
        }

        .button {
            display: block;
            width: 100%;
            padding: 15px;
            background: #291a13;
            color: white;
            border: 0;
            text-align: center;
            font-size: 10px;
            letter-spacing: 2px;
            cursor: pointer;
            margin-top: 20px;
        }

        .button:hover { background: #a77b3d; }

        .secondary {
            background: white;
            color: #291a13;
            border: 1px solid #291a13;
        }

        .empty {
            background: white;
            padding: 55px 20px;
            text-align: center;
        }

        .empty h2 {
            font: 30px 'Cormorant Garamond', serif;
        }

        .empty p {
            font-size: 12px;
            color: #887b70;
        }

        footer {
            margin-top: 80px;
            padding: 30px;
            background: #211510;
            color: #d7c7b5;
            text-align: center;
            font-size: 10px;
            letter-spacing: 1px;
        }

        @media(max-width: 800px) {
            .cart-layout { grid-template-columns: 1fr; }
            .cart-item { grid-template-columns: 85px 1fr; }
            .cart-item img, .placeholder {
                width: 85px;
                height: 105px;
            }
            .item-actions { grid-column: 2; }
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
        <a href="<?= e($catalogueUrl); ?>">Collections</a>
        <a href="<?= e($baseUrl . '/views/cart/cart.php'); ?>">Shopping Bag (<?= (int)$cartCount; ?>)</a>
        <?php if (!empty($_SESSION['user_id'])): ?>
            <?php renderLogoutButton($baseUrl); ?>
        <?php endif; ?>
    </nav>
</header>

<main class="container">

    <h1>My  Bag</h1>
    <p class="subtitle">Review your selected fragrances before checkout.</p>

    <?php if ($message): ?>
        <div class="message <?= ($messageType ?? '') === 'error' ? 'error' : ''; ?>"
             role="<?= ($messageType ?? '') === 'error' ? 'alert' : 'status'; ?>">
            <?= e($message); ?>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="message error"><?= e($error); ?></div>
    <?php endif; ?>

    <?php if ($databaseError): ?>
        <div class="message error"><?= e($databaseError); ?></div>
    <?php endif; ?>

    <?php if (empty($items) && !$databaseError): ?>

        <section class="empty">
            <h2>Your  bag is empty</h2>
            <p>You haven't added any fragrances yet.</p>
            <a class="button" href="<?= e($catalogueUrl); ?>">EXPLORE COLLECTIONS</a>
        </section>

    <?php elseif (!empty($items)): ?>

        <div class="cart-layout">

            <section class="cart-items">

                <form method="POST" action="<?= e($cartActionUrl); ?>">
                    <input type="hidden" name="csrf_token"
                           value="<?= e(generateCsrfToken()); ?>">
                    <input type="hidden" name="action" value="update">

                    <?php foreach ($items as $item): ?>
                        <article class="cart-item">

                            <?php $image = cartImage($item['image_path'], $baseUrl); ?>

                            <?php if ($image): ?>
                                <img src="<?= e($image); ?>"
                                     alt="<?= e($item['product_name']); ?>">
                            <?php else: ?>
                                <div class="placeholder">Bintu Évora</div>
                            <?php endif; ?>

                            <div>
                                <div class="brand">
                                    <?= e($item['brand_name'] ?: 'Bintu Évora Collection'); ?>
                                </div>

                                <div class="product-name">
                                    <?= e($item['product_name']); ?>
                                </div>

                                <div class="unit-price">
                                    GHS <?= number_format((float)$item['unit_price'], 2); ?>
                                    each
                                </div>
                            </div>

                            <div class="item-actions">
                                <label>
                                    <span class="unit-price">Quantity</span><br>
                                    <input
                                        class="quantity"
                                        type="number"
                                        name="quantities[<?= (int)$item['product_id']; ?>]"
                                        value="<?= (int)$item['quantity']; ?>"
                                        min="1"
                                        max="<?= (int)$item['stock_quantity']; ?>"
                                        required
                                    >
                                </label>

                                <div class="line-total">
                                    GHS <?= number_format($item['line_total'], 2); ?>
                                </div>
                            </div>

                        </article>
                    <?php endforeach; ?>

                    <button class="button secondary" type="submit">
                        UPDATE CART
                    </button>
                </form>

                <?php foreach ($items as $item): ?>
                    <form method="POST" action="<?= e($cartActionUrl); ?>"
                          data-confirm="Remove <?= e($item['product_name']); ?> from your shopping bag?">
                        <input type="hidden" name="csrf_token"
                               value="<?= e(generateCsrfToken()); ?>">
                        <input type="hidden" name="action" value="remove">
                        <input type="hidden" name="product_id"
                               value="<?= (int)$item['product_id']; ?>">

                        <button class="remove" type="submit">
                            Remove <?= e($item['product_name']); ?>
                        </button>
                    </form>
                <?php endforeach; ?>

                <a class="button secondary" href="<?= e($catalogueUrl); ?>">
                    CONTINUE SHOPPING
                </a>

            </section>

            <aside class="summary">
                <h2>Order Summary</h2>

                <div class="summary-row">
                    <span>Items (<?= (int)$cartCount; ?>)</span>
                    <span>GHS <?= number_format($subtotal, 2); ?></span>
                </div>

                <div class="summary-row">
                    <span>Delivery</span>
                    <span>Calculated at checkout</span>
                </div>

                <div class="summary-row total">
                    <span>Subtotal</span>
                    <span>GHS <?= number_format($subtotal, 2); ?></span>
                </div>

                <p class="unit-price">
                    Delivery charges will be confirmed during checkout.
                </p>

                <a class="button" href="<?= e($baseUrl . '/views/checkout/checkout.php'); ?>">
                    PROCEED TO CHECKOUT
                </a>
            </aside>

        </div>

    <?php endif; ?>

</main>

<footer>
    © <?= date('Y'); ?> BINTU ÉVORA FRAGRANCES. ALL RIGHTS RESERVED.
</footer>

<script src="<?= e(
    $baseUrl . '/assets/js/app.js?v='
        . filemtime(__DIR__ . '/../../assets/js/app.js')
); ?>" defer></script>

</body>
</html>
