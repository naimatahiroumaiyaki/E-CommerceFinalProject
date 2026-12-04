
<?php

require_once __DIR__ . '/remember_me.php';

// Prevent session settings from being changed after a session starts.
if (session_status() === PHP_SESSION_NONE) {

    // Enable strict session handling.
    ini_set('session.use_strict_mode', '1');

    // Prevent session IDs from being passed through URLs.
    ini_set('session.use_only_cookies', '1');

    // Determine whether the connection uses HTTPS.
    $isSecure = (
        isset($_SERVER['HTTPS']) &&
        $_SERVER['HTTPS'] !== 'off'
    );

    // Configure secure session cookies.
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => $isSecure,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);

    session_start();
}

// Automatically expire inactive sessions after 30 minutes, or 30 days when remembered.
$sessionTimeout = !empty($_SESSION['remember_me']) ? 30 * 24 * 60 * 60 : 1800;

if (isset($_SESSION['last_activity'])) {

    if (time() - $_SESSION['last_activity'] > $sessionTimeout) {

        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();

            setcookie(
                session_name(),
                '',
                [
                    'expires' => time() - 42000,
                    'path' => $params['path'],
                    'domain' => $params['domain'],
                    'secure' => $params['secure'],
                    'httponly' => $params['httponly'],
                    'samesite' => $params['samesite'] ?? 'Lax'
                ]
            );
        }

        session_destroy();
        session_start();
    }
}

if (empty($_SESSION['user_id']) && isset($_COOKIE['fp_remember'])) {
    $rememberToken = $_COOKIE['fp_remember'];

    if (is_string($rememberToken) && preg_match('/^[a-f0-9]{64}$/i', $rememberToken)) {
        require_once __DIR__ . '/../models/User.php';
        $userModel = new User();
        $user = $userModel->findByRememberTokenHash(hash('sha256', $rememberToken));

        if ($user) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int) $user['user_id'];
            $_SESSION['user_name'] = $user['first_name'] . ' ' . $user['last_name'];
            $_SESSION['user_role'] = $user['account_role'];
            $_SESSION['customer_type'] = $user['customer_type'];
            $_SESSION['wholesale_status'] = $user['wholesale_status'];
            $_SESSION['remember_me'] = true;
        } else {
            $userModel->deleteRememberToken(hash('sha256', $rememberToken));
            clearRememberMeCookie();
        }
    } else {
        clearRememberMeCookie();
    }
}

// Update the last activity time.
$_SESSION['last_activity'] = time();
