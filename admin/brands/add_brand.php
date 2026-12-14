/*
 * AI Contribution: 30%
 * Independent Contribution: 70%
 *
 * AI-assisted sections:
 * - Assistance with exception handling and error management.
 * - Guidance on CSRF protection and secure form processing.
 * - Debugging controller integration and POST request handling.
 *
 * Independently developed:
 * - Brand creation form and input fields.
 * - Page structure and layout.
 * - Integration into the admin interface.
 */
<?php
require_once __DIR__ . '/../_bootstrap.php';
require_once __DIR__ . '/../../controllers/admin/BrandController.php';

$controller = new BrandController($adminConnection);
$error = '';
$values = ['brand_name' => '', 'description' => '', 'is_active' => 1];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    admin_require_post();
    $values = array_merge($values, $_POST);
    try {
        $controller->save($_POST);
        admin_flash('success', 'Brand created.');
        admin_redirect('brands/brand_list.php');
    } catch (DomainException $exception) {
        $error = $exception->getMessage();
    } catch (Throwable $exception) {
        $error = admin_error_message($exception, 'Unable to create the brand.');
    }
}

admin_render_header('Add brand');
?>
<?php if ($error !== ''): ?><div class="notice notice-error" role="alert"><?= admin_h($error); ?></div><?php endif; ?>
<form class="form-card" method="POST">
    <?php admin_csrf_field(); ?>
    <label>Brand name<input name="brand_name" maxlength="120" required value="<?= admin_h($values['brand_name']); ?>"></label>
    <label>Description<textarea name="description" rows="5" maxlength="5000"><?= admin_h($values['description']); ?></textarea></label>
    <label class="check-row"><input type="checkbox" name="is_active" value="1" <?= !empty($values['is_active']) ? 'checked' : ''; ?>> Active in storefront</label>
    <div class="form-actions"><button class="button" type="submit">Create brand</button><a class="button button-outline" href="<?= admin_h(admin_url('brands/brand_list.php')); ?>">Cancel</a></div>
</form>
<?php admin_render_footer(); ?>