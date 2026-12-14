/*
 * AI Contribution: 40%
 * Independent Contribution: 60%
 *
 * AI-assisted sections:
 * - Assistance with automated order email notifications.
 * - Debugging email delivery and exception handling.
 * - Guidance on recipient validation and SQL queries.
 * - Assistance with notification failure logging.
 *
 * Independently developed:
 * - Order notification requirements and message content.
 * - Admin and customer notification workflows.
 * - Integration with the ordering system.
 */
<?php

require_once __DIR__ . '/../config/app.php';

class OrderNotificationService
{
    private mysqli $connection;

    public function __construct(mysqli $connection)
    {
        $this->connection = $connection;
    }

    public function notifyAdminsOfNewOrder(
        int $orderId,
        string $orderNumber,
        string $customerName,
        float $totalAmount
    ): bool {
        try {
            $result = $this->connection->query(
                "SELECT email
                 FROM fp_users
                 WHERE account_role = 'admin'
                   AND account_status = 'active'"
            );
            $admins = $result->fetch_all(MYSQLI_ASSOC);
        } catch (Throwable $exception) {
            error_log(
                'New-order notification could not load admin recipients: '
                . $exception->getMessage()
            );
            return false;
        }

        if (!$admins) {
            error_log('New-order notification has no active admin recipients.');
            return false;
        }

        $orderUrl = rtrim(APP_BASE_URL, '/')
            . '/admin/orders/order_details.php?id=' . $orderId;
        $message = "A new order has been placed.\n\n"
            . "Order: {$orderNumber}\n"
            . "Customer: {$customerName}\n"
            . "Total: GHS " . number_format($totalAmount, 2) . "\n\n"
            . "View order: {$orderUrl}\n";
        $allSent = true;

        foreach ($admins as $admin) {
            $email = trim((string) ($admin['email'] ?? ''));
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                error_log('New-order notification skipped an invalid admin email address.');
                $allSent = false;
                continue;
            }

            if (!$this->sendEmail(
                $email,
                'New order received',
                $message,
                $orderId
            )) {
                $allSent = false;
            }
        }

        return $allSent;
    }

    public function notifyCustomerOfOrderStatus(int $orderId, string $newStatus): bool
    {
        try {
            $stmt = $this->connection->prepare(
                "SELECT o.order_number, u.email
                 FROM fp_orders o
                 JOIN fp_users u ON u.user_id = o.user_id
                 WHERE o.order_id = ?
                 LIMIT 1"
            );
            $stmt->bind_param('i', $orderId);
            $stmt->execute();
            $order = $stmt->get_result()->fetch_assoc();
            $stmt->close();
        } catch (Throwable $exception) {
            error_log(
                'Order-status email could not load customer details for order '
                . $orderId . ': ' . $exception->getMessage()
            );
            return false;
        }

        if (!$order) {
            error_log('Order-status email could not find order ' . $orderId . '.');
            return false;
        }

        $email = trim((string) ($order['email'] ?? ''));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            error_log('Order-status email has an invalid customer email for order ' . $orderId . '.');
            return false;
        }

        $statusLabel = ucwords(str_replace('_', ' ', $newStatus));
        $orderUrl = rtrim(APP_BASE_URL, '/')
            . '/views/orders/order_details.php?id=' . $orderId;
        $message = "Your Bintu Évora order status has changed.\n\n"
            . "Order: {$order['order_number']}\n"
            . "New status: {$statusLabel}\n\n"
            . "View order: {$orderUrl}\n\n"
            . "Need help? Call " . APP_SUPPORT_PHONE
            . " or email " . APP_SUPPORT_EMAIL . ".\n";

        return $this->sendEmail(
            $email,
            'Order status update',
            $message,
            $orderId
        );
    }

    private function sendEmail(
        string $recipient,
        string $subject,
        string $message,
        int $orderId
    ): bool {
        if (!filter_var(APP_MAIL_FROM, FILTER_VALIDATE_EMAIL)) {
            error_log(
                'Order email could not be sent for order ' . $orderId
                . ': APP_MAIL_FROM is not a valid email address.'
            );
            return false;
        }

        $headers = "From: " . APP_MAIL_FROM . "\r\n"
            . "Content-Type: text/plain; charset=UTF-8";

        try {
            if (!mail($recipient, $subject, $message, $headers)) {
                error_log('Order email delivery failed for order ' . $orderId . '.');
                return false;
            }
        } catch (Throwable $exception) {
            error_log(
                'Order email delivery failed for order ' . $orderId
                . ': ' . $exception->getMessage()
            );
            return false;
        }

        return true;
    }
}
