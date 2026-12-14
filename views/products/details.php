/*
 * AI Contribution: 45%
 * Independent Contribution: 55%
 *
 * AI-assisted sections:
 * - Assistance with product retrieval and database error handling.
 * - Debugging wholesale pricing and customer membership validation.
 * - Assistance with related product queries and image path handling.
 * - Guidance on secure cart integration and responsive CSS styling.
 *
 * Independently developed:
 * - Product details page structure and layout.
 * - Product information, pricing, and stock display.
 * - Quantity selection and shopping bag interface.
 * - Navigation and customer review links.
 */
<?php

require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../includes/customer_cart.php';
require_once __DIR__ . '/../../controllers/ProductController.php';

$productId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$productId || $productId < 1) {
    http_response_code(400);
    exit('Invalid product selection.');
}

try {
    $database = new Database();
    $connection = $database->getConnection();
    if (!empty($_SESSION['user_id'])) {
        synchronizeCustomerMembership($connection);
    }

    $controller = new ProductController($connection);
    $product = $controller->getProductDetails($productId);

    if (!$product) {
        http_response_code(404);
        exit('This product is unavailable.');
    }

    $isApprovedWholesale = ($_SESSION['customer_type'] ?? '') === 'wholesale'
        && ($_SESSION['wholesale_status'] ?? '') === 'approved';
    $wholesalePrices = $isApprovedWholesale
        ? $controller->getWholesalePrices($productId)
        : [];

    $relatedProducts = $controller->getRelatedProducts(
        (int) $product['category_id'],
        $productId
    );

} catch (Throwable $e) {
    error_log('Product details error: ' . $e->getMessage());
    http_response_code(500);
    exit('Unable to load this product at the moment.');
}

$baseUrl = APP_BASE_URL;

$imagePath = trim((string) ($product['image_path'] ?? ''));

if ($imagePath === '') {
    $imageUrl = $baseUrl . '/assets/images/perfume-bottle.svg';
} elseif (preg_match('/^https?:\/\//i', $imagePath)) {
    $imageUrl = $imagePath;
} else {
    $imageUrl = $baseUrl . '/' . ltrim($imagePath, '/');
}

$stock = (int) $product['stock_quantity'];
$inStock = $stock > 0;

$pageTitle = $product['product_name'] . ' | Bintu Évora Fragrances';
$pageDescription = $product['description'] ?: 'Discover this fragrance at Bintu Évora Fragrances.';

function productEscape($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= productEscape($pageTitle) ?></title>
    <link rel="stylesheet"
          href="<?= productEscape($baseUrl . '/assets/css/style.css?v=' . filemtime(__DIR__ . '/../../assets/css/style.css')) ?>">

    <style>
        * { box-sizing: border-box; }

        body {
            margin: 0;
            background: #f8f5f0;
            color: #2d1c15;
            font-family: Arial, sans-serif;
        }

        a { color: inherit; text-decoration: none; }

        .product-page {
            max-width: 1180px;
            margin: 55px auto;
            padding: 0 22px;
        }

        .breadcrumb {
            margin-bottom: 30px;
            color: #88776a;
            font-size: 13px;
        }

        .breadcrumb a { color: #9a713a; }

        .product-layout {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 65px;
            align-items: start;
        }

        .product-image {
            min-height: 520px;
            background: #eee7df;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 35px;
        }

        .product-image img {
            width: 100%;
            height: 450px;
            object-fit: contain;
        }

        .eyebrow {
            color: #a47b3d;
            font-size: 11px;
            letter-spacing: 3px;
            text-transform: uppercase;
        }

        h1 {
            margin: 14px 0;
            font-family: Georgia, serif;
            font-size: clamp(34px, 5vw, 52px);
            font-weight: 400;
            line-height: 1.1;
        }

        .brand {
            color: #806c5d;
            margin-bottom: 22px;
        }

        .price {
            font-family: Georgia, serif;
            color: #987039;
            font-size: 30px;
            margin: 20px 0;
        }

        .description {
            color: #6d5e54;
            line-height: 1.8;
            white-space: pre-line;
        }

        .stock {
            margin: 22px 0;
            font-size: 14px;
        }

        .available { color: #47744e; }
        .unavailable { color: #a33e32; }

        .purchase-form {
            margin-top: 28px;
            padding-top: 25px;
            border-top: 1px solid #ded4ca;
        }

        .quantity-label {
            display: block;
            margin-bottom: 9px;
            font-size: 13px;
        }

        .quantity {
            width: 100px;
            padding: 12px;
            border: 1px solid #cfc1b4;
            background: white;
            font-size: 15px;
        }

        .add-button {
            display: block;
            width: 100%;
            margin-top: 18px;
            padding: 16px;
            border: 0;
            background: #39241b;
            color: #fff;
            font-size: 12px;
            letter-spacing: 2px;
            text-transform: uppercase;
            cursor: pointer;
        }

        .add-button:hover { background: #987039; }
        .add-button:disabled { background: #999; cursor: not-allowed; }

        .wholesale {
            margin-top: 30px;
            padding: 22px;
            background: #eee7df;
        }

        .wholesale h3 {
            margin-top: 0;
            font-family: Georgia, serif;
            font-weight: 400;
            font-size: 22px;
        }

        .wholesale-row {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid #d8cbbf;
            font-size: 13px;
        }

        .related {
            margin-top: 90px;
        }

        .related h2 {
            font-family: Georgia, serif;
            font-weight: 400;
            font-size: 34px;
        }

        .related-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
        }

        .related-card {
            background: white;
            padding: 15px;
        }

        .related-card img {
            width: 100%;
            height: 190px;
            object-fit: contain;
            background: #f1ece6;
        }

        .related-card h3 {
            font-family: Georgia, serif;
            font-weight: 400;
            font-size: 18px;
        }

        .related-price { color: #987039; }

        .reviews-link {
            display: inline-block;
            margin-top: 22px;
            color: #987039;
            text-decoration: underline;
            font-size: 14px;
        }

        @media (max-width: 760px) {
            .product-layout { grid-template-columns: 1fr; gap: 35px; }
            .product-image { min-height: 350px; }
            .product-image img { height: 320px; }
            .related-grid { grid-template-columns: repeat(2, 1fr); }
        }
    </style>
</head>

<body>

<?php require_once __DIR__ . '/../../includes/navbar.php'; ?>

<main class="product-page">

    <div class="breadcrumb">
        <a href="<?= productEscape($baseUrl) ?>/index.php">Home</a>
        /
        <a href="<?= productEscape($baseUrl) ?>/views/products/catalogue.php">Collection</a>
        /
        <?= productEscape($product['product_name']) ?>
    </div>

    <section class="product-layout">

        <div class="product-image">
            <img
                src="<?= productEscape($imageUrl) ?>"
                alt="<?= productEscape($product['product_name']) ?>">
        </div>

        <div class="product-information">

            <span class="eyebrow">
                <?= productEscape($product['category_name']) ?>
            </span>

            <h1><?= productEscape($product['product_name']) ?></h1>

            <?php if (!empty($product['brand_name'])): ?>
                <p class="brand"><?= productEscape($product['brand_name']) ?></p>
            <?php endif; ?>

            <div class="price">
                GHS <?= number_format((float) $product['retail_price'], 2) ?>
            </div>

            <p class="description">
                <?= productEscape($product['description'] ?: 'Discover this fragrance and make it part of your signature.') ?>
            </p>

            <p class="stock <?= $inStock ? 'available' : 'unavailable' ?>">
                <?= $inStock ? 'In stock' : 'Currently unavailable' ?>
                <?php if ($inStock): ?>
                    · <?= $stock ?> available
                <?php endif; ?>
            </p>

            <form
                class="purchase-form"
                method="POST"
                action="<?= productEscape($baseUrl) ?>/controllers/cart.php">

                <input type="hidden" name="csrf_token"
                       value="<?= productEscape(generateCsrfToken()) ?>">

                <input type="hidden" name="action" value="add">
                <input type="hidden" name="product_id"
                       value="<?= (int) $product['product_id'] ?>">

                <label class="quantity-label" for="quantity">
                    Quantity
                </label>

                <input
                    class="quantity"
                    type="number"
                    id="quantity"
                    name="quantity"
                    value="1"
                    min="1"
                    max="<?= $stock ?>"
                    required
                    <?= !$inStock ? 'disabled' : '' ?>>

                <button class="add-button" type="submit" <?= !$inStock ? 'disabled' : '' ?>>
                    <?= $inStock ? 'Add to Shopping Bag' : 'Out of Stock' ?>
                </button>

            </form>

            <?php if ($wholesalePrices): ?>
                <div class="wholesale">
                    <h3>Wholesale Pricing</h3>

                    <?php foreach ($wholesalePrices as $tier): ?>
                        <div class="wholesale-row">
                            <span>
                                <?= (int) $tier['minimum_quantity'] ?> or more
                            </span>
                            <strong>
                                GHS <?= number_format((float) $tier['unit_price'], 2) ?>
                                each
                            </strong>
                        </div>
                    <?php endforeach; ?>

                    <p>
                        Wholesale prices apply to approved wholesale accounts
                        when the required quantity is reached.
                    </p>
                </div>
            <?php endif; ?>

            <a class="reviews-link"
               href="<?= productEscape($baseUrl) ?>/views/reviews/product_reviews.php?product_id=<?= (int) $product['product_id'] ?>">
                Read customer reviews
            </a>

        </div>
    </section>

    <?php if ($relatedProducts): ?>
        <section class="related">
            <span class="eyebrow">YOU MAY ALSO LIKE</span>
            <h2>Discover More Fragrances</h2>

            <div class="related-grid">

                <?php foreach ($relatedProducts as $related): ?>
                    <?php
                    $relatedImage = trim((string) ($related['image_path'] ?? ''));

                    if ($relatedImage === '') {
                        $relatedImage = $baseUrl . '/assets/images/perfume-bottle.svg';
                    } elseif (!preg_match('/^https?:\/\//i', $relatedImage)) {
                        $relatedImage = $baseUrl . '/' . ltrim($relatedImage, '/');
                    }
                    ?>

                    <a class="related-card"
                       href="details.php?id=<?= (int) $related['product_id'] ?>">

                        <img src="<?= productEscape($relatedImage) ?>"
                             alt="<?= productEscape($related['product_name']) ?>">

                        <h3><?= productEscape($related['product_name']) ?></h3>

                        <span class="related-price">
                            GHS <?= number_format((float) $related['retail_price'], 2) ?>
                        </span>
                    </a>
                <?php endforeach; ?>

            </div>
        </section>
    <?php endif; ?>

</main>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>