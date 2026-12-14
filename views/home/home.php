/*
 * AI Contribution: 50%
 * Independent Contribution: 50%
 *
 * AI-assisted sections:
 * - Assistance with generating and organizing homepage HTML sections.
 * - Guidance on dynamic PHP URLs and session-based navigation.
 * - Assistance with image integration and responsive design.
 * - Debugging homepage layout and styling compatibility.
 *
 * Independently developed:
 * - Website branding and business information.
 * - Selection of homepage content and fragrance collections.
 * - Review and customization of the homepage design.
 */
<?php
$pageTitle = 'Bintu Évora Fragrances | The Art of Fragrance';

$pageDescription = 'Discover your signature scent at Bintu Évora Fragrances. Explore our fragrance collection for retail and wholesale customers.';

$baseUrl = defined('APP_BASE_URL')
    ? rtrim(APP_BASE_URL, '/')
    : '';

$assetUrl = $baseUrl . '/assets/images';
$brandStoryImageUrl = $assetUrl . '/bintu-evora-sunset-story.jpg?v='
    . filemtime(__DIR__ . '/../../assets/images/bintu-evora-sunset-story.jpg');
$catalogueUrl = $baseUrl . '/views/products/catalogue.php';
$registerUrl = $baseUrl . '/views/auth/register.php';
$policyUrl = $baseUrl . '/views/policies/store_policy.php';
$wholesaleUrl = !empty($_SESSION['user_id'])
    ? $baseUrl . '/views/auth/wholesale_application.php'
    : $registerUrl;
$wholesaleLabel = !empty($_SESSION['user_id'])
    ? 'Request Wholesale Access'
    : 'Create an Account to Apply';
?>

<main>

    <!-- =================================
         HERO: LUXURY CAMPAIGN
    ================================== -->
    <section class="hero hero-campaign">

        <div class="hero-content">

            <span class="section-label">
                THE ART OF FRAGRANCE
            </span>

            <h1>
                A fragrance.<br>
                A lasting<br>
                impression.
            </h1>

            <p class="hero-description">
                More than a scent. An expression of elegance,
                confidence and individuality. Discover a fragrance
                that tells your story.
            </p>

            <div class="hero-actions">
                <a href="<?= htmlspecialchars($catalogueUrl, ENT_QUOTES, 'UTF-8'); ?>"
                   class="btn btn-primary">
                    Discover the Collection
                </a>

                <a href="#our-story" class="btn btn-outline">
                    Our Story
                </a>
            </div>

        </div>

        <div class="hero-caption">
            <span>WHERE EVERY SCENT TELLS A STORY</span>
        </div>

    </section>


    <!-- =================================
         INTRODUCTION
    ================================== -->
    <section class="intro-section section">

        <div class="section-heading">

            <span class="section-label">
                A WORLD OF FRAGRANCE
            </span>

            <h2 class="section-title">
                Find the scent that feels like you.
            </h2>

            <p>
                Every fragrance has a story. Explore a collection
                created for memorable moments, special occasions
                and everyday elegance.
            </p>

        </div>

    </section>


    <!-- =================================
         SIGNATURE COLLECTION
    ================================== -->
    <section class="collection-section section">

        <div class="section-heading">

            <span class="section-label">
                DISCOVER YOUR SIGNATURE
            </span>

            <h2 class="section-title">
                The Fragrance Edit
            </h2>

            <p>
                Explore fragrances for every mood, moment
                and personality.
            </p>

        </div>

        <div class="category-grid">

            <a href="<?= htmlspecialchars($catalogueUrl, ENT_QUOTES, 'UTF-8'); ?>"
               class="category-card">

                <div class="category-image">
                    <img
                        src="<?= htmlspecialchars($assetUrl . '/women-fragrances.svg', ENT_QUOTES, 'UTF-8'); ?>"
                        alt="Women's fragrance collection"
                        loading="lazy">
                </div>

                <div class="category-info">
                    <span class="section-label">BROWSE THE COLLECTION</span>
                    <h3>Find Your Fragrance</h3>
                    <p>Explore the fragrances currently available in the store.</p>
                </div>

            </a>


            <a href="<?= htmlspecialchars($catalogueUrl, ENT_QUOTES, 'UTF-8'); ?>"
               class="category-card">

                <div class="category-image">
                    <img
                        src="<?= htmlspecialchars($assetUrl . '/men-fragrances.svg', ENT_QUOTES, 'UTF-8'); ?>"
                        alt="Men's fragrance collection"
                        loading="lazy">
                </div>

                <div class="category-info">
                    <span class="section-label">COMPARE YOUR OPTIONS</span>
                    <h3>Explore the Details</h3>
                    <p>Review product descriptions, prices and stock availability.</p>
                </div>

            </a>


            <a href="<?= htmlspecialchars($catalogueUrl, ENT_QUOTES, 'UTF-8'); ?>"
               class="category-card">

                <div class="category-image">
                    <img
                        src="<?= htmlspecialchars($assetUrl . '/luxury-fragrances.svg', ENT_QUOTES, 'UTF-8'); ?>"
                        alt="Luxury perfume collection"
                        loading="lazy">
                </div>

                <div class="category-info">
                    <span class="section-label">SHOP WITH CONFIDENCE</span>
                    <h3>Order Your Selection</h3>
                    <p>Choose delivery or pickup at checkout.</p>
                </div>

            </a>

        </div>

        <div class="collection-action">
            <a href="<?= htmlspecialchars($catalogueUrl, ENT_QUOTES, 'UTF-8'); ?>"
               class="btn btn-primary">
                Explore All Fragrances
            </a>
        </div>

    </section>


    <!-- =================================
         BRAND STORY
    ================================== -->
    <section class="story-section" id="our-story">

        <div class="story-image">
            <img
                src="<?= htmlspecialchars($brandStoryImageUrl, ENT_QUOTES, 'UTF-8'); ?>"
                alt="Bintu Évora perfume and roses in a golden sunset campaign"
                loading="lazy">
        </div>

        <div class="story-content">

            <span class="section-label">
                THE BINTU ÉVORA EXPERIENCE
            </span>

            <h2 class="section-title">
                Your scent.<br>
                Your presence.<br>
                Your story.
            </h2>

            <p>
                Bintu Évora Fragrances is a retail and wholesale perfume
                business located at Nima Market, Accra, Ghana, serving
                individual customers and bulk buyers.
            </p>
            <p>
                Order for delivery across Ghana or collect from Nima Market.
                Products are paid through Paystack by card or Mobile Money.
                Customers can pay the delivery fee online or in cash on arrival.
            </p>

            <a href="<?= htmlspecialchars($catalogueUrl, ENT_QUOTES, 'UTF-8'); ?>"
               class="btn btn-primary">
                Find Your Fragrance
            </a>
            <a href="<?= htmlspecialchars($policyUrl, ENT_QUOTES, 'UTF-8'); ?>">
                Delivery, pickup and returns information
            </a>

        </div>

    </section>


    <!-- =================================
         RETAIL & WHOLESALE
    ================================== -->
    <section class="wholesale-section" id="wholesale">

        <span class="section-label">
            MORE WAYS TO EXPERIENCE BINTU ÉVORA
        </span>

        <h2 class="section-title">
            A fragrance for everyone.
        </h2>

        <p>
            Create an account and request wholesale access. After approval,
            eligible quantity-based prices appear on qualifying products and
            are applied at checkout.
        </p>

        <a href="<?= htmlspecialchars($wholesaleUrl, ENT_QUOTES, 'UTF-8'); ?>"
           class="btn btn-primary">
            <?= htmlspecialchars($wholesaleLabel, ENT_QUOTES, 'UTF-8'); ?>
        </a>

    </section>


    <!-- =================================
         FINAL CALL TO ACTION
    ================================== -->
    <section class="final-cta">

        <div class="final-cta-content">

            <span class="section-label">
                YOUR NEXT SIGNATURE SCENT AWAITS
            </span>

            <h2>
                Make every moment<br>
                unforgettable.
            </h2>

            <a href="<?= htmlspecialchars($catalogueUrl, ENT_QUOTES, 'UTF-8'); ?>"
               class="btn btn-primary">
                Shop the Collection
            </a>

        </div>

    </section>

</main>
