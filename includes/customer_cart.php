<?php

require_once __DIR__ . '/../models/Cart.php';

function synchronizeCustomerMembership(mysqli $connection): bool
{
    if (empty($_SESSION['user_id'])) {
        return false;
    }

    $userId = (int) $_SESSION['user_id'];
    $stmt = $connection->prepare(
        "SELECT customer_type, wholesale_status
         FROM fp_users
         WHERE user_id = ?
           AND account_role = 'customer'
           AND account_status = 'active'
         LIMIT 1"
    );
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $customer = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$customer) {
        $_SESSION['customer_type'] = 'retail';
        $_SESSION['wholesale_status'] = 'not_applicable';
        return false;
    }

    $_SESSION['customer_type'] = $customer['customer_type'];
    $_SESSION['wholesale_status'] = $customer['wholesale_status'];

    return $customer['customer_type'] === 'wholesale'
        && $customer['wholesale_status'] === 'approved';
}

function synchronizeCustomerCart(mysqli $connection): array
{
    if (empty($_SESSION['user_id'])) {
        if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
            $_SESSION['cart'] = [];
        }

        return $_SESSION['cart'];
    }

    $userId = (int) $_SESSION['user_id'];
    synchronizeCustomerMembership($connection);
    $previousUserId = (int) ($_SESSION['persistent_cart_user_id'] ?? 0);
    $guestItems = $previousUserId === 0
        ? ($_SESSION['cart'] ?? [])
        : [];
    $cart = new Cart($connection);

    $_SESSION['cart'] = $cart->mergeForUser(
        $userId,
        is_array($guestItems) ? $guestItems : []
    );
    $_SESSION['persistent_cart_user_id'] = $userId;

    return $_SESSION['cart'];
}
