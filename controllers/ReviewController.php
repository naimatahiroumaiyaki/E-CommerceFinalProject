
<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Review.php';
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/csrf.php';

class ReviewController
{
    private Review $reviewModel;

    public function __construct()
    {
        $database = new Database();
        $this->reviewModel = new Review($database->getConnection());
    }

    // Check whether the customer is logged in.
    public function requireCustomer(): int
    {
        if (empty($_SESSION['user_id'])) {
            header('Location: ' . APP_BASE_URL . '/views/auth/login.php');
            exit;
        }

        return (int) $_SESSION['user_id'];
    }

    // Get products the customer can review.
    public function getEligibleReviews(int $userId): mysqli_result
    {
        return $this->reviewModel->getEligibleOrderItems($userId);
    }

    // Submit a customer's review.
    public function submit(
        int $userId,
        array $data
    ): array {
        $orderItemId = (int) ($data['order_item_id'] ?? 0);
        $rating = filter_var($data['rating'] ?? null, FILTER_VALIDATE_INT);
        $reviewTextInput = $data['review_text'] ?? '';

        if ($orderItemId <= 0) {
            return [
                'success' => false,
                'message' => 'Invalid product selection.'
            ];
        }

        if ($rating === false || $rating < 1 || $rating > 5) {
            return [
                'success' => false,
                'message' => 'Please select a rating between 1 and 5.'
            ];
        }

        if (!is_string($reviewTextInput)) {
            return [
                'success' => false,
                'message' => 'Enter a valid review.'
            ];
        }
        $reviewText = trim($reviewTextInput);

        if (mb_strlen($reviewText) > 5000) {
            return [
                'success' => false,
                'message' => 'Your review is too long.'
            ];
        }

        $success = $this->reviewModel->submitReview(
            $userId,
            $orderItemId,
            $rating,
            $reviewText
        );

        return [
            'success' => $success,
            'message' => $success
                ? 'Your review is published.'
                : 'The review could not be submitted. You may have already reviewed this purchase.'
        ];
    }

    public function update(int $userId, array $data): array
    {
        $reviewId = filter_var($data['review_id'] ?? null, FILTER_VALIDATE_INT);
        $rating = filter_var($data['rating'] ?? null, FILTER_VALIDATE_INT);
        $reviewTextInput = $data['review_text'] ?? '';

        if (!$reviewId || $reviewId < 1) {
            return [
                'success' => false,
                'message' => 'Select a valid review.'
            ];
        }
        if ($rating === false || $rating < 1 || $rating > 5) {
            return [
                'success' => false,
                'message' => 'Please select a rating between 1 and 5.'
            ];
        }
        if (!is_string($reviewTextInput)) {
            return [
                'success' => false,
                'message' => 'Enter a valid review.'
            ];
        }

        $reviewText = trim($reviewTextInput);
        if (mb_strlen($reviewText) > 5000) {
            return [
                'success' => false,
                'message' => 'Your review is too long.'
            ];
        }

        $success = $this->reviewModel->updateCustomerReview(
            $userId,
            (int) $reviewId,
            $rating,
            $reviewText
        );

        return [
            'success' => $success,
            'message' => $success
                ? 'Your review has been updated.'
                : 'That review could not be found or changed.'
        ];
    }

    public function delete(int $userId, array $data): array
    {
        $reviewId = filter_var($data['review_id'] ?? null, FILTER_VALIDATE_INT);
        if (!$reviewId || $reviewId < 1) {
            return [
                'success' => false,
                'message' => 'Select a valid review.'
            ];
        }

        $success = $this->reviewModel->deleteCustomerReview(
            $userId,
            (int) $reviewId
        );

        return [
            'success' => $success,
            'message' => $success
                ? 'Your review has been deleted.'
                : 'That review could not be found or deleted.'
        ];
    }

    // Get published reviews for a product.
    public function getProductReviews(int $productId): mysqli_result
    {
        return $this->reviewModel->getProductReviews($productId);
    }

    // Get reviews submitted by a customer.
    public function getCustomerReviews(int $userId): mysqli_result
    {
        return $this->reviewModel->getCustomerReviews($userId);
    }
}
