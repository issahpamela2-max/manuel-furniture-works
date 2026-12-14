<?php
// AI use: approach discussed with AI; implemented and modified by me.
require_once __DIR__ . '/../../controllers/StockController.php';
require_once __DIR__ . '/../../controllers/ProductController.php';

$cardStock = isset($cardStock) ? $cardStock : new StockController();
$cardProducts = isset($cardProducts) ? $cardProducts : new ProductController();

$cardId = (int) $card['product_id'];
$cardUrl = BASE_URL . 'views/single_product.php?pro_id=' . $cardId;
$cardPhotos = hm_product_gallery($card);
$cardSourced = ($card['origin'] ?? '') === 'sourced';
$cardOptions = $cardProducts->getProductSizes($cardId);
$cardSizeStock = $cardOptions ? $cardStock->getSizeStock($cardId) : [];
$cardInStock = $cardOptions ? array_sum($cardSizeStock) > 0 : $cardStock->getAvailable($cardId, 0) > 0;
$cardPrices = $cardOptions ? array_map('floatval', array_column($cardOptions, 'price')) : [(float) $card['product_price']];
$cardFrom = count(array_unique($cardPrices)) > 1;
$cardAvailability = $card['availability'] ?? 'in_stock';
if (!$cardInStock) {
    $cardStatus = ['Out of stock', 'is-out'];
} elseif ($cardAvailability === 'made_to_order') {
    $cardStatus = ['Made to order' . (!empty($card['lead_time']) ? ' · ' . $card['lead_time'] : ''), 'is-order'];
} elseif ($cardAvailability === 'in_store_only') {
    $cardStatus = ['In store only', 'is-order'];
} else {
    $cardStatus = ['In stock', 'is-in'];
}
$cardCanBuy = $cardInStock && $cardAvailability !== 'in_store_only' && !(is_logged_in() && is_admin());
?>
<article class="pc-card sh-card">
    <a class="pc-media sh-card-media" href="<?php echo $cardUrl; ?>" tabindex="-1" aria-hidden="true">
        <?php if ($cardPhotos): ?>
            <img src="<?php echo e($cardPhotos[0]['src']); ?>" alt="" loading="lazy">
            <?php if (isset($cardPhotos[1])): ?><img class="sh-card-alt" src="<?php echo e($cardPhotos[1]['src']); ?>" alt="" loading="lazy"><?php endif; ?>
        <?php else: ?>
            <span class="sh-card-nophoto">Photo coming soon</span>
        <?php endif; ?>
        <span class="pc-origin<?php echo $cardSourced ? ' is-sourced' : ''; ?>"><?php echo $cardSourced ? 'Home décor' : 'Made in our workshop'; ?></span>
    </a>
    <?php $wishProductId = $cardId; $wishSaved = in_array($cardId, $cardSaved ?? [], true); $wishClass = 'sh-card-wish'; require __DIR__ . '/wishlist_button.php'; ?>
    <div class="pc-body">
        <p class="pc-cat"><?php echo e($card['cat_name'] ?? ''); ?></p>
        <h3 class="pc-name"><a href="<?php echo $cardUrl; ?>"><?php echo e($card['product_title']); ?></a></h3>
        <?php echo hm_rating_line($cardRatings[$cardId] ?? null); ?>
        <p class="pc-status <?php echo $cardStatus[1]; ?>"><?php echo e($cardStatus[0]); ?></p>
        <p class="pc-price"><?php echo $cardFrom ? '<small>From</small> ' : ''; ?><?php echo e(hm_money(min($cardPrices))); ?></p>
        <div class="pc-actions">
            <a class="pc-btn pc-btn--ghost" href="<?php echo $cardUrl; ?>">View details</a>
            <?php if ($cardCanBuy && !$cardOptions): ?>
                <form method="POST" action="<?php echo BASE_URL; ?>actions/add_to_cart_action.php" class="pc-add">
                    <?php echo hm_csrf_field(); ?>
                    <input type="hidden" name="product_id" value="<?php echo $cardId; ?>">
                    <input type="hidden" name="qty" value="1">
                    <button type="submit" class="pc-btn">Add to cart</button>
                </form>
            <?php elseif ($cardCanBuy): ?>
                <a class="pc-btn" href="<?php echo $cardUrl; ?>">Choose options</a>
            <?php endif; ?>
        </div>
        <button type="button" class="hm-compare-btn pc-compare" data-compare-id="<?php echo $cardId; ?>" data-compare-title="<?php echo e($card['product_title']); ?>" aria-pressed="false"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 4v16M17 4v16M3 8h8M13 16h8"/></svg><span data-compare-label>Compare</span></button>
    </div>
</article>
