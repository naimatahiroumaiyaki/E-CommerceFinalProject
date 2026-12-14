<?php

class DashboardController
{
    private mysqli $connection;

    public function __construct(mysqli $connection)
    {
        $this->connection = $connection;
    }

    public function summary(): array
    {
        $sql = [
            'products' => "SELECT COUNT(*) AS value FROM fp_products WHERE is_active = 1",
            'customers' => "SELECT COUNT(*) AS value FROM fp_users
                            WHERE account_role = 'customer' AND account_status = 'active'",
            'pending_orders' => "SELECT COUNT(*) AS value FROM fp_orders
                                 WHERE order_status = 'pending_payment'",
            'pending_reviews' => "SELECT COUNT(*) AS value FROM fp_reviews
                                  WHERE moderation_status = 'pending'",
            'revenue' => "SELECT COALESCE(SUM(p.amount), 0) AS value
                          FROM fp_payments p
                          JOIN fp_orders o ON o.order_id = p.order_id
                          WHERE p.payment_status = 'successful'
                            AND o.order_status IN
                              ('paid','processing','ready_for_pickup','shipped','completed')",
            'low_stock' => "SELECT COUNT(*) AS value FROM fp_products
                            WHERE is_active = 1 AND stock_quantity <= 5"
        ];
        $summary = [];

        foreach ($sql as $key => $query) {
            $summary[$key] = (float) $this->connection
                ->query($query)->fetch_assoc()['value'];
        }

        $result = $this->connection->query(
            "SELECT o.order_id, o.order_number, o.order_status,
                    o.total_amount, o.created_at, u.first_name, u.last_name
             FROM fp_orders o
             JOIN fp_users u ON u.user_id = o.user_id
             ORDER BY o.created_at DESC LIMIT 8"
        );
        $summary['recent_orders'] = $result->fetch_all(MYSQLI_ASSOC);

        return $summary;
    }
}