<?php

class ReviewController
{
    private mysqli $connection;

    public function __construct(mysqli $connection)
    {
        $this->connection = $connection;
    }

    public function list(string $status = 'all'): array
    {
        $statuses = ['pending', 'published', 'hidden'];
        if (in_array($status, $statuses, true)) {
            $stmt = $this->connection->prepare(
                "SELECT r.review_id, r.rating, r.review_text,
                        r.moderation_status, r.created_at,
                        p.product_name, u.first_name, u.last_name
                 FROM fp_reviews r
                 JOIN fp_products p ON p.product_id = r.product_id
                 JOIN fp_users u ON u.user_id = r.user_id
                 WHERE r.moderation_status = ?
                 ORDER BY r.created_at DESC LIMIT 300"
            );
            $stmt->bind_param('s', $status);
            $stmt->execute();
            $reviews = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmt->close();
            return $reviews;
        }

        $result = $this->connection->query(
            "SELECT r.review_id, r.rating, r.review_text,
                    r.moderation_status, r.created_at,
                    p.product_name, u.first_name, u.last_name
             FROM fp_reviews r
             JOIN fp_products p ON p.product_id = r.product_id
             JOIN fp_users u ON u.user_id = r.user_id
             ORDER BY r.created_at DESC LIMIT 300"
        );

        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public function find(int $reviewId): ?array
    {
        $stmt = $this->connection->prepare(
            "SELECT r.review_id, r.rating, r.review_text,
                    r.moderation_status, r.created_at,
                    p.product_id, p.product_name,
                    u.user_id, u.first_name, u.last_name, u.email,
                    oi.order_item_id, o.order_id, o.order_number
             FROM fp_reviews r
             JOIN fp_products p ON p.product_id = r.product_id
             JOIN fp_users u ON u.user_id = r.user_id
             JOIN fp_order_items oi ON oi.order_item_id = r.order_item_id
             JOIN fp_orders o ON o.order_id = oi.order_id
             WHERE r.review_id = ? LIMIT 1"
        );
        $stmt->bind_param('i', $reviewId);
        $stmt->execute();
        $review = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        return $review ?: null;
    }

    public function moderate(int $reviewId, string $status): void
    {
        if (!in_array($status, ['pending', 'published', 'hidden'], true)) {
            throw new DomainException('Select a valid moderation status.');
        }

        $stmt = $this->connection->prepare(
            "UPDATE fp_reviews SET moderation_status = ? WHERE review_id = ?"
        );
        $stmt->bind_param('si', $status, $reviewId);
        $stmt->execute();
        $changed = $stmt->affected_rows;
        $stmt->close();

        if ($changed === 0 && $this->find($reviewId) === null) {
            throw new DomainException('The selected review could not be found.');
        }
    }

    public function delete(int $reviewId): void
    {
        $stmt = $this->connection->prepare(
            "DELETE FROM fp_reviews WHERE review_id = ?"
        );
        $stmt->bind_param('i', $reviewId);
        $stmt->execute();
        $deleted = $stmt->affected_rows === 1;
        $stmt->close();

        if (!$deleted) {
            throw new DomainException('The selected review could not be found.');
        }
    }
}