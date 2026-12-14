/*
 * AI Contribution: 30%
 * Independent Contribution: 70%
 *
 * AI-assisted sections:
 * - Assistance with product update logic and controller integration.
 * - Debugging image replacement using $_FILES.
 * - Guidance on exception handling and preserving form data.
 *
 * Independently developed:
 * - Product editing form and page layout.
 * - Category, brand, pricing, and product information fields.
 * - Product status controls and navigation.
 */
<?php
require_once __DIR__ . '/../_bootstrap.php';
require_once __DIR__ . '/../../controllers/admin/ProductController.php';

$controller = new ProductController($adminConnection);
$productId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$productId = $productId ?: filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
$product = $productId ? $controller->find((int) $productId) : null;
if (!$product) {
    http_response_code(404);
    exit('Product not found.');
}

$categories = $controller->categories();
$brands = $controller->brands();
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    admin_require_post();
    try {
        $controller->save(
            $_POST,
            (int) $_SESSION['user_id'],
            (int) $productId,
            $_FILES
        );
        admin_flash('success', 'Product updated.');
        admin_redirect('products/product_list.php');
    } catch (DomainException $exception) {
        $error = $exception->getMessage();
        $product = array_merge($product, $_POST);
    } catch (Throwable $exception) {
        $error = admin_error_message($exception, 'Unable to update the product.');
        $product = array_merge($product, $_POST);
    }
}

admin_render_header('Edit product');
?>
<?php if ($error !== ''): ?><div class="notice notice-error" role="alert"><?= admin_h($error); ?></div><?php endif; ?>
<form class="form-card" method="POST" enctype="multipart/form-data">
    <?php admin_csrf_field(); ?>
    <input type="hidden" name="id" value="<?= (int) $productId; ?>">
    <div class="form-grid">
        <label>Product name<input name="product_name" maxlength="180" required value="<?= admin_h($product['product_name']); ?>"></label>
        <label>SKU <span class="muted">(optional)</span><input name="sku" maxlength="60" placeholder="BEV-ROSE-50ML" value="<?= admin_h($product['sku']); ?>"><span class="form-help">Stock Keeping Unit: your internal code for identifying this product.</span></label>
        <label>Category<select name="category_id" required><?php foreach ($categories as $category): ?><option value="<?= (int) $category['category_id']; ?>" <?= (string) $product['category_id'] === (string) $category['category_id'] ? 'selected' : ''; ?>><?= admin_h($category['category_name']); ?></option><?php endforeach; ?></select></label>
        <label>Brand <span class="muted">(optional)</span><select name="brand_id"><option value="">No brand</option><?php foreach ($brands as $brand): ?><option value="<?= (int) $brand['brand_id']; ?>" <?= (string) $product['brand_id'] === (string) $brand['brand_id'] ? 'selected' : ''; ?>><?= admin_h($brand['brand_name']); ?></option><?php endforeach; ?></select></label>
        <label>Retail price (GHS)<input type="number" name="retail_price" min="0" max="99999999.99" step="0.01" required value="<?= admin_h($product['retail_price']); ?>"></label>
        <label>Current stock<input type="number" value="<?= (int) $product['stock_quantity']; ?>" disabled><span class="form-help">Change stock from Inventory.</span></label>
        <label class="form-span">Upload a replacement photo<input type="file" name="product_image" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"><span class="form-help">JPEG, PNG, or WebP; maximum 5 MB. Leave empty to keep the current photo.</span></label>
        <label class="form-span">Image path or URL <span class="muted">(optional)</span><input name="image_path" maxlength="255" value="<?= admin_h($product['image_path']); ?>"><span class="form-help">Used only when no photo is uploaded.</span></label>
        <label class="form-span">Description<textarea name="description" rows="5" maxlength="10000"><?= admin_h($product['description']); ?></textarea></label>
    </div>
    <label class="check-row"><input type="checkbox" name="is_active" value="1" <?= $product['is_active'] ? 'checked' : ''; ?>> Active in storefront</label>
    <div class="form-actions"><button class="button" type="submit">Save changes</button><a class="button button-outline" href="<?= admin_h(admin_url('products/product_list.php')); ?>">Cancel</a></div>
</form>
<?php admin_render_footer(); ?>