<?php

require_once __DIR__ . '/../../models/Brand.php';

class BrandController
{
    private Brand $brands;

    public function __construct(mysqli $connection)
    {
        $this->brands = new Brand($connection);
    }

    public function list(bool $includeInactive = true): array
    {
        return $this->brands->all($includeInactive);
    }

    public function find(int $brandId): ?array
    {
        return $this->brands->find($brandId);
    }

    public function save(array $data, ?int $brandId = null): int
    {
        $name = trim((string) ($data['brand_name'] ?? ''));
        $description = trim((string) ($data['description'] ?? ''));
        $active = isset($data['is_active']) ? 1 : 0;

        if ($name === '' || mb_strlen($name, 'UTF-8') > 120) {
            throw new DomainException('Enter a brand name up to 120 characters.');
        }
        if (mb_strlen($description, 'UTF-8') > 5000) {
            throw new DomainException('The brand description is too long.');
        }

        return $this->brands->save($brandId, $name, $description, $active);
    }

    public function archive(int $brandId): void
    {
        if ($brandId < 1 || $this->brands->find($brandId) === null) {
            throw new DomainException('The selected brand could not be found.');
        }
        $this->brands->archive($brandId);
    }
}