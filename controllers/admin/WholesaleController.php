<?php

class WholesaleController
{
    private mysqli $connection;

    public function __construct(mysqli $connection)
    {
        $this->connection = $connection;
    }

    public function list(string $status = 'pending'): array
    {
        $valid = ['pending', 'approved', 'rejected', 'all'];
        if (!in_array($status, $valid, true)) {
            $status = 'pending';
        }

        if ($status === 'all') {
            $result = $this->connection->query(
                "SELECT u.user_id, u.first_name, u.last_name, u.email, u.phone,
                        u.wholesale_status,
                        COALESCE(a.business_name, '') AS business_name,
                        COALESCE(a.business_type, '') AS business_type,
                        COALESCE(a.submitted_at, u.created_at) AS submitted_at
                 FROM fp_users u
                 LEFT JOIN fp_wholesale_applications a ON a.user_id = u.user_id
                 WHERE u.account_role = 'customer'
                   AND u.customer_type = 'wholesale'
                 ORDER BY FIELD(u.wholesale_status, 'pending','approved','rejected'),
                          submitted_at DESC"
            );
            return $result->fetch_all(MYSQLI_ASSOC);
        }

        $stmt = $this->connection->prepare(
            "SELECT u.user_id, u.first_name, u.last_name, u.email, u.phone,
                    u.wholesale_status,
                    COALESCE(a.business_name, '') AS business_name,
                    COALESCE(a.business_type, '') AS business_type,
                    COALESCE(a.submitted_at, u.created_at) AS submitted_at
             FROM fp_users u
             LEFT JOIN fp_wholesale_applications a ON a.user_id = u.user_id
             WHERE u.account_role = 'customer'
               AND u.customer_type = 'wholesale'
               AND u.wholesale_status = ?
             ORDER BY submitted_at ASC"
        );
        $stmt->bind_param('s', $status);
        $stmt->execute();
        $applications = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        return $applications;
    }

    public function find(int $userId): ?array
    {
        $stmt = $this->connection->prepare(
            "SELECT u.user_id, u.first_name, u.last_name, u.email, u.phone,
                    u.wholesale_status, u.created_at,
                    a.business_name, a.business_type, a.city, a.region,
                    a.website_social_url, a.estimated_monthly_order_volume,
                    a.application_note,
                    COALESCE(a.submitted_at, u.created_at) AS submitted_at
             FROM fp_users u
             LEFT JOIN fp_wholesale_applications a ON a.user_id = u.user_id
             WHERE u.user_id = ? AND u.account_role = 'customer'
               AND u.customer_type = 'wholesale'
             LIMIT 1"
        );
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $application = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        return $application ?: null;
    }

    public function updateStatus(int $userId, string $status): void
    {
        if (!in_array($status, ['approved', 'rejected'], true)) {
            throw new DomainException('Select approval or rejection.');
        }

        $stmt = $this->connection->prepare(
            "UPDATE fp_users SET wholesale_status = ?
             WHERE user_id = ? AND account_role = 'customer'
               AND customer_type = 'wholesale'
               AND wholesale_status IN ('pending', 'approved', 'rejected')"
        );
        $stmt->bind_param('si', $status, $userId);
        $stmt->execute();
        $matched = $stmt->affected_rows;
        $stmt->close();

        if ($matched === 0 && $this->find($userId) === null) {
            throw new DomainException('The selected wholesale application could not be found.');
        }
    }
}