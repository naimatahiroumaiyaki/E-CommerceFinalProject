<?php
require_once __DIR__ . '/../_bootstrap.php';
require_once __DIR__ . '/../../controllers/admin/WholesaleController.php';

admin_require_post();
$userId = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
try {
    if (!$userId || $userId < 1) {
        throw new DomainException('Select a valid application.');
    }
    (new WholesaleController($adminConnection))->updateStatus(
        $userId,
        (string) ($_POST['status'] ?? '')
    );
    admin_flash('success', 'Wholesale application updated.');
} catch (DomainException $exception) {
    admin_flash('error', $exception->getMessage());
} catch (Throwable $exception) {
    admin_flash('error', admin_error_message($exception, 'Unable to update the application.'));
}
admin_redirect('wholesale/application_details.php?id=' . (int) $userId);