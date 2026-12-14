<?php
// AI use: approach discussed with AI; implemented and modified by me.
$ordersUrl = BASE_URL . (is_customer() ? 'views/account/orders.php' : 'views/login.php');
?>
<footer class="lx-footer">
    <div class="lx-shell">
        <?php if (hm_on('news_show')): ?>
        <section class="lx-news" aria-labelledby="lx-news-title">
            <div>
                <h2 id="lx-news-title"><?php echo e(hm_t('news_heading')); ?></h2>
                <p><?php echo e(hm_t('news_text')); ?></p>
            </div>
            <form class="lx-news-form" method="POST" action="<?php echo BASE_URL; ?>actions/subscribe_action.php" data-newsletter>
                <?php echo hm_csrf_field(); ?>
                <label class="visually-hidden" for="lx-news-email">Email address</label>
                <input type="email" id="lx-news-email" name="email" maxlength="100" required autocomplete="email" placeholder="Your email address">
                <input type="text" name="website" class="lx-news-trap" tabindex="-1" autocomplete="off" aria-hidden="true">
                <button type="submit">Subscribe</button>
            </form>
        </section>
        <?php endif; ?>

        <div class="lx-foot-cols">
            <div>
                <a class="lx-brand lx-brand--foot" href="<?php echo BASE_URL; ?>index.php">
                    <?php require __DIR__ . '/brand_mark.php'; ?>
                    <span class="lx-brand-text">
                        <?php require __DIR__ . '/brand_name.php'; ?>
                        <small><?php echo e(HM_SITE_TAGLINE); ?></small>
                    </span>
                </a>
                <p><?php echo e(hm_t('store_summary')); ?></p>
                <a href="<?php echo BASE_URL; ?>views/pages/about.php">About us</a>
                <?php
                $socialLinks = array_filter(['Facebook' => hm_setting('social_facebook'), 'Instagram' => hm_setting('social_instagram'), 'TikTok' => hm_setting('social_tiktok')]);
                ?>
                <?php if ($socialLinks): ?>
                    <p class="lx-social">
                        <?php foreach ($socialLinks as $socialName => $socialUrl): ?>
                            <a href="<?php echo e($socialUrl); ?>" target="_blank" rel="noopener"><?php echo e($socialName); ?></a>
                        <?php endforeach; ?>
                    </p>
                <?php endif; ?>
            </div>

            <div>
                <h3>Quick links</h3>
                <a href="<?php echo BASE_URL; ?>index.php">Home</a>
                <a href="<?php echo BASE_URL; ?>views/shop.php">Shop</a>
                <?php foreach ($navDivisions ?? [] as $footDivision): ?>
                    <a href="<?php echo BASE_URL; ?>views/shop.php?cat=<?php echo (int) $footDivision['cat_id']; ?>"><?php echo e($footDivision['cat_name']); ?></a>
                <?php endforeach; ?>
                <a href="<?php echo BASE_URL; ?>views/custom_request.php">Custom furniture</a>
                <a href="<?php echo BASE_URL; ?>views/pages/contact.php">Contact</a>
            </div>

            <div>
                <h3>Customer support</h3>
                <a href="<?php echo BASE_URL; ?>views/pages/faq.php">FAQs</a>
                <a href="<?php echo BASE_URL; ?>views/pages/shipping.php#delivery">Delivery information</a>
                <a href="<?php echo BASE_URL; ?>views/pages/shipping.php#returns">Returns &amp; refunds</a>
                <?php if (is_logged_in() && is_admin()): ?>
                    <a href="<?php echo BASE_URL; ?>views/admin/index.php">Dashboard</a>
                    <span class="lx-foot-item"><?php $signoutClass = 'lx-signout'; require __DIR__ . '/signout_form.php'; ?></span>
                <?php else: ?>
                    <a href="<?php echo $ordersUrl; ?>">Order tracking</a>
                    <a href="<?php echo BASE_URL; ?><?php echo is_logged_in() ? 'views/account/my_account.php' : 'views/login.php'; ?>"><?php echo is_logged_in() ? 'My account' : 'Sign in or register'; ?></a>
                <?php endif; ?>
            </div>

            <div>
                <h3>Contact us</h3>
                <span class="lx-foot-item"><?php echo e(HM_STUDIO_LOCATION); ?></span>
                <a href="<?php echo e(hm_phone_href()); ?>"><?php echo e(HM_CONTACT_PHONE); ?></a>
                <?php if (hm_has_whatsapp()): ?><a href="<?php echo e(hm_whatsapp_url()); ?>" target="_blank" rel="noopener">WhatsApp us</a><?php endif; ?>
                <a href="mailto:<?php echo e(HM_CONTACT_EMAIL); ?>"><?php echo hm_email_html(); ?></a>
                <span class="lx-foot-item lx-foot-hours"><?php echo e(HM_CONTACT_HOURS); ?></span>
            </div>
        </div>

        <div class="lx-legal">
            <span>&copy; <?php echo date('Y'); ?> <?php echo e(HM_SITE_NAME); ?>. All rights reserved.</span>
            <span class="lx-pay">We accept <?php echo e(HM_PAYMENT_METHODS); ?>.</span>
            <nav aria-label="Legal">
                <a href="<?php echo BASE_URL; ?>views/pages/privacy.php">Privacy policy</a>
                <a href="<?php echo BASE_URL; ?>views/pages/terms.php">Terms &amp; conditions</a>
            </nav>
        </div>
    </div>
</footer>

<?php if (!(is_logged_in() && is_admin()) && hm_has_whatsapp()): ?>
    <a class="hm-whatsapp" href="<?php echo e(hm_whatsapp_url('Hello ' . HM_SITE_NAME . ', ')); ?>" target="_blank" rel="noopener" aria-label="Chat with us on WhatsApp">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3.5a8.5 8.5 0 0 0-7.3 12.8L3.5 20.5l4.3-1.1A8.5 8.5 0 1 0 12 3.5z"/><path d="M9 8.6c.2-.4.5-.4.7-.4h.5c.2 0 .4 0 .5.4l.7 1.6c.1.2 0 .4-.1.6l-.5.6c-.1.1-.2.3 0 .5.4.7 1 1.4 1.7 1.9.6.4 1 .5 1.2.6.2 0 .3 0 .4-.2l.6-.8c.2-.2.4-.2.6-.1l1.6.8c.2.1.4.2.4.4 0 .5-.2 1.2-.8 1.5-.6.4-1.5.5-2.5.1a9 9 0 0 1-4.6-4.1c-.6-1.1-.6-2.1-.2-2.6z"/></svg>
        <span>Chat with us</span>
    </a>
<?php endif; ?>

<?php if (empty($_COOKIE[HM_COOKIE_NOTICE])): ?>
    <div class="hm-cookie" role="region" aria-label="Cookie notice" data-cookie-notice data-cookie-path="<?php echo e(BASE_URL); ?>" hidden>
        <p>We use a few essential cookies to keep you signed in, remember your cart for 30 days and show pieces you viewed recently. No advertising or tracking cookies. <a href="<?php echo BASE_URL; ?>views/pages/privacy.php#cookies">How we use cookies</a></p>
        <button type="button" class="lx-btn lx-btn--primary" data-cookie-ok>OK</button>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/foot_scripts.php'; ?>
</body>
</html>
