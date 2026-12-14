/*
 * AI Contribution: 50%
 * Independent Contribution: 50%
 *
 * AI-assisted sections:
 * - Assistance with Paystack payment verification and validation.
 * - Debugging SQL transactions, commit, and rollback operations.
 * - Guidance on preventing duplicate payments and invalid status updates.
 * - Assistance with secure payment reference and amount verification.
 *
 * Independently developed:
 * - Payment model structure and database integration.
 * - Payment creation and retrieval methods.
 * - Integration with the website's checkout system.
 */

<?php

require_once __DIR__ . '/../services/PaystackClient.php';

class Payment
{
    private mysqli $connection;

    public function __construct(mysqli $connection)
    {
        $this->connection = $connection;
    }

    public function createPending(
        int $orderId,
        float $amount,
        string $paymentMethod,
        string $gateway = 'manual',
        ?string $reference = null
    ): int {
        $status = 'pending';
        $stmt = $this->connection->prepare(
            "INSERT INTO fp_payments
                (order_id, payment_gateway, gateway_reference, amount,
                 currency, payment_method, payment_status)
             VALUES (?, ?, ?, ?, 'GHS', ?, ?)"
        );
        $stmt->bind_param(
            'issdss',
            $orderId,
            $gateway,
            $reference,
            $amount,
            $paymentMethod,
            $status
        );
        $stmt->execute();
        $paymentId = (int) $this->connection->insert_id;
        $stmt->close();

        return $paymentId;
    }

    public function latestForOrder(int $orderId): ?array
    {
        $stmt = $this->connection->prepare(
            "SELECT payment_id, payment_gateway, gateway_reference, amount,
                    currency, payment_method, payment_status, paid_at, created_at
             FROM fp_payments
             WHERE order_id = ?
             ORDER BY created_at DESC, payment_id DESC
             LIMIT 1"
        );
        $stmt->bind_param('i', $orderId);
        $stmt->execute();
        $payment = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        return $payment ?: null;
    }

    public function allForOrder(int $orderId): array
    {
        $stmt = $this->connection->prepare(
            "SELECT payment_id, order_id, payment_gateway, gateway_reference,
                    amount, currency, payment_method, payment_status, paid_at,
                    created_at
             FROM fp_payments
             WHERE order_id = ?
             ORDER BY created_at DESC, payment_id DESC"
        );
        $stmt->bind_param('i', $orderId);
        $stmt->execute();
        $payments = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        return $payments;
    }

    public function findByReference(string $reference): ?array
    {
        $stmt = $this->connection->prepare(
            "SELECT p.payment_id, p.order_id, p.payment_gateway,
                    p.gateway_reference, p.amount, p.currency,
                    p.payment_method, p.payment_status, p.paid_at,
                    o.order_number, o.order_status, o.user_id
             FROM fp_payments p
             JOIN fp_orders o ON o.order_id = p.order_id
             WHERE p.gateway_reference = ?
             LIMIT 1"
        );
        $stmt->bind_param('s', $reference);
        $stmt->execute();
        $payment = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        return $payment ?: null;
    }

    public function markPaystackSuccessful(array $transaction): array
    {
        $reference = (string) ($transaction['reference'] ?? '');
        $amount = filter_var(
            $transaction['amount'] ?? null,
            FILTER_VALIDATE_INT
        );
        $currency = (string) ($transaction['currency'] ?? '');
        $channel = (string) ($transaction['channel'] ?? '');

        if (
            $reference === '' ||
            $amount === false ||
            $currency !== 'GHS' ||
            !in_array($channel, ['card', 'mobile_money'], true) ||
            ($transaction['status'] ?? '') !== 'success'
        ) {
            throw new DomainException(
                'The payment details could not be verified against this order.'
            );
        }

        $this->connection->begin_transaction();

        try {
            $stmt = $this->connection->prepare(
                "SELECT p.payment_id, p.order_id, p.amount, p.currency,
                        p.payment_status, o.order_number, o.order_status,
                        o.user_id
                 FROM fp_payments p
                 JOIN fp_orders o ON o.order_id = p.order_id
                 WHERE p.gateway_reference = ?
                   AND p.payment_gateway = 'paystack'
                 FOR UPDATE"
            );
            $stmt->bind_param('s', $reference);
            $stmt->execute();
            $payment = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$payment) {
                throw new DomainException('The payment reference was not found.');
            }
            if (
                $payment['currency'] !== $currency ||
                \PaystackClient::amountInSubunits((float) $payment['amount']) !== $amount
            ) {
                throw new DomainException(
                    'The verified payment amount does not match the order.'
                );
            }

            if ($payment['payment_status'] === 'successful') {
                $this->connection->commit();
                return $payment;
            }
            if (!in_array(
                $payment['payment_status'],
                ['pending', 'failed', 'cancelled'],
                true
            )) {
                throw new DomainException(
                    'This payment can no longer be changed.'
                );
            }

            $paidAt = gmdate('Y-m-d H:i:s');
            $paymentId = (int) $payment['payment_id'];
            $updatePayment = $this->connection->prepare(
                "UPDATE fp_payments
                 SET payment_status = 'successful', payment_method = ?,
                     paid_at = ?
                 WHERE payment_id = ?
                   AND payment_status IN ('pending', 'failed', 'cancelled')"
            );
            $updatePayment->bind_param('ssi', $channel, $paidAt, $paymentId);
            $updatePayment->execute();
            $changed = $updatePayment->affected_rows;
            $updatePayment->close();

            $orderId = (int) $payment['order_id'];
            $updateOrder = $this->connection->prepare(
                "UPDATE fp_orders SET order_status = 'paid'
                 WHERE order_id = ? AND order_status = 'pending_payment'"
            );
            $updateOrder->bind_param('i', $orderId);
            $updateOrder->execute();
            $orderChanged = $updateOrder->affected_rows;
            $updateOrder->close();

            if ($changed !== 1) {
                throw new RuntimeException(
                    'The verified payment could not be recorded.'
                );
            }

            $this->connection->commit();
            $payment['payment_status'] = 'successful';
            $payment['payment_method'] = $channel;
            if ($orderChanged === 1) {
                $payment['order_status'] = 'paid';
            }
            return $payment;
        } catch (Throwable $exception) {
            $this->connection->rollback();
            throw $exception;
        }
    }

    public function markPaystackFailed(array $transaction): ?array
    {
        $reference = (string) ($transaction['reference'] ?? '');
        $status = (string) ($transaction['status'] ?? '');
        if ($reference === '' || !in_array($status, ['failed', 'abandoned'], true)) {
            return null;
        }

        $newStatus = $status === 'abandoned' ? 'cancelled' : 'failed';
        $stmt = $this->connection->prepare(
            "UPDATE fp_payments
             SET payment_status = ?
             WHERE gateway_reference = ?
               AND payment_gateway = 'paystack'
               AND payment_status = 'pending'"
        );
        $stmt->bind_param('ss', $newStatus, $reference);
        $stmt->execute();
        $stmt->close();

        return $this->findByReference($reference);
    }
}