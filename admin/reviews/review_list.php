/*
 * AI Contribution: 20%
 * Independent Contribution: 80%
 *
 * AI-assisted sections:
 * - Assistance with review status filtering and input validation.
 * - Debugging conditional logic and review text truncation.
 *
 * Independently developed:
 * - Review listing table and page layout.
 * - Customer ratings and moderation status display.
 * - Filter form and review navigation.
 */
<?php
require_once __DIR__ . '/../_bootstrap.php';
require_once __DIR__ . '/../../controllers/admin/ReviewController.php';

$status = trim((string) ($_GET['status'] ?? 'all'));
if (!in_array($status, ['all','pending','published','hidden'], true)) $status = 'all';
$reviews = (new ReviewController($adminConnection))->list($status);
admin_render_header('Reviews');
?>
<form class="filter-form" method="GET">
    <label>Moderation status<select name="status"><?php foreach (['all','pending','published','hidden'] as $option): ?><option value="<?= admin_h($option); ?>" <?= $status === $option ? 'selected' : ''; ?>><?= admin_h(ucfirst($option)); ?></option><?php endforeach; ?></select></label>
    <button class="button button-small" type="submit">Filter</button>
</form>
<div class="table-wrap"><table>
    <thead><tr><th>Product</th><th>Customer</th><th>Rating</th><th>Review</th><th>Status</th><th>Submitted</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($reviews as $review): ?>
        <tr><td><?= admin_h($review['product_name']); ?></td>
            <td><?= admin_h($review['first_name'] . ' ' . $review['last_name']); ?></td>
            <td><?= (int) $review['rating']; ?>/5</td>
            <td><?= admin_h(mb_strimwidth((string) $review['review_text'], 0, 100, '...', 'UTF-8')); ?></td>
            <td><span class="badge badge-muted"><?= admin_h(ucfirst($review['moderation_status'])); ?></span></td>
            <td><?= admin_h(date('d M Y', strtotime($review['created_at']))); ?></td>
            <td><a class="button button-small button-outline" href="<?= admin_h(admin_url('reviews/review_details.php?id=' . (int) $review['review_id'])); ?>">Review</a></td></tr>
    <?php endforeach; ?>
    <?php if (!$reviews): ?><tr><td colspan="7" class="empty-state">No reviews found.</td></tr><?php endif; ?>
    </tbody>
</table></div>
<?php admin_render_footer(); ?>