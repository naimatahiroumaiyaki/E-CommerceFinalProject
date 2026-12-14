<?php

class Brand
{
    private mysqli $connection;

    public function __construct(mysqli $connection)
    {
        $this->connection = $connection;
    }

    public function all(bool $includeInactive = true): array
    {
        $sql = "SELECT brand_id, brand_name, description, is_active
                FROM fp_brands";
        if (!$includeInactive) {
            $sql .= " WHERE is_active = 1";
        }
        $sql .= " ORDER BY brand_name ASC";

        $result = $this->connection->query($sql);
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public function find(int $brandId): ?array
    {
        $stmt = $this->connection->prepare(
            "SELECT brand_id, brand_name, description, is_active
             FROM fp_brands WHERE brand_id = ? LIMIT 1"
        );
        $stmt->bind_param('i', $brandId);
        $stmt->execute();
        $brand = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        return $brand ?: null;
    }

    public function save(?int $brandId, string $name, string $description, int $active): int
    {
        if ($brandId === null) {
            $stmt = $this->connection->prepare(
                "INSERT INTO fp_brands (brand_name, description, is_active)
                 VALUES (?, ?, ?)"
            );
            $stmt->bind_param('ssi', $name, $description, $active);
        } else {
            $stmt = $this->connection->prepare(
                "UPDATE fp_brands
                 SET brand_name = ?, description = ?, is_active = ?
                 WHERE brand_id = ?"
            );
            $stmt->bind_param('ssii', $name, $description, $active, $brandId);
        }

        $stmt->execute();
        $savedId = $brandId ?? (int) $this->connection->insert_id;
        $stmt->close();

        return $savedId;
    }

    public function archive(int $brandId): void
    {
        $stmt = $this->connection->prepare(
            "UPDATE fp_brands SET is_active = 0 WHERE brand_id = ?"
        );
        $stmt->bind_param('i', $brandId);
        $stmt->execute();
        $stmt->close();
    }
}