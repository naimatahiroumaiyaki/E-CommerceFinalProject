<?php

require_once __DIR__ . '/../../models/WholesalePrice.php';

class WholesalePriceController
{
    private WholesalePrice $prices;

    public function __construct(mysqli $connection)
    {
        $this->prices = new WholesalePrice($connection);
    }

    public function products(): array
    {
        return $this->prices->adminProducts();
    }

    public function tiers(): array
    {
        return $this->prices->allTiersForAdmin();
    }

    public function save(array $data): void
    {
        $productId = filter_var($data['product_id'] ?? null, FILTER_VALIDATE_INT);
        $minimumQuantity = filter_var(
            $data['minimum_quantity'] ?? null,
            FILTER_VALIDATE_INT
        );
        $unitPrice = filter_var(
            $data['unit_price'] ?? null,
            FILTER_VALIDATE_FLOAT
        );

        if (
            !$productId || $productId < 1 ||
            !$minimumQuantity || $minimumQuantity < 1 ||
            $minimumQuantity > 2147483647 ||
            $unitPrice === false || $unitPrice < 0 ||
            $unitPrice >= 100000000
        ) {
            throw new DomainException(
                'Select a product and enter a valid quantity and price.'
            );
        }

        $this->prices->saveTier(
            $productId,
            $minimumQuantity,
            $unitPrice
        );
    }

    public function delete(int $tierId): void
    {
        if ($tierId < 1) {
            throw new DomainException('Select a valid wholesale price tier.');
        }

        $this->prices->deleteTier($tierId);
    }
}
