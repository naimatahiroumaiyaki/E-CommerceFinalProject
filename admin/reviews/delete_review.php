/*
 * AI Contribution: 3%
 * Independent Contribution: 97%
 *
 * AI-assisted sections:
 * - Minor debugging assistance with exception handling.
 *
 * Independently developed:
 * - Review deletion logic and ID validation.
 * - POST request handling and controller integration.
 * - Flash messages and redirection.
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

    (new ReviewController($adminConnection))->delete((int) $reviewId);
    admin_flash('success', 'Review permanently deleted.');
} catch (DomainException $exception) {
    admin_flash('error', $exception->getMessage());
} catch (Throwable $exception) {
    admin_flash('error', admin_error_message($exception, 'Unable to delete the review.'));
}

admin_redirect('reviews/review_list.php');
