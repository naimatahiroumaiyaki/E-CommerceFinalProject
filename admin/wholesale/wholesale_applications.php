/*
 * AI Contribution: 15%
 * Independent Contribution: 85%
 *
 * AI-assisted sections:
 * - Assistance with application status filtering and validation.
 * - Debugging conditional status badges and data display.
 *
 * Independently developed:
 * - Wholesale applications table and page layout.
 * - Business and applicant information display.
 * - Application filtering and review navigation.
 */
<?php
require_once __DIR__ . '/../_bootstrap.php';
require_once __DIR__ . '/../../controllers/admin/WholesaleController.php';

$status = trim((string) ($_GET['status'] ?? 'pending'));
if (!in_array($status, ['pending','approved','rejected','all'], true)) $status = 'pending';
$applications = (new WholesaleController($adminConnection))->list($status);
admin_render_header('Wholesale applications');
?>
<form class="filter-form" method="GET">
    <label>Application status<select name="status"><?php foreach (['pending','approved','rejected','all'] as $option): ?><option value="<?= admin_h($option); ?>" <?= $status === $option ? 'selected' : ''; ?>><?= admin_h(ucfirst($option)); ?></option><?php endforeach; ?></select></label>
    <button class="button button-small" type="submit">Filter</button>
</form>
<div class="table-wrap"><table>
    <thead><tr><th>Business</th><th>Applicant</th><th>Type</th><th>Phone</th><th>Status</th><th>Submitted</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($applications as $application): ?>
        <tr><td><?= admin_h($application['business_name'] ?: 'Details not provided'); ?></td>
            <td><?= admin_h($application['first_name'] . ' ' . $application['last_name']); ?><br><span class="muted"><?= admin_h($application['email']); ?></span></td>
            <td><?= admin_h($application['business_type'] ?: '—'); ?></td>
            <td><?= admin_h($application['phone'] ?: '—'); ?></td>
            <td><span class="badge <?= $application['wholesale_status'] === 'approved' ? 'badge-success' : ($application['wholesale_status'] === 'rejected' ? 'badge-danger' : 'badge-muted'); ?>"><?= admin_h(ucfirst($application['wholesale_status'])); ?></span></td>
            <td><?= admin_h(date('d M Y', strtotime($application['submitted_at']))); ?></td>
            <td><a class="button button-small button-outline" href="<?= admin_h(admin_url('wholesale/application_details.php?id=' . (int) $application['user_id'])); ?>">Review</a></td></tr>
    <?php endforeach; ?>
    <?php if (!$applications): ?><tr><td colspan="7" class="empty-state">No wholesale applications found.</td></tr><?php endif; ?>
    </tbody>
</table></div>
<?php admin_render_footer(); ?>