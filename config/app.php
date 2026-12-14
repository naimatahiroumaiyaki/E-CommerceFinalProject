<?php

$configuredBaseUrl = getenv('APP_BASE_URL');

if (is_string($configuredBaseUrl) && trim($configuredBaseUrl) !== '') {
    $appBaseUrl = rtrim(trim($configuredBaseUrl), '/');
} else {
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        ? 'https'
        : 'http';

    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/index.php');
    $projectPath = dirname($scriptName);

    foreach (['/views/', '/controllers/', '/admin/'] as $entryPoint) {
        $position = strpos($scriptName, $entryPoint);

        if ($position !== false) {
            $projectPath = substr($scriptName, 0, $position);
            break;
        }
    }

    $projectPath = rtrim($projectPath, '/.');
    $appBaseUrl = $scheme . '://' . $host . $projectPath;
}

$mailFrom = getenv('APP_MAIL_FROM') ?: 'no-reply@localhost';
$supportEmail = getenv('APP_SUPPORT_EMAIL') ?: 'Binta@gmail.com';
$supportPhone = getenv('APP_SUPPORT_PHONE') ?: '+233 50 351 1656';

define('APP_BASE_URL', $appBaseUrl);
define('APP_MAIL_FROM', $mailFrom);
define('APP_SUPPORT_EMAIL', $supportEmail);
define('APP_SUPPORT_PHONE', $supportPhone);