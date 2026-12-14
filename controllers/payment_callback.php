<?php

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../controllers/PaymentController.php';

$baseUrl = rtrim(APP_BASE_URL, '/');
$reference = $_GET['reference'] ?? '';

if (
    !is_string($reference) ||
    !preg_match('/^[A-Za-z0-9.=-]{1,150}$/', $reference)
) {
    $_SESSION['flash_message'] = 'The payment reference is missing or invalid.';
    $_SESSION['flash_type'] = 'error';
    header('Location: ' . $baseUrl . '/views/orders/order_history.php');
    exit;
}

try {
    $connection = (new Database())->getConnection();
    $payments = new PaymentController($connection);
    $payment = $payments->verifyPaystackReturn($reference);

    if (!$payment) {
        throw new DomainException('The payment could not be matched to an order.');
    }

    if (
        !empty($_SESSION['user_id']) &&
        (int) $_SESSION['user_id'] === (int) $payment['user_id']
    ) {
        $_SESSION['last_order_number'] = $payment['order_number'];
        header('Location: ' . $baseUrl . '/views/checkout/confirmation.php');
        exit;
    }

    $_SESSION['flash_message'] =
        'Payment status was checked. Sign in to view your order.';
    $_SESSION['flash_type'] = 'success';
    header('Location: ' . $baseUrl . '/views/auth/login.php');
    exit;
} catch (Throwable $exception) {
    error_log('Paystack callback verification failed: ' . $exception->getMessage());
    $_SESSION['flash_message'] =
        'We could not confirm the payment yet. Check your order history before trying again.';
    $_SESSION['flash_type'] = 'error';
    header('Location: ' . $baseUrl . '/views/orders/order_history.php');
    exit;
}
