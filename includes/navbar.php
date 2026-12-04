
<?php
$baseUrl = defined('APP_BASE_URL')
    ? rtrim(APP_BASE_URL, '/')
    : '';

$homeUrl = $baseUrl . '/index.php';
$catalogueUrl = $baseUrl . '/views/products/catalogue.php';
$loginUrl = $baseUrl . '/views/auth/login.php';
$registerUrl = $baseUrl . '/views/auth/register.php';
$cartUrl = $baseUrl . '/views/cart/cart.php';
?>

<header class="site-header">
    <div class="site-header-inner">

        <!-- Brand Logo -->
        <a href="<?= htmlspecialchars($homeUrl, ENT_QUOTES, 'UTF-8'); ?>"
           class="site-logo">
            BINTA
            <span class="logo-subtitle">TIME TELL PERFUME</span>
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

            <div class="header-actions">

                <a href="<?= htmlspecialchars($loginUrl, ENT_QUOTES, 'UTF-8'); ?>"
                   class="nav-account">
                    Sign In
                </a>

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
