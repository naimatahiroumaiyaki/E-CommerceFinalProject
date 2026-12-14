<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Product.php';

class ProductController
{
    private Product $productModel;

    public function __construct(?mysqli $connection = null)
    {
        if ($connection === null) {
            $database = new Database();
            $connection = $database->getConnection();
        }

        $this->productModel = new Product($connection);
    }

    public function getProductDetails(int $productId): ?array
    {
        if ($productId <= 0) {
            return null;
        }

        return $this->productModel->getProductById($productId);
    }

    public function getWholesalePrices(int $productId): array
    {
        return $this->productModel->getWholesalePrices($productId);
    }

    public function getRelatedProducts(
        int $categoryId,
        int $productId
    ): array {
        return $this->productModel->getRelatedProducts(
            $categoryId,
            $productId
        );
    }
}