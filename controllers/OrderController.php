<?php

require_once __DIR__ . '/../models/Order.php';
require_once __DIR__ . '/PaymentController.php';

class OrderController
{
    private Order $orders;
    private PaymentController $payments;

    public function __construct(mysqli $connection)
    {
        $this->orders = new Order($connection);
        $this->payments = new PaymentController($connection);
    }

    public function history(int $userId): array
    {
        return $this->orders->listForUser($userId);
    }

    public function details(int $orderId, int $userId): ?array
    {
        $order = $this->orders->detailsForUser($orderId, $userId);

        if ($order !== null) {
            $order['items'] = $this->orders->items($orderId);
            $order['payments'] = $this->payments->paymentsForCustomerOrder(
                $orderId,
                $userId
            ) ?? [];
            $order['payment'] = $this->latestPaystack($order['payments']);
            $order['payment_method'] = $order['payment']['payment_method'] ?? null;
            $order['payment_status'] = $order['payment']['payment_status'] ?? null;
        }

        return $order;
    }

    public function confirmation(string $orderNumber, int $userId): ?array
    {
        $order = $this->orders->confirmationForUser($orderNumber, $userId);

        if ($order !== null) {
            $order['items'] = $this->orders->items((int) $order['order_id']);
            $order['payments'] = $this->payments->paymentsForCustomerOrder(
                (int) $order['order_id'],
                $userId
            ) ?? [];
            $order['payment'] = $this->latestPaystack($order['payments']);
            $order['payment_method'] = $order['payment']['payment_method'] ?? null;
            $order['payment_status'] = $order['payment']['payment_status'] ?? null;
        }

        return $order;
    }

    private function latestPaystack(array $payments): ?array
    {
        foreach ($payments as $payment) {
            if ($payment['payment_gateway'] === 'paystack') {
                return $payment;
            }
        }

        return null;
    }
}