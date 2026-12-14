<?php
// AI use: approach discussed with AI; implemented and modified by me.
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../controllers/PromoController.php';

require_admin();

$controller = new PromoController();
$codes = $controller->getAll();

$editId = filter_var($_GET['edit_id'] ?? '', FILTER_VALIDATE_INT);
$editing = $editId ? $controller->get($editId) : false;
$type = hm_old('discount_type', $editing['discount_type'] ?? 'percent');
$active = !$editing || (int) $editing['is_active'] === 1;
$today = date('Y-m-d');

$plain = function ($value) {
    return $value === null || $value === '' ? '' : rtrim(rtrim(number_format((float) $value, 2, '.', ''), '0'), '.');
};

$pageTitle = 'Promo codes';
require_once __DIR__ . '/../layout/admin_header.php';
?>

<div class="admin-page-header">
    <div>
        <h1>Promo codes</h1>
        <p>Discounts customers enter at checkout. They apply to the products only, never to the delivery fee.</p>
    </div>
</div>

<section class="admin-card">
    <h2 style="margin-top:0"><?php echo $editing ? 'Edit ' . e($editing['code']) : 'Create a code'; ?></h2>
    <form class="admin-form promo-form" method="POST" action="<?php echo BASE_URL; ?>actions/promo_action.php">
        <?php echo hm_csrf_field(); ?>
        <input type="hidden" name="mode" value="save">
        <?php if ($editing): ?><input type="hidden" name="promo_id" value="<?php echo (int) $editing['promo_id']; ?>"><?php endif; ?>

        <div class="form-group">
            <label for="code">Code</label>
            <input type="text" id="code" name="code" maxlength="30" required pattern="[A-Za-z0-9_\-]{3,30}" style="text-transform:uppercase"
                   placeholder="e.g. EASTER15" value="<?php echo e(hm_old('code', $editing['code'] ?? '')); ?>">
        </div>
        <div class="form-group promo-wide">
            <label for="description">Description</label>
            <input type="text" id="description" name="description" maxlength="120" placeholder="For your team, e.g. Easter sale on all furniture"
                   value="<?php echo e(hm_old('description', $editing['description'] ?? '')); ?>">
        </div>
        <div class="form-group">
            <label for="discount_type">Type</label>
            <select id="discount_type" name="discount_type" data-promo-type>
                <option value="percent" <?php echo $type === 'percent' ? 'selected' : ''; ?>>Percentage off</option>
                <option value="fixed" <?php echo $type === 'fixed' ? 'selected' : ''; ?>>Amount off (GH₵)</option>
            </select>
        </div>
        <div class="form-group">
            <label for="discount_value">Discount <span data-promo-unit><?php echo $type === 'fixed' ? '(GH₵)' : '(%)'; ?></span></label>
            <input type="number" id="discount_value" name="discount_value" min="0.01" step="0.01" required
                   value="<?php echo e(hm_old('discount_value', $plain($editing['discount_value'] ?? ''))); ?>">
        </div>
        <div class="form-group" data-promo-max <?php echo $type === 'fixed' ? 'hidden' : ''; ?>>
            <label for="max_discount">Largest discount (GH₵)</label>
            <input type="number" id="max_discount" name="max_discount" min="0" step="0.01" placeholder="No limit"
                   value="<?php echo e(hm_old('max_discount', $plain($editing['max_discount'] ?? ''))); ?>">
        </div>
        <div class="form-group">
            <label for="min_subtotal">Minimum spend (GH₵)</label>
            <input type="number" id="min_subtotal" name="min_subtotal" min="0" step="0.01" placeholder="0"
                   value="<?php echo e(hm_old('min_subtotal', $plain($editing['min_subtotal'] ?? ''))); ?>">
        </div>
        <div class="form-group">
            <label for="starts_on">Starts</label>
            <input type="date" id="starts_on" name="starts_on" value="<?php echo e(hm_old('starts_on', $editing['starts_on'] ?? '')); ?>">
        </div>
        <div class="form-group">
            <label for="ends_on">Ends</label>
            <input type="date" id="ends_on" name="ends_on" value="<?php echo e(hm_old('ends_on', $editing['ends_on'] ?? '')); ?>">
        </div>
        <div class="form-group">
            <label for="usage_limit">Use limit</label>
            <input type="number" id="usage_limit" name="usage_limit" min="1" step="1" placeholder="Unlimited"
                   value="<?php echo e(hm_old('usage_limit', $editing['usage_limit'] ?? '')); ?>">
        </div>
        <div class="form-group promo-check">
            <label><input type="checkbox" name="is_active" value="1" <?php echo $active ? 'checked' : ''; ?>> Can be used</label>
        </div>
        <div class="form-actions">
            <button type="submit" class="admin-btn admin-btn-primary"><?php echo $editing ? 'Save changes' : 'Create code'; ?></button>
            <?php if ($editing): ?><a class="admin-btn admin-btn-secondary" href="<?php echo BASE_URL; ?>views/admin/promotions.php">Cancel</a><?php endif; ?>
        </div>
    </form>
</section>

<section class="admin-card">
    <h2 style="margin-top:0">All codes</h2>
    <?php if (!$codes): ?>
        <p class="admin-empty">No promo codes yet.</p>
    <?php else: ?>
        <div class="admin-table-container">
            <table class="admin-table">
                <thead><tr><th>Code</th><th>Offer</th><th>Rules</th><th>Used</th><th>Discount given</th><th>Status</th><th class="hm-num">Actions</th></tr></thead>
                <tbody>
                    <?php foreach ($codes as $code): ?>
                        <?php
                        $rules = [];
                        if ((float) $code['min_subtotal'] > 0) { $rules[] = 'Min. ' . hm_money($code['min_subtotal']); }
                        if ($code['starts_on']) { $rules[] = 'From ' . date('j M Y', strtotime($code['starts_on'])); }
                        if ($code['ends_on']) { $rules[] = 'Until ' . date('j M Y', strtotime($code['ends_on'])); }
                        $expired = $code['ends_on'] && $code['ends_on'] < $today;
                        $usedUp = $code['usage_limit'] !== null && (int) $code['times_used'] >= (int) $code['usage_limit'];
                        if (!(int) $code['is_active']) { [$state, $class] = ['Off', '']; }
                        elseif ($expired) { [$state, $class] = ['Expired', '']; }
                        elseif ($usedUp) { [$state, $class] = ['Used up', '']; }
                        elseif ($code['starts_on'] && $code['starts_on'] > $today) { [$state, $class] = ['Scheduled', ' hm-status--wait']; }
                        else { [$state, $class] = ['Live', ' hm-status--good']; }
                        ?>
                        <tr>
                            <td><strong class="promo-code"><?php echo e($code['code']); ?></strong><?php if ($code['description'] !== ''): ?><br><small><?php echo e($code['description']); ?></small><?php endif; ?></td>
                            <td><?php echo e(PromoController::offerLabel($code)); ?></td>
                            <td><?php echo e($rules ? implode(' · ', $rules) : 'None'); ?></td>
                            <td><?php echo (int) $code['times_used']; ?><?php echo $code['usage_limit'] !== null ? ' / ' . (int) $code['usage_limit'] : ''; ?></td>
                            <td><?php echo e(hm_money($code['discount_given'])); ?></td>
                            <td><span class="hm-status<?php echo $class; ?>"><?php echo e($state); ?></span></td>
                            <td class="hm-num promo-actions">
                                <a class="admin-btn admin-btn-secondary" href="?edit_id=<?php echo (int) $code['promo_id']; ?>">Edit</a>
                                <?php if ((int) $code['times_used'] === 0): ?>
                                    <form method="POST" action="<?php echo BASE_URL; ?>actions/promo_action.php"
                                          data-confirm="Delete <?php echo e($code['code']); ?>?" data-confirm-text="Customers will no longer be able to use it." data-confirm-button="Delete">
                                        <?php echo hm_csrf_field(); ?>
                                        <input type="hidden" name="mode" value="delete">
                                        <input type="hidden" name="promo_id" value="<?php echo (int) $code['promo_id']; ?>">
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
.promo-form { display: grid; grid-template-columns: repeat(4, 1fr); gap: 0 16px; align-items: end; }
.promo-form .promo-wide { grid-column: span 3; }
.promo-form .promo-check, .promo-form .form-actions { grid-column: 1 / -1; }
.promo-check label { display: inline-flex; align-items: center; gap: 10px; font-weight: 500; cursor: pointer; }
.promo-check input[type="checkbox"] { width: 18px; height: 18px; min-height: 0; margin: 0; padding: 0; }
.promo-form #code::placeholder { text-transform: none; }
.promo-code { font-family: ui-monospace, Consolas, monospace; letter-spacing: .04em; }
.promo-actions { display: flex; gap: 8px; justify-content: flex-end; }
.promo-actions form { margin: 0; }
@media (max-width: 900px) { .promo-form { grid-template-columns: 1fr 1fr; } .promo-form .promo-wide { grid-column: 1 / -1; } }
@media (max-width: 560px) { .promo-form { grid-template-columns: 1fr; } }
</style>

<script <?php echo hm_nonce_attr(); ?>>
(function () {
    var type = document.querySelector('[data-promo-type]');
    if (!type) { return; }
    type.addEventListener('change', function () {
        var fixed = type.value === 'fixed';
        document.querySelector('[data-promo-max]').hidden = fixed;
        document.querySelector('[data-promo-unit]').textContent = fixed ? '(GH₵)' : '(%)';
    });
})();
</script>

<?php
hm_forget_old();
require_once __DIR__ . '/../layout/admin_footer.php';
