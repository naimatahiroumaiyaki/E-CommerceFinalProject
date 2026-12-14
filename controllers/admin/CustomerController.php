<?php

class CustomerController
{
    private mysqli $connection;

    public function __construct(mysqli $connection)
    {
        $this->connection = $connection;
    }

    public function list(string $search = ''): array
    {
        $search = trim($search);
        if ($search !== '') {
            $term = '%' . $search . '%';
            $stmt = $this->connection->prepare(
                "SELECT u.user_id, u.first_name, u.last_name, u.email, u.phone,
                        u.customer_type, u.wholesale_status, u.account_status,
                        u.created_at, COUNT(o.order_id) AS order_count,
                        COALESCE(SUM(o.total_amount), 0) AS lifetime_value
                 FROM fp_users u
                 LEFT JOIN fp_orders o ON o.user_id = u.user_id
                 WHERE u.account_role = 'customer'
                   AND (u.first_name LIKE ? OR u.last_name LIKE ? OR u.email LIKE ?)
                 GROUP BY u.user_id
                 ORDER BY u.created_at DESC LIMIT 300"
            );
            $stmt->bind_param('sss', $term, $term, $term);
            $stmt->execute();
            $customers = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmt->close();
            return $customers;
        }

        $result = $this->connection->query(
            "SELECT u.user_id, u.first_name, u.last_name, u.email, u.phone,
                    u.customer_type, u.wholesale_status, u.account_status,
                    u.created_at, COUNT(o.order_id) AS order_count,
                    COALESCE(SUM(o.total_amount), 0) AS lifetime_value
             FROM fp_users u
             LEFT JOIN fp_orders o ON o.user_id = u.user_id
             WHERE u.account_role = 'customer'
             GROUP BY u.user_id
             ORDER BY u.created_at DESC LIMIT 300"
        );

        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public function find(int $userId): ?array
    {
        $stmt = $this->connection->prepare(
            "SELECT user_id, first_name, last_name, email, phone,
                    customer_type, wholesale_status, account_status, created_at
             FROM fp_users
             WHERE user_id = ? AND account_role = 'customer'
             LIMIT 1"
        );
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $customer = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$customer) {
            return null;
        }

        $orderStmt = $this->connection->prepare(
            "SELECT order_id, order_number, order_status, total_amount, created_at
             FROM fp_orders WHERE user_id = ?
             ORDER BY created_at DESC LIMIT 100"
        );
        $orderStmt->bind_param('i', $userId);
        $orderStmt->execute();
        $customer['orders'] = $orderStmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $orderStmt->close();

        return $customer;
    }

    public function updateStatus(int $userId, string $status, int $adminId): void
    {
        if (!in_array($status, ['active', 'suspended'], true)) {
            throw new DomainException('Select a valid account status.');
        }
        if ($userId === $adminId) {
            throw new DomainException('You cannot change your own administrator account here.');
        }

        $stmt = $this->connection->prepare(
            "UPDATE fp_users SET account_status = ?
             WHERE user_id = ? AND account_role = 'customer'"
        );
        $stmt->bind_param('si', $status, $userId);
        $stmt->execute();
        $changed = $stmt->affected_rows;
        $stmt->close();

        if ($changed === 0 && $this->find($userId) === null) {
            throw new DomainException('The selected customer could not be found.');
        }
    }
}