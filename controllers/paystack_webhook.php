<?php

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/paystack.php';
require_once __DIR__ . '/../controllers/PaymentController.php';
require_once __DIR__ . '/../includes/Logger.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit;
}

$payload = file_get_contents('php://input');
$signature = $_SERVER['HTTP_X_PAYSTACK_SIGNATURE'] ?? '';
if (
    !is_string($payload) ||
    !is_string($signature) ||
    !(new PaystackClient())->hasValidSignature($payload, $signature)
) {
    Logger::security('PAYSTACK_WEBHOOK_SIGNATURE_INVALID');
    http_response_code(401);
    exit;
}

$event = json_decode($payload, true);
if (!is_array($event)) {
    http_response_code(400);
    exit;
}

try {
    (new PaymentController((new Database())->getConnection()))
        ->handlePaystackWebhook($event);
    http_response_code(200);
} catch (Throwable $exception) {
    error_log('Paystack webhook processing failed: ' . $exception->getMessage());
    http_response_code(500);
}
