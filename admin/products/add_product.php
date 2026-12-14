/*
 * AI Contribution: 30%
 * Independent Contribution: 70%
 *
 * AI-assisted sections:
 * - Assistance with product image upload handling using $_FILES.
 * - Debugging POST processing and exception handling.
 * - Guidance on product data validation and controller integration.
 *
 * Independently developed:
 * - Product creation form and page layout.
 * - Category, brand, pricing, and stock input fields.
 * - Product information display and navigation.
 */
<?php
require_once __DIR__ . '/../_bootstrap.php';
require_once __DIR__ . '/../../controllers/admin/ProductController.php';

$controller = new ProductController($adminConnection);
$categories = $controller->categories();
$brands = $controller->brands();
$values = [
    'product_name' => '', 'description' => '', 'sku' => '',
    'category_id' => '', 'brand_id' => '', 'retail_price' => '',
    'stock_quantity' => '0', 'image_path' => '', 'is_active' => 1
];
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    admin_require_post();
    $values = array_merge($values, $_POST);
    try {
        $controller->save($_POST, (int) $_SESSION['user_id'], null, $_FILES);
        admin_flash('success', 'Product created.');
        admin_redirect('products/product_list.php');
    } catch (DomainException $exception) {
        $error = $exception->getMessage();
    } catch (Throwable $exception) {
        $error = admin_error_message($exception, 'Unable to create the product.');
    }
}

admin_render_header('Add product');
?>
<?php if ($error !== ''): ?><div class="notice notice-error" role="alert"><?= admin_h($error); ?></div><?php endif; ?>
<form class="form-card" method="POST" enctype="multipart/form-data">
    <?php admin_csrf_field(); ?>
    <div class="form-grid">
        <label>Product name<input name="product_name" maxlength="180" required value="<?= admin_h($values['product_name']); ?>"></label>
        <label>SKU <span class="muted">(optional)</span><input name="sku" maxlength="60" placeholder="BEV-ROSE-50ML" value="<?= admin_h($values['sku']); ?>"><span class="form-help">Stock Keeping Unit: your internal code for identifying this product.</span></label>
        <label>Category<select name="category_id" required><option value="">Select category</option><?php foreach ($categories as $category): ?><option value="<?= (int) $category['category_id']; ?>" <?= (string) $values['category_id'] === (string) $category['category_id'] ? 'selected' : ''; ?>><?= admin_h($category['category_name']); ?></option><?php endforeach; ?></select></label>
        <label>Brand <span class="muted">(optional)</span><select name="brand_id"><option value="">No brand</option><?php foreach ($brands as $brand): ?><option value="<?= (int) $brand['brand_id']; ?>" <?= (string) $values['brand_id'] === (string) $brand['brand_id'] ? 'selected' : ''; ?>><?= admin_h($brand['brand_name']); ?></option><?php endforeach; ?></select></label>
        <label>Retail price (GHS)<input type="number" name="retail_price" min="0" max="99999999.99" step="0.01" required value="<?= admin_h($values['retail_price']); ?>"></label>
        <label>Initial stock<input type="number" name="stock_quantity" min="0" max="2147483647" step="1" required value="<?= admin_h($values['stock_quantity']); ?>"></label>
        <label class="form-span">Upload product photo<input type="file" name="product_image" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"><span class="form-help">JPEG, PNG, or WebP; maximum 5 MB. An uploaded photo takes precedence over the path or URL below.</span></label>
        <label class="form-span">Image path or URL <span class="muted">(optional)</span><input name="image_path" maxlength="255" value="<?= admin_h($values['image_path']); ?>" placeholder="assets/images/products/example.jpg"></label>
        <label class="form-span">Description<textarea name="description" rows="5" maxlength="10000"><?= admin_h($values['description']); ?></textarea></label>
    </div>
    <label class="check-row"><input type="checkbox" name="is_active" value="1" <?= !empty($values['is_active']) ? 'checked' : ''; ?>> Active in storefront</label>
    <p class="form-help">Initial stock is recorded in inventory history. Future stock changes belong in Inventory.</p>
    <div class="form-actions"><button class="button" type="submit">Create product</button><a class="button button-outline" href="<?= admin_h(admin_url('products/product_list.php')); ?>">Cancel</a></div>
</form>
<?php admin_render_footer(); ?>