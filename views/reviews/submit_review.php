/*
 * AI Contribution: 40%
 * Independent Contribution: 60%
 *
 * AI-assisted sections:
 * - Assistance with review submission, editing, and deletion logic.
 * - Debugging CSRF validation and POST request handling.
 * - Guidance on customer review eligibility and controller integration.
 * - Assistance with interactive star ratings and CSS styling.
 *
 * Independently developed:
 * - Customer review form and page layout.
 * - Review management interface and navigation.
 * - Display of submitted reviews and moderation status.
 */
<?php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../controllers/ReviewController.php';

if (empty($_SESSION['user_id'])) {
    header('Location: ' . APP_BASE_URL . '/views/auth/login.php');
    exit;
}

$controller = new ReviewController();
$userId = $controller->requireCustomer();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = $_POST['csrf_token'] ?? '';

    if (!verifyCsrfToken($csrfToken)) {
        $_SESSION['flash_message'] = 'Your session has expired. Please refresh the page and try again.';
        $_SESSION['flash_type'] = 'error';
    } else {
        $action = $_POST['action'] ?? 'submit';
        if (!is_string($action)) {
            $action = '';
        }

        if ($action === 'update') {
            $result = $controller->update($userId, $_POST);
        } elseif ($action === 'delete') {
            $result = $controller->delete($userId, $_POST);
        } elseif ($action === 'submit') {
            $result = $controller->submit($userId, $_POST);
        } else {
            $result = [
                'success' => false,
                'message' => 'Choose a valid review action.'
            ];
        }

        $_SESSION['flash_message'] = $result['message'];
        $_SESSION['flash_type'] = $result['success'] ? 'success' : 'error';
    }

    header('Location: ' . APP_BASE_URL . '/views/reviews/submit_review.php', true, 303);
    exit;
}

$message = (string) ($_SESSION['flash_message'] ?? '');
$messageType = ($_SESSION['flash_type'] ?? '') === 'success' ? 'success' : 'error';
unset($_SESSION['flash_message'], $_SESSION['flash_type']);

$baseUrl = rtrim(APP_BASE_URL, '/');
$eligibleItems = $controller->getEligibleReviews($userId);
$customerReviews = $controller->getCustomerReviews($userId)->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Write a Review | Bintu Évora Fragrances</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f8f5f0;
            color: #302018;
        }

        .container {
            max-width: 750px;
            margin: 55px auto;
            padding: 30px;
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 5px 25px rgba(0,0,0,0.07);
        }

        h1 {
            margin-top: 0;
            color: #563b2b;
        }

        .intro {
            color: #76675d;
            line-height: 1.6;
        }

        label {
            display: block;
            margin: 22px 0 8px;
            font-weight: bold;
        }

        select, textarea {
            width: 100%;
            padding: 13px;
            border: 1px solid #d8cec5;
            border-radius: 7px;
            font-size: 15px;
        }

        textarea {
            min-height: 150px;
            resize: vertical;
        }

        .rating {
            display: flex;
            flex-direction: row-reverse;
            justify-content: flex-end;
            gap: 7px;
        }

        .rating input {
            display: none;
        }

        .rating label {
            margin: 0;
            font-size: 34px;
            color: #c9c0b8;
            cursor: pointer;
        }

        .rating input:checked ~ label,
        .rating label:hover,
        .rating label:hover ~ label {
            color: #c49a45;
        }

        button {
            margin-top: 25px;
            padding: 14px 25px;
            background: #563b2b;
            color: white;
            border: none;
            border-radius: 7px;
            font-size: 15px;
            cursor: pointer;
        }

        button:hover {
            background: #76543d;
        }

        .message {
            padding: 13px;
            border-radius: 7px;
            margin: 20px 0;
        }

        .success {
            background: #e8f4e9;
            color: #276333;
        }

        .error {
            background: #fbeaea;
            color: #9b2929;
        }

        .empty {
            padding: 20px;
            background: #f8f5f0;
            border-radius: 8px;
        }

        .review-navigation {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            margin: 20px 0;
        }

        .review-navigation a {
            display: inline-block;
            padding: 11px 16px;
            border: 1px solid #563b2b;
            border-radius: 7px;
            color: #563b2b;
            font-weight: bold;
            text-decoration: none;
        }

        .review-navigation a:hover {
            background: #563b2b;
            color: #fff;
        }

        .customer-reviews {
            margin-top: 40px;
            border-top: 1px solid #e8dfd7;
            padding-top: 24px;
        }

        .customer-review {
            margin-top: 18px;
            padding: 20px;
            border: 1px solid #e8dfd7;
            border-radius: 8px;
        }

        .customer-review h3 {
            margin: 0 0 8px;
            color: #563b2b;
        }

        .review-status {
            color: #76675d;
            font-size: 14px;
        }

        .review-actions {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 12px;
        }

        .review-actions button {
            margin-top: 12px;
        }

        .delete-review-button {
            background: #9b2929;
        }

        .delete-review-button:hover {
            background: #7d2020;
        }

        @media (max-width: 600px) {
            .container {
                margin: 20px 12px;
                padding: 22px;
            }
        }
    </style>
</head>

<body>

<div class="container">
    <h1>Write a Review</h1>

    <nav class="review-navigation" aria-label="Continue shopping">
        <a href="<?= htmlspecialchars($baseUrl . '/views/products/catalogue.php', ENT_QUOTES, 'UTF-8') ?>">Back to collection</a>
        <a href="<?= htmlspecialchars($baseUrl . '/views/cart/cart.php', ENT_QUOTES, 'UTF-8') ?>">Shopping bag</a>
    </nav>

    <p class="intro">
        Share your experience with a perfume you purchased.
        Reviews are published immediately. You can edit or delete yours later;
        an admin may hide a review that violates the store's guidelines.
    </p>

    <?php if ($message): ?>
        <div class="message <?= htmlspecialchars($messageType) ?>">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>

    <?php if ($eligibleItems->num_rows > 0): ?>

        <form method="POST">
            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars(generateCsrfToken()) ?>"
            >
            <input type="hidden" name="action" value="submit">

            <label for="order_item_id">Select your purchased product</label>

            <select name="order_item_id" id="order_item_id" required>
                <option value="">Choose a product</option>

                <?php while ($item = $eligibleItems->fetch_assoc()): ?>
                    <option value="<?= (int) $item['order_item_id'] ?>">
                        <?= htmlspecialchars($item['product_name_snapshot']) ?>
                        — Order <?= htmlspecialchars($item['order_number']) ?>
                    </option>
                <?php endwhile; ?>
            </select>

            <label>How would you rate this product?</label>

            <div class="rating">
                <?php for ($i = 5; $i >= 1; $i--): ?>
                    <input
                        type="radio"
                        id="star<?= $i ?>"
                        name="rating"
                        value="<?= $i ?>"
                        required
                    >
                    <label for="star<?= $i ?>">★</label>
                <?php endfor; ?>
            </div>

            <label for="review_text">Your review</label>

            <textarea
                name="review_text"
                id="review_text"
                maxlength="5000"
                placeholder="Tell us what you think about this perfume..."
            ></textarea>

            <button type="submit">Submit Review</button>
        </form>

    <?php else: ?>

        <div class="empty">
            You currently have no eligible purchases to review.
        </div>

    <?php endif; ?>

    <section class="customer-reviews">
        <h2>Your reviews</h2>
        <?php if ($customerReviews): ?>
            <?php foreach ($customerReviews as $review): ?>
                <article class="customer-review">
                    <h3><?= htmlspecialchars($review['product_name'], ENT_QUOTES, 'UTF-8') ?></h3>
                    <p class="review-status">
                        Order <?= htmlspecialchars($review['order_number'], ENT_QUOTES, 'UTF-8') ?>
                        · <?= htmlspecialchars(ucfirst($review['moderation_status']), ENT_QUOTES, 'UTF-8') ?>
                    </p>
                    <?php if ($review['moderation_status'] === 'hidden'): ?>
                        <p class="review-status">This review is hidden from the storefront. Editing it will not publish it again.</p>
                    <?php endif; ?>

                    <form method="POST">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(generateCsrfToken(), ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="action" value="update">
                        <input type="hidden" name="review_id" value="<?= (int) $review['review_id'] ?>">

                        <label for="rating-<?= (int) $review['review_id'] ?>">Rating</label>
                        <select name="rating" id="rating-<?= (int) $review['review_id'] ?>" required>
                            <?php for ($rating = 5; $rating >= 1; $rating--): ?>
                                <option value="<?= $rating ?>" <?= (int) $review['rating'] === $rating ? 'selected' : '' ?>>
                                    <?= $rating ?> / 5
                                </option>
                            <?php endfor; ?>
                        </select>

                        <label for="review-text-<?= (int) $review['review_id'] ?>">Your review</label>
                        <textarea
                            name="review_text"
                            id="review-text-<?= (int) $review['review_id'] ?>"
                            maxlength="5000"
                            rows="4"
                        ><?= htmlspecialchars((string) $review['review_text'], ENT_QUOTES, 'UTF-8') ?></textarea>

                        <div class="review-actions">
                            <button type="submit">Save changes</button>
                        </div>
                    </form>

                    <form method="POST" onsubmit="return confirm('Delete this review? You can submit a new one for this purchase later.');">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(generateCsrfToken(), ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="review_id" value="<?= (int) $review['review_id'] ?>">
                        <div class="review-actions">
                            <button class="delete-review-button" type="submit">Delete review</button>
                        </div>
                    </form>
                </article>
            <?php endforeach; ?>
        <?php else: ?>
            <p class="empty">You have not submitted any reviews yet.</p>
        <?php endif; ?>
    </section>
</div>

</body>
</html>
