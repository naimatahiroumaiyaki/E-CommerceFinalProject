<?php
require_once __DIR__ . '/../_bootstrap.php';
require_once __DIR__ . '/../../controllers/admin/CategoryController.php';

$controller = new CategoryController($adminConnection);
$categoryId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$categoryId = $categoryId ?: filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
$category = $categoryId ? $controller->find((int) $categoryId) : null;
if (!$category) {
    http_response_code(404);
    exit('Category not found.');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    admin_require_post();
    try {
        $controller->save($_POST, (int) $categoryId);
        admin_flash('success', 'Category updated.');
        admin_redirect('categories/category_list.php');
    } catch (DomainException $exception) {
        $error = $exception->getMessage();
        $category = array_merge($category, $_POST);
    } catch (Throwable $exception) {
        $error = admin_error_message($exception, 'Unable to update the category.');
        $category = array_merge($category, $_POST);
    }
}

admin_render_header('Edit category');
?>
<?php if ($error !== ''): ?><div class="notice notice-error" role="alert"><?= admin_h($error); ?></div><?php endif; ?>
<form class="form-card" method="POST">
    <?php admin_csrf_field(); ?>
    <input type="hidden" name="id" value="<?= (int) $categoryId; ?>">
    <label>Category name<input name="category_name" maxlength="100" required value="<?= admin_h($category['category_name']); ?>"></label>
    <label>Description<textarea name="description" rows="5" maxlength="5000"><?= admin_h($category['description']); ?></textarea></label>
    <label class="check-row"><input type="checkbox" name="is_active" value="1" <?= $category['is_active'] ? 'checked' : ''; ?>> Active in storefront</label>
    <div class="form-actions"><button class="button" type="submit">Save changes</button><a class="button button-outline" href="<?= admin_h(admin_url('categories/category_list.php')); ?>">Cancel</a></div>
</form>
<?php admin_render_footer(); ?>