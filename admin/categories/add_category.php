/*
 * AI Contribution: 30%
 * Independent Contribution: 70%
 *
 * AI-assisted sections:
 * - Assistance with exception handling using DomainException
 *   and Throwable to manage errors during category creation.
 * - Guidance on secure form processing and CSRF protection.
 * - Debugging POST request handling and CategoryController integration.
 *
 * Independently developed:
 * - Category creation form and input fields.
 * - Page structure and layout.
 * - Integration into the admin dashboard.
 */
<?php
require_once __DIR__ . '/../_bootstrap.php';
require_once __DIR__ . '/../../controllers/admin/CategoryController.php';

$controller = new CategoryController($adminConnection);
$error = '';
$values = ['category_name' => '', 'description' => '', 'is_active' => 1];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    admin_require_post();
    $values = array_merge($values, $_POST);
    try {
        $controller->save($_POST);
        admin_flash('success', 'Category created.');
        admin_redirect('categories/category_list.php');
    } catch (DomainException $exception) {
        $error = $exception->getMessage();
    } catch (Throwable $exception) {
        $error = admin_error_message($exception, 'Unable to create the category.');
    }
}

admin_render_header('Add category');
?>
<?php if ($error !== ''): ?><div class="notice notice-error" role="alert"><?= admin_h($error); ?></div><?php endif; ?>
<form class="form-card" method="POST">
    <?php admin_csrf_field(); ?>
    <label>Category name<input name="category_name" maxlength="100" required value="<?= admin_h($values['category_name']); ?>"></label>
    <label>Description<textarea name="description" rows="5" maxlength="5000"><?= admin_h($values['description']); ?></textarea></label>
    <label class="check-row"><input type="checkbox" name="is_active" value="1" <?= !empty($values['is_active']) ? 'checked' : ''; ?>> Active in storefront</label>
    <div class="form-actions"><button class="button" type="submit">Create category</button><a class="button button-outline" href="<?= admin_h(admin_url('categories/category_list.php')); ?>">Cancel</a></div>
</form>
<?php admin_render_footer(); ?>