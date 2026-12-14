/*
 * AI Contribution: 25%
 * Independent Contribution: 75%
 *
 * AI-assisted sections:
 * - Assistance with stock adjustment logic and controller integration.
 * - Debugging POST request handling and exception management.
 * - Guidance on input validation and secure stock updates.
 *
 * Independently developed:
 * - Stock adjustment form and product selection.
 * - Quantity and reference input fields.
 * - Page layout and inventory navigation.
 */

<?php
require_once __DIR__ . '/../_bootstrap.php';
require_once __DIR__ . '/../../controllers/admin/InventoryController.php';

$controller = new InventoryController($adminConnection);
$products = $controller->products();
$productId = filter_input(INPUT_GET, 'product_id', FILTER_VALIDATE_INT);
$error = '';
$values = ['product_id' => $productId ?: '', 'quantity_change' => '', 'reference_note' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    admin_require_post();
    $values = array_merge($values, $_POST);
    try {
        $controller->adjust($_POST, (int) $_SESSION['user_id']);
        admin_flash('success', 'Inventory adjusted and recorded in the stock history.');
        admin_redirect('inventory/inventory_list.php');
    } catch (DomainException $exception) {
        $error = $exception->getMessage();
    } catch (Throwable $exception) {
        $error = admin_error_message($exception, 'Unable to adjust inventory.');
    }
}

admin_render_header('Adjust stock');
?>
<?php if ($error !== ''): ?><div class="notice notice-error" role="alert"><?= admin_h($error); ?></div><?php endif; ?>
<form class="form-card narrow-card" method="POST">
    <?php admin_csrf_field(); ?>
    <label>Product<select name="product_id" required><option value="">Select product</option>
        <?php foreach ($products as $product): if (!(int) $product['is_active']) continue; ?>
            <option value="<?= (int) $product['product_id']; ?>" <?= (string) $values['product_id'] === (string) $product['product_id'] ? 'selected' : ''; ?>>
                <?= admin_h($product['product_name']); ?> — in stock: <?= (int) $product['stock_quantity']; ?>
            </option>
        <?php endforeach; ?>
    </select></label>
    <label>Quantity change<input type="number" name="quantity_change" min="-2147483647" max="2147483647" step="1" required value="<?= admin_h($values['quantity_change']); ?>"><span class="form-help">Use a positive number to add stock or a negative number to remove stock.</span></label>
    <label>Reason / reference<input name="reference_note" maxlength="255" value="<?= admin_h($values['reference_note']); ?>"></label>
    <div class="form-actions"><button class="button" type="submit">Save adjustment</button><a class="button button-outline" href="<?= admin_h(admin_url('inventory/inventory_list.php')); ?>">Cancel</a></div>
</form>
<?php admin_render_footer(); ?>