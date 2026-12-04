
<?php
$baseUrl = defined('APP_BASE_URL')
    ? rtrim(APP_BASE_URL, '/')
    : '';

$homeUrl = $baseUrl . '/index.php';
$catalogueUrl = $baseUrl . '/views/products/catalogue.php';
$loginUrl = $baseUrl . '/views/auth/login.php';
$registerUrl = $baseUrl . '/views/auth/register.php';
?>

<footer class="site-footer">

    <div class="footer-content">

        <!-- Brand Information -->
        <div class="footer-column">

            <a href="<?= htmlspecialchars($homeUrl, ENT_QUOTES, 'UTF-8'); ?>"
               class="site-logo">
                BINTA
                <span class="logo-subtitle">TIME TELL PERFUME</span>
            </a>

            <p>
                Discover fragrances that express your personality,
                elevate your presence and make every moment memorable.
            </p>

            <p class="footer-tagline">
                THE ART OF FRAGRANCE.
            </p>

        </div>

        <!-- Explore -->
        <div class="footer-column">

            <h3>Explore</h3>

            <a href="<?= htmlspecialchars($homeUrl, ENT_QUOTES, 'UTF-8'); ?>">
                Home
            </a>

            <a href="<?= htmlspecialchars($catalogueUrl, ENT_QUOTES, 'UTF-8'); ?>">
                Our Collection
            </a>

            <a href="<?= htmlspecialchars($homeUrl, ENT_QUOTES, 'UTF-8'); ?>#our-story">
                Our Story
            </a>

            <a href="<?= htmlspecialchars($homeUrl, ENT_QUOTES, 'UTF-8'); ?>#wholesale">
                Wholesale
            </a>

        </div>

        <!-- Customer Account -->
        <div class="footer-column">

            <h3>My Account</h3>

            <a href="<?= htmlspecialchars($loginUrl, ENT_QUOTES, 'UTF-8'); ?>">
                Sign In
            </a>

            <a href="<?= htmlspecialchars($registerUrl, ENT_QUOTES, 'UTF-8'); ?>">
                Create Account
            </a>

            <a href="<?= htmlspecialchars($catalogueUrl, ENT_QUOTES, 'UTF-8'); ?>">
                Shop Fragrances
            </a>

        </div>

    </div>

    <div class="footer-bottom">

        <p>
            &copy; <?= date('Y'); ?> Binta Time Tell Perfume.
            All rights reserved.
        </p>

    </div>

</footer>

</body>
</html>
