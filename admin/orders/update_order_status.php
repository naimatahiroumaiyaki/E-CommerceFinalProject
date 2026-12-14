<?php
require_once __DIR__ . '/../_bootstrap.php';
require_once __DIR__ . '/../../controllers/admin/OrderController.php';
require_once __DIR__ . '/../../services/OrderNotificationService.php';

admin_require_post();
$orderId = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
try {
    if (!$orderId || $orderId < 1) {
        throw new DomainException('Select a valid order.');
    }
    $newStatus = (string) ($_POST['order_status'] ?? '');
    $changed = (new OrderController($adminConnection))->updateStatus(
        $orderId,
        $newStatus,
        (int) $_SESSION['user_id']
    );
    if (!$changed) {
        admin_flash('success', 'Order status was unchanged; no email was sent.');
    } elseif (
        (new OrderNotificationService($adminConnection))
            ->notifyCustomerOfOrderStatus($orderId, $newStatus)
    ) {
        admin_flash('success', 'Order status updated and customer notified by email.');
    } else {
        admin_flash(
            'error',
            'Order status updated, but the customer email could not be sent. Check the server mail configuration.'
        );
    }
} catch (DomainException $exception) {
    admin_flash('error', $exception->getMessage());
} catch (Throwable $exception) {
    admin_flash('error', admin_error_message($exception, 'Unable to update the order.'));
}
admin_redirect('orders/order_details.php?id=' . (int) $orderId);