/*
 * AI Contribution: 25%
 * Independent Contribution: 75%
 *
 * AI-assisted sections:
 * - Assistance with review ID validation and exception handling.
 * - Debugging moderation status updates through ReviewController.
 * - Guidance on secure POST processing and redirect logic.
 *
 * Independently developed:
 * - Review moderation workflow.
 * - Success and error notification messages.
 * - Integration with the admin review management system.
 */
<?php
require_once __DIR__ . '/../_bootstrap.php';
require_once __DIR__ . '/../../controllers/admin/ReviewController.php';

admin_require_post();
$reviewId = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
try {
    if (!$reviewId || $reviewId < 1) {
        throw new DomainException('Select a valid review.');
    }
    (new ReviewController($adminConnection))->moderate(
        $reviewId,
        (string) ($_POST['moderation_status'] ?? '')
    );
    admin_flash('success', 'Review moderation status updated.');
} catch (DomainException $exception) {
    admin_flash('error', $exception->getMessage());
} catch (Throwable $exception) {
    admin_flash('error', admin_error_message($exception, 'Unable to moderate the review.'));
}
admin_redirect('reviews/review_details.php?id=' . (int) $reviewId);