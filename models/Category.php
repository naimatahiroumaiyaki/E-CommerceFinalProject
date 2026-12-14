<?php

class Category
{
    private mysqli $connection;

    public function __construct(mysqli $connection)
    {
        $this->connection = $connection;
    }

    public function all(bool $includeInactive = true): array
    {
        $sql = "SELECT category_id, category_name, description, is_active
                FROM fp_categories";
        if (!$includeInactive) {
            $sql .= " WHERE is_active = 1";
        }
        $sql .= " ORDER BY category_name ASC";

        $result = $this->connection->query($sql);
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public function find(int $categoryId): ?array
    {
        $stmt = $this->connection->prepare(
            "SELECT category_id, category_name, description, is_active
             FROM fp_categories WHERE category_id = ? LIMIT 1"
        );
        $stmt->bind_param('i', $categoryId);
        $stmt->execute();
        $category = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        return $category ?: null;
    }

    public function save(
        ?int $categoryId,
        string $name,
        string $description,
        int $active
    ): int {
        if ($categoryId === null) {
            $stmt = $this->connection->prepare(
                "INSERT INTO fp_categories (category_name, description, is_active)
                 VALUES (?, ?, ?)"
            );
            $stmt->bind_param('ssi', $name, $description, $active);
        } else {
            $stmt = $this->connection->prepare(
                "UPDATE fp_categories
                 SET category_name = ?, description = ?, is_active = ?
                 WHERE category_id = ?"
            );
            $stmt->bind_param('ssii', $name, $description, $active, $categoryId);
        }

        $stmt->execute();
        $savedId = $categoryId ?? (int) $this->connection->insert_id;
        $stmt->close();

        return $savedId;
    }

    public function archive(int $categoryId): void
    {
        $stmt = $this->connection->prepare(
            "UPDATE fp_categories SET is_active = 0 WHERE category_id = ?"
        );
        $stmt->bind_param('i', $categoryId);
        $stmt->execute();
        $stmt->close();
    }
}