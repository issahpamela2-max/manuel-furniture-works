<?php
// AI use: approach discussed with AI; implemented and modified by me.
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/ProductController.php';
require_once __DIR__ . '/../controllers/ReviewController.php';
require_once __DIR__ . '/../controllers/WishlistController.php';

$controller = new ProductController();
$shopUrl = BASE_URL . 'views/shop.php';

$homeCategories = hm_on('cats_show') ? $controller->getHomeCategories() : [];

$featured = hm_on('featured_show')
    ? array_slice($controller->getShopProducts(['origin' => 'manufactured', 'sort' => 'recommendation']), 0, max(1, (int) hm_setting('featured_count')))
    : [];
$decorCount = max(0, (int) hm_setting('decor_count'));
$decorProducts = hm_on('decor_show') && $decorCount > 0
    ? array_slice($controller->getShopProducts(['origin' => 'sourced', 'sort' => 'newest']), 0, $decorCount)
    : [];

$reviewController = new ReviewController();
$cardRatings = $reviewController->getSummaries(array_merge(array_column($featured, 'product_id'), array_column($decorProducts, 'product_id')));
$cardSaved = is_customer() ? (new WishlistController())->getProductIds(get_customer_id()) : [];
$testimonials = hm_on('reviews_show') ? $reviewController->getRecentApproved(3) : [];

$linkAttrs = function ($linkValue) {
    return 'href="' . e(hm_link($linkValue)) . '"' . (hm_link_is_external($linkValue) ? ' target="_blank" rel="noopener"' : '');
};

$pageDescription = hm_t('home_meta');
require_once __DIR__ . '/layout/header.php';
?>

<main class="hp" id="main-content">

    <section class="hp-hero">
        <img class="hp-hero-img" src="<?php echo e(hm_image('hero_image')); ?>" alt="<?php echo e(hm_t('hero_image_alt')); ?>" fetchpriority="high">
        <div class="lx-shell hp-hero-inner">
            <?php if (hm_t('hero_eyebrow') !== ''): ?><span class="hp-eyebrow"><?php echo e(hm_t('hero_eyebrow')); ?></span><?php endif; ?>
            <h1><?php echo e(hm_t('hero_heading')); ?></h1>
            <?php if (hm_t('hero_text') !== ''): ?><p><?php echo e(hm_t('hero_text')); ?></p><?php endif; ?>
            <div class="hp-hero-actions">
                <?php if (hm_t('hero_btn1_label') !== ''): ?>
                    <a class="lx-btn lx-btn--primary" <?php echo $linkAttrs(hm_setting('hero_btn1_link')); ?>><?php echo e(hm_t('hero_btn1_label')); ?></a>
                <?php endif; ?>
                <?php if (hm_t('hero_btn2_label') !== ''): ?>
                    <a class="lx-btn hp-btn-light" <?php echo $linkAttrs(hm_setting('hero_btn2_link')); ?>><?php echo e(hm_t('hero_btn2_label')); ?></a>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <?php if (hm_on('offers_show') && hm_list('home_offers')): ?>
        <div class="hp-offer">
            <div class="lx-shell">
                <?php foreach (hm_list('home_offers') as $offer): ?>
                    <a <?php echo $linkAttrs($offer['link'] ?? 'page:shop'); ?>><strong><?php echo e(hm_fill($offer['title'] ?? '')); ?></strong><span><?php echo e(hm_fill($offer['text'] ?? '')); ?></span></a>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($homeCategories): ?>
        <section class="hp-section" aria-labelledby="hp-cats-title">
            <div class="lx-shell">
                <div class="hp-head">
                    <div>
                        <span class="hp-eyebrow"><?php echo e(hm_t('cats_eyebrow')); ?></span>
                        <h2 id="hp-cats-title"><?php echo e(hm_t('cats_heading')); ?></h2>
                    </div>
                    <a class="lx-link-line" href="<?php echo $shopUrl; ?>">Shop all</a>
                </div>
                <div class="hp-cats">
                    <?php foreach ($homeCategories as $homeCat): ?>
                        <a class="hp-cat" href="<?php echo $shopUrl; ?>?cat=<?php echo (int) $homeCat['cat_id']; ?>">
                            <img src="<?php echo e(hm_category_image($homeCat)); ?>" alt="" loading="lazy">
                            <span class="hp-cat-copy">
                                <strong><?php echo e($homeCat['cat_name']); ?></strong>
                                <?php if (!empty($homeCat['cat_description'])): ?><small><?php echo e(hm_fill($homeCat['cat_description'])); ?></small><?php endif; ?>
                            </span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
    <?php endif; ?>

    <?php if (hm_on('featured_show')): ?>
        <section class="hp-section hp-featured" aria-labelledby="hp-featured-title">
            <div class="lx-shell">
                <div class="hp-head">
                    <div>
                        <span class="hp-eyebrow"><?php echo e(hm_t('featured_eyebrow')); ?></span>
                        <h2 id="hp-featured-title"><?php echo e(hm_t('featured_heading')); ?></h2>
                    </div>
                    <a class="lx-link-line" href="<?php echo $shopUrl; ?>">View all products</a>
                </div>
                <?php if ($featured): ?>
                    <div class="hp-grid">
                        <?php foreach ($featured as $card) { require __DIR__ . '/layout/product_card.php'; } ?>
                    </div>
                <?php else: ?>
                    <p class="hp-empty">New pieces are on their way. In the meantime, <a class="lx-link-line" href="<?php echo BASE_URL; ?>views/custom_request.php">ask us about a custom piece</a>.</p>
                <?php endif; ?>
            </div>
        </section>
    <?php endif; ?>

    <?php if (hm_on('custom_show')): ?>
        <section class="hp-custom" aria-labelledby="hp-custom-title">
            <div class="lx-shell hp-custom-grid">
                <div class="hp-custom-pics">
                    <img class="hp-custom-a" src="<?php echo e(hm_image('custom_image1')); ?>" alt="<?php echo e(hm_t('custom_image1_alt')); ?>" loading="lazy">
                    <img class="hp-custom-b" src="<?php echo e(hm_image('custom_image2')); ?>" alt="<?php echo e(hm_t('custom_image2_alt')); ?>" loading="lazy">
                </div>
                <div class="hp-custom-copy">
                    <span class="hp-eyebrow"><?php echo e(hm_t('custom_eyebrow')); ?></span>
                    <h2 id="hp-custom-title"><?php echo e(hm_t('custom_heading')); ?></h2>
                    <?php if (hm_t('custom_text') !== ''): ?><p><?php echo e(hm_t('custom_text')); ?></p><?php endif; ?>
                    <?php if (hm_list('home_custom_steps')): ?>
                        <ol class="hp-steps">
                            <?php foreach (hm_list('home_custom_steps') as $stepNo => $step): ?>
                                <li><b><?php echo $stepNo + 1; ?></b><span><strong><?php echo e(hm_fill($step['title'] ?? '')); ?></strong><?php echo e(hm_fill($step['text'] ?? '')); ?></span></li>
                            <?php endforeach; ?>
                        </ol>
                    <?php endif; ?>
                    <a class="lx-btn lx-btn--primary" href="<?php echo BASE_URL; ?>views/custom_request.php"><?php echo e(hm_t('custom_btn')); ?></a>
                </div>
            </div>
        </section>
    <?php endif; ?>

    <?php if (hm_on('decor_show')): ?>
        <section class="hp-section" aria-labelledby="hp-decor-title">
            <div class="lx-shell">
                <div class="hp-decor-intro">
                    <div>
                        <span class="hp-eyebrow"><?php echo e(hm_t('decor_eyebrow')); ?></span>
                        <h2 id="hp-decor-title"><?php echo e(hm_t('decor_heading')); ?></h2>
                    </div>
                    <div>
                        <?php if (hm_t('decor_text') !== ''): ?><p><?php echo e(hm_t('decor_text')); ?></p><?php endif; ?>
                        <?php if (hm_t('decor_note') !== ''): ?><p class="hp-note"><?php echo e(hm_t('decor_note')); ?></p><?php endif; ?>
                        <?php if (hm_t('decor_btn') !== ''): ?>
                            <a class="lx-btn lx-btn--primary" <?php echo $linkAttrs(hm_setting('decor_link')); ?>><?php echo e(hm_t('decor_btn')); ?></a>
                        <?php endif; ?>
                    </div>
                </div>
                <?php if ($decorProducts): ?>
                    <div class="hp-grid">
                        <?php foreach ($decorProducts as $card) { require __DIR__ . '/layout/product_card.php'; } ?>
                    </div>
                <?php endif; ?>
            </div>
        </section>
    <?php endif; ?>

    <?php if (hm_on('about_show')): ?>
        <section class="hp-section hp-about" aria-labelledby="hp-about-title">
            <div class="lx-shell hp-about-grid">
                <div class="hp-about-pic"><img src="<?php echo e(hm_image('home_about_image')); ?>" alt="<?php echo e(hm_t('home_about_image_alt')); ?>" loading="lazy"></div>
                <div>
                    <span class="hp-eyebrow"><?php echo e(hm_t('home_about_eyebrow')); ?></span>
                    <h2 id="hp-about-title"><?php echo e(hm_t('home_about_heading')); ?></h2>
                    <?php echo hm_rich('home_about_text', 3); ?>
                    <?php if (hm_t('home_about_link') !== ''): ?>
                        <a class="lx-link-line" href="<?php echo BASE_URL; ?>views/pages/about.php"><?php echo e(hm_t('home_about_link')); ?></a>
                    <?php endif; ?>
                </div>
            </div>
        </section>
    <?php endif; ?>

    <?php if (hm_on('why_show') && hm_list('home_why')): ?>
        <section class="hp-why" aria-labelledby="hp-why-title">
            <div class="lx-shell">
                <h2 id="hp-why-title" class="visually-hidden">Why shop with us</h2>
                <ul class="hp-why-list">
                    <?php foreach (hm_list('home_why') as $why): ?>
                        <li>
                            <?php echo hm_content_icon($why['icon'] ?? ''); ?>
                            <strong><?php echo e(hm_fill($why['title'] ?? '')); ?></strong>
                            <span><?php echo e(hm_fill($why['text'] ?? '')); ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </section>
    <?php endif; ?>

    <?php if ($testimonials): ?>
        <section class="hp-section hp-reviews" aria-labelledby="hp-reviews-title">
            <div class="lx-shell">
                <div class="hp-head">
                    <div>
                        <span class="hp-eyebrow"><?php echo e(hm_t('reviews_eyebrow')); ?></span>
                        <h2 id="hp-reviews-title"><?php echo e(hm_t('reviews_heading')); ?></h2>
                    </div>
                </div>
                <div class="hp-review-grid">
                    <?php foreach ($testimonials as $review): ?>
                        <figure class="hp-review">
                            <?php echo hm_stars($review['rating']); ?>
                            <blockquote><?php echo e(mb_strimwidth($review['body'], 0, 260, '...')); ?></blockquote>
                            <figcaption>
                                <strong><?php echo e(strtok(trim($review['customer_name']), ' ')); ?></strong><?php echo !empty($review['customer_city']) ? ', ' . e($review['customer_city']) : ''; ?>
                                <a href="<?php echo BASE_URL; ?>views/single_product.php?pro_id=<?php echo (int) $review['product_id']; ?>"><?php echo e($review['product_title']); ?></a>
                            </figcaption>
                        </figure>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
    <?php endif; ?>

    <?php if (hm_on('help_show')): ?>
        <section class="hp-help" aria-labelledby="hp-help-title">
            <div class="lx-shell hp-help-inner">
                <div>
                    <h2 id="hp-help-title"><?php echo e(hm_t('help_heading')); ?></h2>
                    <?php if (hm_t('help_text') !== ''): ?><p><?php echo e(hm_t('help_text')); ?></p><?php endif; ?>
                </div>
                <div class="hp-help-actions">
                    <?php if (hm_has_whatsapp()): ?>
                        <a class="lx-btn lx-btn--primary" href="<?php echo e(hm_whatsapp_url('Hello ' . HM_SITE_NAME . ', ')); ?>" target="_blank" rel="noopener">Chat on WhatsApp</a>
                    <?php endif; ?>
                    <a class="lx-btn <?php echo hm_has_whatsapp() ? 'hp-btn-outline' : 'lx-btn--primary'; ?>" href="<?php echo BASE_URL; ?>views/pages/contact.php">Contact us</a>
                </div>
            </div>
        </section>
    <?php endif; ?>

</main>

<?php require_once __DIR__ . '/layout/footer.php'; ?>
