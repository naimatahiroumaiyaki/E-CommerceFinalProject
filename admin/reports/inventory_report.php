/*
 * AI Contribution: 15%
 * Independent Contribution: 85%
 *
 * AI-assisted sections:
 * - Assistance with calculating total stock units and inventory value.
 * - Debugging conditional low-stock indicators and currency formatting.
 *
 * Independently developed:
 * - Inventory report layout and summary cards.
 * - Product stock information and reporting table.
 * - Integration with the admin reporting system.
 */
<?php
require_once __DIR__ . '/../_bootstrap.php';
require_once __DIR__ . '/../../controllers/admin/ReportController.php';

$products = (new ReportController($adminConnection))->inventory();
$totalUnits = 0;
$totalValue = 0.0;
foreach ($products as $product) {
    $totalUnits += (int) $product['stock_quantity'];
    $totalValue += (float) $product['stock_value'];
}
admin_render_header('Inventory report');
?>
<div class="stat-grid stat-grid-compact">
    <article class="stat-card"><span>SKUs</span><strong><?= count($products); ?></strong></article>
    <article class="stat-card"><span>Units in stock</span><strong><?= $totalUnits; ?></strong></article>
    <article class="stat-card"><span>Retail stock value</span><strong>GHS <?= number_format($totalValue, 2); ?></strong></article>
</div>
<div class="table-wrap"><table><thead><tr><th>Product</th><th>SKU</th><th>Category</th><th>Stock</th><th>Retail price</th><th>Stock value</th><th>Status</th></tr></thead><tbody>
<?php foreach ($products as $product): ?><tr><td><?= admin_h($product['product_name']); ?></td><td><?= admin_h($product['sku'] ?: '—'); ?></td><td><?= admin_h($product['category_name']); ?></td><td class="<?= (int) $product['stock_quantity'] <= 5 ? 'text-danger' : ''; ?>"><?= (int) $product['stock_quantity']; ?></td><td>GHS <?= number_format((float) $product['retail_price'], 2); ?></td><td>GHS <?= number_format((float) $product['stock_value'], 2); ?></td><td><?= $product['is_active'] ? 'Active' : 'Archived'; ?></td></tr><?php endforeach; ?>
<?php if (!$products): ?><tr><td colspan="7" class="empty-state">No products found.</td></tr><?php endif; ?>
</tbody></table></div>
<p class="form-help">Stock value uses current retail price and is an estimate, not accounting cost.</p>
<?php admin_render_footer(); ?>