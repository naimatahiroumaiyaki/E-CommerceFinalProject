<?php

require_once __DIR__ . '/../models/Address.php';
require_once __DIR__ . '/../models/Cart.php';
require_once __DIR__ . '/../models/Order.php';
require_once __DIR__ . '/../models/Payment.php';
require_once __DIR__ . '/../models/WholesalePrice.php';
require_once __DIR__ . '/../services/DeliveryPolicy.php';
require_once __DIR__ . '/../services/OrderNotificationService.php';
require_once __DIR__ . '/../services/PaystackClient.php';

class CheckoutController
{
    private mysqli $connection;
    private Address $addresses;
    private Cart $carts;
    private Order $orders;
    private Payment $payments;
    private WholesalePrice $wholesalePrices;
    private PaystackClient $paystack;

    public function __construct(mysqli $connection)
    {
        $this->connection = $connection;
        $this->addresses = new Address($connection);
        $this->carts = new Cart($connection);
        $this->orders = new Order($connection);
        $this->payments = new Payment($connection);
        $this->wholesalePrices = new WholesalePrice($connection);
        $this->paystack = new PaystackClient();
    }

    public function findCustomer(int $userId): ?array
    {
        $stmt = $this->connection->prepare(
            "SELECT first_name, last_name, email, phone, customer_type, wholesale_status
             FROM fp_users
             WHERE user_id = ?
               AND account_role = 'customer'
               AND account_status = 'active'
             LIMIT 1"
        );
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        return $user ?: null;
    }

    public function cartSummary(array $cart, bool $isWholesale): array
    {
        $items = [];
        $subtotal = 0.0;
        $stmt = $this->connection->prepare(
            "SELECT p.product_id, p.product_name, p.retail_price,
                    p.stock_quantity, p.image_path, b.brand_name
             FROM fp_products p
             JOIN fp_categories c ON c.category_id = p.category_id
             LEFT JOIN fp_brands b ON b.brand_id = p.brand_id
             WHERE p.product_id = ? AND p.is_active = 1 AND c.is_active = 1
             LIMIT 1"
        );

        try {
            foreach ($cart as $rawProductId => $rawQuantity) {
                $productId = filter_var($rawProductId, FILTER_VALIDATE_INT);
                $quantity = filter_var($rawQuantity, FILTER_VALIDATE_INT);

                if (!$productId || $productId < 1 || !$quantity || $quantity < 1) {
                    throw new DomainException(
                        'A product in your cart has an invalid quantity. Please update your cart.'
                    );
                }

                $stmt->bind_param('i', $productId);
                $stmt->execute();
                $product = $stmt->get_result()->fetch_assoc();

                if (!$product) {
                    throw new DomainException(
                        'A product in your cart is no longer available.'
                    );
                }

                $stock = (int) $product['stock_quantity'];
                if ($stock < 1 || $quantity > $stock) {
                    throw new DomainException(
                        'Not enough stock for ' . $product['product_name'] .
                        '. Please update your cart.'
                    );
                }

                $product['quantity'] = $quantity;
                $product['unit_price'] = $isWholesale
                    ? $this->wholesalePrices->unitPrice(
                        $productId,
                        $quantity,
                        (float) $product['retail_price']
                    )
                    : (float) $product['retail_price'];
                $product['line_total'] = $quantity * $product['unit_price'];
                $items[] = $product;
                $subtotal += $product['line_total'];
            }
        } finally {
            $stmt->close();
        }

        return [$items, round($subtotal, 2)];
    }

    public function placeOrder(int $userId, array $cart, array $data): array
    {
        $fulfilment = (string) ($data['fulfilment_method'] ?? '');
        $paymentMethod = (string) ($data['payment_method'] ?? '');
        $deliveryFeeTiming = (string) ($data['delivery_fee_timing'] ?? '');
        $recipient = trim((string) ($data['recipient_name'] ?? ''));
        $phone = trim((string) ($data['phone'] ?? ''));
        $addressLine = trim((string) ($data['address_line'] ?? ''));
        $city = trim((string) ($data['city'] ?? ''));
        $region = trim((string) ($data['region'] ?? ''));
        $deliveryNotes = trim((string) ($data['delivery_notes'] ?? ''));
        $notes = trim((string) ($data['customer_notes'] ?? ''));

        if (!in_array($fulfilment, ['delivery', 'pickup'], true)) {
            throw new DomainException('Please select a valid fulfilment method.');
        }

        if ($paymentMethod !== 'paystack') {
            throw new DomainException('Please select a valid payment method.');
        }

        if (
            mb_strlen($notes, 'UTF-8') > 500 ||
            mb_strlen($deliveryNotes, 'UTF-8') > 500
        ) {
            throw new DomainException('Your notes are too long.');
        }

        if ($fulfilment === 'delivery') {
            if ($recipient === '' || $phone === '' || $addressLine === '' || $city === '') {
                throw new DomainException(
                    'Please complete all required delivery information.'
                );
            }

            if (
                mb_strlen($recipient, 'UTF-8') > 160 ||
                mb_strlen($phone, 'UTF-8') > 25 ||
                mb_strlen($addressLine, 'UTF-8') > 255 ||
                mb_strlen($city, 'UTF-8') > 100 ||
                mb_strlen($region, 'UTF-8') > 100
            ) {
                throw new DomainException(
                    'One or more delivery details exceed the allowed length.'
                );
            }

            if (!in_array($deliveryFeeTiming, ['before_delivery', 'on_delivery'], true)) {
                throw new DomainException(
                    'Please choose when to pay the delivery fee.'
                );
            }
        } else {
            $deliveryFeeTiming = 'before_delivery';
        }

        $deliveryFee = DeliveryPolicy::feeFor($fulfilment, $region);

        $this->connection->begin_transaction();

        try {
            $user = $this->findCustomer($userId);
            if (!$user) {
                throw new DomainException(
                    'Your account is unavailable. Please sign in again.'
                );
            }

            $isWholesale = $user['customer_type'] === 'wholesale'
                && $user['wholesale_status'] === 'approved';
            $lockedItems = [];
            $subtotal = 0.0;
            $productStmt = $this->connection->prepare(
                "SELECT p.product_id, p.product_name, p.retail_price, p.stock_quantity
                 FROM fp_products p
                 JOIN fp_categories c ON c.category_id = p.category_id
                 WHERE p.product_id = ? AND p.is_active = 1 AND c.is_active = 1
                 FOR UPDATE"
            );

            try {
                foreach ($cart as $rawProductId => $rawQuantity) {
                    $productId = filter_var($rawProductId, FILTER_VALIDATE_INT);
                    $quantity = filter_var($rawQuantity, FILTER_VALIDATE_INT);

                    if (!$productId || $productId < 1 || !$quantity || $quantity < 1) {
                        throw new DomainException(
                            'A product in your cart has an invalid quantity. Please update your cart.'
                        );
                    }

                    $productStmt->bind_param('i', $productId);
                    $productStmt->execute();
                    $product = $productStmt->get_result()->fetch_assoc();

                    if (!$product || $quantity > (int) $product['stock_quantity']) {
                        throw new DomainException(
                            'A product is unavailable or has insufficient stock. Please review your cart.'
                        );
                    }

                    $unitPrice = $isWholesale
                        ? $this->wholesalePrices->unitPrice(
                            $productId,
                            $quantity,
                            (float) $product['retail_price']
                        )
                        : (float) $product['retail_price'];
                    $product['quantity'] = $quantity;
                    $product['unit_price'] = $unitPrice;
                    $product['line_total'] = $quantity * $unitPrice;
                    $lockedItems[] = $product;
                    $subtotal += $product['line_total'];
                }
            } finally {
                $productStmt->close();
            }

            if (!$lockedItems) {
                throw new DomainException('Your shopping cart is empty.');
            }
            if ($subtotal > 99999999.99) {
                throw new DomainException(
                    'Your order total is above the supported payment limit.'
                );
            }

            $orderNumber = 'BEV-' . gmdate('Ymd') . '-' .
                strtoupper(bin2hex(random_bytes(4)));
            $addressId = null;
            if ($fulfilment === 'delivery') {
                $addressId = $this->addresses->createForUser($userId, [
                    'recipient_name' => $recipient,
                    'phone' => $phone,
                    'address_line' => $addressLine,
                    'city' => $city,
                    'region' => $region,
                    'delivery_notes' => $deliveryNotes
                ]);
            }

            $subtotal = round($subtotal, 2);
            $total = round($subtotal + $deliveryFee, 2);
            if ($total > 99999999.99) {
                throw new DomainException(
                    'Your order total is above the supported payment limit.'
                );
            }

            $orderId = $this->orders->create([
                'order_number' => $orderNumber,
                'user_id' => $userId,
                'fulfilment_method' => $fulfilment,
                'delivery_address_id' => $addressId,
                'subtotal' => $subtotal,
                'delivery_fee' => $deliveryFee,
                'total_amount' => $total,
                'customer_notes' => $notes
            ]);
            $this->orders->addItems($orderId, $lockedItems);

            if (!paystackIsConfigured()) {
                throw new RuntimeException(
                    'Paystack is not configured for online payments.'
                );
            }

            $amountToCharge = $deliveryFeeTiming === 'on_delivery'
                ? $subtotal
                : $total;
            $reference = 'BEV-' . strtoupper(bin2hex(random_bytes(16)));
            $this->payments->createPending(
                $orderId,
                $amountToCharge,
                'mobile_money',
                'paystack',
                $reference
            );

            if (
                $fulfilment === 'delivery' &&
                $deliveryFeeTiming === 'on_delivery' &&
                $deliveryFee > 0
            ) {
                $this->payments->createPending(
                    $orderId,
                    $deliveryFee,
                    'cash',
                    'cash_on_delivery'
                );
            }

            $authorizationUrl = $this->paystack->initialize(
                (string) $user['email'],
                $amountToCharge,
                $reference,
                rtrim(APP_BASE_URL, '/') . '/controllers/payment_callback.php',
                [
                    'order_number' => $orderNumber,
                    'user_id' => $userId
                ]
            );

            $stockStmt = $this->connection->prepare(
                "UPDATE fp_products
                 SET stock_quantity = stock_quantity - ?
                 WHERE product_id = ? AND stock_quantity >= ?"
            );
            $movementStmt = $this->connection->prepare(
                "INSERT INTO fp_stock_movements
                    (product_id, movement_type, quantity_change, reference_note)
                 VALUES (?, 'sale', ?, ?)"
            );

            try {
                foreach ($lockedItems as $item) {
                    $productId = (int) $item['product_id'];
                    $quantity = (int) $item['quantity'];
                    $stockStmt->bind_param('iii', $quantity, $productId, $quantity);
                    $stockStmt->execute();

                    if ($stockStmt->affected_rows !== 1) {
                        throw new DomainException(
                            'Stock changed while placing your order. Please review your cart.'
                        );
                    }

                    $quantityChange = -$quantity;
                    $reference = 'Customer order ' . $orderNumber;
                    $movementStmt->bind_param(
                        'iis',
                        $productId,
                        $quantityChange,
                        $reference
                    );
                    $movementStmt->execute();
                }
            } finally {
                $stockStmt->close();
                $movementStmt->close();
            }

            $this->carts->clearWithinTransaction($userId);
            $this->connection->commit();
        } catch (Throwable $exception) {
            $this->connection->rollback();
            throw $exception;
        }

        (new OrderNotificationService($this->connection))->notifyAdminsOfNewOrder(
            $orderId,
            $orderNumber,
            $user['first_name'] . ' ' . $user['last_name'],
            $total
        );

        return [
            'order_number' => $orderNumber,
            'authorization_url' => $authorizationUrl
        ];
    }
}