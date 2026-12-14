<?php

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/session.php';

if (empty($_SESSION['user_id']) || ($_SESSION['user_role'] ?? '') !== 'admin') {
    if (empty($_SESSION['user_id'])) {
        $loginUrl = rtrim(APP_BASE_URL, '/') . '/views/auth/login.php';
        header('Location: ' . $loginUrl);
        exit;
    }

    http_response_code(403);
    exit('Administrator access is required.');
}