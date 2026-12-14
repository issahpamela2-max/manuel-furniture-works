<?php
// AI use: approach discussed with AI; implemented and modified by me.

require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/ProductController.php';
require_once __DIR__ . '/../controllers/StockController.php';
require_once __DIR__ . '/../controllers/ReviewController.php';
require_once __DIR__ . '/../controllers/WishlistController.php';

$controller = new ProductController();

$productId = filter_input(INPUT_GET, 'pro_id', FILTER_VALIDATE_INT);
$product = false;

if ($productId !== false && $productId !== null && $productId > 0) {
    $product = $controller->getProductById($productId);
}

$sizes = [];
$selectedSize = null;
$media = ['all' => [], 'options' => []];

if ($product) {
    $sizes = $controller->getProductSizes($productId);
    $media = hm_product_media($product, $sizes);

    $requestedSize = filter_input(INPUT_GET, 'size', FILTER_VALIDATE_INT);
    foreach ($sizes as $size) {
        if ($requestedSize && (int) $size['size_id'] === $requestedSize) {
            $selectedSize = $size;
        }
    }
}

$displayPrice = $selectedSize
    ? (float) $selectedSize['price']
    : ($sizes ? (float) min(array_column($sizes, 'price')) : (float) ($product['product_price'] ?? 0));

$photos = $media['all'];
if ($selectedSize && isset($media['options'][(int) $selectedSize['size_id']])) {
    $photos = $media['options'][(int) $selectedSize['size_id']];
}

$stockClass = new StockController();
$sizeStock = $product ? $stockClass->getSizeStock($productId) : [];
$productStock = $product && !$sizes ? $stockClass->getAvailable($productId, 0) : 0;
$selectedStock = $selectedSize ? ($sizeStock[(int) $selectedSize['size_id']] ?? 0) : ($sizes ? null : $productStock);
$allSoldOut = $product && ($sizes ? array_sum($sizeStock) <= 0 : $productStock <= 0);

if (!$product) {
    http_response_code(404);
}

$pageTitle = $product ? $product['product_title'] : 'Product not found';
$pageDescription = $product && !empty($product['product_desc']) ? mb_substr($product['product_desc'], 0, 155) : null;
if ($photos) {
    $pageImage = $photos[0]['src'];
}

$sizeError = !empty($_SESSION['size_error']);
unset($_SESSION['size_error']);

$canBuy = !(is_logged_in() && is_admin());

$optionTypes = array_values(array_unique(array_column($sizes, 'option_type')));
$optionLabel = count($optionTypes) === 1 ? hm_option_type_label($optionTypes[0]) : 'Option';

$details = [];
if ($product) {
    $details = array_filter([
        'Dimensions' => hm_dimensions($product),
        'Material' => $product['material'] ?? '',
        'Finish' => $product['finish'] ?? '',
        'Availability' => hm_availability_label($product['availability'] ?? 'in_stock'),
        'Lead time' => $product['lead_time'] ?? '',
        'Category' => $product['cat_name'] ?? '',
    ], function ($value) {
        return $value !== null && $value !== '';
    });
}
$isSourced = $product && ($product['origin'] ?? '') === 'sourced';

$dimensionLabels = ['width_cm' => 'Width', 'depth_cm' => 'Depth', 'height_cm' => 'Height'];
$formatCm = function ($value) {
    return ($value !== null && $value !== '' && (float) $value > 0)
        ? rtrim(rtrim(number_format((float) $value, 1, '.', ''), '0'), '.') : '';
};
$figuresFor = function ($option) use ($product, $dimensionLabels, $formatCm) {
    $figures = [];
    foreach ($dimensionLabels as $key => $label) {
        $own = $option ? $formatCm($option[$key] ?? null) : '';
        $figures[$key] = $own !== '' ? $own : $formatCm($product[$key] ?? null);
    }
    return $figures;
};
$sizeFigures = $product ? $figuresFor($selectedSize) : [];
$hasFigures = $product && (array_filter($sizeFigures) || array_filter($sizes, function ($o) use ($figuresFor) { return array_filter($figuresFor($o)); }));

$photoNote = '';
if ($selectedSize && ($selectedSize['option_type'] ?? 'size') !== 'size' && !isset($media['options'][(int) $selectedSize['size_id']])) {
    $photoNote = 'Photo shows another ' . strtolower(hm_option_type_label($selectedSize['option_type'])) . '. Yours will be ' . hm_size_label($selectedSize['size_name']) . '.';
}

$availabilityKey = $product['availability'] ?? 'in_stock';
$statusLine = hm_availability_label($availabilityKey);
if ($availabilityKey === 'made_to_order' && !empty($product['lead_time'])) {
    $statusLine .= ' · ready in ' . $product['lead_time'];
} elseif ($availabilityKey === 'in_stock') {
    $statusLine .= ' · ready to deliver or collect';
}

$categoryRow = false;
$parentRow = false;
$related = [];
if ($product) {
    foreach ($controller->getAllCategories() as $cat) {
        if ((int) $cat['cat_id'] === (int) $product['product_cat']) { $categoryRow = $cat; }
    }
    if ($categoryRow && !empty($categoryRow['parent_category_id'])) {
        foreach ($controller->getAllCategories() as $cat) {
            if ((int) $cat['cat_id'] === (int) $categoryRow['parent_category_id']) { $parentRow = $cat; }
        }
    }
    $pool = $controller->getShopProducts(['main_category' => (int) ($parentRow['cat_id'] ?? $product['product_cat']), 'sort' => 'recommendation']);
    usort($pool, function ($a, $b) use ($product) {
        return ((int) $b['product_cat'] === (int) $product['product_cat']) <=> ((int) $a['product_cat'] === (int) $product['product_cat']);
    });
    foreach ($pool as $item) {
        if ((int) $item['product_id'] !== (int) $productId && count($related) < 4) { $related[] = $item; }
    }
}

$lookItems = [];
if ($product) {
    $sameRoom = array_values(array_filter($controller->getShopProducts(['category' => (int) $product['product_cat'], 'sort' => 'recommendation']), function ($p) use ($productId) {
        return (int) $p['product_id'] !== (int) $productId;
    }));
    $decorPicks = array_values(array_filter($controller->getShopProducts(['origin' => 'sourced', 'sort' => 'recommendation']), function ($p) use ($productId) {
        return (int) $p['product_id'] !== (int) $productId;
    }));
    $furniturePicks = $controller->getShopProducts(['origin' => 'manufactured', 'sort' => 'recommendation']);
    $lookItems = $isSourced
        ? array_merge(array_slice($decorPicks, 0, 2), array_slice($furniturePicks, 0, 2))
        : array_merge(array_slice($sameRoom, 0, 2), array_slice($decorPicks, 0, 4 - min(2, count($sameRoom))));
    $lookIds = array_map('intval', array_column($lookItems, 'product_id'));
    $related = array_values(array_filter($related, function ($p) use ($lookIds) { return !in_array((int) $p['product_id'], $lookIds, true); }));
}
$shopUrl = BASE_URL . 'views/shop.php';

$reviews = ['list' => [], 'stars' => [], 'count' => 0, 'average' => 0];
$canReview = false;
$ownReview = false;
$isSaved = false;
$relatedRatings = [];
if ($product) {
    $reviewController = new ReviewController();
    $reviews = $reviewController->getForProduct($productId);
    $relatedRatings = $reviewController->getSummaries(array_merge(array_column($related, 'product_id'), array_column($lookItems, 'product_id')));
    if (is_customer()) {
        $canReview = $reviewController->canReview(get_customer_id(), $productId);
        $ownReview = $reviewController->getOwn(get_customer_id(), $productId);
        $isSaved = (new WishlistController())->has(get_customer_id(), $productId);
    }
}
$recentItems = [];
if ($product) {
    foreach (hm_recent_products() as $recentId) {
        if ($recentId !== (int) $productId && count($recentItems) < 4 && ($recentRow = $controller->getProductById($recentId))) {
            $recentItems[] = $recentRow;
        }
    }
    hm_remember_product($productId);
    if ($recentItems) {
        $relatedRatings += $reviewController->getSummaries(array_column($recentItems, 'product_id'));
    }
}

$cardRatings = $relatedRatings;
$cardSaved = is_customer() ? (new WishlistController())->getProductIds(get_customer_id()) : [];

require_once __DIR__ . '/layout/header.php';
?>

<main class="pd-page" id="main-content">
    <?php if ($product === false): ?>

        <div class="lx-shell pd-missing">
            <h1>We couldn't find that piece</h1>
            <p>It may have been sold or taken out of the collection.</p>
            <a class="lx-btn lx-btn--primary" href="<?php echo $shopUrl; ?>">Browse the collection</a>
        </div>

    <?php else: ?>

        <div class="lx-shell">
            <nav class="sh-crumbs pd-crumbs" aria-label="Breadcrumb">
                <a href="<?php echo BASE_URL; ?>index.php">Home</a><span aria-hidden="true">/</span>
                <a href="<?php echo $shopUrl; ?>">Shop</a>
                <?php if ($parentRow): ?><span aria-hidden="true">/</span><a href="<?php echo $shopUrl . '?cat=' . (int) $parentRow['cat_id']; ?>"><?php echo hm_e($parentRow['cat_name']); ?></a><?php endif; ?>
                <?php if ($categoryRow): ?><span aria-hidden="true">/</span><a href="<?php echo $shopUrl . '?cat=' . (int) $categoryRow['cat_id']; ?>"><?php echo hm_e($categoryRow['cat_name']); ?></a><?php endif; ?>
                <span aria-hidden="true">/</span><span aria-current="page"><?php echo hm_e($product['product_title']); ?></span>
            </nav>

            <div class="pd-layout">
                <section class="pd-gallery" aria-label="Product photos" data-gallery>
                    <div class="pd-gallery-main">
                        <?php if ($photos): ?>
                            <img data-gallery-main src="<?php echo hm_e($photos[0]['src']); ?>" alt="<?php echo hm_e($photos[0]['label']); ?>">
                        <?php else: ?>
                            <span class="pd-nophoto">Photo coming soon</span>
                        <?php endif; ?>
                        <span class="pd-origin-flag<?php echo $isSourced ? ' is-sourced' : ''; ?>"><?php echo e($isSourced ? 'Sourced décor' : hm_t('made_flag')); ?></span>
                        <p class="pd-photo-note" data-photo-note aria-live="polite" <?php echo $photoNote === '' ? 'hidden' : ''; ?>><?php echo e($photoNote); ?></p>
                    </div>
                    <div class="pd-thumbs" data-gallery-thumbs <?php echo count($photos) > 1 ? '' : 'hidden'; ?>>
                        <?php foreach ($photos as $i => $photo): ?>
                            <button type="button" class="pd-thumb<?php echo $i === 0 ? ' is-active' : ''; ?>" data-src="<?php echo hm_e($photo['src']); ?>" data-alt="<?php echo hm_e($photo['label']); ?>" aria-label="Show photo <?php echo $i + 1; ?>">
                                <img src="<?php echo hm_e($photo['src']); ?>" alt="" loading="lazy">
                            </button>
                        <?php endforeach; ?>
                    </div>
                </section>

                <section class="pd-panel" aria-labelledby="pd-title">
                    <p class="sh-card-origin<?php echo $isSourced ? ' is-sourced' : ''; ?>"><?php echo hm_e(hm_origin_label($product['origin'] ?? 'manufactured')); ?></p>
                    <div class="pd-title-row">
                        <h1 class="pd-title" id="pd-title"><?php echo hm_e($product['product_title']); ?></h1>
                        <?php $wishProductId = (int) $product['product_id']; $wishSaved = $isSaved; $wishClass = 'pd-wish'; $wishLabel = true; require __DIR__ . '/layout/wishlist_button.php'; ?>
                    </div>
                    <?php if ($reviews['count'] > 0): ?>
                        <a class="pd-rating" href="#reviews"><?php echo hm_stars($reviews['average']); ?><span><?php echo number_format($reviews['average'], 1); ?> · <?php echo (int) $reviews['count']; ?> review<?php echo $reviews['count'] === 1 ? '' : 's'; ?></span></a>
                    <?php endif; ?>
                    <p class="pd-price" data-price><?php echo hm_money($displayPrice); ?></p>
                    <p class="pd-status"><?php echo hm_e($statusLine); ?></p>

                    <?php if ($hasFigures): ?>
                        <dl class="pd-size" aria-label="Dimensions in centimetres" data-size-figures>
                            <?php foreach ($dimensionLabels as $key => $label): ?>
                                <div data-dim="<?php echo $key; ?>" <?php echo $sizeFigures[$key] === '' ? 'hidden' : ''; ?>><dt><?php echo $label; ?></dt><dd><span data-dim-value><?php echo hm_e($sizeFigures[$key]); ?></span><small>cm</small></dd></div>
                            <?php endforeach; ?>
                        </dl>
                    <?php endif; ?>

                    <?php if (!empty($product['is_customisable']) && !$isSourced): ?>
                        <details class="pd-own-size" data-own-size>
                            <summary>Need a different size? <span>Tell us your measurements</span></summary>
                            <form method="GET" action="<?php echo BASE_URL; ?>views/custom_request.php" class="pd-own-size-form">
                                <input type="hidden" name="product" value="<?php echo (int) $product['product_id']; ?>">
                                <input type="hidden" name="option" value="<?php echo $selectedSize ? (int) $selectedSize['size_id'] : 0; ?>" data-own-size-option>
                                <p>Our workshop can make this piece to fit your space. Enter the size you need and we'll send you a quotation before any work starts.</p>
                                <div class="pd-own-size-fields">
                                    <?php foreach ($dimensionLabels as $key => $label): ?>
                                        <label>
                                            <span><?php echo $label; ?></span>
                                            <input type="number" name="<?php echo substr($key, 0, 1); ?>" min="1" max="2000" step="0.1" inputmode="decimal"
                                                   value="<?php echo hm_e($sizeFigures[$key]); ?>" data-own-dim="<?php echo $key; ?>">
                                            <small>cm</small>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                                <button type="submit" class="lx-btn lx-btn--ghost">Ask for a quote in this size</button>
                            </form>
                        </details>
                    <?php endif; ?>

                    <form method="POST" action="<?php echo BASE_URL; ?>actions/add_to_cart_action.php" class="pd-form" data-product-form
                          data-has-sizes="<?php echo $sizes ? '1' : '0'; ?>" data-stock="<?php echo $selectedStock === null ? '' : (int) $selectedStock; ?>"
                          data-low-stock="<?php echo (int) HM_LOW_STOCK; ?>" novalidate>
                        <?php echo hm_csrf_field(); ?>
                        <input type="hidden" name="product_id" value="<?php echo (int) $product['product_id']; ?>">
                        <input type="hidden" name="size_id" value="<?php echo $selectedSize ? (int) $selectedSize['size_id'] : 0; ?>" data-size-input>

                        <?php if ($sizes): ?>
                            <fieldset class="pd-options<?php echo $sizeError ? ' has-error' : ''; ?>" data-size-field>
                                <legend>Choose <?php echo hm_e(strtolower($optionLabel) === 'option' ? 'an option' : 'a ' . strtolower($optionLabel)); ?></legend>
                                <div class="pd-option-list">
                                    <?php foreach ($sizes as $size): ?>
                                        <?php
                                        $isSelected = $selectedSize && (int) $selectedSize['size_id'] === (int) $size['size_id'];
                                        $thisStock = $sizeStock[(int) $size['size_id']] ?? 0;
                                        ?>
                                        <button type="button" class="pd-option<?php echo $isSelected ? ' is-selected' : ''; ?><?php echo $thisStock <= 0 ? ' is-soldout' : ''; ?>"
                                                aria-pressed="<?php echo $isSelected ? 'true' : 'false'; ?>" data-stock="<?php echo (int) $thisStock; ?>"
                                                data-size-id="<?php echo (int) $size['size_id']; ?>" data-option-type="<?php echo hm_e($size['option_type']); ?>"
                                                data-option-name="<?php echo hm_e(hm_size_label($size['size_name'])); ?>"
                                                data-dims="<?php echo hm_e(json_encode($figuresFor($size))); ?>"
                                                data-price="<?php echo hm_e(hm_money($size['price'])); ?>">
                                            <?php if (!empty($size['swatch_hex'])): ?><i class="sh-swatch" style="background: <?php echo hm_e($size['swatch_hex']); ?>" aria-hidden="true"></i><?php endif; ?>
                                            <span><?php echo hm_e(hm_size_label($size['size_name'])); ?></span>
                                            <small><?php echo hm_e(hm_money($size['price'])); ?></small>
                                        </button>
                                    <?php endforeach; ?>
                                </div>
                                <p class="pd-error" data-size-error <?php echo $sizeError ? '' : 'hidden'; ?>>Please choose <?php echo hm_e(strtolower($optionLabel) === 'option' ? 'an option' : 'a ' . strtolower($optionLabel)); ?> first.</p>
                            </fieldset>
                        <?php endif; ?>

                        <p class="pd-stock<?php echo ($selectedStock !== null && $selectedStock <= 0) || $allSoldOut ? ' is-out' : ''; ?>" data-stock-note aria-live="polite"><?php
                            if ($allSoldOut) {
                                echo 'Out of stock. Ask us about making one for you.';
                            } elseif ($selectedStock !== null && $selectedStock <= 0) {
                                echo 'This option is out of stock';
                            } elseif ($selectedStock !== null && $selectedStock <= HM_LOW_STOCK) {
                                echo 'Only ' . (int) $selectedStock . ' left';
                            }
                        ?></p>

                        <?php if ($canBuy): ?>
                            <div class="pd-buy">
                                <div class="pd-qty" data-counter>
                                    <button type="button" data-step="-1" aria-label="Decrease quantity" disabled>&minus;</button>
                                    <input type="number" name="qty" value="1" min="1" max="99" inputmode="numeric" aria-label="Quantity">
                                    <button type="button" data-step="1" aria-label="Increase quantity">+</button>
                                </div>
                                <button type="submit" class="lx-btn lx-btn--primary pd-add" data-buy-button <?php echo $allSoldOut || ($selectedStock !== null && $selectedStock <= 0) ? 'disabled' : ''; ?>>Add to cart</button>
                            </div>
                            <button type="submit" class="lx-btn lx-btn--ghost pd-now" name="buy_now" value="1" data-buy-button <?php echo $allSoldOut || ($selectedStock !== null && $selectedStock <= 0) ? 'disabled' : ''; ?>>Buy now</button>
                        <?php else: ?>
                            <p class="pd-staff">Signed in as staff: buying is turned off for this account.</p>
                        <?php endif; ?>
                    </form>

                    <div class="pd-tools">
                        <button type="button" class="hm-compare-btn pd-compare" data-compare-id="<?php echo (int) $product['product_id']; ?>" data-compare-title="<?php echo e($product['product_title']); ?>" aria-pressed="false"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 4v16M17 4v16M3 8h8M13 16h8"/></svg><span data-compare-label>Compare</span></button>
                        <a class="pd-ask" href="<?php echo e(hm_whatsapp_url('Hello ' . HM_SITE_NAME . ', I have a question about the ' . $product['product_title'] . ': ')); ?>" target="_blank" rel="noopener">Ask about this piece on WhatsApp</a>
                    </div>

                    <ul class="pd-promise">
                        <li><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 6.5h11v9H3z"/><path d="M14 9.5h3.5l3 3v3H14"/><circle cx="7" cy="17.5" r="1.8"/><circle cx="17" cy="17.5" r="1.8"/></svg><span><strong>Delivery anywhere in Ghana</strong>The fee for your area is shown at checkout.</span></li>
                        <li><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 10l1.5-5h13L20 10"/><path d="M5 10v9.5h14V10"/><path d="M10 19.5v-5h4v5"/></svg><span><strong>Free pickup</strong>Collect from our workshop in <?php echo hm_e(HM_STUDIO_LOCATION); ?>.</span></li>
                        <li><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3.5" y="6" width="17" height="12" rx="2"/><path d="M3.5 10h17"/></svg><span><strong>Card or mobile money</strong>Paid securely through Paystack.</span></li>
                    </ul>
                </section>
            </div>

            <div class="pd-more">
                <?php if (!empty($product['product_desc'])): ?>
                    <section class="pd-about">
                        <h2>About this piece</h2>
                        <p class="pd-description" data-description><?php echo nl2br(hm_e($product['product_desc'])); ?></p>
                        <button type="button" class="pd-read-more" data-read-more hidden>Read more</button>
                    </section>
                <?php endif; ?>
                <?php if ($details): ?>
                    <section class="pd-specs">
                        <h2>Specifications</h2>
                        <dl>
                            <?php foreach ($details as $label => $value): ?>
                                <div><dt><?php echo hm_e($label); ?></dt><dd><?php echo hm_e($value); ?></dd></div>
                            <?php endforeach; ?>
                            <div><dt>Made by</dt><dd><?php echo hm_e(hm_origin_label($product['origin'] ?? 'manufactured')); ?></dd></div>
                        </dl>
                    </section>
                <?php endif; ?>
            </div>

            <?php if (!empty($product['is_customisable'])): ?>
                <aside class="sh-custom pd-custom">
                    <div>
                        <h2>Want it in a different size or finish?</h2>
                        <p>Our craftsmen can make this piece to your measurements, wood and colour.</p>
                    </div>
                    <a class="lx-btn lx-btn--primary" href="<?php echo BASE_URL; ?>views/custom_request.php?product=<?php echo (int) $product['product_id']; ?>">Ask for a custom version</a>
                </aside>
            <?php elseif ($isSourced): ?>
                <p class="pd-sourced-note">This piece is chosen from a trusted supplier to go with our handmade furniture.</p>
            <?php endif; ?>

            <section class="pd-reviews" id="reviews" aria-labelledby="pd-reviews-title">
                <div class="pd-reviews-head">
                    <h2 id="pd-reviews-title">Customer reviews</h2>
                    <?php if ($reviews['count'] > 0): ?>
                        <p class="pd-reviews-score"><strong><?php echo number_format($reviews['average'], 1); ?></strong><?php echo hm_stars($reviews['average'], 'hm-stars--large'); ?><span>from <?php echo (int) $reviews['count']; ?> review<?php echo $reviews['count'] === 1 ? '' : 's'; ?></span></p>
                    <?php endif; ?>
                </div>

                <div class="pd-reviews-layout">
                    <div class="pd-reviews-side">
                        <?php if ($reviews['count'] > 0): ?>
                            <ul class="pd-bars" aria-label="How customers rated it">
                                <?php foreach ($reviews['stars'] as $star => $n): ?>
                                    <?php $share = $reviews['count'] ? round($n / $reviews['count'] * 100) : 0; ?>
                                    <li><span><?php echo (int) $star; ?> star</span><span class="pd-bar" aria-hidden="true"><i style="width: <?php echo $share; ?>%"></i></span><span><?php echo (int) $n; ?></span></li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>

                        <?php if ($canReview): ?>
                            <form class="pd-review-form" id="write-review" method="POST" action="<?php echo BASE_URL; ?>actions/review_action.php" data-ajax novalidate>
                                <?php echo hm_csrf_field(); ?>
                                <input type="hidden" name="product_id" value="<?php echo (int) $product['product_id']; ?>">
                                <h3><?php echo $ownReview ? 'Update your review' : 'Review this piece'; ?></h3>
                                <?php if ($ownReview && $ownReview['status'] === 'pending'): ?>
                                    <p class="pd-review-note">Your review is waiting to be checked by our team.</p>
                                <?php elseif ($ownReview && $ownReview['status'] === 'approved'): ?>
                                    <p class="pd-review-note">Your review is live. Changing it sends it back to our team to check.</p>
                                <?php endif; ?>
                                <p class="hm-form-alert" role="alert" hidden></p>
                                <?php $ownRating = (int) hm_old('rating', $ownReview['rating'] ?? 0); ?>
                                <fieldset class="pd-star-picker" data-star-picker>
                                    <legend>Your rating</legend>
                                    <div class="pd-star-inputs">
                                        <?php for ($s = 5; $s >= 1; $s--): ?>
                                            <input type="radio" id="rating-<?php echo $s; ?>" name="rating" value="<?php echo $s; ?>" required data-required-message="Choose from 1 to 5 stars." <?php echo $ownRating === $s ? 'checked' : ''; ?>>
                                            <label for="rating-<?php echo $s; ?>" title="<?php echo $s; ?> star<?php echo $s > 1 ? 's' : ''; ?>"><span class="visually-hidden"><?php echo $s; ?> star<?php echo $s > 1 ? 's' : ''; ?></span></label>
                                        <?php endfor; ?>
                                    </div>
                                    <output data-star-label>Choose a rating</output>
                                    <small class="hm-field-error" data-error-for="rating"></small>
                                </fieldset>
                                <label for="review-title">Headline <small>(optional)</small></label>
                                <input type="text" id="review-title" name="title" maxlength="100" placeholder="e.g. Solid and beautifully finished" value="<?php echo hm_e(hm_old('title', $ownReview['title'] ?? '')); ?>">
                                <small class="hm-field-error" data-error-for="title"></small>
                                <label for="review-body">Your review</label>
                                <textarea id="review-body" name="body" rows="5" minlength="10" maxlength="2000" required placeholder="How is the quality, comfort and finish? How was delivery?"><?php echo hm_e(hm_old('body', $ownReview['body'] ?? '')); ?></textarea>
                                <small class="hm-field-error" data-error-for="body"></small>
                                <button type="submit" class="lx-btn lx-btn--primary" data-busy="Sending...">Submit review</button>
                            </form>
                        <?php elseif (!is_logged_in()): ?>
                            <p class="pd-review-invite">Bought this piece? <a class="lx-link-line" href="<?php echo BASE_URL; ?>views/login.php">Sign in</a> to review it.</p>
                        <?php elseif (is_customer()): ?>
                            <p class="pd-review-invite">Reviews are written by customers who have bought this piece from us.</p>
                        <?php endif; ?>
                    </div>

                    <div class="pd-review-list">
                        <?php if (!$reviews['list']): ?>
                            <p class="pd-review-empty">No reviews yet. Customers who buy this piece can share what they think here.</p>
                        <?php endif; ?>
                        <?php foreach ($reviews['list'] as $review): ?>
                            <article class="pd-review">
                                <header>
                                    <?php echo hm_stars($review['rating']); ?>
                                    <?php if ($review['title'] !== ''): ?><h3><?php echo hm_e($review['title']); ?></h3><?php endif; ?>
                                </header>
                                <p><?php echo nl2br(hm_e($review['body'])); ?></p>
                                <footer>
                                    <strong><?php echo hm_e(strtok(trim($review['customer_name']), ' ')); ?></strong>
                                    <?php if (!empty($review['customer_city'])): ?><span><?php echo hm_e($review['customer_city']); ?></span><?php endif; ?>
                                    <span><?php echo hm_e(date('j M Y', strtotime($review['created_at']))); ?></span>
                                    <span class="pd-verified">Verified buyer</span>
                                </footer>
                                <?php if (!empty($review['admin_reply'])): ?>
                                    <div class="pd-review-reply"><strong>Reply from <?php echo hm_e(HM_SITE_NAME); ?></strong><p><?php echo nl2br(hm_e($review['admin_reply'])); ?></p></div>
                                <?php endif; ?>
                            </article>
                        <?php endforeach; ?>
                    </div>
                </div>
            </section>

            <?php if ($lookItems): ?>
                <section class="pd-related pd-look" aria-labelledby="pd-look-title">
                    <div class="pd-related-head">
                        <div>
                            <h2 id="pd-look-title">Complete the look</h2>
                            <p><?php echo $isSourced ? 'More décor, and furniture from our workshop to place it with.' : 'Pieces that go well with this one, including home décor to finish the room.'; ?></p>
                        </div>
                    </div>
                    <div class="hp-grid">
                        <?php foreach ($lookItems as $card) { require __DIR__ . '/layout/product_card.php'; } ?>
                    </div>
                </section>
            <?php endif; ?>

            <?php if ($related): ?>
                <section class="pd-related" aria-labelledby="pd-related-title">
                    <div class="pd-related-head">
                        <h2 id="pd-related-title">More from <?php echo hm_e($categoryRow['cat_name'] ?? 'the collection'); ?></h2>
                        <a class="lx-link-line" href="<?php echo $shopUrl . ($categoryRow ? '?cat=' . (int) $categoryRow['cat_id'] : ''); ?>">See all</a>
                    </div>
                    <div class="sh-grid pd-related-grid">
                        <?php foreach ($related as $item): ?>
                            <?php $itemPhotos = hm_product_gallery($item); $itemUrl = BASE_URL . 'views/single_product.php?pro_id=' . (int) $item['product_id']; $itemSourced = ($item['origin'] ?? '') === 'sourced'; ?>
                            <article class="sh-card">
                                <a class="sh-card-media" href="<?php echo $itemUrl; ?>">
                                    <?php if ($itemPhotos): ?><img src="<?php echo hm_e($itemPhotos[0]['src']); ?>" alt="<?php echo hm_e($item['product_title']); ?>" loading="lazy"><?php else: ?><span class="sh-card-nophoto">Photo coming soon</span><?php endif; ?>
                                </a>
                                <div class="sh-card-body">
                                    <p class="sh-card-origin<?php echo $itemSourced ? ' is-sourced' : ''; ?>"><?php echo $itemSourced ? 'Sourced décor' : 'Made in our workshop'; ?></p>
                                    <h3 class="sh-card-name"><a href="<?php echo $itemUrl; ?>"><?php echo hm_e($item['product_title']); ?></a></h3>
                                    <?php echo hm_rating_line($relatedRatings[(int) $item['product_id']] ?? null); ?>
                                    <p class="sh-card-price"><?php echo hm_money($item['product_price']); ?></p>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endif; ?>

            <?php if ($recentItems): ?>
                <section class="pd-related pd-recent" aria-labelledby="pd-recent-title">
                    <div class="pd-related-head">
                        <h2 id="pd-recent-title">Recently viewed</h2>
                    </div>
                    <div class="hp-grid">
                        <?php foreach ($recentItems as $card) { require __DIR__ . '/layout/product_card.php'; } ?>
                    </div>
                </section>
            <?php endif; ?>
        </div>

        <script <?php echo hm_nonce_attr(); ?> type="application/json" id="hm-product-media"><?php
            echo json_encode(['all' => $media['all'], 'options' => (object) $media['options']], JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP);
        ?></script>

        <script <?php echo hm_nonce_attr(); ?> type="application/ld+json"><?php
            $prices = $sizes ? array_map('floatval', array_column($sizes, 'price')) : [(float) $product['product_price']];
            $schema = [
                '@context' => 'https://schema.org',
                '@type' => 'Product',
                'name' => $product['product_title'],
                'description' => mb_substr((string) $product['product_desc'], 0, 500),
                'image' => array_map(function ($p) { return absolute_url($p['src']); }, array_slice($photos, 0, 4)),
                'category' => $product['cat_name'] ?? '',
                'brand' => ['@type' => 'Brand', 'name' => HM_SITE_NAME],
                'offers' => [
                    '@type' => 'AggregateOffer',
                    'priceCurrency' => 'GHS',
                    'lowPrice' => number_format(min($prices), 2, '.', ''),
                    'highPrice' => number_format(max($prices), 2, '.', ''),
                    'availability' => $allSoldOut ? 'https://schema.org/OutOfStock' : 'https://schema.org/InStock',
                ],
            ];
            if ($reviews['count'] > 0) {
                $schema['aggregateRating'] = ['@type' => 'AggregateRating', 'ratingValue' => $reviews['average'], 'reviewCount' => $reviews['count']];
            }
            echo json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP);
        ?></script>

    <?php endif; ?>
</main>

<script <?php echo hm_nonce_attr(); ?>>
(function () {
    var form = document.querySelector('[data-product-form]');
    if (!form) { return; }

    var media = JSON.parse(document.getElementById('hm-product-media').textContent);
    var gallery = document.querySelector('[data-gallery]');
    var thumbsBox = gallery.querySelector('[data-gallery-thumbs]');
    var mainImg = gallery.querySelector('[data-gallery-main]');
    var priceEl = document.querySelector('[data-price]');
    var sizeInput = form.querySelector('[data-size-input]');
    var sizeField = form.querySelector('[data-size-field]');
    var sizeError = form.querySelector('[data-size-error]');

    function showPhoto(thumb) {
        if (!mainImg) { return; }
        mainImg.src = thumb.dataset.src;
        mainImg.alt = thumb.dataset.alt;
        thumbsBox.querySelectorAll('.pd-thumb').forEach(function (t) { t.classList.toggle('is-active', t === thumb); });
    }
    thumbsBox.addEventListener('click', function (e) {
        var thumb = e.target.closest('.pd-thumb');
        if (thumb) { showPhoto(thumb); }
    });

    function setPhotos(photos) {
        if (!mainImg || !photos || !photos.length) { return; }
        var changed = mainImg.getAttribute('src') !== photos[0].src;
        thumbsBox.innerHTML = '';
        photos.forEach(function (photo, i) {
            var b = document.createElement('button');
            b.type = 'button';
            b.className = 'pd-thumb' + (i === 0 ? ' is-active' : '');
            b.dataset.src = photo.src;
            b.dataset.alt = photo.label;
            b.setAttribute('aria-label', 'Show photo ' + (i + 1));
            var img = document.createElement('img');
            img.src = photo.src;
            img.alt = '';
            b.appendChild(img);
            thumbsBox.appendChild(b);
        });
        thumbsBox.hidden = photos.length < 2;
        mainImg.alt = photos[0].label;
        if (!changed) { return; }
        mainImg.classList.add('is-swapping');
        var next = new Image();
        next.onload = next.onerror = function () {
            mainImg.src = photos[0].src;
            requestAnimationFrame(function () { mainImg.classList.remove('is-swapping'); });
        };
        next.src = photos[0].src;
    }

    var preload = function () {
        Object.keys(media.options).forEach(function (id) { new Image().src = media.options[id][0].src; });
    };
    if ('requestIdleCallback' in window) { requestIdleCallback(preload); } else { setTimeout(preload, 1500); }

    var figures = document.querySelector('[data-size-figures]');
    var ownSize = document.querySelector('[data-own-size]');
    function showDimensions(dims) {
        Object.keys(dims).forEach(function (key) {
            if (figures) {
                var item = figures.querySelector('[data-dim="' + key + '"]');
                item.hidden = dims[key] === '';
                item.querySelector('[data-dim-value]').textContent = dims[key];
            }
            var input = ownSize ? ownSize.querySelector('[data-own-dim="' + key + '"]') : null;
            if (input && !ownSize.open) { input.value = dims[key]; }
        });
        if (figures) {
            figures.classList.remove('is-updated');
            void figures.offsetWidth;
            figures.classList.add('is-updated');
        }
    }

    var photoNote = document.querySelector('[data-photo-note]');
    function showPhotoNote(btn, hasOwnPhoto) {
        if (!photoNote) { return; }
        var type = btn.dataset.optionType;
        var show = type !== 'size' && !hasOwnPhoto;
        photoNote.hidden = !show;
        photoNote.textContent = show ? 'Photo shows another ' + type + '. Yours will be ' + btn.dataset.optionName + '.' : '';
    }

    var stockNote = document.querySelector('[data-stock-note]');
    var buyButtons = form.querySelectorAll('[data-buy-button]');
    var lowStock = parseInt(form.dataset.lowStock, 10) || 5;
    var counter = form.querySelector('[data-counter]');
    var qty = counter ? counter.querySelector('input') : null;
    var minus = counter ? counter.querySelector('[data-step="-1"]') : null;

    function setQty(value) {
        if (!qty) { return; }
        var max = form.dataset.stock !== '' ? Math.max(1, Math.min(99, parseInt(form.dataset.stock, 10) || 1)) : 99;
        var n = Math.max(1, Math.min(max, parseInt(value, 10) || 1));
        qty.value = n;
        minus.disabled = n <= 1;
    }
    function showStock(stock) {
        form.dataset.stock = stock;
        var out = stock <= 0;
        stockNote.textContent = out ? 'This option is out of stock' : (stock <= lowStock ? 'Only ' + stock + ' left' : '');
        stockNote.classList.toggle('is-out', out);
        buyButtons.forEach(function (b) { b.disabled = out; });
        setQty(qty ? qty.value : 1);
    }

    form.querySelectorAll('.pd-option').forEach(function (btn) {
        btn.addEventListener('click', function () {
            form.querySelectorAll('.pd-option').forEach(function (b) {
                var on = b === btn;
                b.classList.toggle('is-selected', on);
                b.setAttribute('aria-pressed', on ? 'true' : 'false');
            });
            sizeInput.value = btn.dataset.sizeId;
            priceEl.textContent = btn.dataset.price;
            showStock(parseInt(btn.dataset.stock, 10));
            if (sizeError) { sizeError.hidden = true; }
            if (sizeField) { sizeField.classList.remove('has-error'); }
            var ownPhotos = media.options[btn.dataset.sizeId];
            setPhotos(ownPhotos || media.all);
            showPhotoNote(btn, !!ownPhotos);
            showDimensions(JSON.parse(btn.dataset.dims));
            if (ownSize) { ownSize.querySelector('[data-own-size-option]').value = btn.dataset.sizeId; }
            var url = new URL(window.location.href);
            url.searchParams.set('size', btn.dataset.sizeId);
            history.replaceState(null, '', url);
        });
    });

    if (counter) {
        counter.addEventListener('click', function (e) {
            var step = e.target.closest('[data-step]');
            if (step) { setQty((parseInt(qty.value, 10) || 1) + parseInt(step.dataset.step, 10)); }
        });
        qty.addEventListener('change', function () { setQty(qty.value); });
    }

    form.addEventListener('submit', function (e) {
        if (form.dataset.hasSizes === '1' && sizeInput.value === '0') {
            e.preventDefault();
            if (sizeError) { sizeError.hidden = false; }
            if (sizeField) { sizeField.classList.add('has-error'); sizeField.scrollIntoView({ block: 'center', behavior: 'smooth' }); }
        }
    });

    var desc = document.querySelector('[data-description]');
    var more = document.querySelector('[data-read-more]');
    if (desc && more && desc.scrollHeight > desc.clientHeight + 2) {
        more.hidden = false;
        more.addEventListener('click', function () {
            var open = desc.classList.toggle('is-expanded');
            more.textContent = open ? 'Read less' : 'Read more';
        });
    }
})();
</script>

<?php hm_forget_old(); require_once __DIR__ . '/layout/footer.php'; ?>
