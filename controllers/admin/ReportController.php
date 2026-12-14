<?php

class ReportController
{
    private mysqli $connection;

    public function __construct(mysqli $connection)
    {
        $this->connection = $connection;
    }

    public function sales(string $from, string $to): array
    {
        [$from, $to] = $this->dateRange($from, $to);
        $stmt = $this->connection->prepare(
            "SELECT DATE(o.created_at) AS report_date,
                    COUNT(*) AS order_count,
                    SUM(o.total_amount) AS gross_total,
                    SUM(CASE WHEN o.order_status IN
                        ('paid','processing','ready_for_pickup','shipped','completed')
                        THEN COALESCE(
                            (SELECT SUM(p.amount)
                             FROM fp_payments p
                             WHERE p.order_id = o.order_id
                               AND p.payment_status = 'successful'),
                            0
                        )
                        ELSE 0 END) AS confirmed_total
             FROM fp_orders o
             WHERE o.created_at >= ? AND o.created_at < DATE_ADD(?, INTERVAL 1 DAY)
               AND o.order_status NOT IN ('cancelled', 'refunded')
             GROUP BY DATE(o.created_at)
             ORDER BY report_date DESC"
        );
        $stmt->bind_param('ss', $from, $to);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        return $rows;
    }

    public function inventory(): array
    {
        $result = $this->connection->query(
            "SELECT p.product_id, p.product_name, p.sku, p.stock_quantity,
                    p.retail_price, c.category_name, p.is_active,
                    (p.stock_quantity * p.retail_price) AS stock_value
             FROM fp_products p
             JOIN fp_categories c ON c.category_id = p.category_id
             ORDER BY p.stock_quantity ASC, p.product_name ASC"
        );

        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public function customers(): array
    {
        $result = $this->connection->query(
            "SELECT u.user_id, u.first_name, u.last_name, u.email,
                    u.customer_type, u.account_status, u.created_at,
                    COUNT(o.order_id) AS order_count,
                    COALESCE(SUM(CASE WHEN o.order_status NOT IN
                        ('cancelled','refunded') THEN o.total_amount ELSE 0 END), 0)
                        AS lifetime_total
             FROM fp_users u
             LEFT JOIN fp_orders o ON o.user_id = u.user_id
             WHERE u.account_role = 'customer'
             GROUP BY u.user_id
             ORDER BY lifetime_total DESC, u.created_at DESC"
        );

        return $result->fetch_all(MYSQLI_ASSOC);
    }

    private function dateRange(string $from, string $to): array
    {
        $fromDate = DateTimeImmutable::createFromFormat('!Y-m-d', $from);
        $toDate = DateTimeImmutable::createFromFormat('!Y-m-d', $to);
        if (
            !$fromDate || !$toDate ||
            $fromDate->format('Y-m-d') !== $from ||
            $toDate->format('Y-m-d') !== $to ||
            $fromDate > $toDate
        ) {
            throw new DomainException('Choose a valid date range.');
        }

        return [$from, $to];
    }
}