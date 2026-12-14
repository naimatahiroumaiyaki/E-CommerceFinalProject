/*
 * AI Contribution: 25%
 * Independent Contribution: 75%
 *
 * AI-assisted sections:
 * - Assistance with review retrieval and ID validation.
 * - Debugging review moderation and deletion form handling.
 * - Guidance on CSRF protection and secure data display.
 *
 * Independently developed:
 * - Review details page and layout.
 * - Customer ratings and feedback display.
 * - Moderation controls and navigation.
 */
<?php
require_once __DIR__ . '/../_bootstrap.php';
require_once __DIR__ . '/../../controllers/admin/ReviewController.php';

$reviewId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$review = $reviewId ? (new ReviewController($adminConnection))->find($reviewId) : null;
if (!$review) {
    http_response_code(404);
    exit('Review not found.');
}
admin_render_header('Review details');
?>
<div class="page-actions"><a class="button button-outline" href="<?= admin_h(admin_url('reviews/review_list.php')); ?>">Back to reviews</a></div>
<section class="panel detail-card">
    <h2><?= admin_h($review['product_name']); ?></h2>
    <p><strong>Rating:</strong> <?= (int) $review['rating']; ?>/5</p>
    <p><strong>Customer:</strong> <?= admin_h($review['first_name'] . ' ' . $review['last_name']); ?> · <?= admin_h($review['email']); ?></p>
    <p><strong>Order:</strong> <a href="<?= admin_h(admin_url('orders/order_details.php?id=' . (int) $review['order_id'])); ?>"><?= admin_h($review['order_number']); ?></a></p>
    <p><strong>Submitted:</strong> <?= admin_h(date('d M Y H:i', strtotime($review['created_at']))); ?></p>
    <p><strong>Current moderation status:</strong> <?= admin_h(ucfirst($review['moderation_status'])); ?></p>
    <blockquote><?= nl2br(admin_h($review['review_text'] ?: 'No written comment.')); ?></blockquote>
    <form class="inline-form" method="POST" action="<?= admin_h(admin_url('reviews/moderate_review.php')); ?>">
        <?php admin_csrf_field(); ?>
        <input type="hidden" name="id" value="<?= (int) $review['review_id']; ?>">
        <label>Set status<select name="moderation_status">
            <option value="pending" <?= $review['moderation_status'] === 'pending' ? 'selected' : ''; ?>>Pending</option>
            <option value="published" <?= $review['moderation_status'] === 'published' ? 'selected' : ''; ?>>Published</option>
            <option value="hidden" <?= $review['moderation_status'] === 'hidden' ? 'selected' : ''; ?>>Hidden / unpublished</option>
        </select></label>
        <button class="button" type="submit">Save moderation</button>
    </form>
    <form method="POST"
          action="<?= admin_h(admin_url('reviews/delete_review.php')); ?>"
          onsubmit="return confirm('Permanently delete this review? This cannot be undone.');">
        <?php admin_csrf_field(); ?>
        <input type="hidden" name="id" value="<?= (int) $review['review_id']; ?>">
        <button class="button button-danger" type="submit">Permanently delete review</button>
    </form>
</section>
<?php admin_render_footer(); ?>