/*
 * AI Contribution: 20%
 * Independent Contribution: 80%
 *
 * AI-assisted sections:
 * - Debugging inventory data retrieval through InventoryController.
 * - Assistance with conditional logic for low-stock alerts.
 *
 * Independently developed:
 * - Inventory table and product information display.
 * - Stock status indicators and styling.
 * - Stock adjustment and history navigation.
 */
<?php
require_once __DIR__ . '/../_bootstrap.php';
require_once __DIR__ . '/../../controllers/admin/InventoryController.php';

$products = (new InventoryController($adminConnection))->products();
admin_render_header('Inventory');
?>
<div class="page-actions">
    <p>Current on-hand stock. Every adjustment is recorded in the stock ledger.</p>
    <a class="button" href="<?= admin_h(admin_url('inventory/stock_adjustment.php')); ?>">Adjust stock</a>
</div>
<div class="table-wrap"><table>
    <thead><tr><th>Product</th><th>SKU</th><th>Category</th><th>On hand</th><th>Status</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($products as $product): ?>
        <tr>
            <td><?= admin_h($product['product_name']); ?></td>
            <td><?= admin_h($product['sku'] ?: '—'); ?></td>
            <td><?= admin_h($product['category_name']); ?></td>
            <td><strong class="<?= (int) $product['stock_quantity'] <= 5 ? 'text-danger' : ''; ?>"><?= (int) $product['stock_quantity']; ?></strong></td>
            <td><span class="badge <?= $product['is_active'] ? 'badge-success' : 'badge-muted'; ?>"><?= $product['is_active'] ? 'Active' : 'Archived'; ?></span></td>
            <td><a class="button button-small button-outline" href="<?= admin_h(admin_url('inventory/stock_adjustment.php?product_id=' . (int) $product['product_id'])); ?>">Adjust</a>
                <a class="button button-small button-outline" href="<?= admin_h(admin_url('inventory/stock_history.php?product_id=' . (int) $product['product_id'])); ?>">History</a></td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$products): ?><tr><td colspan="6" class="empty-state">No inventory records.</td></tr><?php endif; ?>
    </tbody>
</table></div>
<?php admin_render_footer(); ?>