/*
 * AI Contribution: 35%
 * Independent Contribution: 65%
 *
 * AI-assisted sections:
 * - Assistance with implementing customer search functionality
 *   using GET parameters and CustomerController integration.
 * - Guidance on handling customer records and displaying
 *   wholesale account information conditionally.
 * - Debugging customer status logic and secure data output.
 * - Assistance with formatting order counts, lifetime
 *   purchase values, and customer registration dates.
 *
 * Independently developed:
 * - Customer listing table and page layout.
 * - Search form and navigation buttons.
 * - Display of customer profiles and account details.
 * - Customer status badges and styling.
 * - Integration into the admin dashboard.
 */
<?php
require_once __DIR__ . '/../_bootstrap.php';
require_once __DIR__ . '/../../controllers/admin/CustomerController.php';

$search = trim((string) ($_GET['q'] ?? ''));
$customers = (new CustomerController($adminConnection))->list($search);
admin_render_header('Customers');
?>
<form class="filter-form" method="GET">
    <label>Search customers<input type="search" name="q" value="<?= admin_h($search); ?>" placeholder="Name or email"></label>
    <button class="button button-small" type="submit">Search</button>
    <?php if ($search !== ''): ?><a class="button button-small button-outline" href="<?= admin_h(admin_url('customers/customer_list.php')); ?>">Clear</a><?php endif; ?>
</form>
<div class="table-wrap"><table>
    <thead><tr><th>Customer</th><th>Account</th><th>Orders</th><th>Lifetime value</th><th>Status</th><th>Joined</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($customers as $customer): ?>
        <tr><td><?= admin_h($customer['first_name'] . ' ' . $customer['last_name']); ?><br><span class="muted"><?= admin_h($customer['email']); ?></span></td>
            <td><?= admin_h(ucfirst($customer['customer_type'])); ?><?= $customer['customer_type'] === 'wholesale' ? '<br><span class="muted">' . admin_h(ucfirst($customer['wholesale_status'])) . '</span>' : ''; ?></td>
            <td><?= (int) $customer['order_count']; ?></td>
            <td>GHS <?= number_format((float) $customer['lifetime_value'], 2); ?></td>
            <td><span class="badge <?= $customer['account_status'] === 'active' ? 'badge-success' : 'badge-danger'; ?>"><?= admin_h(ucfirst($customer['account_status'])); ?></span></td>
            <td><?= admin_h(date('d M Y', strtotime($customer['created_at']))); ?></td>
            <td><a class="button button-small button-outline" href="<?= admin_h(admin_url('customers/customer_details.php?id=' . (int) $customer['user_id'])); ?>">Details</a></td></tr>
    <?php endforeach; ?>
    <?php if (!$customers): ?><tr><td colspan="7" class="empty-state">No customers found.</td></tr><?php endif; ?>
    </tbody>
</table></div>
<?php admin_render_footer(); ?>