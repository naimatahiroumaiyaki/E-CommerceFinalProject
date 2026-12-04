
<?php
$pageTitle = 'Binta Time Tell Perfume | The Art of Fragrance';

$pageDescription = 'Discover your signature scent at Binta Time Tell Perfume. Explore our fragrance collection for retail and wholesale customers.';

$baseUrl = defined('APP_BASE_URL')
    ? rtrim(APP_BASE_URL, '/')
    : '';

$assetUrl = $baseUrl . '/assets/images';
$catalogueUrl = $baseUrl . '/views/products/catalogue.php';
$registerUrl = $baseUrl . '/views/auth/register.php';
?>

<main>

    <!-- =================================
         HERO: LUXURY CAMPAIGN
    ================================== -->
    <section class="hero hero-dragon">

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
            <span>SCENT IS YOUR SIGNATURE</span>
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
                    <span class="section-label">THE COLLECTION</span>
                    <h3>For Her</h3>
                    <p>Discover captivating fragrances.</p>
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
                    <span class="section-label">THE COLLECTION</span>
                    <h3>For Him</h3>
                    <p>Explore confidence in every note.</p>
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
                    <span class="section-label">THE EXPERIENCE</span>
                    <h3>Luxury Finds</h3>
                    <p>Fragrances for unforgettable moments.</p>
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
                src="<?= htmlspecialchars($assetUrl . '/brand-story-editorial.png', ENT_QUOTES, 'UTF-8'); ?>"
                alt="A confident woman presenting Binta perfume against flowing bronze fabric"
                loading="lazy">
        </div>

        <div class="story-content">

            <span class="section-label">
                THE BINTA EXPERIENCE
            </span>

            <h2 class="section-title">
                Your scent.<br>
                Your presence.<br>
                Your story.
            </h2>

            <p>
                At Binta Time Tell Perfume, we believe that
                fragrance is more than something you wear.
                It is part of how you express yourself and
                the impression you leave behind.
            </p>

            <a href="<?= htmlspecialchars($catalogueUrl, ENT_QUOTES, 'UTF-8'); ?>"
               class="btn btn-primary">
                Find Your Fragrance
            </a>

        </div>

    </section>


    <!-- =================================
         RETAIL & WHOLESALE
    ================================== -->
    <section class="wholesale-section" id="wholesale">

        <span class="section-label">
            MORE WAYS TO EXPERIENCE BINTA
        </span>

        <h2 class="section-title">
            A fragrance for everyone.
        </h2>

        <p>
            Whether you are choosing a fragrance for yourself
            or purchasing in larger quantities, explore
            the Binta Time Tell shopping experience.
        </p>

        <a href="<?= htmlspecialchars($registerUrl, ENT_QUOTES, 'UTF-8'); ?>"
           class="btn btn-primary">
            Create Your Account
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
