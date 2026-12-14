/*
 * AI Contribution: 35%
 * Independent Contribution: 65%
 *
 * AI-assisted sections:
 * - Assistance with wholesale application submission and status handling.
 * - Debugging session management and CSRF validation.
 * - Guidance on exception handling and preserving form data after errors.
 * - Assistance with conditional access based on wholesale approval status.
 *
 * Independently developed:
 * - Wholesale application form and business information fields.
 * - Page layout and wholesale ordering requirements.
 * - Application status messages and navigation.
 */
<?php

require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../includes/logout_button.php';
require_once __DIR__ . '/../../controllers/AccountController.php';

$baseUrl = rtrim(APP_BASE_URL, '/');
$loginUrl = $baseUrl . '/views/auth/login.php';

if (empty($_SESSION['user_id'])) {
    header('Location: ' . $loginUrl);
    exit;
}

$userId = (int) $_SESSION['user_id'];
$database = new Database();
$connection = $database->getConnection();
$accountController = new AccountController($connection);
$error = '';
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Your session has expired. Please refresh the page and try again.';
    } else {
        try {
            $wasSubmitted = $accountController->requestWholesaleAccess(
                $userId,
                $_POST
            );

            if ($wasSubmitted) {
                $_SESSION['customer_type'] = 'wholesale';
                $_SESSION['wholesale_status'] = 'pending';
            }
        } catch (DomainException $exception) {
            $error = $exception->getMessage();
        } catch (mysqli_sql_exception $exception) {
            error_log('Wholesale application error: ' . $exception->getMessage());
            $error = 'We could not submit your request. Please try again later.';
        } catch (RuntimeException $exception) {
            error_log('Wholesale application error: ' . $exception->getMessage());
            $error = 'We could not submit your request. Please try again later.';
        }
    }
}

$user = $accountController->profile($userId);

if (!$user) {
    $_SESSION = [];
    session_destroy();
    header('Location: ' . $loginUrl);
    exit;
}

$_SESSION['customer_type'] = $user['customer_type'];
$_SESSION['wholesale_status'] = $user['wholesale_status'];

$application = $accountController->wholesaleApplication($userId);
$formValues = $application ?? [];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $error !== '') {
    foreach ([
        'business_name',
        'business_type',
        'city',
        'region',
        'website_social_url',
        'estimated_monthly_order_volume',
        'application_note'
    ] as $field) {
        if (isset($_POST[$field]) && is_string($_POST[$field])) {
            $formValues[$field] = $_POST[$field];
        }
    }
}

if ($user['wholesale_status'] === 'pending') {
    $message = 'Your wholesale access request is pending review.';
} elseif ($user['wholesale_status'] === 'approved') {
    $message = 'Your wholesale account is approved. Eligible wholesale prices are applied to qualifying quantities.';
} elseif ($user['wholesale_status'] === 'rejected') {
    $message = 'Your previous request was not approved. You may submit a new request.';
}

function wholesaleEscape($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Wholesale Account | Bintu Évora Fragrances</title>
    <link rel="stylesheet"
          href="<?= wholesaleEscape($baseUrl . '/assets/css/style.css?v=' . filemtime(__DIR__ . '/../../assets/css/style.css')); ?>">
</head>
<body class="auth-page">
<main class="auth-container">
    <a class="auth-brand" href="<?= wholesaleEscape($baseUrl . '/index.php'); ?>">
        BINTU ÉVORA
        <span>FRAGRANCES</span>
    </a>

    <h1>Wholesale Access</h1>
    <p>Hello <?= wholesaleEscape($user['first_name']); ?>. Request access to wholesale pricing.</p>
    <div class="account-actions"><?php renderLogoutButton($baseUrl); ?></div>

    <?php if ($error !== ''): ?>
        <div class="alert error" role="alert"><?= wholesaleEscape($error); ?></div>
    <?php elseif ($message !== ''): ?>
        <div class="alert success" role="status"><?= wholesaleEscape($message); ?></div>
    <?php endif; ?>

    <?php if (in_array($user['wholesale_status'], ['not_applicable', 'rejected'], true)): ?>
        <form method="POST">
            <input type="hidden" name="csrf_token"
                   value="<?= wholesaleEscape(generateCsrfToken()); ?>">
            <label for="business_name">Business name</label>
            <input id="business_name" name="business_name" type="text"
                   maxlength="180" required
                   value="<?= wholesaleEscape($formValues['business_name'] ?? ''); ?>">

            <label for="business_type">Business type</label>
            <input id="business_type" name="business_type" type="text"
                   maxlength="100" required
                   placeholder="For example, retail shop or online store"
                   value="<?= wholesaleEscape($formValues['business_type'] ?? ''); ?>">

            <label for="city">City</label>
            <input id="city" name="city" type="text" maxlength="100" required
                   value="<?= wholesaleEscape($formValues['city'] ?? ''); ?>">

            <label for="region">Region</label>
            <input id="region" name="region" type="text" maxlength="100" required
                   value="<?= wholesaleEscape($formValues['region'] ?? ''); ?>">

            <label for="website_social_url">Website or social profile <span>(optional)</span></label>
            <input id="website_social_url" name="website_social_url" type="url"
                   maxlength="255" placeholder="https://"
                   value="<?= wholesaleEscape($formValues['website_social_url'] ?? ''); ?>">

            <label for="estimated_monthly_order_volume">
                Estimated monthly order volume <span>(optional)</span>
            </label>
            <input id="estimated_monthly_order_volume"
                   name="estimated_monthly_order_volume" type="text"
                   maxlength="120"
                   placeholder="Approximate quantity or spend"
                   value="<?= wholesaleEscape($formValues['estimated_monthly_order_volume'] ?? ''); ?>">

            <label for="application_note">Application note <span>(optional)</span></label>
            <textarea id="application_note" name="application_note" rows="4"
                      maxlength="500"><?= wholesaleEscape($formValues['application_note'] ?? ''); ?></textarea>

            <button type="submit">Submit Wholesale Request</button>
        </form>
    <?php endif; ?>

    <section class="wholesale-terms">
        <h2>Wholesale ordering</h2>
        <p>Access requires admin approval. Approved customers receive admin-managed quantity-tier prices. There is no minimum order or credit; products must be paid online at checkout. Delivery fees follow the same checkout options as other orders.</p>
    </section>

    <?php if ($application && !in_array($user['wholesale_status'], ['not_applicable', 'rejected'], true)): ?>
        <section class="wholesale-application-summary">
            <h2>Business details submitted</h2>
            <p><strong>Business:</strong> <?= wholesaleEscape($application['business_name']); ?></p>
            <p><strong>Type:</strong> <?= wholesaleEscape($application['business_type']); ?></p>
            <p><strong>Location:</strong> <?= wholesaleEscape($application['city'] . ', ' . $application['region']); ?></p>
            <?php if (!empty($application['website_social_url'])): ?>
                <p><strong>Website/social:</strong> <?= wholesaleEscape($application['website_social_url']); ?></p>
            <?php endif; ?>
            <?php if (!empty($application['estimated_monthly_order_volume'])): ?>
                <p><strong>Estimated monthly volume:</strong> <?= wholesaleEscape($application['estimated_monthly_order_volume']); ?></p>
            <?php endif; ?>
            <?php if (!empty($application['application_note'])): ?>
                <p><strong>Note:</strong><br><?= nl2br(wholesaleEscape($application['application_note'])); ?></p>
            <?php endif; ?>
        </section>
    <?php endif; ?>

    <p><a href="<?= wholesaleEscape($baseUrl . '/views/account/profile.php'); ?>">Back to My Account</a></p>
    <p><a href="<?= wholesaleEscape($baseUrl . '/views/products/catalogue.php'); ?>">Continue Shopping</a></p>
</main>
</body>
</html>