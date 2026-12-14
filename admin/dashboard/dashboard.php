/*
 * AI Contribution: 20%
 * Independent Contribution: 80%
 *
 * AI-assisted sections:
 * - Debugging dashboard data retrieval.
 * - Assistance with formatting sales and order data.
 *
 * Independently developed:
 * - Dashboard layout and statistical cards.
 * - Recent orders table and navigation.
 * - Integration into the admin interface.
 */
<?php
require_once __DIR__ . '/../_bootstrap.php';
require_once __DIR__ . '/../../controllers/admin/DashboardController.php';

$summary = (new DashboardController($adminConnection))->summary();
admin_render_header('Dashboard');
?>
<div class="stat-grid">
    <article class="stat-card"><span>Active products</span><strong><?= (int) $summary['products']; ?></strong><a href="<?= admin_h(admin_url('products/product_list.php')); ?>">Manage products</a></article>
    <article class="stat-card"><span>Active customers</span><strong><?= (int) $summary['customers']; ?></strong><a href="<?= admin_h(admin_url('customers/customer_list.php')); ?>">View customers</a></article>
    <article class="stat-card"><span>Orders awaiting payment</span><strong><?= (int) $summary['pending_orders']; ?></strong><a href="<?= admin_h(admin_url('orders/order_list.php?status=pending_payment')); ?>">Review orders</a></article>
    <article class="stat-card"><span>Pending reviews</span><strong><?= (int) $summary['pending_reviews']; ?></strong><a href="<?= admin_h(admin_url('reviews/review_list.php?status=pending')); ?>">Moderate reviews</a></article>
    <article class="stat-card"><span>Confirmed sales</span><strong>GHS <?= number_format((float) $summary['revenue'], 2); ?></strong><a href="<?= admin_h(admin_url('reports/sales_report.php')); ?>">Sales report</a></article>
    <article class="stat-card"><span>Low-stock products</span><strong><?= (int) $summary['low_stock']; ?></strong><a href="<?= admin_h(admin_url('inventory/inventory_list.php')); ?>">Review inventory</a></article>
</div>
<section class="panel">
    <div class="section-heading"><h2>Recent orders</h2><a href="<?= admin_h(admin_url('orders/order_list.php')); ?>">All orders</a></div>
    <div class="table-wrap"><table>
        <thead><tr><th>Order</th><th>Customer</th><th>Status</th><th>Total</th><th>Date</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($summary['recent_orders'] as $order): ?>
            <tr><td><?= admin_h($order['order_number']); ?></td>
                <td><?= admin_h($order['first_name'] . ' ' . $order['last_name']); ?></td>
                <td><?= admin_h(ucwords(str_replace('_', ' ', $order['order_status']))); ?></td>
                <td>GHS <?= number_format((float) $order['total_amount'], 2); ?></td>
                <td><?= admin_h(date('d M Y', strtotime($order['created_at']))); ?></td>
                <td><a class="button button-small button-outline" href="<?= admin_h(admin_url('orders/order_details.php?id=' . (int) $order['order_id'])); ?>">Open</a></td></tr>
        <?php endforeach; ?>
        <?php if (!$summary['recent_orders']): ?><tr><td colspan="6" class="empty-state">No orders yet.</td></tr><?php endif; ?>
        </tbody>
    </table></div>
</section>
<?php admin_render_footer(); ?>