<?php
// AI use: approach discussed with AI; implemented and modified by me.
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../controllers/SupplierController.php';

require_admin();

$controller = new SupplierController();
$suppliers = $controller->getAll();
$editId = filter_var($_GET['edit_id'] ?? '', FILTER_VALIDATE_INT);
$editing = $editId ? $controller->get($editId) : false;
$old = function ($key, $column) use ($editing) {
    return hm_old($key, $editing[$column] ?? '');
};

$pageTitle = 'Suppliers';
require_once __DIR__ . '/../layout/admin_header.php';
?>

<div class="admin-page-header">
    <div>
        <h1>Suppliers</h1>
        <p>Where our home décor comes from. Furniture is made in our own workshop, so it never has a supplier.</p>
    </div>
</div>

<section class="admin-card">
    <h2 style="margin-top:0"><?php echo $editing ? 'Edit ' . e($editing['supplier_name']) : 'Add a supplier'; ?></h2>
    <form class="admin-form sup-form" method="POST" action="<?php echo BASE_URL; ?>actions/supplier_action.php">
        <?php echo hm_csrf_field(); ?>
        <input type="hidden" name="mode" value="save">
        <?php if ($editing): ?><input type="hidden" name="supplier_id" value="<?php echo (int) $editing['supplier_id']; ?>"><?php endif; ?>
        <div class="form-group">
            <label for="name">Business name</label>
            <input type="text" id="name" name="name" maxlength="120" required value="<?php echo e($old('name', 'supplier_name')); ?>">
        </div>
        <div class="form-group">
            <label for="contact">Contact person</label>
            <input type="text" id="contact" name="contact" maxlength="100" value="<?php echo e($old('contact', 'contact_person')); ?>">
        </div>
        <div class="form-group">
            <label for="phone">Phone</label>
            <input type="tel" id="phone" name="phone" maxlength="20" value="<?php echo e($old('phone', 'phone')); ?>">
        </div>
        <div class="form-group">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" maxlength="100" value="<?php echo e($old('email', 'email')); ?>">
        </div>
        <div class="form-group">
            <label for="location">Location</label>
            <input type="text" id="location" name="location" maxlength="120" placeholder="e.g. Kumasi, Adum" value="<?php echo e($old('location', 'location')); ?>">
        </div>
        <div class="form-group sup-wide">
            <label for="notes">Notes</label>
            <textarea id="notes" name="notes" rows="2" maxlength="500" placeholder="What they supply, lead times, payment terms..."><?php echo e($old('notes', 'notes')); ?></textarea>
        </div>
        <div class="form-actions sup-wide">
            <button type="submit" class="admin-btn admin-btn-primary"><?php echo $editing ? 'Save changes' : 'Add supplier'; ?></button>
            <?php if ($editing): ?><a class="admin-btn admin-btn-secondary" href="<?php echo BASE_URL; ?>views/admin/suppliers.php">Cancel</a><?php endif; ?>
        </div>
    </form>
</section>

<section class="admin-card">
    <h2 style="margin-top:0">All suppliers</h2>
    <?php if (!$suppliers): ?>
        <p class="admin-empty">No suppliers yet.</p>
    <?php else: ?>
        <div class="admin-table-container">
            <table class="admin-table">
                <thead><tr><th>Supplier</th><th>Contact</th><th>Location</th><th>Products</th><th class="hm-num">Actions</th></tr></thead>
                <tbody>
                    <?php foreach ($suppliers as $s): ?>
                        <tr>
                            <td><strong><?php echo e($s['supplier_name']); ?></strong><?php if ($s['notes']): ?><br><small><?php echo e(mb_strimwidth($s['notes'], 0, 80, '...')); ?></small><?php endif; ?></td>
                            <td><?php echo e(implode(' · ', array_filter([$s['contact_person'], $s['phone'], $s['email']])) ?: '—'); ?></td>
                            <td><?php echo e($s['location'] ?: '—'); ?></td>
                            <td><?php echo (int) $s['product_count']; ?></td>
                            <td class="hm-num sup-actions">
                                <a class="admin-btn admin-btn-secondary" href="?edit_id=<?php echo (int) $s['supplier_id']; ?>">Edit</a>
                                <?php if ((int) $s['product_count'] === 0): ?>
                                    <form method="POST" action="<?php echo BASE_URL; ?>actions/supplier_action.php" data-confirm="Delete <?php echo e($s['supplier_name']); ?>?" data-confirm-button="Delete">
                                        <?php echo hm_csrf_field(); ?>
                                        <input type="hidden" name="mode" value="delete">
                                        <input type="hidden" name="supplier_id" value="<?php echo (int) $s['supplier_id']; ?>">
                                        <button type="submit" class="admin-btn admin-btn-danger">Delete</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<style>
.sup-form { display: grid; grid-template-columns: repeat(3, 1fr); gap: 0 16px; }
.sup-form .sup-wide { grid-column: 1 / -1; }
.sup-actions { display: flex; gap: 8px; justify-content: flex-end; }
.sup-actions form { margin: 0; }
@media (max-width: 800px) { .sup-form { grid-template-columns: 1fr; } }
</style>

<?php
hm_forget_old();
require_once __DIR__ . '/../layout/admin_footer.php';
