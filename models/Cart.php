<?php

class Cart
{
    private mysqli $connection;

    public function __construct(mysqli $connection)
    {
        $this->connection = $connection;
    }

    public function getForUser(int $userId): array
    {
        $cartId = $this->findCartId($userId);

        return $cartId === null ? [] : $this->getItemsForCart($cartId);
    }

    public function mergeForUser(int $userId, array $guestItems): array
    {
        $this->connection->begin_transaction();

        try {
            $cartId = $this->getOrCreateCartId($userId);
            $storedItems = $this->getItemsForCart($cartId);
            $mergedItems = $storedItems;

            foreach ($guestItems as $rawProductId => $rawQuantity) {
                $productId = filter_var($rawProductId, FILTER_VALIDATE_INT);
                $quantity = filter_var($rawQuantity, FILTER_VALIDATE_INT);

                if ($productId && $productId > 0 && $quantity && $quantity > 0) {
                    $mergedItems[$productId] = ($mergedItems[$productId] ?? 0) + $quantity;
                }
            }

            $mergedItems = $this->validateItems($mergedItems, true);
            $itemsToCompare = $mergedItems;
            ksort($storedItems);
            ksort($itemsToCompare);

            if ($itemsToCompare !== $storedItems) {
                $this->replaceItems($cartId, $mergedItems);
            }
            $this->connection->commit();

            return $mergedItems;
        } catch (Throwable $exception) {
            $this->connection->rollback();
            throw $exception;
        }
    }

    public function saveForUser(int $userId, array $items): void
    {
        $this->connection->begin_transaction();

        try {
            $cartId = $this->getOrCreateCartId($userId);
            $validatedItems = $this->validateItems($items, false);
            $this->replaceItems($cartId, $validatedItems);
            $this->connection->commit();
        } catch (Throwable $exception) {
            $this->connection->rollback();
            throw $exception;
        }
    }

    public function clearForUser(int $userId): void
    {
        $this->connection->begin_transaction();

        try {
            $this->clearWithinTransaction($userId);
            $this->connection->commit();
        } catch (Throwable $exception) {
            $this->connection->rollback();
            throw $exception;
        }
    }

    public function clearWithinTransaction(int $userId): void
    {
        $cartId = $this->findCartId($userId);

        if ($cartId === null) {
            return;
        }

        $stmt = $this->connection->prepare(
            "DELETE FROM fp_cart_items WHERE cart_id = ?"
        );
        $stmt->bind_param('i', $cartId);
        $stmt->execute();
        $stmt->close();
    }

    private function findCartId(int $userId): ?int
    {
        $stmt = $this->connection->prepare(
            "SELECT cart_id FROM fp_carts WHERE user_id = ? LIMIT 1"
        );
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        return $row ? (int) $row['cart_id'] : null;
    }

    private function getOrCreateCartId(int $userId): int
    {
        $stmt = $this->connection->prepare(
            "INSERT INTO fp_carts (user_id)
             VALUES (?)
             ON DUPLICATE KEY UPDATE cart_id = LAST_INSERT_ID(cart_id)"
        );
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $cartId = (int) $this->connection->insert_id;
        $stmt->close();

        if ($cartId > 0) {
            return $cartId;
        }

        $cartId = $this->findCartId($userId);

        if ($cartId === null) {
            throw new RuntimeException('Unable to create the customer cart.');
        }

        return $cartId;
    }

    private function getItemsForCart(int $cartId): array
    {
        $stmt = $this->connection->prepare(
            "SELECT product_id, quantity
             FROM fp_cart_items
             WHERE cart_id = ?"
        );
        $stmt->bind_param('i', $cartId);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        $items = [];

        foreach ($rows as $row) {
            $items[(int) $row['product_id']] = (int) $row['quantity'];
        }

        return $items;
    }

    private function validateItems(array $items, bool $clampToStock): array
    {
        $stmt = $this->connection->prepare(
            "SELECT p.stock_quantity
             FROM fp_products p
             JOIN fp_categories c ON c.category_id = p.category_id
             WHERE p.product_id = ?
               AND p.is_active = 1
               AND c.is_active = 1
             LIMIT 1"
        );
        $validated = [];

        try {
            foreach ($items as $rawProductId => $rawQuantity) {
                $productId = filter_var($rawProductId, FILTER_VALIDATE_INT);
                $quantity = filter_var($rawQuantity, FILTER_VALIDATE_INT);

                if (!$productId || $productId < 1 || !$quantity || $quantity < 1) {
                    if ($clampToStock) {
                        continue;
                    }

                    throw new DomainException('A cart item has an invalid quantity.');
                }

                $stmt->bind_param('i', $productId);
                $stmt->execute();
                $product = $stmt->get_result()->fetch_assoc();
                $stock = $product ? (int) $product['stock_quantity'] : 0;

                if ($stock < 1) {
                    if ($clampToStock) {
                        continue;
                    }

                    throw new DomainException('A cart item is no longer available.');
                }

                if ($quantity > $stock) {
                    if (!$clampToStock) {
                        throw new DomainException(
                            'A cart quantity exceeds the available stock.'
                        );
                    }

                    $quantity = $stock;
                }

                $validated[$productId] = $quantity;
            }
        } finally {
            $stmt->close();
        }

        return $validated;
    }

    private function replaceItems(int $cartId, array $items): void
    {
        $deleteStmt = $this->connection->prepare(
            "DELETE FROM fp_cart_items WHERE cart_id = ?"
        );
        $deleteStmt->bind_param('i', $cartId);
        $deleteStmt->execute();
        $deleteStmt->close();

        if (!$items) {
            return;
        }

        $insertStmt = $this->connection->prepare(
            "INSERT INTO fp_cart_items (cart_id, product_id, quantity)
             VALUES (?, ?, ?)"
        );

        foreach ($items as $productId => $quantity) {
            $productId = (int) $productId;
            $quantity = (int) $quantity;
            $insertStmt->bind_param('iii', $cartId, $productId, $quantity);
            $insertStmt->execute();
        }

        $insertStmt->close();
    }
}