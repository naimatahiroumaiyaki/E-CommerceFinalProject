<?php

require_once __DIR__ . '/../../models/StockMovement.php';

class InventoryController
{
    private mysqli $connection;
    private StockMovement $movements;

    public function __construct(mysqli $connection)
    {
        $this->connection = $connection;
        $this->movements = new StockMovement($connection);
    }

    public function products(): array
    {
        $result = $this->connection->query(
            "SELECT p.product_id, p.product_name, p.sku, p.stock_quantity,
                    p.is_active, c.category_name
             FROM fp_products p
             JOIN fp_categories c ON c.category_id = p.category_id
             ORDER BY p.stock_quantity ASC, p.product_name ASC"
        );

        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public function history(?int $productId = null): array
    {
        return $this->movements->history($productId);
    }

    public function adjust(array $data, int $adminId): int
    {
        $productId = filter_var($data['product_id'] ?? null, FILTER_VALIDATE_INT);
        $quantity = filter_var($data['quantity_change'] ?? null, FILTER_VALIDATE_INT);
        $reference = trim((string) ($data['reference_note'] ?? ''));

        if (
            !$productId || $productId < 1 || $quantity === false ||
            $quantity === 0 || $quantity < -2147483647 || $quantity > 2147483647
        ) {
            throw new DomainException('Select a product and enter a non-zero quantity.');
        }
        if (mb_strlen($reference, 'UTF-8') > 255) {
            throw new DomainException('The adjustment note is too long.');
        }

        return $this->movements->adjust(
            $productId,
            $quantity,
            $adminId,
            $reference
        );
    }
}