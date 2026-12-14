
<?php
$baseUrl = defined('APP_BASE_URL')
    ? rtrim(APP_BASE_URL, '/')
    : '';

$homeUrl = $baseUrl . '/index.php';
$catalogueUrl = $baseUrl . '/views/products/catalogue.php';
$loginUrl = $baseUrl . '/views/auth/login.php';
$registerUrl = $baseUrl . '/views/auth/register.php';
$policyUrl = $baseUrl . '/views/policies/store_policy.php';
?>

<footer class="site-footer">

    <div class="footer-content">

        <!-- Brand Information -->
        <div class="footer-column">

            <a href="<?= htmlspecialchars($homeUrl, ENT_QUOTES, 'UTF-8'); ?>"
               class="site-logo">
                BINTU ÉVORA
                <span class="logo-subtitle">FRAGRANCES</span>
            </a>

            <p>
                Discover fragrances that express your personality,
                elevate your presence and make every moment memorable.
            </p>

            <p class="footer-tagline">
                THE ART OF FRAGRANCE.
            </p>

            <h3>Visit or contact us</h3>
            <a href="https://maps.google.com/?q=Nima+Market,+Accra,+Ghana"
               target="_blank" rel="noopener noreferrer">
                Nima Market, Accra, Ghana
            </a>
            <a href="mailto:<?= htmlspecialchars(APP_SUPPORT_EMAIL, ENT_QUOTES, 'UTF-8'); ?>">
                <?= htmlspecialchars(APP_SUPPORT_EMAIL, ENT_QUOTES, 'UTF-8'); ?>
            </a>
            <a href="tel:<?= htmlspecialchars(preg_replace('/\s+/', '', APP_SUPPORT_PHONE), ENT_QUOTES, 'UTF-8'); ?>">
                <?= htmlspecialchars(APP_SUPPORT_PHONE, ENT_QUOTES, 'UTF-8'); ?>
            </a>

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

            <a href="<?= htmlspecialchars($policyUrl, ENT_QUOTES, 'UTF-8'); ?>">
                Delivery, Pickup & Returns
            </a>

        </div>

        <!-- Customer Account -->
        <div class="footer-column">

            <h3>My Account</h3>

            <?php if (!empty($_SESSION['user_id'])): ?>
                <a href="<?= htmlspecialchars($baseUrl . '/views/account/profile.php', ENT_QUOTES, 'UTF-8'); ?>">
                    My Profile
                </a>

                <a href="<?= htmlspecialchars($baseUrl . '/views/orders/order_history.php', ENT_QUOTES, 'UTF-8'); ?>">
                    My Orders
                </a>

                <a href="<?= htmlspecialchars($baseUrl . '/views/reviews/submit_review.php', ENT_QUOTES, 'UTF-8'); ?>">
                    Write a Review
                </a>
            <?php else: ?>
                <a href="<?= htmlspecialchars($loginUrl, ENT_QUOTES, 'UTF-8'); ?>">
                    Sign In
                </a>

                <a href="<?= htmlspecialchars($registerUrl, ENT_QUOTES, 'UTF-8'); ?>">
                    Create Account
                </a>
            <?php endif; ?>

            <a href="<?= htmlspecialchars($catalogueUrl, ENT_QUOTES, 'UTF-8'); ?>">
                Shop Fragrances
            </a>

        </div>

    </div>

    <div class="footer-bottom">

        <p>
            &copy; <?= date('Y'); ?> Bintu Évora Fragrances.
            All rights reserved.
        </p>

    </div>

</footer>

</body>
</html>
