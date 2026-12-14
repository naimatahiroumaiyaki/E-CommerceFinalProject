/*
 * AI Contribution: 20%
 * Independent Contribution: 80%
 *
 * AI-assisted sections:
 * - Assistance with CSRF token generation and secure form submission.
 * - Debugging session flash messages and HTML output escaping.
 *
 * Independently developed:
 * - Password reset form and page structure.
 * - Email input field and navigation.
 * - Integration with the authentication system.
 */
<?php
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/csrf.php';

$csrfToken = generateCsrfToken();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password | Bintu Évora Fragrances</title>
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

    <h1>Reset Your Password</h1>
    <p>Enter your account email and we’ll send a password reset link if an account exists.</p>

    <form action="../../controllers/auth.php" method="POST">
        <input type="hidden" name="csrf_token"
               value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

        <label for="email">Email Address</label>
        <input type="email" id="email" name="email" autocomplete="email" required>

        <button type="submit" name="forgot_password">Send Reset Link</button>
    </form>

    <p><a href="login.php">Back to log in</a></p>
</main>
</body>
</html>
