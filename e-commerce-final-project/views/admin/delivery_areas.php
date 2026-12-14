<?php
// AI use: approach discussed with AI; implemented and modified by me.
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../controllers/DeliveryController.php';

require_admin();

$controller = new DeliveryController();
$areas = $controller->getAllAreas();

$editId = filter_var($_GET['edit_id'] ?? '', FILTER_VALIDATE_INT);
$editing = $editId ? $controller->getArea($editId) : false;
$showAtCheckout = !$editing || (int) $editing['is_active'] === 1;

$regions = array_values(array_unique(array_filter(array_column($areas, 'region'))));

$byRegion = [];
foreach ($areas as $area) {
    $byRegion[$area['region'] !== '' ? $area['region'] : 'Other areas'][] = $area;
}

$pageTitle = 'Delivery areas';
require_once __DIR__ . '/../layout/admin_header.php';
?>

<div class="admin-page-header">
    <div>
        <h1>Delivery areas</h1>
        <p>Where we deliver and what it costs. Customers choose an area at checkout, or free pickup from the workshop.</p>
    </div>
</div>

<section class="admin-card">
    <h2 style="margin-top:0"><?php echo $editing ? 'Edit area' : 'Add an area'; ?></h2>
    <form class="admin-form area-form" method="POST" action="<?php echo BASE_URL; ?>actions/delivery_area_action.php">
        <?php echo hm_csrf_field(); ?>
        <input type="hidden" name="mode" value="save">
        <?php if ($editing): ?>
            <input type="hidden" name="area_id" value="<?php echo (int) $editing['area_id']; ?>">
        <?php endif; ?>

        <div class="form-group">
            <label for="region">Region</label>
            <input type="text" id="region" name="region" maxlength="60" required list="region-list"
                   placeholder="e.g. Obuasi" value="<?php echo e(hm_old('region', $editing['region'] ?? '')); ?>">
            <datalist id="region-list">
                <?php foreach ($regions as $region): ?>
                    <option value="<?php echo e($region); ?>">
                <?php endforeach; ?>
            </datalist>
        </div>

        <div class="form-group">
            <label for="area_name">Area name</label>
            <input type="text" id="area_name" name="area_name" maxlength="80" required
                   placeholder="e.g. Kumasi" value="<?php echo e(hm_old('area_name', $editing['area_name'] ?? '')); ?>">
        </div>

        <div class="form-group">
            <label for="delivery_fee">Fee (GH₵)</label>
            <input type="number" id="delivery_fee" name="delivery_fee" min="0" max="99999" step="0.01" required
                   value="<?php echo e(hm_old('delivery_fee', isset($editing['delivery_fee']) ? number_format((float) $editing['delivery_fee'], 2, '.', '') : '')); ?>">
        </div>

        <div class="form-group">
            <label for="delivery_days">Delivery time</label>
            <input type="text" id="delivery_days" name="delivery_days" maxlength="40"
                   placeholder="e.g. 2 to 5 days" value="<?php echo e(hm_old('delivery_days', $editing['delivery_days'] ?? '')); ?>">
        </div>

        <div class="form-group">
            <label for="sort_order">Order</label>
            <input type="number" id="sort_order" name="sort_order" min="0" max="9999"
                   value="<?php echo (int) hm_old('sort_order', $editing['sort_order'] ?? 0); ?>">
        </div>

        <div class="form-group area-active">
            <label>
                <input type="checkbox" name="is_active" value="1" <?php echo $showAtCheckout ? 'checked' : ''; ?>>
                Show at checkout
            </label>
        </div>

        <div class="form-actions">
            <button type="submit" class="admin-btn admin-btn-primary"><?php echo $editing ? 'Save changes' : 'Add area'; ?></button>
            <?php if ($editing): ?>
                <a class="admin-btn admin-btn-secondary" href="<?php echo BASE_URL; ?>views/admin/delivery_areas.php">Cancel</a>
            <?php endif; ?>
        </div>
    </form>
</section>

<?php if (!$byRegion): ?>
    <section class="admin-card">
        <p class="admin-empty">No delivery areas yet. Until you add one, customers can only choose in-store pickup.</p>
    </section>
<?php endif; ?>

<?php foreach ($byRegion as $region => $regionAreas): ?>
    <section class="admin-card">
        <h2 style="margin-top:0"><?php echo e($region); ?></h2>
        <div class="admin-table-container">
            <table class="admin-table">
                <thead><tr><th>Area</th><th>Fee</th><th>Delivery time</th><th>At checkout</th><th>Orders</th><th class="hm-num">Actions</th></tr></thead>
                <tbody>
                    <?php foreach ($regionAreas as $area): ?>
                        <tr>
                            <td><?php echo e($area['area_name']); ?></td>
                            <td><?php echo e(hm_money($area['delivery_fee'])); ?></td>
                            <td><?php echo e($area['delivery_days'] ?: '—'); ?></td>
                            <td>
                                <span class="<?php echo (int) $area['is_active'] === 1 ? 'hm-status hm-status--good' : 'hm-status'; ?>">
                                    <?php echo (int) $area['is_active'] === 1 ? 'Shown' : 'Hidden'; ?>
                                </span>
                            </td>
                            <td><?php echo (int) $area['order_count']; ?></td>
                            <td class="hm-num area-actions">
                                <a class="admin-btn admin-btn-secondary" href="?edit_id=<?php echo (int) $area['area_id']; ?>">Edit</a>
                                <?php if ((int) $area['order_count'] === 0): ?>
                                    <form method="POST" action="<?php echo BASE_URL; ?>actions/delivery_area_action.php"
                                          data-confirm="Delete <?php echo e($area['area_name']); ?>?"
                                          data-confirm-text="Customers will no longer be able to choose it."
                                          data-confirm-button="Delete">
                                        <?php echo hm_csrf_field(); ?>
                                        <input type="hidden" name="mode" value="delete">
                                        <input type="hidden" name="area_id" value="<?php echo (int) $area['area_id']; ?>">
                                        <button type="submit" class="admin-btn admin-btn-danger">Delete</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
<?php endforeach; ?>

<style>
.area-form { display: grid; grid-template-columns: 1.2fr 1.4fr 1fr 1.2fr .7fr; gap: 0 16px; align-items: end; }
.area-form .area-active, .area-form .form-actions { grid-column: 1 / -1; }
.area-active label { display: inline-flex; align-items: center; gap: 10px; font-weight: 500; cursor: pointer; }
.area-active input[type="checkbox"] { width: 18px; height: 18px; min-height: 0; margin: 0; padding: 0; accent-color: var(--brand-primary); }
.area-actions { display: flex; gap: 8px; justify-content: flex-end; }
.area-actions form { margin: 0; }
@media (max-width: 900px) { .area-form { grid-template-columns: 1fr 1fr; } }
@media (max-width: 560px) { .area-form { grid-template-columns: 1fr; } }
</style>

<?php
hm_forget_old();
require_once __DIR__ . '/../layout/admin_footer.php';
