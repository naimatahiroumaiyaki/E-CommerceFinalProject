<?php

class PaymentController
{
    private mysqli $connection;

    public function __construct(mysqli $connection)
    {
        $this->connection = $connection;
    }

    public function list(?string $status = null): array
    {
        if ($status !== null && $status !== '') {
            $stmt = $this->connection->prepare(
                "SELECT p.payment_id, p.order_id, p.amount, p.currency,
                        p.payment_method, p.payment_status, p.payment_gateway,
                        p.gateway_reference, p.created_at, o.order_number,
                        u.first_name, u.last_name, u.email
                 FROM fp_payments p
                 JOIN fp_orders o ON o.order_id = p.order_id
                 JOIN fp_users u ON u.user_id = o.user_id
                 WHERE p.payment_status = ?
                 ORDER BY p.created_at DESC LIMIT 300"
            );
            $stmt->bind_param('s', $status);
            $stmt->execute();
            $payments = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmt->close();
            return $payments;
        }

        $result = $this->connection->query(
            "SELECT p.payment_id, p.order_id, p.amount, p.currency,
                    p.payment_method, p.payment_status, p.payment_gateway,
                    p.gateway_reference, p.created_at, o.order_number,
                    u.first_name, u.last_name, u.email
             FROM fp_payments p
             JOIN fp_orders o ON o.order_id = p.order_id
             JOIN fp_users u ON u.user_id = o.user_id
             ORDER BY p.created_at DESC LIMIT 300"
        );

        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public function find(int $paymentId): ?array
    {
        $stmt = $this->connection->prepare(
            "SELECT p.payment_id, p.order_id, p.payment_gateway,
                    p.gateway_reference, p.amount, p.currency,
                    p.payment_method, p.payment_status, p.paid_at,
                    p.created_at, o.order_number, o.order_status,
                    u.first_name, u.last_name, u.email
             FROM fp_payments p
             JOIN fp_orders o ON o.order_id = p.order_id
             JOIN fp_users u ON u.user_id = o.user_id
             WHERE p.payment_id = ? LIMIT 1"
        );
        $stmt->bind_param('i', $paymentId);
        $stmt->execute();
        $payment = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        return $payment ?: null;
    }

    public function updateStatus(
        int $paymentId,
        string $newStatus,
        string $reference
    ): void {
        if (!in_array($newStatus, ['successful', 'failed', 'cancelled', 'refunded'], true)) {
            throw new DomainException('Select a valid payment status.');
        }
        if (mb_strlen($reference, 'UTF-8') > 150) {
            throw new DomainException('The payment reference is too long.');
        }

        $this->connection->begin_transaction();

        try {
            $stmt = $this->connection->prepare(
                "SELECT order_id, payment_gateway
                 FROM fp_payments WHERE payment_id = ?"
            );
            $stmt->bind_param('i', $paymentId);
            $stmt->execute();
            $paymentReference = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$paymentReference) {
                throw new DomainException('The selected payment could not be found.');
            }
            if ($paymentReference['payment_gateway'] === 'paystack') {
                throw new DomainException(
                    'Paystack payment outcomes are verified automatically and cannot be changed here.'
                );
            }
            if (
                $paymentReference['payment_gateway'] === 'cash_on_delivery' &&
                $newStatus !== 'successful'
            ) {
                throw new DomainException(
                    'A delivery fee can only be confirmed after it is collected.'
                );
            }

            $orderId = (int) $paymentReference['order_id'];
            $orderStmt = $this->connection->prepare(
                "SELECT order_status FROM fp_orders WHERE order_id = ? FOR UPDATE"
            );
            $orderStmt->bind_param('i', $orderId);
            $orderStmt->execute();
            $parentOrder = $orderStmt->get_result()->fetch_assoc();
            $orderStmt->close();

            if (!$parentOrder) {
                throw new DomainException('The order linked to this payment could not be found.');
            }

            $paymentStmt = $this->connection->prepare(
                "SELECT payment_status FROM fp_payments
                 WHERE payment_id = ? FOR UPDATE"
            );
            $paymentStmt->bind_param('i', $paymentId);
            $paymentStmt->execute();
            $payment = $paymentStmt->get_result()->fetch_assoc();
            $paymentStmt->close();
            if (!$payment) {
                throw new DomainException('The selected payment could not be found.');
            }

            $current = $payment['payment_status'];
            $allowed = [
                'pending' => ['successful', 'failed', 'cancelled'],
                'successful' => ['refunded'],
                'failed' => [],
                'cancelled' => [],
                'refunded' => []
            ];
            if ($current !== $newStatus &&
                !in_array($newStatus, $allowed[$current] ?? [], true)) {
                throw new DomainException(
                    'That payment status transition is not allowed.'
                );
            }
            if (
                $paymentReference['payment_gateway'] === 'cash_on_delivery' &&
                $newStatus === 'successful' &&
                $current !== 'successful'
            ) {
                if ($parentOrder['order_status'] !== 'completed') {
                    throw new DomainException(
                        'Confirm the delivery-fee cash payment only after delivery is recorded as completed.'
                    );
                }

                $productPayment = $this->connection->prepare(
                    "SELECT COUNT(*) AS successful_count
                     FROM fp_payments
                     WHERE order_id = ?
                       AND payment_gateway = 'paystack'
                       AND payment_status = 'successful'"
                );
                $productPayment->bind_param('i', $orderId);
                $productPayment->execute();
                $productPaid = (int) $productPayment
                    ->get_result()->fetch_assoc()['successful_count'] > 0;
                $productPayment->close();

                if (!$productPaid) {
                    throw new DomainException(
                        'The product payment must be successful before confirming the delivery fee.'
                    );
                }
            }
            if (
                $newStatus === 'successful' &&
                in_array($parentOrder['order_status'], ['cancelled', 'refunded'], true)
            ) {
                throw new DomainException(
                    'A cancelled or refunded order cannot be marked as successfully paid.'
                );
            }

            $referenceValue = $reference === '' ? null : $reference;
            $paidAt = $newStatus === 'successful' ? gmdate('Y-m-d H:i:s') : null;
            $update = $this->connection->prepare(
                "UPDATE fp_payments
                 SET payment_status = ?,
                     gateway_reference = COALESCE(?, gateway_reference),
                     paid_at = CASE WHEN ? = 'successful'
                                    THEN COALESCE(paid_at, ?) ELSE paid_at END
                 WHERE payment_id = ?"
            );
            $update->bind_param(
                'ssssi',
                $newStatus,
                $referenceValue,
                $newStatus,
                $paidAt,
                $paymentId
            );
            $update->execute();
            $update->close();

            if ($newStatus === 'successful') {
                $orderUpdate = $this->connection->prepare(
                    "UPDATE fp_orders SET order_status = 'paid'
                     WHERE order_id = ? AND order_status = 'pending_payment'"
                );
                $orderUpdate->bind_param('i', $orderId);
                $orderUpdate->execute();
                $orderUpdate->close();
            } elseif ($newStatus === 'refunded') {
                $orderUpdate = $this->connection->prepare(
                    "UPDATE fp_orders SET order_status = 'refunded'
                     WHERE order_id = ? AND order_status NOT IN ('cancelled', 'refunded')"
                );
                $orderUpdate->bind_param('i', $orderId);
                $orderUpdate->execute();
                $orderUpdate->close();
            }

            $this->connection->commit();
        } catch (Throwable $exception) {
            $this->connection->rollback();
            throw $exception;
        }
    }
}