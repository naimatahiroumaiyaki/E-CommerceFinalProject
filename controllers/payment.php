<?php

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/PaymentController.php';

$baseUrl = rtrim(APP_BASE_URL, '/');
$orderHistoryUrl = $baseUrl . '/views/orders/order_history.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . $orderHistoryUrl);
    exit;
}

if (empty($_SESSION['user_id'])) {
    header('Location: ' . $baseUrl . '/views/auth/login.php');
    exit;
}

if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
    $_SESSION['flash_message'] =
        'Your session has expired. Please refresh and try again.';
    $_SESSION['flash_type'] = 'error';
    header('Location: ' . $orderHistoryUrl);
    exit;
}

$orderId = filter_var($_POST['order_id'] ?? null, FILTER_VALIDATE_INT);
try {
    if (!$orderId || $orderId < 1) {
        throw new DomainException('Select a valid order.');
    }

    $paymentUrl = (new PaymentController((new Database())->getConnection()))
        ->retryPaystackPayment($orderId, (int) $_SESSION['user_id']);
    header('Location: ' . $paymentUrl);
    exit;
} catch (DomainException $exception) {
    $_SESSION['flash_message'] = $exception->getMessage();
} catch (Throwable $exception) {
    error_log('Paystack payment retry failed: ' . $exception->getMessage());
    $_SESSION['flash_message'] =
        'We could not start the payment. Please try again or contact the store.';
}

$_SESSION['flash_type'] = 'error';
header('Location: ' . $orderHistoryUrl);
exit;
