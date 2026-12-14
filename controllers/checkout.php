<?php

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/customer_cart.php';
require_once __DIR__ . '/CheckoutController.php';

$checkoutUrl = rtrim(APP_BASE_URL, '/') . '/views/checkout/checkout.php';
$loginUrl = rtrim(APP_BASE_URL, '/') . '/views/auth/login.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . $checkoutUrl);
    exit;
}

if (empty($_SESSION['user_id'])) {
    header('Location: ' . $loginUrl);
    exit;
}

if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
    $_SESSION['checkout_error'] =
        'Your session has expired. Please refresh and try again.';
    header('Location: ' . $checkoutUrl);
    exit;
}

try {
    $database = new Database();
    $connection = $database->getConnection();
    synchronizeCustomerCart($connection);
    $controller = new CheckoutController($connection);
    $result = $controller->placeOrder(
        (int) $_SESSION['user_id'],
        is_array($_SESSION['cart'] ?? null) ? $_SESSION['cart'] : [],
        $_POST
    );

    unset($_SESSION['cart']);
    $_SESSION['last_order_number'] = $result['order_number'];
    if (is_string($result['authorization_url'] ?? null)) {
        header('Location: ' . $result['authorization_url']);
        exit;
    }

    header('Location: ' . rtrim(APP_BASE_URL, '/') . '/views/checkout/confirmation.php');
    exit;
} catch (DomainException $exception) {
    $_SESSION['checkout_error'] = $exception->getMessage();
} catch (Throwable $exception) {
    error_log('Checkout error: ' . $exception->getMessage());
    $_SESSION['checkout_error'] = 'We could not place your order. Please try again.';
}

header('Location: ' . $checkoutUrl);
exit;
