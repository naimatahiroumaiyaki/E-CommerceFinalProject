/*
 * AI Contribution: 60%
 * Independent Contribution: 40%
 *
 * AI-assisted sections:
 * - Assistance with complex SQL queries, JOIN operations, and prepared statements.
 * - Debugging dynamic product search, filtering, sorting, and pagination.
 * - Assistance with database error handling and input validation.
 * - Generation and refinement of responsive CSS and product grid styling.
 *
 * Independently developed:
 * - Product catalogue requirements and overall design direction.
 * - Product information display and category navigation.
 * - Integration with the shopping cart and product details pages.
 */
<?php
/**
 * BINTU ÉVORA FRAGRANCES
 * Customer Product Catalogue
 */

require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    require_once __DIR__ . '/../../includes/session.php';
}
require_once __DIR__ . '/../../includes/logout_button.php';

// Escape output safely
function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// Application URLs
$baseUrl = rtrim(APP_BASE_URL, '/');

$homeUrl = $baseUrl . '/index.php';
$catalogueUrl = $baseUrl . '/views/products/catalogue.php';
$loginUrl = $baseUrl . '/views/auth/login.php';
$cartUrl = $baseUrl . '/views/cart/cart.php';

// Search and filters
$searchInput = $_GET['search'] ?? '';
$search = is_string($searchInput) ? trim($searchInput) : '';
$search = mb_substr($search, 0, 120, 'UTF-8');

$categoryId = filter_input(
    INPUT_GET,
    'category',
    FILTER_VALIDATE_INT
) ?: 0;

$brandId = filter_input(
    INPUT_GET,
    'brand',
    FILTER_VALIDATE_INT
) ?: 0;

$page = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT) ?: 1;
$page = max(1, $page);
$pageSize = 48;

$sortInput = $_GET['sort'] ?? 'newest';
$sort = is_string($sortInput) ? $sortInput : 'newest';

$sortOptions = [
    'newest' => 'p.created_at DESC, p.product_id DESC',
    'price_low' => 'p.retail_price ASC',
    'price_high' => 'p.retail_price DESC',
    'name' => 'p.product_name ASC'
];

if (!isset($sortOptions[$sort])) {
    $sort = 'newest';
}

$products = [];
$categories = [];
$brands = [];
$totalProducts = 0;
$totalPages = 1;
$offset = 0;
$pageError = '';

try {

    $database = new Database();
    $connection = $database->getConnection();

    // GET CATEGORIES
    $categoryQuery = "
        SELECT
            c.category_id,
            c.category_name,
            COUNT(p.product_id) AS product_count

        FROM fp_categories c

        LEFT JOIN fp_products p
            ON p.category_id = c.category_id
            AND p.is_active = 1

        WHERE c.is_active = 1

        GROUP BY c.category_id, c.category_name

        ORDER BY c.category_name ASC
    ";

    $categoryResult = $connection->query($categoryQuery);

    $categories = $categoryResult->fetch_all(MYSQLI_ASSOC);


    // GET BRANDS
    $brandQuery = "
        SELECT
            b.brand_id,
            b.brand_name,
            COUNT(p.product_id) AS product_count

        FROM fp_brands b

        LEFT JOIN fp_products p
            ON p.brand_id = b.brand_id
            AND p.is_active = 1
            AND EXISTS (
                SELECT 1
                FROM fp_categories active_category
                WHERE active_category.category_id = p.category_id
                  AND active_category.is_active = 1
            )

        WHERE b.is_active = 1

        GROUP BY b.brand_id, b.brand_name

        ORDER BY b.brand_name ASC
    ";

    $brandResult = $connection->query($brandQuery);

    $brands = $brandResult->fetch_all(MYSQLI_ASSOC);


    // BUILD PRODUCT FILTERS
    $conditions = [
        'p.is_active = 1',
        'c.is_active = 1',
        '(b.brand_id IS NULL OR b.is_active = 1)'
    ];

    $types = '';
    $parameters = [];

    if ($search !== '') {

        $conditions[] = "
            (
                p.product_name LIKE ?
                OR p.description LIKE ?
                OR b.brand_name LIKE ?
            )
        ";

        $searchTerm = '%' . $search . '%';

        $types .= 'sss';

        $parameters[] = $searchTerm;
        $parameters[] = $searchTerm;
        $parameters[] = $searchTerm;
    }

    if ($categoryId > 0) {

        $conditions[] = 'p.category_id = ?';

        $types .= 'i';
        $parameters[] = $categoryId;
    }

    if ($brandId > 0) {

        $conditions[] = 'p.brand_id = ?';

        $types .= 'i';
        $parameters[] = $brandId;
    }

    $where = implode(' AND ', $conditions);


    // COUNT PRODUCTS
    $countQuery = "
        SELECT COUNT(*) AS total

        FROM fp_products p

        INNER JOIN fp_categories c
            ON c.category_id = p.category_id

        LEFT JOIN fp_brands b
            ON b.brand_id = p.brand_id

        WHERE $where
    ";

    $countStatement = $connection->prepare($countQuery);

    if ($types !== '') {
        $countStatement->bind_param($types, ...$parameters);
    }

    $countStatement->execute();

    $totalProducts = (int)$countStatement
        ->get_result()
        ->fetch_assoc()['total'];

    $countStatement->close();

    $totalPages = max(1, (int) ceil($totalProducts / $pageSize));
    $page = min($page, $totalPages);
    $offset = ($page - 1) * $pageSize;

    // FETCH PRODUCTS
    $productQuery = "
        SELECT
            p.product_id,
            p.product_name,
            p.description,
            p.retail_price,
            p.stock_quantity,
            p.image_path,
            p.created_at,
            c.category_name,
            b.brand_name

        FROM fp_products p

        INNER JOIN fp_categories c
            ON c.category_id = p.category_id

        LEFT JOIN fp_brands b
            ON b.brand_id = p.brand_id

        WHERE $where

        ORDER BY {$sortOptions[$sort]}

        LIMIT ? OFFSET ?
    ";

    $productStatement = $connection->prepare($productQuery);
    $productTypes = $types . 'ii';
    $productParameters = $parameters;
    $productParameters[] = $pageSize;
    $productParameters[] = $offset;

    $productStatement->bind_param($productTypes, ...$productParameters);

    $productStatement->execute();

    $products = $productStatement
        ->get_result()
        ->fetch_all(MYSQLI_ASSOC);

    $productStatement->close();

} catch (Throwable $exception) {

    error_log('Catalogue error: ' . $exception->getMessage());

    $pageError = 'We could not load our collection. Please try again later.';
}

$customerName = $_SESSION['user_name'] ?? '';

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <meta name="description"
          content="Discover the Bintu Évora Fragrances fragrance collection.">

    <title>Our Collection | Bintu Évora Fragrances</title>

    <!-- =================================
         ALL CSS STYLES
    ================================== -->

    <style>

        @import url('https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;500;600;700&family=Montserrat:wght@300;400;500;600;700&display=swap');

        :root {
            --brown: #211511;
            --brown-light: #59483e;
            --gold: #b99562;
            --gold-light: #e7d5b5;
            --cream: #f8f5ef;
            --white: #fffdfa;
            --border: #e9e2d8;
            --muted: #81766d;
            --green: #426b50;
            --red: #9b4b40;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            background: var(--white);
            color: var(--brown);
            font-family: 'Montserrat', Arial, sans-serif;
            font-size: 13px;
            line-height: 1.6;
        }

        a {
            text-decoration: none;
            color: inherit;
        }

        button, input, select {
            font: inherit;
        }

        /* TOP BAR */

        .top-bar {
            background: var(--brown);
            color: white;
            padding: 9px 5%;
            display: flex;
            justify-content: space-between;
            font-size: 10px;
            letter-spacing: 2px;
        }

        /* HEADER */

        .header {
            background: var(--white);
            border-bottom: 1px solid var(--border);
        }

        .header-main {
            min-height: 85px;
            padding: 15px 5%;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .logo {
            text-align: center;
        }

        .logo h2 {
            font-family: 'Cormorant Garamond', serif;
            font-size: 34px;
            letter-spacing: 5px;
            font-weight: 600;
        }

        .logo span {
            display: block;
            font-size: 8px;
            color: var(--gold);
            letter-spacing: 4px;
        }

        .header-actions {
            display: flex;
            gap: 25px;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .header-actions a:hover {
            color: var(--gold);
        }

        .navigation {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 35px;
            padding: 15px;
            border-top: 1px solid var(--border);
        }

        .navigation a {
            font-size: 10px;
            font-weight: 600;
            letter-spacing: 1.5px;
            text-transform: uppercase;
        }

        .navigation a:hover,
        .navigation .active {
            color: var(--gold);
        }

        /* PAGE INTRODUCTION */

        .page-intro {
            text-align: center;
            padding: 50px 20px 30px;
            background: linear-gradient(
                110deg,
                #f7f2e9,
                #fffdfa,
                #f1e8da
            );
        }

        .eyebrow {
            color: var(--gold);
            font-size: 10px;
            letter-spacing: 3px;
            text-transform: uppercase;
        }

        .page-intro h1 {
            font-family: 'Cormorant Garamond', serif;
            font-size: clamp(36px, 5vw, 55px);
            font-weight: 500;
            margin: 10px 0;
        }

        .page-intro p {
            color: var(--muted);
            font-size: 12px;
        }

        /* SEARCH */

        .search-container {
            padding: 20px 5%;
            max-width: 1500px;
            margin: auto;
        }

        .search-form {
            display: flex;
            align-items: center;
            background: #f3f1ee;
            padding: 8px 12px 8px 20px;
            min-height: 50px;
        }

        .search-form input {
            flex: 1;
            min-width: 0;
            border: none;
            outline: none;
            background: transparent;
            padding: 10px;
            font-size: 12px;
        }

        .search-form button {
            background: var(--brown);
            color: white;
            border: none;
            padding: 12px 25px;
            cursor: pointer;
            text-transform: uppercase;
            font-size: 10px;
            letter-spacing: 2px;
        }

        .search-form button:hover {
            background: var(--gold);
        }

        /* MAIN LAYOUT */

        .catalogue-layout {
            max-width: 1500px;
            margin: auto;
            padding: 30px 5% 80px;
            display: grid;
            grid-template-columns: 220px 1fr;
            gap: 35px;
        }

        /* FILTER SIDEBAR */

        .sidebar h3 {
            font-size: 11px;
            letter-spacing: 2px;
            padding-bottom: 15px;
            border-bottom: 1px solid var(--brown);
        }

        .filter-section {
            padding: 20px 0;
            border-bottom: 1px solid var(--border);
        }

        .filter-section h4 {
            font-size: 11px;
            margin-bottom: 12px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .filter-option {
            display: flex;
            justify-content: space-between;
            padding: 10px 2px;
            font-size: 11px;
            color: var(--brown-light);
            border-bottom: 1px solid #f2eee8;
        }

        .filter-option:hover,
        .filter-option.selected {
            color: var(--gold);
        }

        .filter-option small {
            color: var(--muted);
        }

        .clear-filters {
            display: inline-block;
            margin-top: 20px;
            color: var(--gold);
            font-size: 10px;
            text-decoration: underline;
        }

        /* TOOLBAR */

        .catalogue-toolbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            margin-bottom: 25px;
        }

        .category-tabs {
            display: flex;
            gap: 8px;
            overflow-x: auto;
        }

        .category-tab {
            padding: 10px 17px;
            border-radius: 30px;
            white-space: nowrap;
            font-size: 10px;
        }

        .category-tab.active {
            background: var(--brown);
            color: white;
        }

        .category-tab:hover {
            background: var(--gold-light);
        }

        .sort-control {
            display: flex;
            align-items: center;
            gap: 8px;
            white-space: nowrap;
        }

        .sort-control label {
            font-size: 10px;
            color: var(--muted);
        }

        .sort-control select {
            padding: 9px;
            border: 1px solid var(--border);
            background: white;
            outline-color: var(--gold);
            font-size: 10px;
        }

        .results-count {
            color: var(--muted);
            font-size: 10px;
            margin-bottom: 18px;
        }

        /* PRODUCT GRID */

        .product-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 25px 17px;
        }

        .product-card {
            min-width: 0;
            background: white;
        }

        .product-image {
            position: relative;
            height: 280px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #f6f4f1;
            overflow: hidden;
        }

        .product-image img {
            width: 80%;
            height: 85%;
            object-fit: contain;
            mix-blend-mode: multiply;
            transition: transform .4s ease;
        }

        .product-card:hover img {
            transform: scale(1.05);
        }

        .stock-label {
            position: absolute;
            top: 12px;
            left: 12px;
            padding: 5px 9px;
            background: white;
            color: var(--green);
            font-size: 8px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .stock-label.out {
            color: var(--red);
        }

        .image-placeholder {
            font-family: 'Cormorant Garamond', serif;
            font-size: 25px;
            color: var(--gold);
        }

        .product-info {
            padding: 14px 2px;
        }

        .product-brand {
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 1px;
            text-transform: uppercase;
        }

        .product-name {
            display: block;
            font-family: 'Cormorant Garamond', serif;
            font-size: 19px;
            margin-top: 3px;
        }

        .product-category {
            font-size: 10px;
            color: var(--muted);
            margin-top: 3px;
        }

        .product-price {
            display: block;
            margin-top: 10px;
            color: #987044;
            font-weight: 700;
            font-size: 13px;
        }

        .product-button {
            display: block;
            text-align: center;
            background: var(--brown);
            color: white;
            padding: 12px;
            margin-top: 13px;
            font-size: 9px;
            font-weight: 600;
            letter-spacing: 2px;
            text-transform: uppercase;
            transition: .3s;
        }

        .product-button:hover {
            background: var(--gold);
        }

        .product-button.disabled {
            background: #d8d1c8;
            color: #756b62;
            pointer-events: none;
        }

        /* EMPTY STATE */

        .empty-state {
            grid-column: 1 / -1;
            text-align: center;
            padding: 70px 20px;
            background: var(--cream);
        }

        .empty-state h2 {
            font-family: 'Cormorant Garamond', serif;
            font-size: 30px;
            font-weight: 500;
        }

        .empty-state p {
            color: var(--muted);
            margin-top: 10px;
        }

        .empty-state a {
            display: inline-block;
            margin-top: 15px;
            color: var(--gold);
            text-decoration: underline;
        }

        /* FOOTER */

        .footer {
            background: var(--brown);
            color: white;
            padding: 45px 5% 20px;
        }

        .footer h2 {
            font-family: 'Cormorant Garamond', serif;
            font-size: 30px;
            letter-spacing: 4px;
        }

        .footer p {
            color: #c4b7aa;
            font-size: 11px;
            margin-top: 10px;
        }

        .footer-bottom {
            border-top: 1px solid #49372f;
            margin-top: 30px;
            padding-top: 15px;
            color: #c4b7aa;
            font-size: 10px;
        }

        /* RESPONSIVE DESIGN */

        @media(max-width: 1050px) {

            .catalogue-layout {
                grid-template-columns: 190px 1fr;
                gap: 22px;
            }

            .product-grid {
                grid-template-columns: repeat(2, 1fr);
            }

        }

        @media(max-width: 700px) {

            .header-main {
                padding: 15px 4%;
            }

            .logo h2 {
                font-size: 27px;
            }

            .header-actions {
                gap: 12px;
                font-size: 9px;
            }

            .navigation {
                flex-wrap: wrap;
                gap: 15px;
                padding: 15px 5%;
            }

            .navigation a {
                font-size: 9px;
            }

            .page-intro {
                padding: 35px 15px;
            }

            .search-container {
                padding: 15px 4%;
            }

            .catalogue-layout {
                display: block;
                padding: 20px 4% 50px;
            }

            .sidebar {
                margin-bottom: 25px;
            }

            .catalogue-toolbar {
                display: block;
            }

            .category-tabs {
                margin-bottom: 15px;
            }

            .sort-control {
                justify-content: flex-end;
            }

            .product-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 22px 12px;
            }

            .product-image {
                height: clamp(175px, 55vw, 245px);
            }

            .product-name {
                font-size: 16px;
            }

        }

        @media(max-width: 360px) {

            .product-grid {
                grid-template-columns: 1fr;
            }

            .product-image {
                height: 290px;
            }

        }

    </style>

</head>

<body>

<!-- TOP BAR -->

<div class="top-bar">
    <span>THE ART OF FRAGRANCE</span>
    <span>GHANA · BINTU ÉVORA FRAGRANCES</span>
</div>


<!-- HEADER -->

<header class="header">

    <div class="header-main">

        <a href="<?= e($homeUrl); ?>" class="logo">
            <h2>BINTU ÉVORA</h2>
            <span>FRAGRANCES</span>
        </a>

        <div class="header-actions">

            <?php if (!empty($_SESSION['user_id'])): ?>

                <a href="<?= e($baseUrl . '/views/account/profile.php'); ?>">
                    My Account
                </a>
                <?php renderLogoutButton($baseUrl); ?>

            <?php else: ?>

                <a href="<?= e($loginUrl); ?>">
                    Sign In
                </a>

            <?php endif; ?>

            <a href="<?= e($cartUrl); ?>">
                Shopping Bag
            </a>

        </div>

    </div>

    <nav class="navigation">

        <a href="<?= e($homeUrl); ?>">Home</a>

        <a href="<?= e($catalogueUrl); ?>" class="active">
            Collections
        </a>

        <a href="<?= e($homeUrl . '#our-story'); ?>">
            Our Story
        </a>

        <a href="<?= e($homeUrl . '#wholesale'); ?>">
            Wholesale
        </a>

        <a href="<?= e($cartUrl); ?>">
            Shopping Bag
        </a>

    </nav>

</header>


<!-- PAGE INTRODUCTION -->

<section class="page-intro">

    <span class="eyebrow">
        THE BINTU ÉVORA FRAGRANCE COLLECTION
    </span>

    <h1>Find Your Signature Scent</h1>

    <p>
        Explore fragrances selected for every mood,
        moment and personality.
    </p>

</section>


<!-- SEARCH -->

<div class="search-container">

    <form method="GET"
          action="<?= e($catalogueUrl); ?>"
          class="search-form">

        <?php if ($categoryId): ?>
            <input type="hidden" name="category"
                   value="<?= (int)$categoryId; ?>">
        <?php endif; ?>

        <?php if ($brandId): ?>
            <input type="hidden" name="brand"
                   value="<?= (int)$brandId; ?>">
        <?php endif; ?>

        <input
            type="search"
            name="search"
            value="<?= e($search); ?>"
            placeholder="Search and discover our fragrances..."
            aria-label="Search fragrances">

        <button type="submit">
            Search
        </button>

    </form>

</div>


<!-- MAIN CATALOGUE -->

<main class="catalogue-layout">


    <!-- FILTER SIDEBAR -->

    <aside class="sidebar">

        <h3>FILTER COLLECTION</h3>


        <!-- CATEGORY FILTER -->

        <section class="filter-section">

            <h4>Shop by category</h4>

            <?php foreach ($categories as $category): ?>

                <a
                    class="filter-option <?= $categoryId == $category['category_id'] ? 'selected' : ''; ?>"
                    href="<?= e($catalogueUrl . '?category=' . (int)$category['category_id']); ?>">

                    <span>
                        <?= e($category['category_name']); ?>
                    </span>

                    <small>
                        <?= (int)$category['product_count']; ?>
                    </small>

                </a>

            <?php endforeach; ?>

            <?php if (!$categories): ?>
                <p>No categories available.</p>
            <?php endif; ?>

        </section>


        <!-- BRAND FILTER -->

        <section class="filter-section">

            <h4>Shop by brand</h4>

            <?php foreach ($brands as $brand): ?>

                <a
                    class="filter-option <?= $brandId == $brand['brand_id'] ? 'selected' : ''; ?>"
                    href="<?= e($catalogueUrl . '?brand=' . (int)$brand['brand_id']); ?>">

                    <span>
                        <?= e($brand['brand_name']); ?>
                    </span>

                    <small>
                        <?= (int)$brand['product_count']; ?>
                    </small>

                </a>

            <?php endforeach; ?>

            <?php if (!$brands): ?>
                <p>No brands available.</p>
            <?php endif; ?>

        </section>


        <a href="<?= e($catalogueUrl); ?>" class="clear-filters">
            Clear all filters
        </a>

    </aside>


    <!-- PRODUCTS -->

    <section class="catalogue-main">


        <!-- CATEGORY NAVIGATION AND SORTING -->

        <div class="catalogue-toolbar">

            <div class="category-tabs">

                <a
                    href="<?= e($catalogueUrl); ?>"
                    class="category-tab <?= !$categoryId && !$brandId ? 'active' : ''; ?>">
                    All
                </a>

                <?php foreach (array_slice($categories, 0, 6) as $category): ?>

                    <a
                        href="<?= e($catalogueUrl . '?category=' . (int)$category['category_id']); ?>"
                        class="category-tab <?= $categoryId == $category['category_id'] ? 'active' : ''; ?>">

                        <?= e($category['category_name']); ?>

                    </a>

                <?php endforeach; ?>

            </div>


            <!-- SORT -->

            <form method="GET"
                  action="<?= e($catalogueUrl); ?>"
                  class="sort-control">

                <?php if ($search !== ''): ?>
                    <input type="hidden" name="search"
                           value="<?= e($search); ?>">
                <?php endif; ?>

                <?php if ($categoryId): ?>
                    <input type="hidden" name="category"
                           value="<?= (int)$categoryId; ?>">
                <?php endif; ?>

                <?php if ($brandId): ?>
                    <input type="hidden" name="brand"
                           value="<?= (int)$brandId; ?>">
                <?php endif; ?>

                <label for="sort">Sort by:</label>

                <select name="sort" id="sort">

                    <option value="newest"
                        <?= $sort === 'newest' ? 'selected' : ''; ?>>
                        Newest
                    </option>

                    <option value="price_low"
                        <?= $sort === 'price_low' ? 'selected' : ''; ?>>
                        Price: Low to High
                    </option>

                    <option value="price_high"
                        <?= $sort === 'price_high' ? 'selected' : ''; ?>>
                        Price: High to Low
                    </option>

                    <option value="name"
                        <?= $sort === 'name' ? 'selected' : ''; ?>>
                        Name: A to Z
                    </option>

                </select>

            </form>

        </div>


        <!-- RESULTS COUNT -->

        <p class="results-count">

            Showing <?= $totalProducts === 0 ? 0 : $offset + 1; ?>–<?= $offset + count($products); ?>
            of <?= $totalProducts; ?> fragrances
        </p>


        <!-- PRODUCT GRID -->

        <div class="product-grid">

            <?php if ($pageError): ?>

                <div class="empty-state">

                    <h2>Collection temporarily unavailable</h2>

                    <p><?= e($pageError); ?></p>

                </div>

            <?php elseif (!$products): ?>

                <div class="empty-state">

                    <h2>No Fragrances Found</h2>

                    <p>
                        We couldn't find any fragrances matching
                        your search. Try another search or explore
                        our full collection.
                    </p>

                    <a href="<?= e($catalogueUrl); ?>">
                        Explore All Fragrances
                    </a>

                </div>


            <?php else: ?>

                <?php foreach ($products as $product): ?>

                    <?php

                    $imagePath = trim((string)$product['image_path']);

                    if ($imagePath !== '') {

                        if (preg_match('#^https?://#i', $imagePath)) {
                            $imageUrl = $imagePath;
                        } else {
                            $imageUrl = $baseUrl . '/' . ltrim($imagePath, '/');
                        }

                    } else {

                        $imageUrl = '';

                    }

                    $inStock = (int)$product['stock_quantity'] > 0;

                    $detailsUrl = $baseUrl .
                        '/views/products/details.php?id=' .
                        (int)$product['product_id'];

                    ?>

                    <article class="product-card">

                        <!-- PRODUCT IMAGE -->

                        <a href="<?= e($detailsUrl); ?>"
                           class="product-image">

                            <?php if ($imageUrl): ?>

                                <img
                                    src="<?= e($imageUrl); ?>"
                                    alt="<?= e($product['product_name']); ?>"
                                    loading="lazy"
                                    onerror="this.style.display='none';">

                            <?php else: ?>

                                <span class="image-placeholder">
                                    BINTU ÉVORA
                                </span>

                            <?php endif; ?>


                            <span class="stock-label <?= $inStock ? '' : 'out'; ?>">

                                <?= $inStock ? 'In Stock' : 'Out of Stock'; ?>

                            </span>

                        </a>


                        <!-- PRODUCT INFORMATION -->

                        <div class="product-info">

                            <span class="product-brand">

                                <?= e($product['brand_name'] ?: 'Bintu Évora Collection'); ?>

                            </span>


                            <a href="<?= e($detailsUrl); ?>"
                               class="product-name">

                                <?= e($product['product_name']); ?>

                            </a>


                            <p class="product-category">

                                <?= e($product['category_name']); ?>

                            </p>


                            <span class="product-price">

                                GH₵ <?= number_format(
                                    (float)$product['retail_price'],
                                    2
                                ); ?>

                            </span>


                            <a
                                href="<?= e($detailsUrl); ?>"
                                class="product-button <?= $inStock ? '' : 'disabled'; ?>">

                                <?= $inStock
                                    ? 'View Fragrance'
                                    : 'Currently Unavailable'; ?>

                            </a>

                        </div>

                    </article>

                <?php endforeach; ?>

            <?php endif; ?>

        </div>

        <?php if ($totalPages > 1): ?>
            <nav class="category-tabs" aria-label="Catalogue pages">
                <?php for ($pageNumber = 1; $pageNumber <= $totalPages; $pageNumber++): ?>
                    <?php
                    $pageParameters = $_GET;
                    $pageParameters['page'] = $pageNumber;
                    $pageUrl = $catalogueUrl . '?' . http_build_query($pageParameters);
                    ?>
                    <a class="category-tab <?= $pageNumber === $page ? 'active' : ''; ?>"
                       href="<?= e($pageUrl); ?>"
                       <?= $pageNumber === $page ? 'aria-current="page"' : ''; ?>>
                        <?= $pageNumber; ?>
                    </a>
                <?php endfor; ?>
            </nav>
        <?php endif; ?>

    </section>

</main>


<!-- FOOTER -->

<footer class="footer">

    <h2>BINTU ÉVORA</h2>

    <p>
        FRAGRANCES — Discover fragrances that express
        your personality and make every moment memorable.
    </p>

    <div class="footer-bottom">

        &copy; <?= date('Y'); ?>
        Bintu Évora Fragrances. All rights reserved.

    </div>

</footer>


<!-- =================================
     JAVASCRIPT
================================== -->

<script>

    // Automatically submit sorting form
    const sortSelect = document.getElementById('sort');

    if (sortSelect) {

        sortSelect.addEventListener('change', function () {

            this.form.submit();

        });

    }

</script>

</body>
</html>