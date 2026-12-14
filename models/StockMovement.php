<?php

class StockMovement
{
    private mysqli $connection;

    public function __construct(mysqli $connection)
    {
        $this->connection = $connection;
    }

    public function adjust(
        int $productId,
        int $quantityChange,
        int $adminUserId,
        string $reference
    ): int {
        if (
            $productId < 1 || $quantityChange === 0 ||
            $quantityChange < -2147483647 || $quantityChange > 2147483647
        ) {
            throw new DomainException('Select a product and enter a non-zero adjustment.');
        }

        $this->connection->begin_transaction();

        try {
            $lock = $this->connection->prepare(
                "SELECT stock_quantity FROM fp_products
                 WHERE product_id = ? FOR UPDATE"
            );
            $lock->bind_param('i', $productId);
            $lock->execute();
            $product = $lock->get_result()->fetch_assoc();
            $lock->close();

            if (!$product) {
                throw new DomainException('The selected product no longer exists.');
            }

            $newQuantity = (int) $product['stock_quantity'] + $quantityChange;
            if ($newQuantity < 0 || $newQuantity > 4294967295) {
                throw new DomainException(
                    'The adjustment would put inventory outside the supported range.'
                );
            }

            $update = $this->connection->prepare(
                "UPDATE fp_products SET stock_quantity = ? WHERE product_id = ?"
            );
            $newQuantityValue = (string) $newQuantity;
            $update->bind_param('si', $newQuantityValue, $productId);
            $update->execute();
            $update->close();

            $movementType = $quantityChange > 0 ? 'stock_added' : 'adjustment';
            $insert = $this->connection->prepare(
                "INSERT INTO fp_stock_movements
                    (product_id, admin_user_id, movement_type, quantity_change, reference_note)
                 VALUES (?, ?, ?, ?, ?)"
            );
            $insert->bind_param(
                'iisis',
                $productId,
                $adminUserId,
                $movementType,
                $quantityChange,
                $reference
            );
            $insert->execute();
            $movementId = (int) $this->connection->insert_id;
            $insert->close();

            $this->connection->commit();
            return $movementId;
        } catch (Throwable $exception) {
            $this->connection->rollback();
            throw $exception;
        }
    }

    public function history(?int $productId = null, int $limit = 250): array
    {
        $limit = max(1, min($limit, 500));
        if ($productId !== null) {
            $stmt = $this->connection->prepare(
                "SELECT sm.movement_id, sm.product_id, p.product_name,
                        sm.admin_user_id, u.first_name, u.last_name,
                        sm.movement_type, sm.quantity_change,
                        sm.reference_note, sm.created_at
                 FROM fp_stock_movements sm
                 JOIN fp_products p ON p.product_id = sm.product_id
                 LEFT JOIN fp_users u ON u.user_id = sm.admin_user_id
                 WHERE sm.product_id = ?
                 ORDER BY sm.created_at DESC, sm.movement_id DESC
                 LIMIT ?"
            );
            $stmt->bind_param('ii', $productId, $limit);
        } else {
            $stmt = $this->connection->prepare(
                "SELECT sm.movement_id, sm.product_id, p.product_name,
                        sm.admin_user_id, u.first_name, u.last_name,
                        sm.movement_type, sm.quantity_change,
                        sm.reference_note, sm.created_at
                 FROM fp_stock_movements sm
                 JOIN fp_products p ON p.product_id = sm.product_id
                 LEFT JOIN fp_users u ON u.user_id = sm.admin_user_id
                 ORDER BY sm.created_at DESC, sm.movement_id DESC
                 LIMIT ?"
            );
            $stmt->bind_param('i', $limit);
        }

        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        return $rows;
    }
}