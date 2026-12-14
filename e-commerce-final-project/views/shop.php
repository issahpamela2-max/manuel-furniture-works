<?php
// AI use: approach discussed with AI; implemented and modified by me.
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/ProductController.php';
require_once __DIR__ . '/../controllers/ReviewController.php';
require_once __DIR__ . '/../controllers/WishlistController.php';

$controller = new ProductController();

$categories = $controller->getAllCategories();
$categoriesById = [];
foreach ($categories as $cat) {
    $categoriesById[(int) $cat['cat_id']] = $cat;
}

$childrenOf = [];
foreach ($categories as $cat) {
    if (!empty($cat['parent_category_id'])) {
        $childrenOf[(int) $cat['parent_category_id']][] = $cat;
    }
}

$mainCategories = array_values(array_filter($categories, function ($c) {
    return empty($c['parent_category_id']);
}));
usort($mainCategories, function ($a, $b) {
    return [(int) ($a['sort_order'] ?? 0), (int) $a['cat_id']] <=> [(int) ($b['sort_order'] ?? 0), (int) $b['cat_id']];
});

$catId = (int) ($_GET['cat'] ?? ($_GET['main'] ?? 0));
$current = $categoriesById[$catId] ?? null;
if (!$current) {
    $catId = 0;
}
$parent = $current && !empty($current['parent_category_id'])
    ? ($categoriesById[(int) $current['parent_category_id']] ?? null)
    : null;

$query = trim($_GET['user_query'] ?? '');

$bounds = $controller->getPriceBounds();
$floor = floor((float) $bounds['min_price']);
$ceiling = ceil((float) $bounds['max_price']);
if ($ceiling <= $floor) {
    $ceiling = $floor + 100;
}

$min = isset($_GET['min_price']) ? max($floor, min($ceiling, (float) $_GET['min_price'])) : $floor;
$max = isset($_GET['max_price']) ? max($floor, min($ceiling, (float) $_GET['max_price'])) : $ceiling;
if ($min > $max) {
    [$min, $max] = [$max, $min];
}

$types = array_values(array_filter(array_map('intval', (array) ($_GET['type'] ?? []))));
$sizeIds = array_values(array_filter(array_map('intval', (array) ($_GET['size'] ?? []))));
$availability = array_values(array_intersect((array) ($_GET['availability'] ?? []), array_keys(HM_AVAILABILITY)));
$origin = in_array($_GET['origin'] ?? '', array_keys(HM_ORIGINS), true) ? $_GET['origin'] : '';

$sortOptions = [
    'recommendation' => 'Recommended',
    'newest' => 'Newest',
    'price_low' => 'Price (low to high)',
    'price_high' => 'Price (high to low)',
    'name_az' => 'Name A-Z',
    'name_za' => 'Name Z-A',
];
$sort = array_key_exists($_GET['sort'] ?? '', $sortOptions) ? $_GET['sort'] : 'recommendation';

$products = $controller->getShopProducts([
    'query' => $query,
    'main_category' => $catId,
    'categories' => $types,
    'sizes' => $sizeIds,
    'availability' => $availability,
    'origin' => $origin,
    'min_price' => $min,
    'max_price' => $max,
    'sort' => $sort,
]);

$optionsByType = [];
foreach ($controller->getAvailableShopSizes() as $option) {
    $optionsByType[$option['option_type']][] = $option;
}

$shopUrl = BASE_URL . 'views/shop.php';

function hm_cat_url($catId)
{
    return BASE_URL . 'views/shop.php' . ($catId ? '?cat=' . (int) $catId : '');
}

$shopDivision = $parent ?: $current;
$roomTabs = $shopDivision ? ($childrenOf[(int) $shopDivision['cat_id']] ?? []) : [];

$sceneImageUrl = $current ? hm_category_image($current, $parent) : hm_image('shop_image');
if ($query !== '') {
    $sceneLine = 'Everything in the shop that matches your search.';
} elseif ($current && trim((string) ($current['cat_description'] ?? '')) !== '') {
    $sceneLine = hm_fill($current['cat_description']);
} elseif ($parent && trim((string) ($parent['cat_description'] ?? '')) !== '') {
    $sceneLine = hm_fill($parent['cat_description']);
} else {
    $sceneLine = hm_t('shop_line');
}

$priceActive = $min > $floor || $max < $ceiling;

$params = $_GET;
$withoutParam = function ($key, $value = null) use ($params, $shopUrl) {
    $next = $params;
    if ($value === null) {
        unset($next[$key]);
    } else {
        $next[$key] = array_values(array_filter((array) ($next[$key] ?? []), function ($v) use ($value) { return (string) $v !== (string) $value; }));
    }
    $query = http_build_query(array_filter($next, function ($v) { return $v !== '' && $v !== []; }));
    return $shopUrl . ($query !== '' ? '?' . $query : '');
};
$activeChips = [];
foreach ($types as $id) {
    if (isset($categoriesById[$id])) { $activeChips[] = [$categoriesById[$id]['cat_name'], $withoutParam('type', $id)]; }
}
foreach ($availability as $key) { $activeChips[] = [HM_AVAILABILITY[$key], $withoutParam('availability', $key)]; }
if ($origin !== '') { $activeChips[] = [$origin === 'sourced' ? 'Sourced décor' : 'Made in our workshop', $withoutParam('origin')]; }
$optionNames = [];
foreach ($optionsByType as $typeOptions) {
    foreach ($typeOptions as $option) { $optionNames[(int) $option['size_id']] = $option['size_name']; }
}
foreach ($sizeIds as $id) {
    if (isset($optionNames[$id])) { $activeChips[] = [$optionNames[$id], $withoutParam('size', $id)]; }
}
if ($priceActive) {
    $next = $params; unset($next['min_price'], $next['max_price']);
    $activeChips[] = [hm_money($min) . ' to ' . hm_money($max), $shopUrl . '?' . http_build_query($next)];
}

$typeChoices = $shopDivision ? ($childrenOf[(int) $shopDivision['cat_id']] ?? []) : $categories;
$filterCount = count($activeChips);
$clearUrl = $catId ? hm_cat_url($catId) : $shopUrl . ($query !== '' ? '?user_query=' . rawurlencode($query) : '');

$ratings = (new ReviewController())->getSummaries(array_column($products, 'product_id'));
$savedIds = is_customer() ? (new WishlistController())->getProductIds(get_customer_id()) : [];

$pageDescription = hm_t('shop_meta');
require_once __DIR__ . '/layout/header.php';
?>

<main class="sh-page" id="main-content">
    <header class="sh-scene">
        <img class="sh-scene-img" src="<?php echo e($sceneImageUrl); ?>" alt="">
        <div class="lx-shell sh-scene-copy">
            <nav class="sh-crumbs" aria-label="Breadcrumb">
                <a href="<?php echo BASE_URL; ?>index.php">Home</a><span aria-hidden="true">/</span>
                <a href="<?php echo $shopUrl; ?>">Shop</a>
                <?php if ($parent): ?><span aria-hidden="true">/</span><a href="<?php echo hm_cat_url($parent['cat_id']); ?>"><?php echo hm_e($parent['cat_name']); ?></a><?php endif; ?>
                <?php if ($current): ?><span aria-hidden="true">/</span><span aria-current="page"><?php echo hm_e($current['cat_name']); ?></span><?php endif; ?>
            </nav>
            <h1><?php echo $query !== '' ? 'Results for &ldquo;' . hm_e($query) . '&rdquo;' : hm_e($current['cat_name'] ?? 'The collection'); ?></h1>
            <p><?php echo hm_e($sceneLine); ?></p>
        </div>
    </header>

    <nav class="sh-rooms" aria-label="Shop by category">
        <div class="lx-shell sh-rooms-row">
            <a class="<?php echo !$current ? 'is-active' : ''; ?>" href="<?php echo $shopUrl; ?>">All</a>
            <?php foreach ($mainCategories as $cat): ?>
                <a class="<?php echo $shopDivision && (int) $shopDivision['cat_id'] === (int) $cat['cat_id'] && !$parent ? 'is-active' : ''; ?>" href="<?php echo hm_cat_url($cat['cat_id']); ?>"><?php echo hm_e($cat['cat_name']); ?></a>
            <?php endforeach; ?>
            <?php if ($roomTabs): ?>
                <span class="sh-rooms-divider" aria-hidden="true"></span>
                <?php foreach ($roomTabs as $room): ?>
                    <a class="sh-room<?php echo (int) $room['cat_id'] === $catId ? ' is-active' : ''; ?>" href="<?php echo hm_cat_url($room['cat_id']); ?>"><?php echo hm_e($room['cat_name']); ?></a>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </nav>

    <div class="lx-shell sh-body">
        <div class="sh-toolbar">
            <button type="button" class="sh-filter-btn" aria-controls="sh-filters" aria-expanded="false" data-open-filters>
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h10M18 7h2M4 17h4M12 17h8"/><circle cx="16" cy="7" r="2"/><circle cx="10" cy="17" r="2"/></svg>
                Filters<?php if ($filterCount): ?> <b><?php echo $filterCount; ?></b><?php endif; ?>
            </button>
            <p class="sh-count"><?php echo count($products); ?> piece<?php echo count($products) === 1 ? '' : 's'; ?></p>
            <label class="sh-sort">
                <span>Sort</span>
                <select data-auto-submit aria-label="Sort products">
                    <?php foreach ($sortOptions as $value => $label): ?>
                        <option value="<?php echo $value; ?>" <?php echo $sort === $value ? 'selected' : ''; ?>><?php echo $label; ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
        </div>

        <?php if ($activeChips): ?>
            <div class="sh-chips" aria-label="Active filters">
                <?php foreach ($activeChips as [$label, $removeUrl]): ?>
                    <a class="sh-chip" href="<?php echo hm_e($removeUrl); ?>" aria-label="Remove filter: <?php echo hm_e($label); ?>"><?php echo hm_e($label); ?> <span aria-hidden="true">×</span></a>
                <?php endforeach; ?>
                <a class="sh-chip-clear" href="<?php echo hm_e($clearUrl); ?>">Clear all</a>
            </div>
        <?php endif; ?>

        <?php if ($products): ?>
            <div class="sh-grid">
                <?php foreach ($products as $product): ?>
                    <?php
                    $photos = hm_product_gallery($product);
                    $url = BASE_URL . 'views/single_product.php?pro_id=' . (int) $product['product_id'];
                    $sourced = ($product['origin'] ?? '') === 'sourced';
                    $madeToOrder = ($product['availability'] ?? '') === 'made_to_order';
                    $size = hm_dimensions($product);
                    ?>
                    <article class="sh-card">
                        <a class="sh-card-media" href="<?php echo $url; ?>">
                            <?php if ($photos): ?>
                                <img src="<?php echo hm_e($photos[0]['src']); ?>" alt="<?php echo hm_e($product['product_title']); ?>" loading="lazy">
                                <?php if (isset($photos[1])): ?><img class="sh-card-alt" src="<?php echo hm_e($photos[1]['src']); ?>" alt="" loading="lazy"><?php endif; ?>
                            <?php else: ?>
                                <span class="sh-card-nophoto">Photo coming soon</span>
                            <?php endif; ?>
                            <?php if ($madeToOrder): ?><span class="sh-card-flag">Made to order</span><?php endif; ?>
                        </a>
                        <?php $wishProductId = (int) $product['product_id']; $wishSaved = in_array((int) $product['product_id'], $savedIds, true); $wishClass = 'sh-card-wish'; require __DIR__ . '/layout/wishlist_button.php'; ?>
                        <div class="sh-card-body">
                            <p class="sh-card-origin<?php echo $sourced ? ' is-sourced' : ''; ?>"><?php echo $sourced ? 'Sourced décor' : 'Made in our workshop'; ?></p>
                            <h2 class="sh-card-name"><a href="<?php echo $url; ?>"><?php echo hm_e($product['product_title']); ?></a></h2>
                            <p class="sh-card-meta"><?php echo hm_e(implode(' · ', array_filter([$product['cat_name'] ?? '', $size]))); ?></p>
                            <?php echo hm_rating_line($ratings[(int) $product['product_id']] ?? null); ?>
                            <button type="button" class="hm-compare-btn sh-card-compare" data-compare-id="<?php echo (int) $product['product_id']; ?>" data-compare-title="<?php echo e($product['product_title']); ?>" aria-pressed="false"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 4v16M17 4v16M3 8h8M13 16h8"/></svg><span data-compare-label>Compare</span></button>
                            <p class="sh-card-price"><?php echo hm_money($product['product_price']); ?></p>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="sh-empty">
                <h2>Nothing matches yet</h2>
                <p>Try fewer filters, or ask us to make the piece you have in mind.</p>
                <div class="sh-empty-actions">
                    <?php if ($filterCount): ?><a class="lx-btn lx-btn--ghost" href="<?php echo hm_e($clearUrl); ?>">Clear filters</a><?php endif; ?>
                    <a class="lx-btn lx-btn--primary" href="<?php echo BASE_URL; ?>views/custom_request.php">Request a custom piece</a>
                </div>
            </div>
        <?php endif; ?>

        <aside class="sh-custom">
            <div>
                <h2>Can't find the right size?</h2>
                <p>Our workshop makes furniture to your measurements, wood and finish.</p>
            </div>
            <a class="lx-btn lx-btn--primary" href="<?php echo BASE_URL; ?>views/custom_request.php">Request a custom piece</a>
        </aside>
    </div>

    <div class="sh-drawer-scrim" data-close-filters hidden></div>
    <section class="sh-drawer" id="sh-filters" aria-label="Filters" aria-hidden="true">
        <form id="sh-filter-form" method="GET" action="<?php echo $shopUrl; ?>">
            <div class="sh-drawer-head">
                <h2>Filters</h2>
                <button type="button" class="sh-drawer-close" aria-label="Close filters" data-close-filters>×</button>
            </div>

            <div class="sh-drawer-body">
                <?php if ($catId): ?><input type="hidden" name="cat" value="<?php echo $catId; ?>"><?php endif; ?>
                <?php if ($query !== ''): ?><input type="hidden" name="user_query" value="<?php echo hm_e($query); ?>"><?php endif; ?>
                <input type="hidden" name="sort" value="<?php echo hm_e($sort); ?>">

                <fieldset class="sh-group">
                    <legend>Made by</legend>
                    <div class="sh-pills">
                        <?php foreach (['' => 'Everything', 'manufactured' => 'Our workshop', 'sourced' => 'Sourced décor'] as $key => $label): ?>
                            <label class="sh-pill"><input type="radio" name="origin" value="<?php echo $key; ?>" <?php echo $origin === $key ? 'checked' : ''; ?>><span><?php echo hm_e($label); ?></span></label>
                        <?php endforeach; ?>
                    </div>
                </fieldset>

                <?php if ($typeChoices): ?>
                    <fieldset class="sh-group">
                        <legend><?php echo $shopDivision ? 'Room or type' : 'Category'; ?></legend>
                        <div class="sh-pills">
                            <?php foreach ($typeChoices as $cat): ?>
                                <label class="sh-pill"><input type="checkbox" name="type[]" value="<?php echo (int) $cat['cat_id']; ?>" <?php echo in_array((int) $cat['cat_id'], $types, true) ? 'checked' : ''; ?>><span><?php echo hm_e($cat['cat_name']); ?></span></label>
                            <?php endforeach; ?>
                        </div>
                    </fieldset>
                <?php endif; ?>

                <fieldset class="sh-group">
                    <legend>Availability</legend>
                    <div class="sh-pills">
                        <?php foreach (HM_AVAILABILITY as $key => $label): ?>
                            <label class="sh-pill"><input type="checkbox" name="availability[]" value="<?php echo $key; ?>" <?php echo in_array($key, $availability, true) ? 'checked' : ''; ?>><span><?php echo hm_e($label); ?></span></label>
                        <?php endforeach; ?>
                    </div>
                </fieldset>

                <fieldset class="sh-group">
                    <legend>Price (GH₵)</legend>
                    <div class="sh-price">
                        <label><span>From</span><input type="number" name="min_price" min="<?php echo (int) $floor; ?>" max="<?php echo (int) $ceiling; ?>" step="50" value="<?php echo (int) $min; ?>"></label>
                        <span aria-hidden="true">–</span>
                        <label><span>To</span><input type="number" name="max_price" min="<?php echo (int) $floor; ?>" max="<?php echo (int) $ceiling; ?>" step="50" value="<?php echo (int) $max; ?>"></label>
                    </div>
                    <p class="sh-hint">Prices in the shop run from <?php echo hm_money($floor); ?> to <?php echo hm_money($ceiling); ?>.</p>
                </fieldset>

                <?php foreach ($optionsByType as $type => $typeOptions): ?>
                    <fieldset class="sh-group">
                        <legend><?php echo hm_e(hm_option_type_label($type)); ?></legend>
                        <div class="sh-pills">
                            <?php foreach ($typeOptions as $option): ?>
                                <label class="sh-pill">
                                    <input type="checkbox" name="size[]" value="<?php echo (int) $option['size_id']; ?>" <?php echo in_array((int) $option['size_id'], $sizeIds, true) ? 'checked' : ''; ?>>
                                    <span><?php if (!empty($option['swatch_hex'])): ?><i class="sh-swatch" style="background: <?php echo hm_e($option['swatch_hex']); ?>"></i><?php endif; ?><?php echo hm_e($option['size_name']); ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </fieldset>
                <?php endforeach; ?>
            </div>

            <div class="sh-drawer-foot">
                <a class="lx-btn lx-btn--ghost" href="<?php echo hm_e($clearUrl); ?>">Clear</a>
                <button type="submit" class="lx-btn lx-btn--primary">Show results</button>
            </div>
        </form>
    </section>
</main>

<script <?php echo hm_nonce_attr(); ?>>
(function () {
    var drawer = document.getElementById('sh-filters');
    var scrim = document.querySelector('.sh-drawer-scrim');
    var openBtn = document.querySelector('[data-open-filters]');

    function setOpen(open) {
        document.body.classList.toggle('sh-filters-open', open);
        drawer.setAttribute('aria-hidden', open ? 'false' : 'true');
        scrim.hidden = !open;
        openBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
        if (open) { drawer.querySelector('.sh-drawer-close').focus(); } else { openBtn.focus(); }
    }
    openBtn.addEventListener('click', function () { setOpen(true); });
    document.querySelectorAll('[data-close-filters]').forEach(function (el) {
        el.addEventListener('click', function () { setOpen(false); });
    });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && document.body.classList.contains('sh-filters-open')) { setOpen(false); }
    });

    document.querySelectorAll('[data-auto-submit]').forEach(function (select) {
        select.addEventListener('change', function () {
            var form = document.getElementById('sh-filter-form');
            form.querySelector('input[name="sort"]').value = select.value;
            form.submit();
        });
    });
})();
</script>

<?php require_once __DIR__ . '/layout/footer.php'; ?>
