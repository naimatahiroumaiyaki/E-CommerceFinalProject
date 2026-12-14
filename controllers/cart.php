<?php

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/CartController.php';

$cartUrl = APP_BASE_URL . '/views/cart/cart.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . $cartUrl);
    exit;
}

$result = (new CartController())->handle($_POST);
$_SESSION['flash_message'] = $result['message'];
$_SESSION['flash_type'] = $result['success'] ? 'success' : 'error';

header('Location: ' . $cartUrl);
exit;
