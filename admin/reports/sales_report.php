/*
 * AI Contribution: 25%
 * Independent Contribution: 75%
 *
 * AI-assisted sections:
 * - Assistance with date-range filtering and report generation.
 * - Debugging sales calculations and financial data aggregation.
 * - Assistance with exception handling and currency formatting.
 *
 * Independently developed:
 * - Sales report layout and summary cards.
 * - Daily sales table and date selection form.
 * - Integration with the admin reporting system.
 */
<?php
require_once __DIR__ . '/../_bootstrap.php';
require_once __DIR__ . '/../../controllers/admin/ReportController.php';

$today = gmdate('Y-m-d');
$from = (string) ($_GET['from'] ?? gmdate('Y-m-d', strtotime('-29 days')));
$to = (string) ($_GET['to'] ?? $today);
$error = '';
$rows = [];
try {
    $rows = (new ReportController($adminConnection))->sales($from, $to);
} catch (DomainException $exception) {
    $error = $exception->getMessage();
}
$orders = 0;
$gross = 0.0;
$confirmed = 0.0;
foreach ($rows as $row) {
    $orders += (int) $row['order_count'];
    $gross += (float) $row['gross_total'];
    $confirmed += (float) $row['confirmed_total'];
}
admin_render_header('Sales report');
?>
<?php if ($error !== ''): ?><div class="notice notice-error" role="alert"><?= admin_h($error); ?></div><?php endif; ?>
<form class="filter-form" method="GET">
    <label>From<input type="date" name="from" required value="<?= admin_h($from); ?>"></label>
    <label>To<input type="date" name="to" required value="<?= admin_h($to); ?>"></label>
    <button class="button button-small" type="submit">Run report</button>
</form>
<div class="stat-grid stat-grid-compact">
    <article class="stat-card"><span>Orders in range</span><strong><?= $orders; ?></strong></article>
    <article class="stat-card"><span>Gross order value</span><strong>GHS <?= number_format($gross, 2); ?></strong></article>
    <article class="stat-card"><span>Confirmed sales</span><strong>GHS <?= number_format($confirmed, 2); ?></strong></article>
</div>
<div class="table-wrap"><table><thead><tr><th>Date</th><th>Orders</th><th>Gross total</th><th>Confirmed total</th></tr></thead><tbody>
<?php foreach ($rows as $row): ?><tr><td><?= admin_h(date('d M Y', strtotime($row['report_date']))); ?></td><td><?= (int) $row['order_count']; ?></td><td>GHS <?= number_format((float) $row['gross_total'], 2); ?></td><td>GHS <?= number_format((float) $row['confirmed_total'], 2); ?></td></tr><?php endforeach; ?>
<?php if (!$rows && $error === ''): ?><tr><td colspan="4" class="empty-state">No orders in this date range.</td></tr><?php endif; ?>
</tbody></table></div>
<p class="form-help">Cancelled and refunded orders are excluded. Confirmed sales count successful payments actually received, including separately collected delivery fees.</p>
<?php admin_render_footer(); ?>