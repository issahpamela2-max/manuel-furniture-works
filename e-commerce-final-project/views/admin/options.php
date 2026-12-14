<?php
// AI use: approach discussed with AI; implemented and modified by me.
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../controllers/ProductController.php';

require_admin();

$controller = new ProductController();
$options = $controller->getAllSizes();

$editId = filter_var($_GET['edit_id'] ?? '', FILTER_VALIDATE_INT);
$editing = $editId ? $controller->getOptionById($editId) : false;

$byType = [];
foreach ($options as $option) {
    $byType[$option['option_type']][] = $option;
}

$pageTitle = 'Product options';
require_once __DIR__ . '/../layout/admin_header.php';
?>

<div class="admin-page-header">
    <div>
        <h1>Product options</h1>
        <p>Sizes, colours, materials and finishes that products can be sold in. Prices and stock are set on each product.</p>
    </div>
</div>

<section class="admin-card">
    <h2 style="margin-top:0"><?php echo $editing ? 'Edit option' : 'Add an option'; ?></h2>
    <form class="admin-form opt-form" method="POST" action="<?php echo BASE_URL; ?>actions/option_action.php">
        <input type="hidden" name="mode" value="save">
        <?php if ($editing): ?>
            <input type="hidden" name="option_id" value="<?php echo (int) $editing['size_id']; ?>">
        <?php endif; ?>

        <div class="form-group">
            <label for="option_type">Type</label>
            <select id="option_type" name="option_type" data-option-type>
                <?php foreach (HM_OPTION_TYPES as $key => $label): ?>
                    <option value="<?php echo $key; ?>" <?php echo ($editing['option_type'] ?? 'size') === $key ? 'selected' : ''; ?>><?php echo e($label); ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label for="option_name">Name</label>
            <input type="text" id="option_name" name="option_name" maxlength="50" required
                   placeholder="e.g. Queen, Walnut, Solid Odum"
                   value="<?php echo e($editing['size_name'] ?? ''); ?>">
        </div>

        <div class="form-group" data-swatch-field>
            <label for="swatch_hex">Swatch colour</label>
            <input type="color" id="swatch_hex" name="swatch_hex" value="<?php echo e($editing['swatch_hex'] ?? '#666A67'); ?>">
        </div>

        <div class="form-group">
            <label for="sort_order">Order</label>
            <input type="number" id="sort_order" name="sort_order" min="0" max="999" value="<?php echo (int) ($editing['sort_order'] ?? 0); ?>">
        </div>

        <div class="form-actions">
            <button type="submit" class="admin-btn admin-btn-primary"><?php echo $editing ? 'Save changes' : 'Add option'; ?></button>
            <?php if ($editing): ?>
                <a class="admin-btn admin-btn-secondary" href="<?php echo BASE_URL; ?>views/admin/options.php">Cancel</a>
            <?php endif; ?>
        </div>
    </form>
</section>

<?php foreach (HM_OPTION_TYPES as $type => $label): ?>
    <section class="admin-card">
        <h2 style="margin-top:0"><?php echo e($label); ?></h2>
        <?php if (empty($byType[$type])): ?>
            <p class="admin-empty">No <?php echo e(strtolower($label)); ?> options yet.</p>
        <?php else: ?>
            <div class="admin-table-container">
                <table class="admin-table">
                    <thead><tr><th>Name</th><th>Used by</th><th>Order</th><th class="hm-num">Actions</th></tr></thead>
                    <tbody>
                        <?php foreach ($byType[$type] as $option): ?>
                            <tr>
                                <td>
                                    <?php if (!empty($option['swatch_hex'])): ?>
                                        <span class="opt-swatch" style="background: <?php echo e($option['swatch_hex']); ?>"></span>
                                    <?php endif; ?>
                                    <?php echo e($option['size_name']); ?>
                                </td>
                                <td><?php echo (int) $option['product_count']; ?> product<?php echo (int) $option['product_count'] === 1 ? '' : 's'; ?></td>
                                <td><?php echo (int) $option['sort_order']; ?></td>
                                <td class="hm-num opt-actions">
                                    <a class="admin-btn admin-btn-secondary" href="?edit_id=<?php echo (int) $option['size_id']; ?>">Edit</a>
                                    <?php if ((int) $option['product_count'] === 0): ?>
                                        <form method="POST" action="<?php echo BASE_URL; ?>actions/option_action.php" data-confirm="Delete this option?" data-confirm-button="Delete">
                                            <input type="hidden" name="mode" value="delete">
                                            <input type="hidden" name="option_id" value="<?php echo (int) $option['size_id']; ?>">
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
<?php endforeach; ?>

<style>
.opt-form { display: grid; grid-template-columns: 1fr 2fr 1fr 1fr; gap: 0 16px; align-items: end; }
.opt-form .form-actions { grid-column: 1 / -1; }
.opt-swatch { display: inline-block; width: 16px; height: 16px; border-radius: 50%; border: 1px solid rgba(0, 0, 0, .15); vertical-align: -3px; margin-right: 8px; }
.opt-actions { display: flex; gap: 8px; justify-content: flex-end; }
.opt-actions form { margin: 0; }
@media (max-width: 800px) { .opt-form { grid-template-columns: 1fr; } }
</style>

<script <?php echo hm_nonce_attr(); ?>>
(function () {
    var type = document.querySelector('[data-option-type]');
    var swatch = document.querySelector('[data-swatch-field]');
    function update() { swatch.hidden = type.value !== 'colour'; }
    type.addEventListener('change', update);
    update();
})();
</script>

<?php require_once __DIR__ . '/../layout/admin_footer.php'; ?>
