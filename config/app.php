<?php

$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    ? 'https'
    : 'http';

$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$projectPath = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');

$appBaseUrl = $scheme . '://' . $host . $projectPath;

$mailFrom = getenv('APP_MAIL_FROM') ?: 'no-reply@localhost';

define('APP_BASE_URL', rtrim($appBaseUrl, '/'));
define('APP_MAIL_FROM', $mailFrom);