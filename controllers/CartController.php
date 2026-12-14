<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/customer_cart.php';

class CartController
{
    public function handle(array $data): array
    {
        if (!verifyCsrfToken($data['csrf_token'] ?? '')) {
            return [
                'success' => false,
                'message' => 'Your session has expired. Please refresh the page and try again.'
            ];
        }

        if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
            $_SESSION['cart'] = [];
        }

        $action = $data['action'] ?? '';
        $cartBeforeAction = $_SESSION['cart'];

        try {
            $cartModel = $this->synchronizeSignedInCart();
            $cartBeforeAction = $_SESSION['cart'];

            if ($action === 'add') {
                $this->addItem($data);
                $this->persistSignedInCart($cartModel);

                return [
                    'success' => true,
                    'message' => 'Fragrance added to your shopping bag.'
                ];
            }

            if ($action === 'update') {
                $this->updateItems($data['quantities'] ?? null);
                $this->persistSignedInCart($cartModel);

                return [
                    'success' => true,
                    'message' => 'Your shopping bag has been updated.'
                ];
            }

            if ($action === 'remove') {
                $this->removeItem($data['product_id'] ?? null);
                $this->persistSignedInCart($cartModel);

                return [
                    'success' => true,
                    'message' => 'Fragrance removed from your shopping bag.'
                ];
            }

            throw new InvalidArgumentException('This shopping bag action is not supported.');
        } catch (DomainException $exception) {
            $_SESSION['cart'] = $cartBeforeAction;

            return [
                'success' => false,
                'message' => $exception->getMessage()
            ];
        } catch (InvalidArgumentException $exception) {
            $_SESSION['cart'] = $cartBeforeAction;

            return [
                'success' => false,
                'message' => $exception->getMessage()
            ];
        } catch (Throwable $exception) {
            $_SESSION['cart'] = $cartBeforeAction;
            error_log('Cart action error: ' . $exception->getMessage());

            return [
                'success' => false,
                'message' => 'We could not update your shopping bag. Please try again.'
            ];
        }
    }

    private function synchronizeSignedInCart(): ?Cart
    {
        if (empty($_SESSION['user_id'])) {
            return null;
        }

        $connection = (new Database())->getConnection();
        $cart = new Cart($connection);
        synchronizeCustomerCart($connection);

        return $cart;
    }

    private function persistSignedInCart(?Cart $cart): void
    {
        if ($cart !== null) {
            $cart->saveForUser((int) $_SESSION['user_id'], $_SESSION['cart']);
        }
    }

    private function addItem(array $data): void
    {
        $productId = filter_var($data['product_id'] ?? null, FILTER_VALIDATE_INT);
        $quantity = filter_var($data['quantity'] ?? null, FILTER_VALIDATE_INT);

        if (!$productId || $productId < 1 || !$quantity || $quantity < 1) {
            throw new InvalidArgumentException('Choose a valid product and quantity.');
        }

        $connection = (new Database())->getConnection();
        $stmt = $connection->prepare(
            "SELECT p.stock_quantity
             FROM fp_products p
             JOIN fp_categories c ON c.category_id = p.category_id
             WHERE p.product_id = ?
               AND p.is_active = 1
               AND c.is_active = 1
             LIMIT 1"
        );
        $stmt->bind_param('i', $productId);
        $stmt->execute();
        $product = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$product) {
            throw new InvalidArgumentException('This fragrance is no longer available.');
        }

        $currentQuantity = (int) ($_SESSION['cart'][$productId] ?? 0);
        $stock = (int) $product['stock_quantity'];

        if ($stock < 1 || $quantity > $stock - $currentQuantity) {
            throw new InvalidArgumentException(
                'The requested quantity is not available in current stock.'
            );
        }

        $_SESSION['cart'][$productId] = $currentQuantity + $quantity;
    }

    private function updateItems($quantities): void
    {
        if (!is_array($quantities) || !$quantities) {
            throw new InvalidArgumentException('Your shopping bag has no quantities to update.');
        }

        $connection = (new Database())->getConnection();
        $stmt = $connection->prepare(
            "SELECT p.stock_quantity
             FROM fp_products p
             JOIN fp_categories c ON c.category_id = p.category_id
             WHERE p.product_id = ?
               AND p.is_active = 1
               AND c.is_active = 1
             LIMIT 1"
        );
        $validatedQuantities = [];

        foreach ($quantities as $rawProductId => $rawQuantity) {
            $productId = filter_var($rawProductId, FILTER_VALIDATE_INT);
            $quantity = filter_var($rawQuantity, FILTER_VALIDATE_INT);

            if (
                !$productId ||
                $productId < 1 ||
                !array_key_exists($productId, $_SESSION['cart']) ||
                !$quantity ||
                $quantity < 1
            ) {
                $stmt->close();
                throw new InvalidArgumentException('Enter a valid quantity for each item.');
            }

            $stmt->bind_param('i', $productId);
            $stmt->execute();
            $product = $stmt->get_result()->fetch_assoc();

            if (!$product || $quantity > (int) $product['stock_quantity']) {
                $stmt->close();
                throw new InvalidArgumentException(
                    'One or more requested quantities exceed available stock.'
                );
            }

            $validatedQuantities[$productId] = $quantity;
        }

        $stmt->close();
        $_SESSION['cart'] = array_replace($_SESSION['cart'], $validatedQuantities);
    }

    private function removeItem($rawProductId): void
    {
        $productId = filter_var($rawProductId, FILTER_VALIDATE_INT);

        if (!$productId || $productId < 1 || !isset($_SESSION['cart'][$productId])) {
            throw new InvalidArgumentException('This item is not in your shopping bag.');
        }

        unset($_SESSION['cart'][$productId]);
    }
}
