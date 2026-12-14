
<?php

require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/Logger.php';
require_once __DIR__ . '/AuthController.php';

// Accept POST requests only.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../views/auth/login.php');
    exit;
}

// Verify CSRF token.
$csrfToken = $_POST['csrf_token'] ?? '';

if (!verifyCsrfToken($csrfToken)) {

    Logger::security('CSRF_VALIDATION_FAILED', [
        'endpoint' => 'authentication'
    ]);

    $_SESSION['flash_message'] = 'Your request could not be verified. Please try again.';
    $_SESSION['flash_type'] = 'error';

    header('Location: ../views/auth/login.php');
    exit;
}

try {
    $auth = new AuthController();

    if (isset($_POST['logout'])) {

        if (empty($_SESSION['user_id'])) {
            header('Location: ../views/auth/login.php');
            exit;
        }

        $auth->logout();

        header('Location: ../views/auth/login.php');
        exit;
    }

    if (isset($_POST['register'])) {

        $result = $auth->register($_POST);

        $_SESSION['flash_message'] = $result['message'];
        $_SESSION['flash_type'] = $result['success'] ? 'success' : 'error';

        if ($result['success']) {
            header('Location: ../views/auth/login.php');
        } else {
            header('Location: ../views/auth/register.php');
        }

        exit;
    }

    if (isset($_POST['login'])) {

        $result = $auth->login($_POST);

        if ($result['success']) {
            // Generate a fresh CSRF token on the next page.
            unset($_SESSION['csrf_token']);

            $destination = ($_SESSION['user_role'] ?? '') === 'admin'
                ? '../admin/dashboard/dashboard.php'
                : '../index.php';
            header('Location: ' . $destination);
        } else {
            $_SESSION['flash_message'] = $result['message'];
            $_SESSION['flash_type'] = 'error';

            header('Location: ../views/auth/login.php');
        }

        exit;
    }

    if (isset($_POST['forgot_password'])) {
        $result = $auth->requestPasswordReset($_POST);
        $_SESSION['flash_message'] = $result['message'];
        $_SESSION['flash_type'] = $result['success'] ? 'success' : 'error';

        header('Location: ../views/auth/forgot_password.php');
        exit;
    }

    if (isset($_POST['reset_password'])) {
        $result = $auth->resetPassword($_POST);
        $_SESSION['flash_message'] = $result['message'];
        $_SESSION['flash_type'] = $result['success'] ? 'success' : 'error';

        if ($result['success']) {
            header('Location: ../views/auth/login.php');
        } else {
            $token = $_POST['token'] ?? '';
            $token = is_string($token) ? rawurlencode($token) : '';
            header('Location: ../views/auth/reset_password.php?token=' . $token);
        }

        exit;
    }

    // Unknown authentication action.
    header('Location: ../views/auth/login.php');
    exit;

} catch (Throwable $e) {

    Logger::error('AUTHENTICATION_REQUEST_ERROR');

    $_SESSION['flash_message'] = 'Something went wrong. Please try again.';
    $_SESSION['flash_type'] = 'error';

    if (isset($_POST['register'])) {
        header('Location: ../views/auth/register.php');
    } elseif (isset($_POST['forgot_password'])) {
        header('Location: ../views/auth/forgot_password.php');
    } elseif (isset($_POST['reset_password'])) {
        $token = $_POST['token'] ?? '';
        $token = is_string($token) ? rawurlencode($token) : '';
        header('Location: ../views/auth/reset_password.php?token=' . $token);
    } else {
        header('Location: ../views/auth/login.php');
    }

    exit;
}
