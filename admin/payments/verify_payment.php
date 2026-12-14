<?php
require_once __DIR__ . '/../_bootstrap.php';
require_once __DIR__ . '/../../controllers/admin/PaymentController.php';

admin_require_post();
$paymentId = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
try {
    if (!$paymentId || $paymentId < 1) {
        throw new DomainException('Select a valid payment.');
    }
    (new PaymentController($adminConnection))->updateStatus(
        $paymentId,
        (string) ($_POST['payment_status'] ?? ''),
        trim((string) ($_POST['gateway_reference'] ?? ''))
    );
    admin_flash('success', 'Payment status updated.');
} catch (DomainException $exception) {
    admin_flash('error', $exception->getMessage());
} catch (Throwable $exception) {
    admin_flash('error', admin_error_message($exception, 'Unable to update the payment.'));
}
admin_redirect('payments/payment_details.php?id=' . (int) $paymentId);