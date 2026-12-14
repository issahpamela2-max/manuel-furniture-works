<?php
// AI use: approach discussed with AI; implemented and modified by me.

require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../controllers/WishlistController.php';
require_once __DIR__ . '/../../controllers/ReviewController.php';
require_once __DIR__ . '/../../controllers/StockController.php';

require_customer();

$items = (new WishlistController())->getItems(get_customer_id());
$ratings = (new ReviewController())->getSummaries(array_column($items, 'product_id'));

$stock = new StockController();
foreach ($items as &$item) {
    $sizeStock = $stock->getSizeStock((int) $item['product_id']);
    $item['sold_out'] = $sizeStock ? array_sum($sizeStock) <= 0 : $stock->getAvailable((int) $item['product_id'], 0) <= 0;
}
unset($item);

$pageTitle = 'Saved pieces';
require_once __DIR__ . '/../layout/header.php';
?>

<main class="hm-account ac-shell" id="main-content">
    <?php $accountPage = 'wishlist'; require __DIR__ . '/../layout/account_menu.php'; ?>
    <div class="ac-content">

    <div class="hm-account-head">
        <div>
            <h1>Saved pieces</h1>
            <p>Pieces you have saved with the heart. Prices and stock are shown as they are today.</p>
        </div>
    </div>

    <?php if (!$items): ?>
        <section class="hm-panel ac-wish-empty">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 20.3s-7.8-4.6-8.9-10A4.9 4.9 0 0 1 12 6.6a4.9 4.9 0 0 1 8.9 3.7c-1.1 5.4-8.9 10-8.9 10z"/></svg>
            <h2>Nothing saved yet</h2>
            <p>Tap the heart on any piece to keep it here while you plan your room.</p>
            <a class="hm-button hm-button--small" href="<?php echo BASE_URL; ?>views/shop.php">Browse the collection</a>
        </section>
    <?php else: ?>
        <div class="sh-grid ac-wish-grid">
            <?php foreach ($items as $item): ?>
                <?php
                $photos = hm_product_gallery($item);
                $url = BASE_URL . 'views/single_product.php?pro_id=' . (int) $item['product_id'];
                $price = $item['from_price'] !== null ? (float) $item['from_price'] : (float) $item['product_price'];
                ?>
                <article class="sh-card" data-wish-item>
                    <a class="sh-card-media" href="<?php echo $url; ?>">
                        <?php if ($photos): ?>
                            <img src="<?php echo e($photos[0]['src']); ?>" alt="<?php echo e($item['product_title']); ?>" loading="lazy">
                        <?php else: ?>
                            <span class="sh-card-nophoto">Photo coming soon</span>
                        <?php endif; ?>
                        <?php if ($item['sold_out']): ?><span class="sh-card-flag">Sold out</span><?php endif; ?>
                    </a>
                    <?php $wishProductId = (int) $item['product_id']; $wishSaved = true; $wishClass = 'sh-card-wish'; require __DIR__ . '/../layout/wishlist_button.php'; ?>
                    <div class="sh-card-body">
                        <p class="sh-card-origin"><?php echo e($item['cat_name'] ?? ''); ?></p>
                        <h2 class="sh-card-name"><a href="<?php echo $url; ?>"><?php echo e($item['product_title']); ?></a></h2>
                        <?php echo hm_rating_line($ratings[(int) $item['product_id']] ?? null); ?>
                        <p class="sh-card-price"><?php echo $item['from_price'] !== null ? 'From ' : ''; ?><?php echo e(hm_money($price)); ?></p>
                        <a class="hm-button hm-button--small ac-wish-view" href="<?php echo $url; ?>"><?php echo $item['sold_out'] ? 'View piece' : 'Choose options &amp; buy'; ?></a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
    </div>
</main>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
