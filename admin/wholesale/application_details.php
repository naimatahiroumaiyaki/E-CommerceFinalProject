/*
 * AI Contribution: 20%
 * Independent Contribution: 80%
 *
 * AI-assisted sections:
 * - Assistance with customer ID validation and application retrieval.
 * - Debugging approval and rejection form logic.
 * - Guidance on CSRF protection and secure status updates.
 *
 * Independently developed:
 * - Wholesale application details and page layout.
 * - Business information and applicant details display.
 * - Approval and rejection buttons and navigation.
 */
<?php
require_once __DIR__ . '/../_bootstrap.php';
require_once __DIR__ . '/../../controllers/admin/WholesaleController.php';

$userId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$application = $userId ? (new WholesaleController($adminConnection))->find($userId) : null;
if (!$application) {
    http_response_code(404);
    exit('Wholesale application not found.');
}
admin_render_header('Wholesale application');
?>
<div class="page-actions"><a class="button button-outline" href="<?= admin_h(admin_url('wholesale/wholesale_applications.php')); ?>">Back to applications</a></div>
<section class="panel detail-card">
    <h2><?= admin_h($application['first_name'] . ' ' . $application['last_name']); ?></h2>
    <p><strong>Email:</strong> <?= admin_h($application['email']); ?></p>
    <p><strong>Phone:</strong> <?= admin_h($application['phone'] ?: 'Not provided'); ?></p>
    <p><strong>Status:</strong> <?= admin_h(ucfirst($application['wholesale_status'])); ?></p>
    <p><strong>Submitted:</strong> <?= admin_h(date('d M Y H:i', strtotime($application['submitted_at']))); ?></p>
    <h3>Business details</h3>
    <p><strong>Business name:</strong> <?= admin_h($application['business_name'] ?: 'Not provided'); ?></p>
    <p><strong>Business type:</strong> <?= admin_h($application['business_type'] ?: 'Not provided'); ?></p>
    <p><strong>Location:</strong>
        <?= admin_h($application['city'] ?: 'Not provided'); ?>,
        <?= admin_h($application['region'] ?: 'Not provided'); ?>
    </p>
    <p><strong>Website or social profile:</strong> <?= admin_h($application['website_social_url'] ?: 'Not provided'); ?></p>
    <p><strong>Estimated monthly order volume:</strong> <?= admin_h($application['estimated_monthly_order_volume'] ?: 'Not provided'); ?></p>
    <p><strong>Application note:</strong><br>
        <?= $application['application_note']
            ? nl2br(admin_h($application['application_note']))
            : 'Not provided'; ?>
    </p>
    <div class="form-actions">
        <?php foreach (['approved' => 'Approve', 'rejected' => 'Reject'] as $decision => $label): ?>
        <form method="POST" action="<?= admin_h(admin_url('wholesale/update_wholesale_status.php')); ?>" data-confirm="<?= admin_h($label . ' this wholesale application?'); ?>">
            <?php admin_csrf_field(); ?>
            <input type="hidden" name="id" value="<?= (int) $application['user_id']; ?>">
            <input type="hidden" name="status" value="<?= admin_h($decision); ?>">
            <button class="button <?= $decision === 'rejected' ? 'button-danger' : ''; ?>" type="submit"><?= admin_h($label); ?></button>
        </form>
        <?php endforeach; ?>
    </div>
</section>
<?php admin_render_footer(); ?>