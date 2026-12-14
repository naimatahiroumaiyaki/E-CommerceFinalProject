/*
 * AI Contribution: 25%
 * Independent Contribution: 75%
 *
 * AI-assisted sections:
 * - Assistance with payment status filtering and validation.
 * - Debugging conditional Paystack and cash payment display logic.
 * - Assistance with dynamic status badges and payment formatting.
 *
 * Independently developed:
 * - Payment listing table and page layout.
 * - Status filter form and navigation.
 * - Display of customer and transaction information.
 */
<?php
require_once __DIR__ . '/../_bootstrap.php';
require_once __DIR__ . '/../../controllers/admin/PaymentController.php';

$statuses = ['pending','successful','failed','cancelled','refunded'];
$status = trim((string) ($_GET['status'] ?? ''));
if (!in_array($status, $statuses, true)) $status = '';
$payments = (new PaymentController($adminConnection))->list($status);
admin_render_header('Payments');
?>
<div class="notice notice-info">Paystack transactions are verified automatically. Cash payments and other manual records require administrator confirmation; never mark a Paystack payment successful manually.</div>
<form class="filter-form" method="GET">
    <label>Status<select name="status"><option value="">All statuses</option><?php foreach ($statuses as $option): ?><option value="<?= admin_h($option); ?>" <?= $status === $option ? 'selected' : ''; ?>><?= admin_h(ucfirst($option)); ?></option><?php endforeach; ?></select></label>
    <button class="button button-small" type="submit">Filter</button>
</form>
<div class="table-wrap"><table>
    <thead><tr><th>Order</th><th>Customer</th><th>Method / gateway</th><th>Amount</th><th>Status</th><th>Reference</th><th>Date</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($payments as $payment): ?>
        <?php
        $gatewayLabel = $payment['payment_gateway'] === 'cash_on_delivery'
            ? 'Cash on delivery'
            : ucwords(str_replace('_', ' ', $payment['payment_gateway']));
        $methodLabel = $payment['payment_gateway'] === 'cash_on_delivery'
            ? 'Delivery fee (cash)'
            : (
                $payment['payment_gateway'] === 'paystack' &&
                $payment['payment_status'] === 'pending'
                    ? 'Paystack (Card or Mobile Money)'
                    : ucwords(str_replace('_', ' ', $payment['payment_method']))
            );
        ?>
        <tr><td><?= admin_h($payment['order_number']); ?></td>
            <td><?= admin_h($payment['first_name'] . ' ' . $payment['last_name']); ?><br><span class="muted"><?= admin_h($payment['email']); ?></span></td>
            <td><?= admin_h($methodLabel); ?><br><span class="muted"><?= admin_h($gatewayLabel); ?></span></td>
            <td><?= admin_h($payment['currency']); ?> <?= number_format((float) $payment['amount'], 2); ?></td>
            <td><span class="badge <?= $payment['payment_status'] === 'successful' ? 'badge-success' : ($payment['payment_status'] === 'pending' ? 'badge-muted' : 'badge-danger'); ?>"><?= admin_h(ucfirst($payment['payment_status'])); ?></span></td>
            <td><?= admin_h($payment['gateway_reference'] ?: '—'); ?></td>
            <td><?= admin_h(date('d M Y', strtotime($payment['created_at']))); ?></td>
            <td><a class="button button-small button-outline" href="<?= admin_h(admin_url('payments/payment_details.php?id=' . (int) $payment['payment_id'])); ?>">Details</a></td></tr>
    <?php endforeach; ?>
    <?php if (!$payments): ?><tr><td colspan="8" class="empty-state">No payments found.</td></tr><?php endif; ?>
    </tbody>
</table></div>
<?php admin_render_footer(); ?>