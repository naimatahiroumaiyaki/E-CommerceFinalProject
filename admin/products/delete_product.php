<?php
require_once __DIR__ . '/../_bootstrap.php';
require_once __DIR__ . '/../../controllers/admin/ProductController.php';

admin_require_post();
$productId = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
try {
    if (!$productId || $productId < 1) {
        throw new DomainException('Select a valid product.');
    }
    (new ProductController($adminConnection))->archive($productId);
    admin_flash('success', 'Product archived. Orders and inventory history were preserved.');
} catch (DomainException $exception) {
    admin_flash('error', $exception->getMessage());
} catch (Throwable $exception) {
    admin_flash('error', admin_error_message($exception, 'Unable to archive the product.'));
}
admin_redirect('products/product_list.php');