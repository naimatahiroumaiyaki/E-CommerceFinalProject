
<?php

class Review
{
    private mysqli $conn;

    public function __construct(mysqli $db)
    {
        $this->conn = $db;
    }

    // Get purchased products that the customer has not reviewed.
    public function getEligibleOrderItems(int $userId): mysqli_result
    {
        $sql = "
            SELECT
                oi.order_item_id,
                oi.product_id,
                oi.product_name_snapshot,
                o.order_number,
                o.created_at
            FROM fp_order_items oi
            JOIN fp_orders o ON o.order_id = oi.order_id
            LEFT JOIN fp_reviews r
                ON r.order_item_id = oi.order_item_id
            WHERE o.user_id = ?
              AND o.order_status = 'completed'
              AND r.review_id IS NULL
            ORDER BY o.created_at DESC
        ";

        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $userId);
        $stmt->execute();

        $result = $stmt->get_result();
        $stmt->close();

        return $result;
    }

    // Save a review after verifying that the order item belongs to the customer.
    public function submitReview(
        int $userId,
        int $orderItemId,
        int $rating,
        string $reviewText
    ): bool {
        if ($rating < 1 || $rating > 5) {
            return false;
        }

        $check = $this->conn->prepare("
            SELECT oi.product_id
            FROM fp_order_items oi
            JOIN fp_orders o ON o.order_id = oi.order_id
            WHERE oi.order_item_id = ?
              AND o.user_id = ?
              AND o.order_status = 'completed'
        ");

        $check->bind_param("ii", $orderItemId, $userId);
        $check->execute();

        $item = $check->get_result()->fetch_assoc();
        $check->close();

        if (!$item) {
            return false;
        }

        $productId = (int) $item['product_id'];

        try {
            $stmt = $this->conn->prepare("
                INSERT INTO fp_reviews
                    (user_id, product_id, order_item_id, rating, review_text,
                     moderation_status)
                VALUES (?, ?, ?, ?, ?, 'published')
            ");

            $stmt->bind_param(
                "iiiis",
                $userId,
                $productId,
                $orderItemId,
                $rating,
                $reviewText
            );

            $stmt->execute();
            $stmt->close();

            return true;

        } catch (mysqli_sql_exception $e) {
            if ($e->getCode() === 1062) {
                return false;
            }

            throw $e;
        }
    }

    public function updateCustomerReview(
        int $userId,
        int $reviewId,
        int $rating,
        string $reviewText
    ): bool {
        $stmt = $this->conn->prepare("
            UPDATE fp_reviews
            SET rating = ?, review_text = ?
            WHERE review_id = ? AND user_id = ?
        ");
        $stmt->bind_param("isii", $rating, $reviewText, $reviewId, $userId);
        $stmt->execute();
        $changed = $stmt->affected_rows;
        $stmt->close();

        if ($changed > 0) {
            return true;
        }

        $check = $this->conn->prepare("
            SELECT review_id
            FROM fp_reviews
            WHERE review_id = ? AND user_id = ?
            LIMIT 1
        ");
        $check->bind_param("ii", $reviewId, $userId);
        $check->execute();
        $exists = $check->get_result()->fetch_assoc() !== null;
        $check->close();

        return $exists;
    }

    public function deleteCustomerReview(int $userId, int $reviewId): bool
    {
        $stmt = $this->conn->prepare("
            DELETE FROM fp_reviews
            WHERE review_id = ? AND user_id = ?
        ");
        $stmt->bind_param("ii", $reviewId, $userId);
        $stmt->execute();
        $deleted = $stmt->affected_rows === 1;
        $stmt->close();

        return $deleted;
    }

    // Get published reviews for a product.
    public function getProductReviews(int $productId): mysqli_result
    {
        $stmt = $this->conn->prepare("
            SELECT
                r.rating,
                r.review_text,
                r.created_at,
                u.first_name,
                u.last_name
            FROM fp_reviews r
            JOIN fp_users u ON u.user_id = r.user_id
            WHERE r.product_id = ?
              AND r.moderation_status = 'published'
            ORDER BY r.created_at DESC
        ");

        $stmt->bind_param("i", $productId);
        $stmt->execute();

        $result = $stmt->get_result();
        $stmt->close();

        return $result;
    }

    // Get reviews submitted by a particular customer.
    public function getCustomerReviews(int $userId): mysqli_result
    {
        $stmt = $this->conn->prepare("
            SELECT
                r.review_id,
                r.rating,
                r.review_text,
                r.moderation_status,
                r.created_at,
                p.product_name,
                o.order_number
            FROM fp_reviews r
            JOIN fp_products p ON p.product_id = r.product_id
            JOIN fp_order_items oi ON oi.order_item_id = r.order_item_id
            JOIN fp_orders o ON o.order_id = oi.order_id
            WHERE r.user_id = ?
            ORDER BY r.created_at DESC, r.review_id DESC
        ");

        $stmt->bind_param("i", $userId);
        $stmt->execute();

        $result = $stmt->get_result();
        $stmt->close();

        return $result;
    }
}
