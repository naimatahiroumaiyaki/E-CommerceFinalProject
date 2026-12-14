/*
 * AI Contribution: 30%
 * Independent Contribution: 70%
 *
 * AI-assisted sections:
 * - Assistance with calculating average customer ratings.
 * - Debugging review retrieval and star rating display logic.
 * - Assistance with conditional rendering and responsive CSS styling.
 *
 * Independently developed:
 * - Customer reviews page structure and layout.
 * - Review information and customer feedback display.
 * - Product navigation and review presentation.
 */
<?php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../controllers/ReviewController.php';

$productId = filter_input(INPUT_GET, 'product_id', FILTER_VALIDATE_INT);

if (!$productId || $productId <= 0) {
    http_response_code(400);
    exit('Invalid product.');
}

$controller = new ReviewController();
$reviews = $controller->getProductReviews($productId);

$totalReviews = $reviews->num_rows;
$totalRating = 0;
$reviewList = [];

while ($review = $reviews->fetch_assoc()) {
    $reviewList[] = $review;
    $totalRating += (int) $review['rating'];
}

$averageRating = $totalReviews > 0
    ? round($totalRating / $totalReviews, 1)
    : 0;
$baseUrl = rtrim(APP_BASE_URL, '/');
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Reviews | Bintu Évora Fragrances</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 30px 15px;
            background: #f8f5f0;
            color: #302018;
            font-family: Arial, sans-serif;
        }

        .container {
            max-width: 850px;
            margin: 30px auto;
        }

        h1 {
            color: #563b2b;
            margin-bottom: 8px;
        }

        .summary {
            padding: 20px;
            margin: 25px 0;
            background: #fff;
            border-radius: 10px;
        }

        .average {
            font-size: 30px;
            font-weight: bold;
            color: #a77b32;
        }

        .review {
            background: #fff;
            padding: 22px;
            margin-bottom: 15px;
            border-radius: 10px;
            border: 1px solid #eee5dc;
        }

        .review-header {
            display: flex;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 10px;
        }

        .customer {
            font-weight: bold;
            color: #563b2b;
        }

        .stars {
            color: #c49a45;
            font-size: 19px;
            letter-spacing: 2px;
        }

        .review-text {
            line-height: 1.7;
            color: #65574e;
            margin: 15px 0;
            white-space: pre-wrap;
            overflow-wrap: anywhere;
        }

        .date {
            color: #96877c;
            font-size: 13px;
        }

        .empty {
            padding: 25px;
            background: #fff;
            border-radius: 10px;
            color: #76675d;
        }

        .page-navigation {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            margin: 20px 0;
        }

        .page-navigation a {
            display: inline-block;
            padding: 11px 16px;
            border: 1px solid #563b2b;
            border-radius: 7px;
            color: #563b2b;
            font-weight: bold;
            text-decoration: none;
        }

        .page-navigation a:hover {
            background: #563b2b;
            color: #fff;
        }
    </style>
</head>

<body>

<div class="container">

    <h1>Customer Reviews</h1>
    <p>Discover what customers think about this perfume.</p>

    <nav class="page-navigation" aria-label="Product navigation">
        <a href="<?= htmlspecialchars($baseUrl . '/views/products/details.php?id=' . (int) $productId, ENT_QUOTES, 'UTF-8') ?>">Back to product</a>
        <a href="<?= htmlspecialchars($baseUrl . '/views/products/catalogue.php', ENT_QUOTES, 'UTF-8') ?>">Back to collection</a>
        <a href="<?= htmlspecialchars($baseUrl . '/views/cart/cart.php', ENT_QUOTES, 'UTF-8') ?>">Shopping bag</a>
    </nav>

    <div class="summary">
        <?php if ($totalReviews > 0): ?>
            <div class="average">
                <?= number_format($averageRating, 1) ?> / 5
            </div>

            <div class="stars">
                <?= str_repeat('★', (int) round($averageRating)) ?>
                <?= str_repeat('☆', 5 - (int) round($averageRating)) ?>
            </div>

            <p>
                Based on <?= $totalReviews ?>
                <?= $totalReviews === 1 ? 'review' : 'reviews' ?>
            </p>
        <?php else: ?>
            <p>No customer reviews yet.</p>
        <?php endif; ?>
    </div>

    <?php if ($totalReviews > 0): ?>

        <?php foreach ($reviewList as $review): ?>
            <div class="review">

                <div class="review-header">
                    <span class="customer">
                        <?= htmlspecialchars(
                            $review['first_name'] . ' ' . $review['last_name']
                        ) ?>
                    </span>

                    <span class="stars">
                        <?= str_repeat('★', (int) $review['rating']) ?>
                        <?= str_repeat('☆', 5 - (int) $review['rating']) ?>
                    </span>
                </div>

                <?php if (!empty($review['review_text'])): ?>
                    <p class="review-text">
                        <?= htmlspecialchars($review['review_text']) ?>
                    </p>
                <?php endif; ?>

                <span class="date">
                    <?= date(
                        'F j, Y',
                        strtotime($review['created_at'])
                    ) ?>
                </span>

            </div>
        <?php endforeach; ?>

    <?php else: ?>

        <div class="empty">
            Be the first customer to share your experience with this perfume.
        </div>

    <?php endif; ?>

</div>

</body>
</html>
