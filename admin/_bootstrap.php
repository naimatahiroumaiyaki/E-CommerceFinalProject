/*
 * AI Contribution: 40%
 * Independent Contribution: 60%
 *
 * AI-assisted sections:
 * - Assistance with database connection error handling.
 * - Debugging CSRF validation and secure POST request handling.
 * - Guidance on session flash messages and safe redirection.
 * - Assistance with SQL order notifications and reusable PHP functions.
 *
 * Independently developed:
 * - Admin dashboard structure and navigation.
 * - Header, footer, and sidebar layout.
 * - Integration of administrative pages.
 */
<?php

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../config/database.php';

try {
    $adminDatabase = new Database();
    $adminConnection = $adminDatabase->getConnection();
} catch (Throwable $exception) {
    error_log('Admin database initialization failed: ' . $exception->getMessage());
    http_response_code(503);
    exit('The administration database is currently unavailable.');
}
$adminBaseUrl = rtrim(APP_BASE_URL, '/') . '/admin';

function admin_h($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function admin_url(string $path = ''): string
{
    global $adminBaseUrl;

    return $adminBaseUrl . ($path === '' ? '' : '/' . ltrim($path, '/'));
}

function admin_redirect(string $path): void
{
    header('Location: ' . admin_url($path));
    exit;
}

function admin_flash(string $type, string $message): void
{
    $_SESSION['admin_flash'] = [
        'type' => $type,
        'message' => $message
    ];
}

function admin_error_message(Throwable $exception, string $fallback): string
{
    error_log('Admin operation failed: ' . $exception->getMessage());

    if ($exception instanceof mysqli_sql_exception && $exception->getCode() === 1062) {
        return 'That value is already in use. Choose a different one.';
    }

    return $fallback;
}

function admin_order_notification_count(mysqli $connection): int
{
    $result = $connection->query(
        "SELECT COUNT(*) AS order_count
         FROM fp_orders
         WHERE order_status IN ('pending_payment', 'paid')"
    );
    $row = $result->fetch_assoc();

    return (int) ($row['order_count'] ?? 0);
}

function admin_render_header(string $title): void
{
    global $adminConnection;

    $orderNotificationCount = admin_order_notification_count($adminConnection);
    $flash = $_SESSION['admin_flash'] ?? null;
    unset($_SESSION['admin_flash']);
    $flashType = is_array($flash) && in_array(
        $flash['type'] ?? '',
        ['success', 'error'],
        true
    ) ? $flash['type'] : '';
    $flashMessage = is_array($flash) ? (string) ($flash['message'] ?? '') : '';
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title><?= admin_h($title); ?> | Bintu Évora Admin</title>
        <link rel="stylesheet" href="<?= admin_h(admin_url('assets/css/admin.css')); ?>">
    </head>
    <body class="admin-body">
    <div class="admin-shell">
        <aside class="admin-sidebar">
            <a class="admin-brand" href="<?= admin_h(admin_url('dashboard/dashboard.php')); ?>">
                BINTU ÉVORA <span>ADMINISTRATION</span>
            </a>
            <nav class="admin-nav" aria-label="Administration">
                <a href="<?= admin_h(admin_url('dashboard/dashboard.php')); ?>">Dashboard</a>
                <a href="<?= admin_h(admin_url('products/product_list.php')); ?>">Products</a>
                <a href="<?= admin_h(admin_url('categories/category_list.php')); ?>">Categories</a>
                <a href="<?= admin_h(admin_url('brands/brand_list.php')); ?>">Brands</a>
                <a href="<?= admin_h(admin_url('inventory/inventory_list.php')); ?>">Inventory</a>
                <a href="<?= admin_h(admin_url('orders/order_list.php')); ?>">
                    Orders
                    <span
                        id="adminOrderNotificationBadge"
                        class="admin-nav-badge"
                        data-count-url="<?= admin_h(admin_url('orders/order_notification_count.php')); ?>"
                        aria-label="<?= $orderNotificationCount; ?> orders awaiting action"
                        <?= $orderNotificationCount === 0 ? 'hidden' : ''; ?>
                    ><?= $orderNotificationCount > 0 ? $orderNotificationCount : ''; ?></span>
                </a>
                <a href="<?= admin_h(admin_url('payments/payment_list.php')); ?>">Payments</a>
                <a href="<?= admin_h(admin_url('customers/customer_list.php')); ?>">Customers</a>
                <details>
                    <summary>Wholesale</summary>
                    <a href="<?= admin_h(admin_url('wholesale/wholesale_applications.php')); ?>">Applications</a>
                    <a href="<?= admin_h(admin_url('wholesale/pricing.php')); ?>">Price tiers</a>
                </details>
                <a href="<?= admin_h(admin_url('reviews/review_list.php')); ?>">Reviews</a>
                <details>
                    <summary>Reports</summary>
                    <a href="<?= admin_h(admin_url('reports/sales_report.php')); ?>">Sales</a>
                    <a href="<?= admin_h(admin_url('reports/inventory_report.php')); ?>">Inventory</a>
                    <a href="<?= admin_h(admin_url('reports/customer_report.php')); ?>">Customers</a>
                </details>
            </nav>
            <a class="admin-back-link" href="<?= admin_h(rtrim(APP_BASE_URL, '/') . '/index.php'); ?>">
                View storefront
            </a>
        </aside>
        <main class="admin-main">
            <header class="admin-topbar">
                <div>
                    <p class="eyebrow">BINTU ÉVORA FRAGRANCES</p>
                    <h1><?= admin_h($title); ?></h1>
                </div>
                <div class="admin-user">
                    <span><?= admin_h($_SESSION['user_name'] ?? 'Administrator'); ?></span>
                    <form action="<?= admin_h(rtrim(APP_BASE_URL, '/') . '/controllers/auth.php'); ?>"
                          method="POST">
                        <input type="hidden" name="csrf_token"
                               value="<?= admin_h(generateCsrfToken()); ?>">
                        <button class="button button-outline" name="logout" value="1"
                                type="submit">Log out</button>
                    </form>
                </div>
            </header>
            <section class="admin-content">
                <?php if ($flashMessage !== ''): ?>
                    <div class="notice notice-<?= admin_h($flashType); ?>" role="status">
                        <?= admin_h($flashMessage); ?>
                    </div>
                <?php endif; ?>
    <?php
}

function admin_render_footer(): void
{
    ?>
            </section>
        </main>
    </div>
    <script src="<?= admin_h(admin_url('assets/js/admin.js')); ?>" defer></script>
    </body>
    </html>
    <?php
}

function admin_csrf_field(): void
{
    echo '<input type="hidden" name="csrf_token" value="'
        . admin_h(generateCsrfToken()) . '">';
}

function admin_require_post(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        header('Allow: POST');
        exit('Method not allowed.');
    }

    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        admin_flash('error', 'Your session expired. Refresh the page and try again.');
        $referer = $_SERVER['HTTP_REFERER'] ?? '';
        $adminPath = parse_url($referer, PHP_URL_PATH);
        $basePath = parse_url(APP_BASE_URL, PHP_URL_PATH) ?: '';
        $adminPrefix = $basePath . '/admin/';

        if (is_string($adminPath) && strpos($adminPath, $adminPrefix) === 0) {
            $relativePath = substr($adminPath, strlen($adminPrefix));
            $location = admin_url($relativePath);
            $query = parse_url($referer, PHP_URL_QUERY);
            if (is_string($query) && $query !== '') {
                $location .= '?' . $query;
            }
            header('Location: ' . $location);
            exit;
        }

        admin_redirect('dashboard/dashboard.php');
    }
}
