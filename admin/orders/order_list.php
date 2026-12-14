/*
 * AI Contribution: 15%
 * Independent Contribution: 85%
 *
 * AI-assisted sections:
 * - Assistance with order status filtering and input validation.
 * - Debugging dynamic order retrieval and status formatting.
 *
 * Independently developed:
 * - Order listing table and page layout.
 * - Customer, order, and fulfilment information display.
 * - Status filter and order navigation.
 */
<?php
require_once __DIR__ . '/../_bootstrap.php';
require_once __DIR__ . '/../../controllers/admin/OrderController.php';

$validStatuses = ['pending_payment','paid','processing','ready_for_pickup','shipped','completed','cancelled','refunded'];
$status = trim((string) ($_GET['status'] ?? ''));
if (!in_array($status, $validStatuses, true)) $status = '';
$orders = (new OrderController($adminConnection))->list($status);
admin_render_header('Orders');
?>
<div class="page-actions"><p>Review fulfilment, order totals, and payment progress.</p></div>
<form class="filter-form" method="GET">
    <label>Status<select name="status"><option value="">All statuses</option>
        <?php foreach ($validStatuses as $option): ?><option value="<?= admin_h($option); ?>" <?= $status === $option ? 'selected' : ''; ?>><?= admin_h(ucwords(str_replace('_', ' ', $option))); ?></option><?php endforeach; ?>
    </select></label>
    <button class="button button-small" type="submit">Filter</button>
    <a class="button button-small button-outline" href="<?= admin_h(admin_url('orders/order_list.php')); ?>">Clear</a>
</form>
<div class="table-wrap"><table>
    <thead><tr><th>Order</th><th>Customer</th><th>Fulfilment</th><th>Status</th><th>Total</th><th>Placed</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($orders as $order): ?>
        <tr><td><?= admin_h($order['order_number']); ?></td>
            <td><?= admin_h($order['first_name'] . ' ' . $order['last_name']); ?><br><span class="muted"><?= admin_h($order['email']); ?></span></td>
            <td><?= admin_h(ucfirst($order['fulfilment_method'])); ?></td>
            <td><span class="badge badge-muted"><?= admin_h(ucwords(str_replace('_', ' ', $order['order_status']))); ?></span></td>
            <td>GHS <?= number_format((float) $order['total_amount'], 2); ?></td>
            <td><?= admin_h(date('d M Y', strtotime($order['created_at']))); ?></td>
            <td><a class="button button-small button-outline" href="<?= admin_h(admin_url('orders/order_details.php?id=' . (int) $order['order_id'])); ?>">View</a></td></tr>
    <?php endforeach; ?>
    <?php if (!$orders): ?><tr><td colspan="7" class="empty-state">No orders match this filter.</td></tr><?php endif; ?>
    </tbody>
</table></div>
<?php admin_render_footer(); ?>