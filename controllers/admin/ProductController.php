<?php

require_once __DIR__ . '/../../services/ProductImageStorage.php';

class ProductController
{
    private mysqli $connection;
    private ProductImageStorage $imageStorage;

    public function __construct(mysqli $connection)
    {
        $this->connection = $connection;
        $this->imageStorage = new ProductImageStorage();
    }

    public function list(): array
    {
        $result = $this->connection->query(
            "SELECT p.product_id, p.product_name, p.sku, p.retail_price,
                    p.stock_quantity, p.image_path, p.is_active,
                    c.category_name, b.brand_name
             FROM fp_products p
             JOIN fp_categories c ON c.category_id = p.category_id
             LEFT JOIN fp_brands b ON b.brand_id = p.brand_id
             ORDER BY p.created_at DESC, p.product_id DESC"
        );

        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public function find(int $productId): ?array
    {
        $stmt = $this->connection->prepare(
            "SELECT product_id, category_id, brand_id, product_name, description,
                    sku, retail_price, stock_quantity, image_path, is_active
             FROM fp_products WHERE product_id = ? LIMIT 1"
        );
        $stmt->bind_param('i', $productId);
        $stmt->execute();
        $product = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        return $product ?: null;
    }

    public function categories(): array
    {
        $result = $this->connection->query(
            "SELECT category_id, category_name
             FROM fp_categories WHERE is_active = 1 ORDER BY category_name"
        );

        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public function brands(): array
    {
        $result = $this->connection->query(
            "SELECT brand_id, brand_name
             FROM fp_brands WHERE is_active = 1 ORDER BY brand_name"
        );

        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public function save(
        array $data,
        int $adminId,
        ?int $productId = null,
        array $files = []
    ): int {
        $name = trim((string) ($data['product_name'] ?? ''));
        $description = trim((string) ($data['description'] ?? ''));
        $sku = trim((string) ($data['sku'] ?? ''));
        $categoryId = filter_var(
            $data['category_id'] ?? null,
            FILTER_VALIDATE_INT
        );
        $brandInput = trim((string) ($data['brand_id'] ?? ''));
        $brandId = $brandInput === ''
            ? null
            : filter_var($brandInput, FILTER_VALIDATE_INT);
        $price = filter_var($data['retail_price'] ?? null, FILTER_VALIDATE_FLOAT);
        $imageInput = $data['image_path'] ?? '';
        if (!is_string($imageInput)) {
            throw new DomainException('Enter a valid image path or URL.');
        }
        $imagePath = trim($imageInput);
        $active = isset($data['is_active']) ? 1 : 0;
        $initialStock = 0;

        if ($productId === null) {
            $initialStock = filter_var(
                $data['stock_quantity'] ?? null,
                FILTER_VALIDATE_INT
            );
        }

        if ($name === '' || mb_strlen($name, 'UTF-8') > 180) {
            throw new DomainException('Enter a product name up to 180 characters.');
        }
        if (mb_strlen($description, 'UTF-8') > 10000) {
            throw new DomainException('The product description is too long.');
        }
        if (mb_strlen($sku, 'UTF-8') > 60 || mb_strlen($imagePath, 'UTF-8') > 255) {
            throw new DomainException('The SKU or image path exceeds its allowed length.');
        }
        if (
            !$categoryId || $categoryId < 1 || $price === false ||
            $price < 0 || $price > 99999999.99
        ) {
            throw new DomainException('Select a category and enter a valid price.');
        }
        if ($brandInput !== '' && (!$brandId || $brandId < 1)) {
            throw new DomainException('Select a valid brand.');
        }
        if (
            $productId === null &&
            ($initialStock === false || $initialStock < 0 || $initialStock > 2147483647)
        ) {
            throw new DomainException('Enter a valid initial stock quantity.');
        }
        $this->assertOptionExists('fp_categories', 'category_id', (int) $categoryId);
        if ($brandId !== null) {
            $this->assertOptionExists('fp_brands', 'brand_id', (int) $brandId);
        }

        $existingProduct = null;
        if ($productId !== null) {
            $existingProduct = $this->find($productId);
            if ($existingProduct === null) {
                throw new DomainException('The selected product could not be found.');
            }
        }

        $imageUpload = $files['product_image'] ?? null;
        if ($imageUpload !== null && !is_array($imageUpload)) {
            throw new DomainException('Choose a valid product image to upload.');
        }
        $uploadedImagePath = $this->imageStorage->store($imageUpload);
        $image = $uploadedImagePath ?? $imagePath;

        $categoryId = (int) $categoryId;
        $brandId = $brandId === null ? null : (int) $brandId;
        $skuValue = $sku === '' ? null : $sku;
        $imageValue = $image === '' ? null : $image;
        $priceValue = (float) $price;
        $transactionStarted = false;

        try {
            $this->connection->begin_transaction();
            $transactionStarted = true;

            if ($productId === null) {
                $stmt = $this->connection->prepare(
                    "INSERT INTO fp_products
                        (category_id, brand_id, product_name, description, sku,
                         retail_price, stock_quantity, image_path, is_active)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
                );
                $stmt->bind_param(
                    'iisssdisi',
                    $categoryId,
                    $brandId,
                    $name,
                    $description,
                    $skuValue,
                    $priceValue,
                    $initialStock,
                    $imageValue,
                    $active
                );
                $stmt->execute();
                $savedId = (int) $this->connection->insert_id;
                $stmt->close();

                if ($initialStock > 0) {
                    $movementType = 'stock_added';
                    $note = 'Initial stock on product creation';
                    $movement = $this->connection->prepare(
                        "INSERT INTO fp_stock_movements
                            (product_id, admin_user_id, movement_type,
                             quantity_change, reference_note)
                         VALUES (?, ?, ?, ?, ?)"
                    );
                    $movement->bind_param(
                        'iisis',
                        $savedId,
                        $adminId,
                        $movementType,
                        $initialStock,
                        $note
                    );
                    $movement->execute();
                    $movement->close();
                }
            } else {
                $stmt = $this->connection->prepare(
                    "UPDATE fp_products
                     SET category_id = ?, brand_id = ?, product_name = ?,
                         description = ?, sku = ?, retail_price = ?,
                         image_path = ?, is_active = ?
                     WHERE product_id = ?"
                );
                $stmt->bind_param(
                    'iisssdsii',
                    $categoryId,
                    $brandId,
                    $name,
                    $description,
                    $skuValue,
                    $priceValue,
                    $imageValue,
                    $active,
                    $productId
                );
                $stmt->execute();
                $stmt->close();
                $savedId = $productId;
            }

            $this->connection->commit();
            $transactionStarted = false;
        } catch (Throwable $exception) {
            if ($transactionStarted) {
                $this->connection->rollback();
            }
            if ($uploadedImagePath !== null) {
                $this->imageStorage->deleteManaged($uploadedImagePath);
            }
            throw $exception;
        }

        if (
            $existingProduct !== null &&
            ($existingProduct['image_path'] ?? null) !== $imageValue
        ) {
            $this->imageStorage->deleteManaged(
                (string) ($existingProduct['image_path'] ?? '')
            );
        }

        return $savedId;
    }

    public function archive(int $productId): void
    {
        if ($productId < 1 || $this->find($productId) === null) {
            throw new DomainException('The selected product could not be found.');
        }
        $stmt = $this->connection->prepare(
            "UPDATE fp_products SET is_active = 0 WHERE product_id = ?"
        );
        $stmt->bind_param('i', $productId);
        $stmt->execute();
        $stmt->close();
    }

    private function assertOptionExists(
        string $table,
        string $idColumn,
        int $id
    ): void {
        $allowed = [
            'fp_categories' => 'category_id',
            'fp_brands' => 'brand_id'
        ];
        if (($allowed[$table] ?? null) !== $idColumn) {
            throw new LogicException('Unsupported product option lookup.');
        }

        $stmt = $this->connection->prepare(
            "SELECT {$idColumn} FROM {$table}
             WHERE {$idColumn} = ? AND is_active = 1 LIMIT 1"
        );
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $exists = $stmt->get_result()->fetch_assoc() !== null;
        $stmt->close();

        if (!$exists) {
            throw new DomainException('Select an active category and brand.');
        }
    }
}