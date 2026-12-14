/*
 * AI Contribution: 35%
 * Independent Contribution: 65%
 *
 * AI-assisted sections:
 * - Assistance with SQL JOIN queries and prepared statements.
 * - Debugging quantity-based wholesale pricing calculations.
 * - Guidance on price validation and duplicate tier updates.
 *
 * Independently developed:
 * - Wholesale pricing model and database integration.
 * - Product price tier retrieval and management.
 * - Integration with the wholesale ordering system.
 */
<?php

class WholesalePrice
{
    private mysqli $connection;

    public function __construct(mysqli $connection)
    {
        $this->connection = $connection;
    }

    public function listForProduct(int $productId): array
    {
        $stmt = $this->connection->prepare(
            "SELECT minimum_quantity, unit_price
             FROM fp_wholesale_prices
             WHERE product_id = ?
             ORDER BY minimum_quantity ASC"
        );
        $stmt->bind_param('i', $productId);
        $stmt->execute();
        $prices = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        return $prices;
    }

    public function adminProducts(): array
    {
        $result = $this->connection->query(
            "SELECT product_id, product_name, retail_price
             FROM fp_products p
             JOIN fp_categories c ON c.category_id = p.category_id
             WHERE p.is_active = 1 AND c.is_active = 1
             ORDER BY product_name"
        );

        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public function allTiersForAdmin(): array
    {
        $result = $this->connection->query(
            "SELECT wp.wholesale_price_id, wp.product_id,
                    wp.minimum_quantity, wp.unit_price,
                    p.product_name, p.retail_price, p.is_active
             FROM fp_wholesale_prices wp
             JOIN fp_products p ON p.product_id = wp.product_id
             ORDER BY p.product_name, wp.minimum_quantity"
        );

        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public function saveTier(
        int $productId,
        int $minimumQuantity,
        float $unitPrice
    ): void {
        $stmt = $this->connection->prepare(
            "SELECT p.retail_price
             FROM fp_products p
             JOIN fp_categories c ON c.category_id = p.category_id
             WHERE p.product_id = ? AND p.is_active = 1 AND c.is_active = 1
             LIMIT 1"
        );
        $stmt->bind_param('i', $productId);
        $stmt->execute();
        $product = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$product) {
            throw new DomainException('Select an active product.');
        }
        if ($unitPrice >= (float) $product['retail_price']) {
            throw new DomainException(
                'A wholesale price must be lower than the retail price.'
            );
        }

        $stmt = $this->connection->prepare(
            "INSERT INTO fp_wholesale_prices
                (product_id, minimum_quantity, unit_price)
             VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE unit_price = VALUES(unit_price)"
        );
        $stmt->bind_param('iid', $productId, $minimumQuantity, $unitPrice);
        $stmt->execute();
        $stmt->close();
    }

    public function deleteTier(int $tierId): void
    {
        $stmt = $this->connection->prepare(
            "DELETE FROM fp_wholesale_prices WHERE wholesale_price_id = ?"
        );
        $stmt->bind_param('i', $tierId);
        $stmt->execute();
        $deleted = $stmt->affected_rows;
        $stmt->close();

        if ($deleted !== 1) {
            throw new DomainException('The selected wholesale price tier was not found.');
        }
    }

    public function unitPrice(
        int $productId,
        int $quantity,
        float $retailPrice
    ): float {
        if ($productId < 1 || $quantity < 1) {
            return $retailPrice;
        }

        $stmt = $this->connection->prepare(
            "SELECT unit_price
             FROM fp_wholesale_prices
             WHERE product_id = ? AND minimum_quantity <= ?
             ORDER BY minimum_quantity DESC
             LIMIT 1"
        );
        $stmt->bind_param('ii', $productId, $quantity);
        $stmt->execute();
        $price = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        return $price
            ? min((float) $price['unit_price'], $retailPrice)
            : $retailPrice;
    }
}