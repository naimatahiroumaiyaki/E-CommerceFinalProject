/*
 * AI Contribution: 30%
 * Independent Contribution: 70%
 *
 * AI-assisted sections:
 * - Assistance with retrieving and displaying brand records
 *   through the BrandController.
 * - Guidance on secure data output and CSRF protection.
 * - Debugging conditional logic for brand status and archiving.
 *
 * Independently developed:
 * - Brand listing table and page layout.
 * - Display of brand information and status badges.
 * - Edit and archive action buttons.
 * - Integration into the admin dashboard.
 */
<?php
require_once __DIR__ . '/../_bootstrap.php';
require_once __DIR__ . '/../../controllers/admin/BrandController.php';

$brands = (new BrandController($adminConnection))->list();
admin_render_header('Brands');
?>
<div class="page-actions">
    <p>Manage the brands shown across your fragrance catalogue.</p>
    <a class="button" href="<?= admin_h(admin_url('brands/add_brand.php')); ?>">Add brand</a>
</div>
<div class="table-wrap">
    <table>
        <thead><tr><th>Brand</th><th>Description</th><th>Status</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($brands as $brand): ?>
            <tr>
                <td><?= admin_h($brand['brand_name']); ?></td>
                <td><?= admin_h($brand['description'] ?: '—'); ?></td>
                <td><span class="badge <?= $brand['is_active'] ? 'badge-success' : 'badge-muted'; ?>">
                    <?= $brand['is_active'] ? 'Active' : 'Archived'; ?>
                </span></td>
                <td class="actions">
                    <a class="button button-small button-outline"
                       href="<?= admin_h(admin_url('brands/edit_brand.php?id=' . (int) $brand['brand_id'])); ?>">Edit</a>
                    <?php if ($brand['is_active']): ?>
                    <form method="POST" action="<?= admin_h(admin_url('brands/delete_brand.php')); ?>"
                          data-confirm="Archive this brand? Existing product records will be preserved.">
                        <?php admin_csrf_field(); ?>
                        <input type="hidden" name="id" value="<?= (int) $brand['brand_id']; ?>">
                        <button class="button button-small button-danger" type="submit">Archive</button>
                    </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$brands): ?><tr><td colspan="4" class="empty-state">No brands have been added.</td></tr><?php endif; ?>
        </tbody>
    </table>
</div>
<?php admin_render_footer(); ?>