<?php
require_once __DIR__ . '/../_bootstrap.php';
require_once __DIR__ . '/../../controllers/admin/CategoryController.php';

$categories = (new CategoryController($adminConnection))->list();
admin_render_header('Categories');
?>
<div class="page-actions">
    <p>Organize products into active and archived catalogue categories.</p>
    <a class="button" href="<?= admin_h(admin_url('categories/add_category.php')); ?>">Add category</a>
</div>
<div class="table-wrap">
    <table>
        <thead><tr><th>Category</th><th>Description</th><th>Status</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($categories as $category): ?>
            <tr>
                <td><?= admin_h($category['category_name']); ?></td>
                <td><?= admin_h($category['description'] ?: '—'); ?></td>
                <td><span class="badge <?= $category['is_active'] ? 'badge-success' : 'badge-muted'; ?>">
                    <?= $category['is_active'] ? 'Active' : 'Archived'; ?>
                </span></td>
                <td class="actions">
                    <a class="button button-small button-outline"
                       href="<?= admin_h(admin_url('categories/edit_category.php?id=' . (int) $category['category_id'])); ?>">Edit</a>
                    <?php if ($category['is_active']): ?>
                    <form method="POST" action="<?= admin_h(admin_url('categories/delete_category.php')); ?>"
                          data-confirm="Archive this category? Products and order records will be preserved.">
                        <?php admin_csrf_field(); ?>
                        <input type="hidden" name="id" value="<?= (int) $category['category_id']; ?>">
                        <button class="button button-small button-danger" type="submit">Archive</button>
                    </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$categories): ?><tr><td colspan="4" class="empty-state">No categories have been added.</td></tr><?php endif; ?>
        </tbody>
    </table>
</div>
<?php admin_render_footer(); ?>