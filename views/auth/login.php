
/*
 * AI Contribution: 20%
 * Independent Contribution: 80%
 *
 * AI-assisted sections:
 * - Assistance with CSRF token integration and secure form handling.
 * - Debugging session flash messages and password visibility functionality.
 *
 * Independently developed:
 * - Login form structure and page layout.
 * - Email, password, and remember-me fields.
 * - Navigation and authentication system integration.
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
    <title>Login | Bintu Évora Fragrances</title>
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

    <h1>Welcome Back</h1>
    <p>Log in to your Bintu Évora Fragrances account.</p>

    <form action="../../controllers/auth.php" method="POST">

        <input type="hidden" name="csrf_token"
               value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

        <label for="email">Email Address</label>
        <input type="email" id="email" name="email"
               autocomplete="email" required>

        <label for="password">Password</label>
        <div class="password-field">
            <input type="password" id="password" name="password"
                   autocomplete="current-password" required>
            <button type="button" class="password-toggle" data-toggle-password="password"
                    aria-label="Show password" title="Show password">
                <svg viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7Z"></path>
                    <circle cx="12" cy="12" r="3"></circle>
                </svg>
            </button>
        </div>

        <label class="remember-me">
            <input type="checkbox" name="remember_me" value="1">
            <span>Remember me for 30 days</span>
        </label>

        <p><a href="forgot_password.php">Forgot password?</a></p>

        <button type="submit" name="login">
            Log In
        </button>

    </form>

    <p>Don't have an account?
        <a href="register.php">Create an account</a>
    </p>

</main>

<script src="../../assets/js/app.js" defer></script>
</body>
</html>
