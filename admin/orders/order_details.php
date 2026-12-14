/*
 * AI Contribution: 25%
 * Independent Contribution: 75%
 *
 * AI-assisted sections:
 * - Assistance with order retrieval and status validation.
 * - Debugging conditional payment and delivery logic.
 * - Assistance with formatting payment and order information.
 *
 * Independently developed:
 * - Order details page and layout.
 * - Customer information and delivery details display.
 * - Order items and payment records tables.
 * - Status update form and invoice navigation.
 */
<?php
require_once __DIR__ . '/../_bootstrap.php';
require_once __DIR__ . '/../../controllers/admin/OrderController.php';

$orderId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$controller = new OrderController($adminConnection);
$order = $orderId ? $controller->find($orderId) : null;
if (!$order) {
    http_response_code(404);
    exit('Order not found.');
}
$statuses = $controller->statusesFor($order);
admin_render_header('Order details');
?>
<div class="page-actions"><a class="button button-outline" href="<?= admin_h(admin_url('orders/order_list.php')); ?>">Back to orders</a><a class="button button-outline" href="<?= admin_h(admin_url('orders/print_invoice.php?id=' . (int) $order['order_id'])); ?>">Print invoice</a></div>
<div class="detail-grid">
    <section class="panel">
        <h2><?= admin_h($order['order_number']); ?></h2>
        <p><strong>Customer:</strong> <?= admin_h($order['first_name'] . ' ' . $order['last_name']); ?> <span class="muted">(<?= admin_h($order['email']); ?>)</span></p>
        <p><strong>Placed:</strong> <?= admin_h(date('d M Y H:i', strtotime($order['created_at']))); ?></p>
        <p><strong>Fulfilment:</strong> <?= admin_h(ucfirst($order['fulfilment_method'])); ?></p>
        <?php if ($order['fulfilment_method'] === 'delivery'): ?>
            <div class="address-block"><strong>Delivery address</strong><br><?= admin_h($order['recipient_name']); ?><br><?= admin_h($order['delivery_phone']); ?><br><?= admin_h($order['address_line']); ?><br><?= admin_h($order['city'] . ', ' . ($order['region'] ?? '')); ?>
                <?php if (!empty($order['delivery_notes'])): ?><br><strong>Location instructions:</strong><br><?= nl2br(admin_h($order['delivery_notes'])); ?><?php endif; ?>
            </div>
        <?php else: ?><p class="muted">Customer pickup.</p><?php endif; ?>
        <?php if ($order['customer_notes']): ?><p><strong>Notes:</strong> <?= nl2br(admin_h($order['customer_notes'])); ?></p><?php endif; ?>
    </section>
    <section class="panel">
        <h2>Update status</h2>
        <form method="POST" action="<?= admin_h(admin_url('orders/update_order_status.php')); ?>">
            <?php admin_csrf_field(); ?>
            <input type="hidden" name="id" value="<?= (int) $order['order_id']; ?>">
            <label>Status<select name="order_status"><?php foreach ($statuses as $status): ?><option value="<?= admin_h($status); ?>" <?= $order['order_status'] === $status ? 'selected' : ''; ?>><?= admin_h(ucwords(str_replace('_', ' ', $status))); ?></option><?php endforeach; ?></select></label>
            <button class="button" type="submit">Save status</button>
        </form>
        <div class="summary-list">
            <div><span>Subtotal</span><strong>GHS <?= number_format((float) $order['subtotal'], 2); ?></strong></div>
            <div><span>Delivery</span><strong>GHS <?= number_format((float) $order['delivery_fee'], 2); ?></strong></div>
            <div><span>Total</span><strong>GHS <?= number_format((float) $order['total_amount'], 2); ?></strong></div>
        </div>
        <?php if ($order['payments']): ?>
            <h3>Payment records</h3>
            <div class="table-wrap"><table>
                <thead><tr><th>Payment</th><th>Amount</th><th>Status</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($order['payments'] as $payment): ?>
                    <?php
                    if ($payment['payment_gateway'] === 'cash_on_delivery') {
                        $methodLabel = 'Cash on delivery - delivery fee';
                    } elseif (
                        $payment['payment_gateway'] === 'paystack' &&
                        $payment['payment_status'] === 'pending'
                    ) {
                        $methodLabel = 'Paystack (Card or Mobile Money)';
                    } else {
                        $methodLabel = ucwords(str_replace('_', ' ', $payment['payment_method']));
                    }
                    ?>
                    <tr>
                        <td><?= admin_h($methodLabel); ?><br><span class="muted"><?= admin_h($payment['payment_gateway']); ?></span></td>
                        <td><?= admin_h($payment['currency']); ?> <?= number_format((float) $payment['amount'], 2); ?></td>
                        <td><?= admin_h(ucfirst($payment['payment_status'])); ?></td>
                        <td><a href="<?= admin_h(admin_url('payments/payment_details.php?id=' . (int) $payment['payment_id'])); ?>">Details</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table></div>
        <?php else: ?><p class="muted">No payment record.</p><?php endif; ?>
    </section>
</div>
<section class="panel">
    <h2>Items</h2>
    <div class="table-wrap"><table><thead><tr><th>Product</th><th>Quantity</th><th>Unit price</th><th>Line total</th></tr></thead><tbody>
    <?php foreach ($order['items'] as $item): ?><tr><td><?= admin_h($item['product_name_snapshot']); ?></td><td><?= (int) $item['quantity']; ?></td><td>GHS <?= number_format((float) $item['unit_price'], 2); ?></td><td>GHS <?= number_format((float) $item['line_total'], 2); ?></td></tr><?php endforeach; ?>
    <?php if (!$order['items']): ?><tr><td colspan="4" class="empty-state">No items in this order.</td></tr><?php endif; ?>
    </tbody></table></div>
</section>
<?php admin_render_footer(); ?>