
<?php
require_once __DIR__ . '/../_bootstrap.php';
require_once __DIR__ . '/../../controllers/admin/InventoryController.php';

$productId = filter_input(INPUT_GET, 'product_id', FILTER_VALIDATE_INT);
$productId = $productId && $productId > 0 ? $productId : null;
$history = (new InventoryController($adminConnection))->history($productId);
admin_render_header('Stock history');
?>
<div class="page-actions">
    <p><?= $productId ? 'Showing movements for the selected product.' : 'Latest inventory movements across all products.'; ?></p>
    <a class="button" href="<?= admin_h(admin_url('inventory/stock_adjustment.php' . ($productId ? '?product_id=' . $productId : ''))); ?>">Adjust stock</a>
</div>
<div class="table-wrap"><table>
    <thead><tr><th>Date</th><th>Product</th><th>Movement</th><th>Change</th><th>Reference</th><th>Administrator</th></tr></thead>
    <tbody>
    <?php foreach ($history as $movement): ?>
        <tr>
            <td><?= admin_h(date('d M Y H:i', strtotime($movement['created_at']))); ?></td>
            <td><?= admin_h($movement['product_name']); ?></td>
            <td><?= admin_h(ucwords(str_replace('_', ' ', $movement['movement_type']))); ?></td>
            <td class="<?= (int) $movement['quantity_change'] < 0 ? 'text-danger' : 'text-success'; ?>"><?= (int) $movement['quantity_change'] > 0 ? '+' : ''; ?><?= (int) $movement['quantity_change']; ?></td>
            <td><?= admin_h($movement['reference_note'] ?: '—'); ?></td>
            <td><?= admin_h(trim(($movement['first_name'] ?? '') . ' ' . ($movement['last_name'] ?? '')) ?: 'System'); ?></td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$history): ?><tr><td colspan="6" class="empty-state">No stock movements found.</td></tr><?php endif; ?>
    </tbody>
</table></div>
<?php admin_render_footer(); ?>