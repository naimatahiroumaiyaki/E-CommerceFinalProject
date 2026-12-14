<?php

class OrderController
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
                "SELECT o.order_id, o.order_number, o.order_status,
                        o.fulfilment_method, o.total_amount, o.created_at,
                        u.first_name, u.last_name, u.email
                 FROM fp_orders o
                 JOIN fp_users u ON u.user_id = o.user_id
                 WHERE o.order_status = ?
                 ORDER BY o.created_at DESC"
            );
            $stmt->bind_param('s', $status);
            $stmt->execute();
            $orders = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmt->close();
            return $orders;
        }

        $result = $this->connection->query(
            "SELECT o.order_id, o.order_number, o.order_status,
                    o.fulfilment_method, o.total_amount, o.created_at,
                    u.first_name, u.last_name, u.email
             FROM fp_orders o
             JOIN fp_users u ON u.user_id = o.user_id
             ORDER BY o.created_at DESC LIMIT 300"
        );

        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public function find(int $orderId): ?array
    {
        $stmt = $this->connection->prepare(
            "SELECT o.order_id, o.order_number, o.user_id, o.order_status,
                    o.fulfilment_method, o.delivery_address_id, o.subtotal,
                    o.delivery_fee, o.total_amount, o.customer_notes, o.created_at,
                    u.first_name, u.last_name, u.email, u.phone AS account_phone,
                    a.recipient_name, a.phone AS delivery_phone, a.address_line,
                    a.city, a.region, a.delivery_notes
             FROM fp_orders o
             JOIN fp_users u ON u.user_id = o.user_id
             LEFT JOIN fp_addresses a ON a.address_id = o.delivery_address_id
             WHERE o.order_id = ? LIMIT 1"
        );
        $stmt->bind_param('i', $orderId);
        $stmt->execute();
        $order = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$order) {
            return null;
        }

        $itemStmt = $this->connection->prepare(
            "SELECT oi.product_id, oi.product_name_snapshot, oi.quantity,
                    oi.unit_price, oi.line_total
             FROM fp_order_items oi
             WHERE oi.order_id = ? ORDER BY oi.order_item_id"
        );
        $itemStmt->bind_param('i', $orderId);
        $itemStmt->execute();
        $order['items'] = $itemStmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $itemStmt->close();

        $paymentStmt = $this->connection->prepare(
            "SELECT payment_id, payment_gateway, gateway_reference, amount,
                    currency, payment_method, payment_status, paid_at, created_at
             FROM fp_payments WHERE order_id = ?
             ORDER BY created_at DESC, payment_id DESC"
        );
        $paymentStmt->bind_param('i', $orderId);
        $paymentStmt->execute();
        $order['payments'] = $paymentStmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $order['payment'] = $order['payments'][0] ?? null;
        $paymentStmt->close();

        return $order;
    }

    public function statusesFor(array $order): array
    {
        $currentStatus = (string) $order['order_status'];
        $fulfilmentMethod = (string) $order['fulfilment_method'];

        return array_merge(
            [$currentStatus],
            $this->allowedTransitions($currentStatus, $fulfilmentMethod)
        );
    }

    public function updateStatus(int $orderId, string $newStatus, int $adminId): bool
    {
        $statuses = [
            'pending_payment', 'paid', 'processing', 'ready_for_pickup',
            'shipped', 'completed', 'cancelled', 'refunded'
        ];
        if (!in_array($newStatus, $statuses, true)) {
            throw new DomainException('Select a valid order status.');
        }

        $this->connection->begin_transaction();

        try {
            $stmt = $this->connection->prepare(
                "SELECT order_status, order_number, fulfilment_method
                 FROM fp_orders WHERE order_id = ? FOR UPDATE"
            );
            $stmt->bind_param('i', $orderId);
            $stmt->execute();
            $order = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$order) {
                throw new DomainException('The selected order could not be found.');
            }

            $currentStatus = $order['order_status'];
            if (!in_array(
                $newStatus,
                $this->statusesFor($order),
                true
            )) {
                throw new DomainException(
                    'That order status transition is not available. Verify payment first and follow the fulfilment steps.'
                );
            }

            if ($newStatus === $currentStatus) {
                $this->connection->commit();
                return false;
            }

            if ($newStatus === 'cancelled' && $currentStatus !== 'cancelled') {
                if (in_array($currentStatus, ['shipped', 'completed'], true)) {
                    throw new DomainException(
                        'Shipped or completed orders cannot be cancelled; process a refund instead.'
                    );
                }

                $paymentCheck = $this->connection->prepare(
                    "SELECT COUNT(*) AS successful_count
                     FROM fp_payments
                     WHERE order_id = ? AND payment_status = 'successful'"
                );
                $paymentCheck->bind_param('i', $orderId);
                $paymentCheck->execute();
                $successfulPayment = (int) $paymentCheck
                    ->get_result()->fetch_assoc()['successful_count'];
                $paymentCheck->close();

                if ($successfulPayment > 0) {
                    throw new DomainException(
                        'This order has a successful payment. Refund it from Payments; the order will then be marked refunded.'
                    );
                }

                $itemsStmt = $this->connection->prepare(
                    "SELECT product_id, quantity
                     FROM fp_order_items WHERE order_id = ?"
                );
                $itemsStmt->bind_param('i', $orderId);
                $itemsStmt->execute();
                $items = $itemsStmt->get_result()->fetch_all(MYSQLI_ASSOC);
                $itemsStmt->close();

                $stockUpdate = $this->connection->prepare(
                    "UPDATE fp_products
                     SET stock_quantity = stock_quantity + ?
                     WHERE product_id = ?"
                );
                $movement = $this->connection->prepare(
                    "INSERT INTO fp_stock_movements
                        (product_id, admin_user_id, movement_type,
                         quantity_change, reference_note)
                     VALUES (?, ?, 'order_cancelled', ?, ?)"
                );

                try {
                    foreach ($items as $item) {
                        $productId = (int) $item['product_id'];
                        $quantity = (int) $item['quantity'];
                        $stockUpdate->bind_param('ii', $quantity, $productId);
                        $stockUpdate->execute();
                        $note = 'Restock for cancelled order ' . $order['order_number'];
                        $movement->bind_param(
                            'iiis',
                            $productId,
                            $adminId,
                            $quantity,
                            $note
                        );
                        $movement->execute();
                    }
                } finally {
                    $stockUpdate->close();
                    $movement->close();
                }

                $cancelPayments = $this->connection->prepare(
                    "UPDATE fp_payments SET payment_status = 'cancelled'
                     WHERE order_id = ? AND payment_status = 'pending'"
                );
                $cancelPayments->bind_param('i', $orderId);
                $cancelPayments->execute();
                $cancelPayments->close();
            }

            $update = $this->connection->prepare(
                "UPDATE fp_orders SET order_status = ? WHERE order_id = ?"
            );
            $update->bind_param('si', $newStatus, $orderId);
            $update->execute();
            $update->close();
            $this->connection->commit();
            return true;
        } catch (Throwable $exception) {
            $this->connection->rollback();
            throw $exception;
        }
    }

    private function allowedTransitions(
        string $currentStatus,
        string $fulfilmentMethod
    ): array {
        if ($currentStatus === 'pending_payment') {
            return ['cancelled'];
        }
        if ($currentStatus === 'paid') {
            return ['processing'];
        }
        if ($currentStatus === 'processing') {
            return $fulfilmentMethod === 'pickup'
                ? ['ready_for_pickup']
                : ['shipped'];
        }
        if ($currentStatus === 'ready_for_pickup') {
            return ['completed'];
        }
        if ($currentStatus === 'shipped') {
            return ['completed'];
        }

        return [];
    }
}