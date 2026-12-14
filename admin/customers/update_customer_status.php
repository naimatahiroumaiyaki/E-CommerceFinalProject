/*
 * AI Contribution: 45%
 * Independent Contribution: 55%
 *
 * AI-assisted sections:
 * - Assistance with validating customer IDs using filter_var()
 *   and handling invalid input through DomainException.
 * - Guidance on secure account status updates using
 *   CustomerController and administrator session data.
 * - Debugging exception handling with DomainException
 *   and Throwable to manage different types of errors.
 * - Assistance with flash messages and redirect logic
 *   after processing account status changes.
 *
 * Independently developed:
 * - Customer account activation and suspension workflow.
 * - Integration with the customer management interface.
 * - Success and error notification messages.
 * - Connection to the customer details page.
 */
<?php
require_once __DIR__ . '/../_bootstrap.php';
require_once __DIR__ . '/../../controllers/admin/CustomerController.php';

admin_require_post();
$userId = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
try {
    if (!$userId || $userId < 1) {
        throw new DomainException('Select a valid customer.');
    }
    (new CustomerController($adminConnection))->updateStatus(
        $userId,
        (string) ($_POST['account_status'] ?? ''),
        (int) $_SESSION['user_id']
    );
    admin_flash('success', 'Customer account status updated.');
} catch (DomainException $exception) {
    admin_flash('error', $exception->getMessage());
} catch (Throwable $exception) {
    admin_flash('error', admin_error_message($exception, 'Unable to update customer access.'));
}
admin_redirect('customers/customer_details.php?id=' . (int) $userId);