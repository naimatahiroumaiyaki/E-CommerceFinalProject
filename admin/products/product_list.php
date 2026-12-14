/*
 * AI Contribution: 15%
 * Independent Contribution: 85%
 *
 * AI-assisted sections:
 * - Assistance with conditional product status and low-stock indicators.
 * - Debugging product retrieval and secure data display.
 *
 * Independently developed:
 * - Product listing table and page layout.
 * - Product information and pricing display.
 * - Edit and archive buttons and navigation.
 */
<?php
require_once __DIR__ . '/../_bootstrap.php';
require_once __DIR__ . '/../../controllers/admin/ProductController.php';

$products = (new ProductController($adminConnection))->list();
admin_render_header('Products');
?>
<div class="page-actions">
    <p>Manage catalogue content. Use Inventory to change existing stock.</p>
    <a class="button" href="<?= admin_h(admin_url('products/add_product.php')); ?>">Add product</a>
</div>
<div class="table-wrap">
    <table>
        <thead><tr><th>Product</th><th>SKU</th><th>Category / Brand</th><th>Price</th><th>Stock</th><th>Status</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($products as $product): ?>
            <tr>
                <td><?= admin_h($product['product_name']); ?></td>
                <td><?= admin_h($product['sku'] ?: '—'); ?></td>
                <td><?= admin_h($product['category_name']); ?><br><span class="muted"><?= admin_h($product['brand_name'] ?: 'No brand'); ?></span></td>
                <td>GHS <?= number_format((float) $product['retail_price'], 2); ?></td>
                <td><span class="<?= (int) $product['stock_quantity'] <= 5 ? 'text-danger' : ''; ?>"><?= (int) $product['stock_quantity']; ?></span></td>
                <td><span class="badge <?= $product['is_active'] ? 'badge-success' : 'badge-muted'; ?>"><?= $product['is_active'] ? 'Active' : 'Archived'; ?></span></td>
                <td class="actions">
                    <a class="button button-small button-outline" href="<?= admin_h(admin_url('products/edit_product.php?id=' . (int) $product['product_id'])); ?>">Edit</a>
                    <?php if ($product['is_active']): ?>
                    <form method="POST" action="<?= admin_h(admin_url('products/delete_product.php')); ?>" data-confirm="Archive this product? Past orders will be preserved.">
                        <?php admin_csrf_field(); ?>
                        <input type="hidden" name="id" value="<?= (int) $product['product_id']; ?>">
                        <button class="button button-small button-danger" type="submit">Archive</button>
                    </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$products): ?><tr><td colspan="7" class="empty-state">No products have been added.</td></tr><?php endif; ?>
        </tbody>
    </table>
</div>
<?php admin_render_footer(); ?>