
<?php

require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/LoginAttempt.php';
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/Logger.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/remember_me.php';

class AuthController
{
    private $userModel;
    private $loginAttempt;

    public function __construct()
    {
        $this->userModel = new User();
        $this->loginAttempt = new LoginAttempt();
    }

    // Validate password strength
    private function isStrongPassword($password)
    {
        return mb_strlen($password, 'UTF-8') >= 12
            && preg_match('/[A-Z]/', $password)
            && preg_match('/[a-z]/', $password)
            && preg_match('/[0-9]/', $password)
            && preg_match('/[^A-Za-z0-9]/', $password);
    }

    // Register a new customer
    public function register($data)
    {
        $firstName = trim($data['first_name'] ?? '');
        $lastName = trim($data['last_name'] ?? '');
        $email = strtolower(trim($data['email'] ?? ''));
        $phone = trim($data['phone'] ?? '');
        $password = $data['password'] ?? '';
        $confirmPassword = $data['confirm_password'] ?? '';

        if (
            $firstName === '' ||
            $lastName === '' ||
            $email === '' ||
            $password === ''
        ) {
            return [
                'success' => false,
                'message' => 'Please complete all required fields.'
            ];
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return [
                'success' => false,
                'message' => 'Please enter a valid email address.'
            ];
        }

        if (!$this->isStrongPassword($password)) {
            return [
                'success' => false,
                'message' => 'Password must contain at least 12 characters, including uppercase and lowercase letters, a number and a special character.'
            ];
        }

        if ($password !== $confirmPassword) {
            return [
                'success' => false,
                'message' => 'Passwords do not match.'
            ];
        }

        if ($this->userModel->findByEmail($email)) {
            return [
                'success' => false,
                'message' => 'An account with this email already exists.'
            ];
        }

        $passwordHash = password_hash($password, PASSWORD_DEFAULT);

        if ($passwordHash === false) {
            Logger::error('PASSWORD_HASH_FAILED');

            return [
                'success' => false,
                'message' => 'Registration could not be completed. Please try again.'
            ];
        }

        try {
            $phone = $phone !== '' ? $phone : null;

            $userId = $this->userModel->createCustomer(
                $firstName,
                $lastName,
                $email,
                $phone,
                $passwordHash
            );

            Logger::activity('CUSTOMER_REGISTRATION_SUCCESS', [
                'user_id' => $userId
            ]);

            return [
                'success' => true,
                'message' => 'Your account has been created successfully.'
            ];

        } catch (mysqli_sql_exception $e) {

            Logger::error('CUSTOMER_REGISTRATION_DATABASE_ERROR');

            return [
                'success' => false,
                'message' => 'Registration could not be completed. Please check your details and try again.'
            ];
        }
    }

    // Log in an existing user

    public function login($data)
    {
        $email = strtolower(trim($data['email'] ?? ''));
        $password = $data['password'] ?? '';
        $ipAddress = $_SERVER['REMOTE_ADDR'] ?? 'unknown';

        if ($email === '' || $password === '') {
            return [
                'success' => false,
                'message' => 'Please enter your email and password.'
            ];
        }

        // Check whether this email and IP combination is blocked.
        if ($this->loginAttempt->isBlocked($email, $ipAddress)) {

            Logger::security('LOGIN_RATE_LIMIT_EXCEEDED');

            return [
                'success' => false,
                'message' => 'Too many failed attempts. Please try again after 15 minutes.'
            ];
        }

        $user = $this->userModel->findByEmail($email);

        // Verify the submitted password.
        if (!$user || !password_verify($password, $user['password_hash'])) {

            $this->loginAttempt->recordAttempt($email, $ipAddress);

            Logger::security('USER_LOGIN_FAILED');

            return [
                'success' => false,
                'message' => 'Invalid email or password.'
            ];
        }

        // Clear failed attempts after correct password verification.
        $this->loginAttempt->clearAttempts($email, $ipAddress);

        // Prevent suspended accounts from accessing the platform.
        if ($user['account_status'] !== 'active') {

            Logger::security('SUSPENDED_ACCOUNT_LOGIN_ATTEMPT', [
                'user_id' => $user['user_id']
            ]);

            return [
                'success' => false,
                'message' => 'This account is currently unavailable. Please contact the administrator.'
            ];
        }

        // Regenerate session ID after successful authentication.
        session_regenerate_id(true);

        unset($_SESSION['csrf_token']);

        if (!empty($data['remember_me'])) {
            $this->clearRememberMe();
            $token = bin2hex(random_bytes(32));
            $this->userModel->createRememberToken(
                (int) $user['user_id'],
                hash('sha256', $token),
                gmdate('Y-m-d H:i:s', time() + 30 * 24 * 60 * 60)
            );
            setRememberMeCookie($token);
        } else {
            $this->clearRememberMe();
        }

        $_SESSION['user_id'] = (int) $user['user_id'];
        $_SESSION['user_name'] = $user['first_name'] . ' ' . $user['last_name'];
        $_SESSION['user_role'] = $user['account_role'];
        $_SESSION['customer_type'] = $user['customer_type'];
        $_SESSION['wholesale_status'] = $user['wholesale_status'];
        $_SESSION['last_activity'] = time();
        $_SESSION['remember_me'] = !empty($data['remember_me']);

        Logger::activity('USER_LOGIN_SUCCESS', [
            'user_id' => $user['user_id'],
            'role' => $user['account_role']
        ]);

        return [
            'success' => true,
            'message' => 'Login successful.'
        ];
    }

    public function requestPasswordReset($data)
    {
        $email = strtolower(trim($data['email'] ?? ''));
        $genericMessage = 'If an account exists for that email, password reset instructions will be sent.';

        if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $user = $this->userModel->findByEmail($email);

            if ($user && $user['account_status'] === 'active') {
                if (!filter_var(APP_MAIL_FROM, FILTER_VALIDATE_EMAIL)) {
                    Logger::error('PASSWORD_RESET_INVALID_MAIL_FROM');
                } elseif ($this->userModel->canRequestPasswordReset((int) $user['user_id'])) {
                    $token = bin2hex(random_bytes(32));
                    $tokenHash = hash('sha256', $token);
                    $expiresAt = gmdate('Y-m-d H:i:s', time() + 60 * 60);
                    $this->userModel->createPasswordReset(
                        (int) $user['user_id'],
                        $tokenHash,
                        $expiresAt
                    );

                    $resetUrl = APP_BASE_URL . '/views/auth/reset_password.php?token=' . rawurlencode($token);
                    $subject = 'Reset your Binta Time Tell password';
                    $message = "We received a request to reset your password.\n\n"
                        . "Use this link within 1 hour to choose a new password:\n"
                        . $resetUrl . "\n\n"
                        . "If you did not request this, you can ignore this email.";
                    $headers = "From: " . APP_MAIL_FROM . "\r\n"
                        . "Content-Type: text/plain; charset=UTF-8";

                    if (!mail($user['email'], $subject, $message, $headers)) {
                        Logger::error('PASSWORD_RESET_EMAIL_DELIVERY_FAILED');
                    }
                }
            }
        }

        return [
            'success' => true,
            'message' => $genericMessage
        ];
    }

    public function resetPassword($data)
    {
        $token = $data['token'] ?? '';
        $password = $data['password'] ?? '';
        $confirmPassword = $data['confirm_password'] ?? '';

        if (!is_string($token) || !preg_match('/^[a-f0-9]{64}$/i', $token)) {
            return [
                'success' => false,
                'message' => 'This password reset link is invalid or has expired.'
            ];
        }

        if (!$this->isStrongPassword($password)) {
            return [
                'success' => false,
                'message' => 'Password must contain at least 12 characters, including uppercase and lowercase letters, a number and a special character.'
            ];
        }

        if ($password !== $confirmPassword) {
            return [
                'success' => false,
                'message' => 'Passwords do not match.'
            ];
        }

        $passwordHash = password_hash($password, PASSWORD_DEFAULT);

        if ($passwordHash === false) {
            Logger::error('PASSWORD_HASH_FAILED');

            return [
                'success' => false,
                'message' => 'Your password could not be updated. Please try again.'
            ];
        }

        if (!$this->userModel->updatePasswordWithResetToken(hash('sha256', $token), $passwordHash)) {
            return [
                'success' => false,
                'message' => 'This password reset link is invalid or has expired.'
            ];
        }

        Logger::activity('PASSWORD_RESET_SUCCESS');

        return [
            'success' => true,
            'message' => 'Your password has been reset. You can now log in.'
        ];
    }

    private function clearRememberMe()
    {
        if (isset($_COOKIE['fp_remember']) && is_string($_COOKIE['fp_remember'])
            && preg_match('/^[a-f0-9]{64}$/i', $_COOKIE['fp_remember'])) {
            $this->userModel->deleteRememberToken(hash('sha256', $_COOKIE['fp_remember']));
        }

        clearRememberMeCookie();
    }


    // Log out the current user
    public function logout()
    {
        $userId = $_SESSION['user_id'] ?? null;

        if ($userId !== null) {
            Logger::activity('USER_LOGOUT', [
                'user_id' => $userId
            ]);
        }

        $this->clearRememberMe();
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

        return [
            'success' => true,
            'message' => 'You have logged out successfully.'
        ];
    }
}
