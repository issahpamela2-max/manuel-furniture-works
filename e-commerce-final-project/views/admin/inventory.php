<?php
// AI use: approach discussed with AI; implemented and modified by me.
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../controllers/StockController.php';

require_admin();

$show = in_array($_GET['show'] ?? '', ['low', 'out'], true) ? $_GET['show'] : 'all';
$search = trim((string) ($_GET['q'] ?? ''));

$all = (new StockController())->getInventory();
$counts = ['all' => count($all), 'low' => 0, 'out' => 0];
foreach ($all as $line) {
    if ((int) $line['stock_qty'] <= 0) {
        $counts['out']++;
    }
    if ((int) $line['stock_qty'] <= HM_LOW_STOCK) {
        $counts['low']++;
    }
}

$lines = array_filter($all, function ($line) use ($show, $search) {
    $qty = (int) $line['stock_qty'];
    if ($show === 'low' && $qty > HM_LOW_STOCK) {
        return false;
    }
    if ($show === 'out' && $qty > 0) {
        return false;
    }
    if ($search !== '') {
        $haystack = $line['product_title'] . ' ' . $line['cat_name'] . ' ' . $line['size_name'];
        return stripos($haystack, $search) !== false;
    }
    return true;
});

$filterUrl = function ($value) use ($search) {
    return '?' . http_build_query(array_filter(['show' => $value === 'all' ? null : $value, 'q' => $search]));
};

$pageTitle = 'Inventory';
require_once __DIR__ . '/../layout/admin_header.php';
?>

<div class="admin-page-header">
    <div>
        <h1>Inventory</h1>
        <p>Stock for every product and option. Items with <?php echo (int) HM_LOW_STOCK; ?> or fewer count as low.</p>
    </div>
</div>

<div class="inv-bar">
    <nav class="cr-filters" aria-label="Filter stock">
        <a class="<?php echo $show === 'all' ? 'is-active' : ''; ?>" href="<?php echo e($filterUrl('all')); ?>">All <span><?php echo $counts['all']; ?></span></a>
        <a class="<?php echo $show === 'low' ? 'is-active' : ''; ?>" href="<?php echo e($filterUrl('low')); ?>">Low <span><?php echo $counts['low']; ?></span></a>
        <a class="<?php echo $show === 'out' ? 'is-active' : ''; ?>" href="<?php echo e($filterUrl('out')); ?>">Out of stock <span><?php echo $counts['out']; ?></span></a>
    </nav>
    <form class="inv-search" method="GET" role="search">
        <?php if ($show !== 'all'): ?><input type="hidden" name="show" value="<?php echo e($show); ?>"><?php endif; ?>
        <label class="visually-hidden" for="inv-q">Search products</label>
        <input type="search" id="inv-q" name="q" value="<?php echo e($search); ?>" placeholder="Search product, category or option">
        <button type="submit" class="admin-btn admin-btn-secondary">Search</button>
    </form>
</div>

<section class="admin-card">
    <?php if (!$lines): ?>
        <p class="admin-empty"><?php echo $all ? 'Nothing matches this filter.' : 'No products yet.'; ?></p>
    <?php else: ?>
        <form method="POST" action="<?php echo BASE_URL; ?>actions/update_stock_action.php" data-inventory>
            <?php echo hm_csrf_field(); ?>
            <input type="hidden" name="back" value="<?php echo e(http_build_query(array_filter(['show' => $show === 'all' ? null : $show, 'q' => $search]))); ?>">
            <div class="admin-table-container">
                <table class="admin-table inv-table">
                    <thead><tr><th>Product</th><th>Option</th><th>Category</th><th>Price</th><th>Status</th><th>In stock</th></tr></thead>
                    <tbody>
                        <?php foreach ($lines as $line): ?>
                            <?php
                            $qty = (int) $line['stock_qty'];
                            $name = 'stock[' . (int) $line['product_id'] . '][' . (int) $line['size_id'] . ']';
                            ?>
                            <tr>
                                <td><a href="<?php echo BASE_URL; ?>views/admin/product_form.php?edit_id=<?php echo (int) $line['product_id']; ?>"><?php echo e($line['product_title']); ?></a></td>
                                <td><?php echo $line['size_name'] !== null ? e(hm_option_label($line)) : '<span class="admin-muted">No options</span>'; ?></td>
                                <td><?php echo e($line['cat_name'] ?? '—'); ?></td>
                                <td><?php echo e(hm_money($line['price'])); ?></td>
                                <td>
                                    <?php if ($qty <= 0): ?><span class="hm-status hm-status--bad">Out of stock</span>
                                    <?php elseif ($qty <= HM_LOW_STOCK): ?><span class="hm-status hm-status--wait">Low</span>
                                    <?php else: ?><span class="hm-status hm-status--good">In stock</span><?php endif; ?>
                                </td>
                                <td>
                                    <label class="visually-hidden" for="<?php echo e($name); ?>">Stock for <?php echo e($line['product_title'] . ($line['size_name'] ? ', ' . $line['size_name'] : '')); ?></label>
                                    <input class="inv-qty" type="number" id="<?php echo e($name); ?>" name="<?php echo e($name); ?>" min="0" max="100000" step="1" value="<?php echo $qty; ?>" data-original="<?php echo $qty; ?>">
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="inv-save">
                <span class="admin-muted" data-changed-count>No changes yet.</span>
                <button type="submit" class="admin-btn admin-btn-primary" data-save disabled>Save stock</button>
            </div>
        </form>
    <?php endif; ?>
</section>

<style>
.inv-bar { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 12px; margin-bottom: 16px; }
.inv-bar .cr-filters { margin: 0; }
.cr-filters { display: flex; flex-wrap: wrap; gap: 8px; }
.cr-filters a { display: inline-flex; align-items: center; gap: 8px; padding: 7px 14px; border-radius: 999px; border: 1px solid var(--brand-line); background: var(--brand-white); color: var(--brand-charcoal); font-size: 13.5px; font-weight: 500; text-decoration: none; }
.cr-filters a span { min-width: 20px; padding: 1px 7px; border-radius: 999px; background: var(--brand-stone); font-size: 12px; text-align: center; }
.cr-filters a.is-active { background: var(--brand-primary); border-color: var(--brand-primary); color: var(--brand-white); }
.cr-filters a.is-active span { background: rgba(255, 255, 255, .25); }
form.inv-search, form[data-inventory] { max-width: none; margin: 0; }
form[data-inventory] div { margin-bottom: 0; }
.inv-search { display: flex; gap: 8px; align-items: center; }
form.inv-search input { width: 280px; margin: 0; padding: 9px 12px; border: 1px solid var(--brand-line); border-radius: 8px; font: inherit; }
form .inv-qty { width: 96px; margin: 0; padding: 7px 10px; border: 1px solid var(--brand-line); border-radius: 8px; font: inherit; }
.inv-qty.is-changed { border-color: var(--brand-primary); background: var(--brand-mist); font-weight: 600; }
.inv-save { position: sticky; bottom: 0; display: flex; justify-content: flex-end; align-items: center; gap: 14px; padding: 14px 0 2px; background: var(--brand-white); }
</style>

<script <?php echo hm_nonce_attr(); ?>>
(function () {
    var form = document.querySelector('[data-inventory]');
    if (!form) { return; }
    var inputs = form.querySelectorAll('.inv-qty');
    var counter = form.querySelector('[data-changed-count]');
    var save = form.querySelector('[data-save]');
    function update() {
        var changed = 0;
        inputs.forEach(function (input) {
            var isChanged = input.value !== input.getAttribute('data-original');
            input.classList.toggle('is-changed', isChanged);
            if (isChanged) { changed++; }
        });
        counter.textContent = changed ? changed + ' change' + (changed === 1 ? '' : 's') + ' to save' : 'No changes yet.';
        save.disabled = changed === 0;
    }
    inputs.forEach(function (input) { input.addEventListener('input', update); });
    form.addEventListener('submit', function () {
        inputs.forEach(function (input) {
            if (input.value === input.getAttribute('data-original')) { input.disabled = true; }
        });
    });
})();
</script>

<?php require_once __DIR__ . '/../layout/admin_footer.php'; ?>
