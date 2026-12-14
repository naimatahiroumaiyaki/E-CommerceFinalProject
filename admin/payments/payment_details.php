/*
 * AI Contribution: 35%
 * Independent Contribution: 65%
 *
 * AI-assisted sections:
 * - Assistance with payment status transition logic using match().
 * - Debugging Paystack and cash-on-delivery payment conditions.
 * - Guidance on preventing invalid payment status updates.
 *
 * Independently developed:
 * - Payment details page and layout.
 * - Customer and transaction information display.
 * - Payment verification form and navigation.
 */
<?php
require_once __DIR__ . '/../_bootstrap.php';
require_once __DIR__ . '/../../controllers/admin/PaymentController.php';

$paymentId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$payment = $paymentId ? (new PaymentController($adminConnection))->find($paymentId) : null;
if (!$payment) {
    http_response_code(404);
    exit('Payment not found.');
}
$isPaystackPayment = $payment['payment_gateway'] === 'paystack';
$isDeliveryCashPayment = $payment['payment_gateway'] === 'cash_on_delivery';
$nextStatuses = $isDeliveryCashPayment
    ? ($payment['payment_status'] === 'pending' ? ['successful'] : [])
    : match ($payment['payment_status']) {
        'pending' => ['successful', 'failed', 'cancelled'],
        'successful' => ['refunded'],
        default => []
    };
$gatewayLabel = $payment['payment_gateway'] === 'cash_on_delivery'
    ? 'Cash on delivery (delivery fee)'
    : ucwords(str_replace('_', ' ', $payment['payment_gateway']));
admin_render_header('Payment details');
?>
<div class="page-actions"><a class="button button-outline" href="<?= admin_h(admin_url('payments/payment_list.php')); ?>">Back to payments</a><a class="button button-outline" href="<?= admin_h(admin_url('orders/order_details.php?id=' . (int) $payment['order_id'])); ?>">Open order</a></div>
<div class="detail-grid">
    <section class="panel">
        <h2>Payment #<?= (int) $payment['payment_id']; ?></h2>
        <p><strong>Order:</strong> <?= admin_h($payment['order_number']); ?></p>
        <p><strong>Customer:</strong> <?= admin_h($payment['first_name'] . ' ' . $payment['last_name']); ?> (<?= admin_h($payment['email']); ?>)</p>
        <p><strong>Amount:</strong> <?= admin_h($payment['currency']); ?> <?= number_format((float) $payment['amount'], 2); ?></p>
        <p><strong>Method:</strong> <?= admin_h(
            $isPaystackPayment && $payment['payment_status'] === 'pending'
                ? 'Paystack (Card or Mobile Money)'
                : ucwords(str_replace('_', ' ', $payment['payment_method']))
        ); ?></p>
        <p><strong>Gateway:</strong> <?= admin_h($gatewayLabel); ?></p>
        <p><strong>Reference:</strong> <?= admin_h($payment['gateway_reference'] ?: 'Not provided'); ?></p>
        <p><strong>Payment status:</strong> <?= admin_h(ucfirst($payment['payment_status'])); ?></p>
        <p><strong>Order status:</strong> <?= admin_h(ucwords(str_replace('_', ' ', $payment['order_status']))); ?></p>
        <?php if (
            $isPaystackPayment &&
            $payment['payment_status'] === 'successful' &&
            in_array($payment['order_status'], ['cancelled', 'refunded'], true)
        ): ?>
            <p class="notice notice-error">This payment succeeded after its order was closed. Review the transaction in Paystack and resolve the customer payment before fulfilment.</p>
        <?php endif; ?>
        <p><strong>Created:</strong> <?= admin_h(date('d M Y H:i', strtotime($payment['created_at']))); ?></p>
        <?php if ($payment['paid_at']): ?><p><strong>Paid at:</strong> <?= admin_h(date('d M Y H:i', strtotime($payment['paid_at']))); ?></p><?php endif; ?>
    </section>
    <section class="panel">
        <h2>Verify / update</h2>
        <?php if ($isPaystackPayment): ?>
            <p class="notice notice-info">Paystack transactions are verified against Paystack and signed webhooks. Do not mark this payment successful manually.</p>
        <?php elseif ($payment['payment_gateway'] === 'cash_on_delivery'): ?>
            <p class="notice notice-info">This is the delivery fee only. Confirm it as successful after cash is collected at delivery and the order is marked completed. The product payment must already be successful.</p>
        <?php endif; ?>
        <?php if (!$isPaystackPayment && $nextStatuses): ?>
        <form method="POST" action="<?= admin_h(admin_url('payments/verify_payment.php')); ?>">
            <?php admin_csrf_field(); ?>
            <input type="hidden" name="id" value="<?= (int) $payment['payment_id']; ?>">
            <label>New status<select name="payment_status" required><?php foreach ($nextStatuses as $next): ?><option value="<?= admin_h($next); ?>"><?= admin_h(ucfirst($next)); ?></option><?php endforeach; ?></select></label>
            <label>Provider reference <span class="muted">(optional)</span><input name="gateway_reference" maxlength="150" value="<?= admin_h($payment['gateway_reference']); ?>"></label>
            <p class="form-help">Record this only after checking the payment with the provider or cash collection records.</p>
            <button class="button" type="submit">Save payment status</button>
        </form>
        <?php elseif (!$isPaystackPayment): ?>
            <p class="muted">This payment is final and cannot be changed here.</p>
        <?php endif; ?>
    </section>
</div>
<?php admin_render_footer(); ?>