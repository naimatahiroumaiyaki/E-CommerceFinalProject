/*
 * AI Contribution: 30%
 * Independent Contribution: 70%
 *
 * AI-assisted sections:
 * - Assistance with wholesale price tier creation and deletion logic.
 * - Debugging POST request handling and exception management.
 * - Guidance on validating pricing actions and controller integration.
 *
 * Independently developed:
 * - Wholesale pricing form and page layout.
 * - Product selection and quantity-based pricing fields.
 * - Price tier listing table and navigation.
 */
<?php
require_once __DIR__ . '/../_bootstrap.php';
require_once __DIR__ . '/../../controllers/admin/WholesalePriceController.php';

$controller = new WholesalePriceController($adminConnection);
$products = $controller->products();
$error = '';
$values = [
    'product_id' => '',
    'minimum_quantity' => '',
    'unit_price' => ''
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    admin_require_post();
    $action = (string) ($_POST['action'] ?? '');

    try {
        if ($action === 'save') {
            $controller->save($_POST);
            admin_flash('success', 'Wholesale price tier saved.');
        } elseif ($action === 'delete') {
            $tierId = filter_var($_POST['tier_id'] ?? null, FILTER_VALIDATE_INT);
            $controller->delete($tierId ?: 0);
            admin_flash('success', 'Wholesale price tier removed.');
        } else {
            throw new DomainException('Select a valid wholesale pricing action.');
        }

        admin_redirect('wholesale/pricing.php');
    } catch (DomainException $exception) {
        $error = $exception->getMessage();
        $values = array_merge($values, $_POST);
    } catch (Throwable $exception) {
        $error = admin_error_message($exception, 'Unable to update wholesale pricing.');
        $values = array_merge($values, $_POST);
    }
}

$tiers = $controller->tiers();
admin_render_header('Wholesale pricing');
?>
<?php if ($error !== ''): ?><div class="notice notice-error" role="alert"><?= admin_h($error); ?></div><?php endif; ?>
<div class="page-actions">
    <p>Set quantity-based prices for approved wholesale accounts. A wholesale price must be below retail.</p>
    <a class="button button-outline" href="<?= admin_h(admin_url('products/product_list.php')); ?>">Back to products</a>
</div>

<form class="form-card" method="POST">
    <?php admin_csrf_field(); ?>
    <input type="hidden" name="action" value="save">
    <div class="form-grid">
        <label>Product<select name="product_id" required>
            <option value="">Select product</option>
            <?php foreach ($products as $product): ?>
                <option value="<?= (int) $product['product_id']; ?>" <?= (string) $values['product_id'] === (string) $product['product_id'] ? 'selected' : ''; ?>>
                    <?= admin_h($product['product_name']); ?> — retail GHS <?= number_format((float) $product['retail_price'], 2); ?>
                </option>
            <?php endforeach; ?>
        </select></label>
        <label>Minimum quantity<input type="number" name="minimum_quantity" min="1" max="2147483647" step="1" required value="<?= admin_h($values['minimum_quantity']); ?>"></label>
        <label>Wholesale unit price (GHS)<input type="number" name="unit_price" min="0" max="99999999.99" step="0.01" required value="<?= admin_h($values['unit_price']); ?>"></label>
    </div>
    <p class="form-help">Saving a product and minimum quantity that already exists updates its price.</p>
    <div class="form-actions"><button class="button" type="submit">Save price tier</button></div>
</form>

<section class="panel">
    <div class="section-heading"><h2>Current price tiers</h2></div>
    <div class="table-wrap"><table>
        <thead><tr><th>Product</th><th>Minimum quantity</th><th>Wholesale unit price</th><th>Retail price</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($tiers as $tier): ?>
            <tr>
                <td><?= admin_h($tier['product_name']); ?><?= empty($tier['is_active']) ? ' (archived)' : ''; ?></td>
                <td><?= (int) $tier['minimum_quantity']; ?></td>
                <td>GHS <?= number_format((float) $tier['unit_price'], 2); ?></td>
                <td>GHS <?= number_format((float) $tier['retail_price'], 2); ?></td>
                <td><form method="POST" data-confirm="Remove this wholesale price tier?">
                    <?php admin_csrf_field(); ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="tier_id" value="<?= (int) $tier['wholesale_price_id']; ?>">
                    <button class="button button-small button-danger" type="submit">Remove</button>
                </form></td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$tiers): ?><tr><td colspan="5" class="empty-state">No wholesale price tiers have been configured.</td></tr><?php endif; ?>
        </tbody>
    </table></div>
</section>
<?php admin_render_footer(); ?>
