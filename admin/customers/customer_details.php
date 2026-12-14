/*
 * AI Contribution: 40%
 * Independent Contribution: 60%
 *
 * AI-assisted sections:
 * - Assistance with customer ID validation using filter_input()
 *   and handling invalid customer records.
 * - Guidance on retrieving customer details and associated
 *   order records through the CustomerController.
 * - Assistance with secure account status updates,
 *   including CSRF protection and POST form handling.
 * - Debugging conditional logic and formatting customer
 *   information, order statuses, dates, and amounts.
 *
 * Independently developed:
 * - Customer details page structure and layout.
 * - Display of customer profiles and contact information.
 * - Account status management interface.
 * - Customer order history table and navigation.
 * - Integration into the admin dashboard.
 */
<?php
require_once __DIR__ . '/../_bootstrap.php';
require_once __DIR__ . '/../../controllers/admin/CustomerController.php';

$userId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$customer = $userId ? (new CustomerController($adminConnection))->find($userId) : null;
if (!$customer) {
    http_response_code(404);
    exit('Customer not found.');
}
admin_render_header('Customer details');
?>
<div class="page-actions"><a class="button button-outline" href="<?= admin_h(admin_url('customers/customer_list.php')); ?>">Back to customers</a></div>
<div class="detail-grid">
    <section class="panel">
        <h2><?= admin_h($customer['first_name'] . ' ' . $customer['last_name']); ?></h2>
        <p><strong>Email:</strong> <?= admin_h($customer['email']); ?></p>
        <p><strong>Phone:</strong> <?= admin_h($customer['phone'] ?: 'Not provided'); ?></p>
        <p><strong>Account type:</strong> <?= admin_h(ucfirst($customer['customer_type'])); ?></p>
        <p><strong>Wholesale status:</strong> <?= admin_h(ucwords(str_replace('_', ' ', $customer['wholesale_status']))); ?></p>
        <p><strong>Joined:</strong> <?= admin_h(date('d M Y', strtotime($customer['created_at']))); ?></p>
    </section>
    <section class="panel">
        <h2>Account access</h2>
        <form method="POST" action="<?= admin_h(admin_url('customers/update_customer_status.php')); ?>">
            <?php admin_csrf_field(); ?>
            <input type="hidden" name="id" value="<?= (int) $customer['user_id']; ?>">
            <label>Status<select name="account_status">
                <option value="active" <?= $customer['account_status'] === 'active' ? 'selected' : ''; ?>>Active</option>
                <option value="suspended" <?= $customer['account_status'] === 'suspended' ? 'selected' : ''; ?>>Suspended</option>
            </select></label>
            <button class="button" type="submit">Update access</button>
        </form>
    </section>
</div>
<section class="panel">
    <h2>Orders</h2>
    <div class="table-wrap"><table><thead><tr><th>Order</th><th>Status</th><th>Total</th><th>Date</th><th></th></tr></thead><tbody>
    <?php foreach ($customer['orders'] as $order): ?><tr><td><?= admin_h($order['order_number']); ?></td><td><?= admin_h(ucwords(str_replace('_', ' ', $order['order_status']))); ?></td><td>GHS <?= number_format((float) $order['total_amount'], 2); ?></td><td><?= admin_h(date('d M Y', strtotime($order['created_at']))); ?></td><td><a href="<?= admin_h(admin_url('orders/order_details.php?id=' . (int) $order['order_id'])); ?>">View</a></td></tr><?php endforeach; ?>
    <?php if (!$customer['orders']): ?><tr><td colspan="5" class="empty-state">This customer has no orders.</td></tr><?php endif; ?>
    </tbody></table></div>
</section>
<?php admin_render_footer(); ?>