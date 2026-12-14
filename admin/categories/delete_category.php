<?php
require_once __DIR__ . '/../_bootstrap.php';
require_once __DIR__ . '/../../controllers/admin/CategoryController.php';

admin_require_post();
$categoryId = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
try {
    if (!$categoryId || $categoryId < 1) {
        throw new DomainException('Select a valid category.');
    }
    (new CategoryController($adminConnection))->archive($categoryId);
    admin_flash('success', 'Category archived. Existing products and order history were preserved.');
} catch (DomainException $exception) {
    admin_flash('error', $exception->getMessage());
} catch (Throwable $exception) {
    admin_flash('error', admin_error_message($exception, 'Unable to archive the category.'));
}
admin_redirect('categories/category_list.php');