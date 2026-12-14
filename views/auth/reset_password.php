/*
 * AI Contribution: 30%
 * Independent Contribution: 70%
 *
 * AI-assisted sections:
 * - Assistance with password reset token validation using regex.
 * - Debugging CSRF protection and secure token handling.
 * - Assistance with conditional form display for invalid reset links.
 *
 * Independently developed:
 * - Password reset form and page layout.
 * - New password and confirmation fields.
 * - Integration with the authentication system.
 */
<?php
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/csrf.php';

$csrfToken = generateCsrfToken();
$token = $_GET['token'] ?? '';
$validToken = is_string($token) && preg_match('/^[a-f0-9]{64}$/i', $token);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Choose a New Password | Bintu Évora Fragrances</title>
    <link rel="stylesheet"
          href="../../assets/css/style.css?v=<?= filemtime(__DIR__ . '/../../assets/css/style.css') ?>">
</head>
<body class="auth-page">
<main class="auth-container">
    <a class="auth-brand" href="../../index.php">
        BINTU ÉVORA
        <span>FRAGRANCES</span>
    </a>

    <?php if (!empty($_SESSION['flash_message'])): ?>
        <div class="alert <?= htmlspecialchars($_SESSION['flash_type'], ENT_QUOTES, 'UTF-8') ?>">
            <?= htmlspecialchars($_SESSION['flash_message'], ENT_QUOTES, 'UTF-8') ?>
        </div>
        <?php unset($_SESSION['flash_message'], $_SESSION['flash_type']); ?>
    <?php endif; ?>

    <h1>Choose a New Password</h1>

    <?php if ($validToken): ?>
        <form action="../../controllers/auth.php" method="POST">
            <input type="hidden" name="csrf_token"
                   value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="token"
                   value="<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>">

            <label for="password">New Password</label>
            <div class="password-field">
                <input type="password" id="password" name="password"
                       minlength="12" autocomplete="new-password" required>
                <button type="button" class="password-toggle" data-toggle-password="password"
                        aria-label="Show password" title="Show password">
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7Z"></path>
                        <circle cx="12" cy="12" r="3"></circle>
                    </svg>
                </button>
            </div>
            <small class="password-hint">Use at least 12 characters with uppercase and lowercase letters, a number, and a special character.</small>

            <label for="confirm_password">Confirm New Password</label>
            <div class="password-field">
                <input type="password" id="confirm_password" name="confirm_password"
                       minlength="12" autocomplete="new-password" required>
                <button type="button" class="password-toggle" data-toggle-password="confirm_password"
                        aria-label="Show password" title="Show password">
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7Z"></path>
                        <circle cx="12" cy="12" r="3"></circle>
                    </svg>
                </button>
            </div>

            <button type="submit" name="reset_password">Reset Password</button>
        </form>
    <?php else: ?>
        <p>This password reset link is invalid. Request a new link to continue.</p>
        <p><a href="forgot_password.php">Request a reset link</a></p>
    <?php endif; ?>
</main>
<script src="../../assets/js/app.js" defer></script>
</body>
</html>
