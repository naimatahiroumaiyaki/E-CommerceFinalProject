<?php
require_once __DIR__ . '/../_bootstrap.php';
require_once __DIR__ . '/../../controllers/admin/BrandController.php';

admin_require_post();
$brandId = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
try {
    if (!$brandId || $brandId < 1) {
        throw new DomainException('Select a valid brand.');
    }
    (new BrandController($adminConnection))->archive($brandId);
    admin_flash('success', 'Brand archived. Existing products and order history were preserved.');
} catch (DomainException $exception) {
    admin_flash('error', $exception->getMessage());
} catch (Throwable $exception) {
    admin_flash('error', admin_error_message($exception, 'Unable to archive the brand.'));
}
admin_redirect('brands/brand_list.php');