/*
 * AI Contribution: 20%
 * Independent Contribution: 80%
 *
 * AI-assisted sections:
 * - Assistance with conditional delivery and pickup information.
 * - Debugging payment status display and currency formatting.
 * - Guidance on dynamic invoice data retrieval.
 *
 * Independently developed:
 * - Invoice page structure and layout.
 * - Customer details and purchased items table.
 * - Order totals and print functionality.
 */
<?php
require_once __DIR__ . '/../_bootstrap.php';
require_once __DIR__ . '/../../controllers/admin/OrderController.php';

$orderId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$order = $orderId ? (new OrderController($adminConnection))->find($orderId) : null;
if (!$order) {
    http_response_code(404);
    exit('Order not found.');
}
admin_render_header('Invoice ' . $order['order_number']);
?>
<div class="page-actions print-actions">
    <a class="button button-outline" href="<?= admin_h(admin_url('orders/order_details.php?id=' . (int) $order['order_id'])); ?>">Back to order</a>
    <button class="button" type="button" onclick="window.print()">Print</button>
</div>
<article class="invoice panel">
    <div class="invoice-head"><div><p class="eyebrow">BINTU ÉVORA FRAGRANCES</p><h2>Order invoice</h2></div><div><strong><?= admin_h($order['order_number']); ?></strong><p><?= admin_h(date('d M Y', strtotime($order['created_at']))); ?></p></div></div>
    <div class="detail-grid">
        <div><h3>Customer</h3><p><?= admin_h($order['first_name'] . ' ' . $order['last_name']); ?><br><?= admin_h($order['email']); ?><br><?= admin_h($order['account_phone'] ?: ''); ?></p></div>
        <div><h3>Fulfilment</h3><p><?= admin_h(ucfirst($order['fulfilment_method'])); ?>
            <?php if ($order['fulfilment_method'] === 'delivery'): ?><br><?= admin_h($order['recipient_name']); ?><br><?= admin_h($order['delivery_phone']); ?><br><?= admin_h($order['address_line']); ?><br><?= admin_h($order['city'] . ', ' . ($order['region'] ?? '')); ?>
                <?php if (!empty($order['delivery_notes'])): ?><br><strong>Location instructions:</strong><br><?= nl2br(admin_h($order['delivery_notes'])); ?><?php endif; ?>
            <?php else: ?><br>Nima Market, Accra<br>Pickup hours: 9:00 AM to 5:00 PM<?php endif; ?>
        </p></div>
    </div>
    <div class="table-wrap"><table><thead><tr><th>Item</th><th>Quantity</th><th>Unit price</th><th>Total</th></tr></thead><tbody>
        <?php foreach ($order['items'] as $item): ?><tr><td><?= admin_h($item['product_name_snapshot']); ?></td><td><?= (int) $item['quantity']; ?></td><td>GHS <?= number_format((float) $item['unit_price'], 2); ?></td><td>GHS <?= number_format((float) $item['line_total'], 2); ?></td></tr><?php endforeach; ?>
    </tbody></table></div>
    <div class="invoice-total">
        <div><span>Subtotal</span><strong>GHS <?= number_format((float) $order['subtotal'], 2); ?></strong></div>
        <div><span>Delivery</span><strong>GHS <?= number_format((float) $order['delivery_fee'], 2); ?></strong></div>
        <div><span>Total</span><strong>GHS <?= number_format((float) $order['total_amount'], 2); ?></strong></div>
        <?php foreach ($order['payments'] as $payment): ?>
            <?php if ($payment['payment_gateway'] === 'cash_on_delivery'): ?>
                <div>
                    <span>Delivery fee collection</span>
                    <strong>
                        GHS <?= number_format((float) $payment['amount'], 2); ?>
                        - <?= admin_h(ucfirst($payment['payment_status'])); ?> in cash at delivery
                    </strong>
                </div>
            <?php endif; ?>
        <?php endforeach; ?>
    </div>
    <p><strong>Status:</strong> <?= admin_h(ucwords(str_replace('_', ' ', $order['order_status']))); ?></p>
</article>
<?php admin_render_footer(); ?>