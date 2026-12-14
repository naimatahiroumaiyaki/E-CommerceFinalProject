<?php

require_once __DIR__ . '/../../models/Category.php';

class CategoryController
{
    private Category $categories;

    public function __construct(mysqli $connection)
    {
        $this->categories = new Category($connection);
    }

    public function list(bool $includeInactive = true): array
    {
        return $this->categories->all($includeInactive);
    }

    public function find(int $categoryId): ?array
    {
        return $this->categories->find($categoryId);
    }

    public function save(array $data, ?int $categoryId = null): int
    {
        $name = trim((string) ($data['category_name'] ?? ''));
        $description = trim((string) ($data['description'] ?? ''));
        $active = isset($data['is_active']) ? 1 : 0;

        if ($name === '' || mb_strlen($name, 'UTF-8') > 100) {
            throw new DomainException('Enter a category name up to 100 characters.');
        }
        if (mb_strlen($description, 'UTF-8') > 5000) {
            throw new DomainException('The category description is too long.');
        }

        return $this->categories->save($categoryId, $name, $description, $active);
    }

    public function archive(int $categoryId): void
    {
        if ($categoryId < 1 || $this->categories->find($categoryId) === null) {
            throw new DomainException('The selected category could not be found.');
        }
        $this->categories->archive($categoryId);
    }
}