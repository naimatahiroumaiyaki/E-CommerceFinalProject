<?php

require_once __DIR__ . '/../models/Order.php';
require_once __DIR__ . '/../models/Payment.php';
require_once __DIR__ . '/../services/PaystackClient.php';

class PaymentController
{
    private mysqli $connection;
    private Order $orders;
    private Payment $payments;
    private PaystackClient $paystack;

    public function __construct(mysqli $connection)
    {
        $this->connection = $connection;
        $this->orders = new Order($connection);
        $this->payments = new Payment($connection);
        $this->paystack = new PaystackClient();
    }

    public function paymentsForCustomerOrder(int $orderId, int $userId): ?array
    {
        if ($this->orders->findForUser($orderId, $userId) === null) {
            return null;
        }

        return $this->payments->allForOrder($orderId);
    }

    public function verifyPaystackReturn(string $reference): ?array
    {
        $transaction = $this->paystack->verify($reference);
        if (($transaction['reference'] ?? '') !== $reference) {
            throw new DomainException('The payment reference could not be verified.');
        }

        if (($transaction['status'] ?? '') === 'success') {
            $payment = $this->payments->markPaystackSuccessful($transaction);
        } else {
            $payment = $this->payments->markPaystackFailed($transaction);
        }

        return $payment ?? $this->payments->findByReference($reference);
    }

    public function handlePaystackWebhook(array $event): void
    {
        if (($event['event'] ?? '') !== 'charge.success') {
            return;
        }

        $transaction = $event['data'] ?? null;
        if (!is_array($transaction)) {
            throw new DomainException('The payment notification is invalid.');
        }

        $this->payments->markPaystackSuccessful($transaction);
    }

    public function retryPaystackPayment(int $orderId, int $userId): string
    {
        $this->connection->begin_transaction();

        try {
            $stmt = $this->connection->prepare(
                "SELECT o.order_number, o.order_status, o.subtotal,
                        o.total_amount, u.email,
                        (SELECT COUNT(*)
                         FROM fp_payments delivery_payment
                         WHERE delivery_payment.order_id = o.order_id
                           AND delivery_payment.payment_gateway = 'cash_on_delivery')
                            AS delivery_fee_on_receipt
                 FROM fp_orders o
                 JOIN fp_users u ON u.user_id = o.user_id
                 WHERE o.order_id = ? AND o.user_id = ?
                   AND u.account_status = 'active'
                 FOR UPDATE"
            );
            $stmt->bind_param('ii', $orderId, $userId);
            $stmt->execute();
            $order = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$order || $order['order_status'] !== 'pending_payment') {
                throw new DomainException('This order is not awaiting payment.');
            }

            $paymentStmt = $this->connection->prepare(
                "SELECT payment_gateway, payment_status
                 FROM fp_payments
                 WHERE order_id = ? AND payment_gateway = 'paystack'
                 ORDER BY created_at DESC, payment_id DESC
                 LIMIT 1
                 FOR UPDATE"
            );
            $paymentStmt->bind_param('i', $orderId);
            $paymentStmt->execute();
            $previousPayment = $paymentStmt->get_result()->fetch_assoc();
            $paymentStmt->close();

            if (
                !$previousPayment ||
                $previousPayment['payment_gateway'] !== 'paystack' ||
                !in_array(
                    $previousPayment['payment_status'],
                    ['failed', 'cancelled'],
                    true
                )
            ) {
                throw new DomainException(
                    'This order does not have a failed online payment to retry.'
                );
            }

            $reference = 'BEV-' . strtoupper(bin2hex(random_bytes(16)));
            $amountToCharge = (float) (
                (int) $order['delivery_fee_on_receipt'] > 0
                    ? $order['subtotal']
                    : $order['total_amount']
            );
            $this->payments->createPending(
                $orderId,
                $amountToCharge,
                'mobile_money',
                'paystack',
                $reference
            );
            $authorizationUrl = $this->paystack->initialize(
                (string) $order['email'],
                $amountToCharge,
                $reference,
                rtrim(APP_BASE_URL, '/') . '/controllers/payment_callback.php',
                [
                    'order_number' => $order['order_number'],
                    'user_id' => $userId
                ]
            );

            $this->connection->commit();
            return $authorizationUrl;
        } catch (Throwable $exception) {
            $this->connection->rollback();
            throw $exception;
        }
    }
}