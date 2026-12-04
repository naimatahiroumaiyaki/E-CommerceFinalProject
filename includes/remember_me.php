<?php

require_once __DIR__ . '/../config/app.php';

function rememberMeCookiePath()
{
    $path = parse_url(APP_BASE_URL, PHP_URL_PATH);

    return is_string($path) && $path !== '' ? $path : '/';
}

function setRememberMeCookie($token)
{
    $isSecure = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';

    setcookie('fp_remember', $token, [
        'expires' => time() + 30 * 24 * 60 * 60,
        'path' => rememberMeCookiePath(),
        'secure' => $isSecure,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
}

function clearRememberMeCookie()
{
    $isSecure = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';

    setcookie('fp_remember', '', [
        'expires' => time() - 42000,
        'path' => rememberMeCookiePath(),
        'secure' => $isSecure,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);

    unset($_COOKIE['fp_remember']);
}
