<?php

class Product
{
    private mysqli $conn;

    public function __construct(mysqli $db)
    {
        $this->conn = $db;
    }

    public function getProductById(int $productId): ?array
    {
        $sql = "
            SELECT
                p.product_id,
                p.product_name,
                p.description,
                p.sku,
                p.retail_price,
                p.stock_quantity,
                p.image_path,
                p.category_id,
                c.category_name,
                b.brand_name
            FROM fp_products p
            JOIN fp_categories c ON c.category_id = p.category_id
            LEFT JOIN fp_brands b ON b.brand_id = p.brand_id
            WHERE p.product_id = ?
              AND p.is_active = 1
              AND c.is_active = 1
              AND (b.brand_id IS NULL OR b.is_active = 1)
            LIMIT 1
        ";

        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $productId);
        $stmt->execute();

        $product = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        return $product ?: null;
    }

    public function getWholesalePrices(int $productId): array
    {
        $stmt = $this->conn->prepare("
            SELECT minimum_quantity, unit_price
            FROM fp_wholesale_prices
            WHERE product_id = ?
            ORDER BY minimum_quantity ASC
        ");

        $stmt->bind_param("i", $productId);
        $stmt->execute();

        $result = $stmt->get_result();
        $prices = [];

        while ($row = $result->fetch_assoc()) {
            $prices[] = $row;
        }

        $stmt->close();

        return $prices;
    }

    public function getRelatedProducts(
        int $categoryId,
        int $excludeProductId
    ): array {
        $stmt = $this->conn->prepare("
            SELECT
                product_id,
                product_name,
                retail_price,
                image_path
            FROM fp_products p
            JOIN fp_categories c ON c.category_id = p.category_id
            LEFT JOIN fp_brands b ON b.brand_id = p.brand_id
            WHERE p.category_id = ?
              AND p.product_id != ?
              AND p.is_active = 1
              AND c.is_active = 1
              AND (b.brand_id IS NULL OR b.is_active = 1)
              AND p.stock_quantity > 0
            ORDER BY p.created_at DESC
            LIMIT 4
        ");

        $stmt->bind_param("ii", $categoryId, $excludeProductId);
        $stmt->execute();

        $result = $stmt->get_result();
        $products = [];

        while ($row = $result->fetch_assoc()) {
            $products[] = $row;
        }

        $stmt->close();

        return $products;
    }
}