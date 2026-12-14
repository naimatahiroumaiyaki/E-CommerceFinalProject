/*
 * AI Contribution: 15%
 * Independent Contribution: 85%
 *
 * AI-assisted sections:
 * - Assistance with calculating total customer spending.
 * - Debugging customer data retrieval and financial formatting.
 *
 * Independently developed:
 * - Customer report layout and summary cards.
 * - Customer information and order statistics table.
 * - Integration into the admin reporting interface.
 */
<?php
require_once __DIR__ . '/../_bootstrap.php';
require_once __DIR__ . '/../../controllers/admin/ReportController.php';

$customers = (new ReportController($adminConnection))->customers();
$totalSpend = 0.0;
foreach ($customers as $customer) {
    $totalSpend += (float) $customer['lifetime_total'];
}
admin_render_header('Customer report');
?>
<div class="stat-grid stat-grid-compact">
    <article class="stat-card"><span>Customer accounts</span><strong><?= count($customers); ?></strong></article>
    <article class="stat-card"><span>Lifetime order value</span><strong>GHS <?= number_format($totalSpend, 2); ?></strong></article>
</div>
<div class="table-wrap"><table><thead><tr><th>Customer</th><th>Type</th><th>Status</th><th>Orders</th><th>Lifetime order value</th><th>Joined</th></tr></thead><tbody>
<?php foreach ($customers as $customer): ?><tr><td><?= admin_h($customer['first_name'] . ' ' . $customer['last_name']); ?><br><span class="muted"><?= admin_h($customer['email']); ?></span></td><td><?= admin_h(ucfirst($customer['customer_type'])); ?></td><td><?= admin_h(ucfirst($customer['account_status'])); ?></td><td><?= (int) $customer['order_count']; ?></td><td>GHS <?= number_format((float) $customer['lifetime_total'], 2); ?></td><td><?= admin_h(date('d M Y', strtotime($customer['created_at']))); ?></td></tr><?php endforeach; ?>
<?php if (!$customers): ?><tr><td colspan="6" class="empty-state">No customer accounts found.</td></tr><?php endif; ?>
</tbody></table></div>
<?php admin_render_footer(); ?>