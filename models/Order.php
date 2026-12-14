/*
 * AI Contribution: 40%
 * Independent Contribution: 60%
 *
 * AI-assisted sections:
 * - Assistance with complex SQL JOIN and GROUP BY queries.
 * - Debugging prepared statements and parameter binding.
 * - Assistance with order creation and multiple item insertion.
 * - Guidance on secure user-specific order retrieval.
 *
 * Independently developed:
 * - Order model structure and database integration.
 * - Order details and confirmation retrieval methods.
 * - Integration with the website's ordering system.
 */
<?php

class Order
{
    private mysqli $connection;

    public function __construct(mysqli $connection)
    {
        $this->connection = $connection;
    }

    public function listForUser(int $userId): array
    {
        $stmt = $this->connection->prepare(
            "SELECT
                o.order_id, o.order_number, o.order_status,
                o.fulfilment_method, o.subtotal, o.delivery_fee,
                o.total_amount, o.created_at,
                COUNT(oi.order_item_id) AS item_count,
                COALESCE(SUM(oi.quantity), 0) AS total_quantity
             FROM fp_orders o
             LEFT JOIN fp_order_items oi ON oi.order_id = o.order_id
             WHERE o.user_id = ?
             GROUP BY
                o.order_id, o.order_number, o.order_status, o.fulfilment_method,
                o.subtotal, o.delivery_fee, o.total_amount, o.created_at
             ORDER BY o.created_at DESC"
        );
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $orders = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        return $orders;
    }

    public function findForUser(int $orderId, int $userId): ?array
    {
        $stmt = $this->connection->prepare(
            "SELECT order_id, order_number, order_status, fulfilment_method,
                    delivery_address_id, subtotal, delivery_fee, total_amount,
                    customer_notes, created_at
             FROM fp_orders
             WHERE order_id = ? AND user_id = ?
             LIMIT 1"
        );
        $stmt->bind_param('ii', $orderId, $userId);
        $stmt->execute();
        $order = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        return $order ?: null;
    }

    public function findByNumberForUser(string $orderNumber, int $userId): ?array
    {
        $stmt = $this->connection->prepare(
            "SELECT order_id, order_number, order_status, fulfilment_method,
                    delivery_address_id, subtotal, delivery_fee, total_amount,
                    customer_notes, created_at
             FROM fp_orders
             WHERE order_number = ? AND user_id = ?
             LIMIT 1"
        );
        $stmt->bind_param('si', $orderNumber, $userId);
        $stmt->execute();
        $order = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        return $order ?: null;
    }

    public function detailsForUser(int $orderId, int $userId): ?array
    {
        $stmt = $this->connection->prepare(
            "SELECT
                o.order_id, o.order_number, o.order_status,
                o.fulfilment_method, o.delivery_address_id,
                o.subtotal, o.delivery_fee, o.total_amount,
                o.customer_notes, o.created_at,
                a.recipient_name, a.phone, a.address_line, a.city, a.region,
                a.delivery_notes
             FROM fp_orders o
             LEFT JOIN fp_addresses a ON a.address_id = o.delivery_address_id
             WHERE o.order_id = ? AND o.user_id = ?
             LIMIT 1"
        );
        $stmt->bind_param('ii', $orderId, $userId);
        $stmt->execute();
        $order = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        return $order ?: null;
    }

    public function confirmationForUser(string $orderNumber, int $userId): ?array
    {
        $stmt = $this->connection->prepare(
            "SELECT
                o.order_id, o.order_number, o.order_status,
                o.fulfilment_method, o.subtotal, o.delivery_fee,
                o.total_amount, o.created_at,
                a.recipient_name, a.phone, a.address_line, a.city, a.region,
                a.delivery_notes
             FROM fp_orders o
             LEFT JOIN fp_addresses a ON a.address_id = o.delivery_address_id
             WHERE o.order_number = ? AND o.user_id = ?
             LIMIT 1"
        );
        $stmt->bind_param('si', $orderNumber, $userId);
        $stmt->execute();
        $order = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        return $order ?: null;
    }

    public function items(int $orderId): array
    {
        $stmt = $this->connection->prepare(
            "SELECT product_name_snapshot, quantity, unit_price, line_total
             FROM fp_order_items
             WHERE order_id = ?
             ORDER BY order_item_id ASC"
        );
        $stmt->bind_param('i', $orderId);
        $stmt->execute();
        $items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        return $items;
    }

    public function create(array $data): int
    {
        $orderNumber = (string) $data['order_number'];
        $userId = (int) $data['user_id'];
        $fulfilment = (string) $data['fulfilment_method'];
        $addressId = $data['delivery_address_id'] === null
            ? null
            : (int) $data['delivery_address_id'];
        $subtotal = (float) $data['subtotal'];
        $deliveryFee = (float) $data['delivery_fee'];
        $total = (float) $data['total_amount'];
        $notes = (string) $data['customer_notes'];

        $stmt = $this->connection->prepare(
            "INSERT INTO fp_orders
                (order_number, user_id, order_status, fulfilment_method,
                 delivery_address_id, subtotal, delivery_fee, total_amount, customer_notes)
             VALUES (?, ?, 'pending_payment', ?, ?, ?, ?, ?, ?)"
        );
        $stmt->bind_param(
            'sisiddds',
            $orderNumber,
            $userId,
            $fulfilment,
            $addressId,
            $subtotal,
            $deliveryFee,
            $total,
            $notes
        );
        $stmt->execute();
        $orderId = (int) $this->connection->insert_id;
        $stmt->close();

        return $orderId;
    }

    public function addItems(int $orderId, array $items): void
    {
        $stmt = $this->connection->prepare(
            "INSERT INTO fp_order_items
                (order_id, product_id, product_name_snapshot, quantity, unit_price, line_total)
             VALUES (?, ?, ?, ?, ?, ?)"
        );

        foreach ($items as $item) {
            $productId = (int) $item['product_id'];
            $productName = (string) $item['product_name'];
            $quantity = (int) $item['quantity'];
            $unitPrice = (float) $item['unit_price'];
            $lineTotal = (float) $item['line_total'];
            $stmt->bind_param(
                'iisidd',
                $orderId,
                $productId,
                $productName,
                $quantity,
                $unitPrice,
                $lineTotal
            );
            $stmt->execute();
        }

        $stmt->close();
    }
}