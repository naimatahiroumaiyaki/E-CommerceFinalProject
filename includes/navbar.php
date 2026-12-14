
<?php
require_once __DIR__ . '/csrf.php';

$baseUrl = defined('APP_BASE_URL')
    ? rtrim(APP_BASE_URL, '/')
    : '';

$homeUrl = $baseUrl . '/index.php';
$catalogueUrl = $baseUrl . '/views/products/catalogue.php';
$loginUrl = $baseUrl . '/views/auth/login.php';
$registerUrl = $baseUrl . '/views/auth/register.php';
$cartUrl = $baseUrl . '/views/cart/cart.php';
$profileUrl = $baseUrl . '/views/account/profile.php';
$ordersUrl = $baseUrl . '/views/orders/order_history.php';
$policyUrl = $baseUrl . '/views/policies/store_policy.php';
$logoutUrl = $baseUrl . '/controllers/auth.php';
$isSignedIn = !empty($_SESSION['user_id']);
$isAdmin = $isSignedIn && ($_SESSION['user_role'] ?? '') === 'admin';
?>

<header class="site-header">
    <div class="site-header-inner">

        <!-- Brand Logo -->
        <a href="<?= htmlspecialchars($homeUrl, ENT_QUOTES, 'UTF-8'); ?>"
           class="site-logo">
            BINTU ÉVORA
            <span class="logo-subtitle">FRAGRANCES</span>
        </a>

        <!-- Mobile Menu Button -->
        <button class="mobile-menu-toggle"
                id="mobileMenuToggle"
                type="button"
                aria-label="Open navigation menu"
                aria-expanded="false"
                aria-controls="mainNavigation">
            <span></span>
            <span></span>
            <span></span>
        </button>

        <!-- Main Navigation -->
        <nav class="site-nav" id="mainNavigation">

            <a href="<?= htmlspecialchars($homeUrl, ENT_QUOTES, 'UTF-8'); ?>">
                Home
            </a>

            <a href="<?= htmlspecialchars($catalogueUrl, ENT_QUOTES, 'UTF-8'); ?>">
                Collections
            </a>

            <a href="<?= htmlspecialchars($homeUrl, ENT_QUOTES, 'UTF-8'); ?>#our-story">
                Our Story
            </a>

            <a href="<?= htmlspecialchars($homeUrl, ENT_QUOTES, 'UTF-8'); ?>#wholesale">
                Wholesale
            </a>

            <a href="<?= htmlspecialchars($policyUrl, ENT_QUOTES, 'UTF-8'); ?>">
                Delivery & Returns
            </a>

            <div class="header-actions">

                <?php if ($isSignedIn): ?>
                    <?php if ($isAdmin): ?>
                        <a href="<?= htmlspecialchars($baseUrl . '/admin/dashboard/dashboard.php', ENT_QUOTES, 'UTF-8'); ?>"
                           class="nav-account">Administration</a>
                    <?php endif; ?>
                    <a href="<?= htmlspecialchars($profileUrl, ENT_QUOTES, 'UTF-8'); ?>"
                       class="nav-account">My Account</a>
                    <a href="<?= htmlspecialchars($ordersUrl, ENT_QUOTES, 'UTF-8'); ?>"
                       class="nav-account">My Orders</a>
                    <form action="<?= htmlspecialchars($logoutUrl, ENT_QUOTES, 'UTF-8'); ?>"
                          method="POST" class="nav-logout-form">
                        <input type="hidden" name="csrf_token"
                               value="<?= htmlspecialchars(generateCsrfToken(), ENT_QUOTES, 'UTF-8'); ?>">
                        <button type="submit" name="logout" class="nav-account nav-logout">
                            Log Out
                        </button>
                    </form>
                <?php else: ?>
                    <a href="<?= htmlspecialchars($loginUrl, ENT_QUOTES, 'UTF-8'); ?>"
                       class="nav-account">Sign In</a>
                    <a href="<?= htmlspecialchars($registerUrl, ENT_QUOTES, 'UTF-8'); ?>"
                       class="nav-account">Create Account</a>
                <?php endif; ?>

                <a href="<?= htmlspecialchars($cartUrl, ENT_QUOTES, 'UTF-8'); ?>"
                   class="nav-cart">
                    Shopping Bag
                </a>

            </div>

        </nav>

    </div>
</header>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const menuButton = document.getElementById('mobileMenuToggle');
    const navigation = document.getElementById('mainNavigation');

    if (!menuButton || !navigation) {
        return;
    }

    menuButton.addEventListener('click', function () {
        const isOpen = navigation.classList.toggle('is-open');

        menuButton.classList.toggle('is-active', isOpen);
        menuButton.setAttribute('aria-expanded', String(isOpen));
        menuButton.setAttribute(
            'aria-label',
            isOpen ? 'Close navigation menu' : 'Open navigation menu'
        );
    });
});
</script>
