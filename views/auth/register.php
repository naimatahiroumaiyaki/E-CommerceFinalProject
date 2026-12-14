
/*
 * AI Contribution: 20%
 * Independent Contribution: 80%
 *
 * AI-assisted sections:
 * - Assistance with CSRF token generation and secure form submission.
 * - Debugging session flash messages and HTML output escaping.
 *
 * Independently developed:
 * - Registration form and page structure.
 * - User input fields and validation.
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
    <title>Create Account | Bintu Évora Fragrances</title>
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

        <?php
        unset($_SESSION['flash_message'], $_SESSION['flash_type']);
        ?>

    <?php endif; ?>

    <h1>Create Your Account</h1>
    <p>Register to shop at Bintu Évora Fragrances.</p>

    <form action="../../controllers/auth.php" method="POST">

        <input type="hidden" name="csrf_token"
               value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

        <label for="first_name">First Name</label>
        <input type="text" id="first_name" name="first_name"
               maxlength="80" autocomplete="given-name" required>

        <label for="last_name">Last Name</label>
        <input type="text" id="last_name" name="last_name"
               maxlength="80" autocomplete="family-name" required>

        <label for="email">Email Address</label>
        <input type="email" id="email" name="email"
               maxlength="190" autocomplete="email" required>

        <label for="phone">Phone Number</label>
        <input type="tel" id="phone" name="phone"
               maxlength="25" autocomplete="tel">

        <label for="password">Password</label>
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

        <label for="confirm_password">Confirm Password</label>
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

        <button type="submit" name="register">
            Create Account
        </button>

    </form>

    <p>Already have an account?
        <a href="login.php">Log in</a>
    </p>

</main>

<script src="../../assets/js/app.js" defer></script>
</body>
</html>
