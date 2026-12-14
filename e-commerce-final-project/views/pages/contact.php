<?php
// AI use: approach discussed with AI; implemented and modified by me.
require_once __DIR__ . '/../../core/core.php';

$defaultName = is_logged_in() ? ($_SESSION['customer_name'] ?? '') : '';
$defaultEmail = is_logged_in() ? ($_SESSION['customer_email'] ?? '') : '';
$subjects = hm_list('contact_subjects');

$pageTitle = 'Contact us';
$pageDescription = hm_t('contact_meta');
require_once __DIR__ . '/../layout/header.php';
?>

<main class="cu-page" id="main-content">
    <section class="cu-hero">
        <div class="lx-shell">
            <?php if (hm_t('contact_eyebrow') !== ''): ?><span class="lx-label"><?php echo e(hm_t('contact_eyebrow')); ?></span><?php endif; ?>
            <h1><?php echo e(hm_t('contact_heading')); ?></h1>
            <?php if (hm_t('contact_intro') !== ''): ?><p><?php echo e(hm_t('contact_intro')); ?></p><?php endif; ?>
        </div>
    </section>

    <div class="lx-shell cu-grid">
        <aside class="cu-ways" aria-label="Ways to reach us">
            <?php if (hm_has_whatsapp()): ?>
            <a class="cu-way cu-way--whatsapp" href="<?php echo e(hm_whatsapp_url('Hello ' . HM_SITE_NAME . ', I have a question about ')); ?>" target="_blank" rel="noopener">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3.5a8.5 8.5 0 0 0-7.3 12.8L3.5 20.5l4.3-1.1A8.5 8.5 0 1 0 12 3.5z"/><path d="M9 8.6c.2-.4.5-.4.7-.4h.5c.2 0 .4 0 .5.4l.7 1.6c.1.2 0 .4-.1.6l-.5.6c-.1.1-.2.3 0 .5.4.7 1 1.4 1.7 1.9.6.4 1 .5 1.2.6.2 0 .3 0 .4-.2l.6-.8c.2-.2.4-.2.6-.1l1.6.8c.2.1.4.2.4.4 0 .5-.2 1.2-.8 1.5-.6.4-1.5.5-2.5.1a9 9 0 0 1-4.6-4.1c-.6-1.1-.6-2.1-.2-2.6z"/></svg>
                <span><strong>Chat on WhatsApp</strong><small>Quickest for photos and quick questions</small></span>
            </a>
            <?php endif; ?>
            <a class="cu-way" href="<?php echo e(hm_phone_href()); ?>">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6.5 3.5h3l1.5 4-2 1.3a10.5 10.5 0 0 0 6.2 6.2l1.3-2 4 1.5v3a2 2 0 0 1-2.2 2A16.5 16.5 0 0 1 4.5 5.7a2 2 0 0 1 2-2.2z"/></svg>
                <span><strong>Call us</strong><small><?php echo e(HM_CONTACT_PHONE); ?></small></span>
            </a>
            <a class="cu-way" href="mailto:<?php echo e(HM_CONTACT_EMAIL); ?>">
                <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5.5" width="18" height="13" rx="2"/><path d="M3.5 7l8.5 6 8.5-6"/></svg>
                <span><strong>Email</strong><small><?php echo hm_email_html(); ?></small></span>
            </a>
            <div class="cu-visit">
                <h2><?php echo e(hm_t('contact_visit_heading')); ?></h2>
                <p><?php echo e(HM_STUDIO_LOCATION); ?></p>
                <?php if (HM_CONTACT_HOURS !== ''): ?><p><?php echo e(HM_CONTACT_HOURS); ?></p><?php endif; ?>
                <p><a class="lx-link-line" href="<?php echo e(hm_directions_url()); ?>" target="_blank" rel="noopener">Get directions</a></p>
                <?php if (hm_t('contact_visit_note') !== ''): ?><p class="cu-note"><?php echo e(hm_t('contact_visit_note')); ?></p><?php endif; ?>
            </div>
        </aside>

        <section class="cu-form-panel" aria-labelledby="cu-form-title">
            <h2 id="cu-form-title"><?php echo e(hm_t('contact_form_heading')); ?></h2>
            <?php if (hm_t('contact_form_lead') !== ''): ?><p class="cu-form-lead"><?php echo e(hm_t('contact_form_lead')); ?></p><?php endif; ?>
            <form class="hm-form" action="<?php echo BASE_URL; ?>actions/contact_action.php" method="POST" data-ajax data-reset-on-success novalidate>
                <?php echo hm_csrf_field(); ?>
                <div class="hm-form-alert" role="alert" hidden></div>

                <div class="hm-form-row">
                    <div class="hm-field">
                        <label for="name">Your name</label>
                        <input type="text" id="name" name="name" value="<?php echo e(hm_old('name', $defaultName)); ?>" maxlength="100" autocomplete="name" required>
                        <span class="hm-field-error" data-error-for="name"></span>
                    </div>
                    <div class="hm-field">
                        <label for="email">Email address</label>
                        <input type="email" id="email" name="email" value="<?php echo e(hm_old('email', $defaultEmail)); ?>" maxlength="100" autocomplete="email" required>
                        <span class="hm-field-error" data-error-for="email"></span>
                    </div>
                </div>

                <div class="hm-form-row">
                    <div class="hm-field">
                        <label for="phone">Phone <small>(optional)</small></label>
                        <input type="tel" id="phone" name="phone" value="<?php echo e(hm_old('phone')); ?>" maxlength="20" autocomplete="tel" placeholder="024 123 4567">
                        <span class="hm-field-error" data-error-for="phone"></span>
                    </div>
                    <div class="hm-field">
                        <label for="subject">About</label>
                        <select id="subject" name="subject" required>
                            <?php foreach ($subjects as $subject): ?>
                                <option value="<?php echo e($subject); ?>" <?php echo hm_old('subject') === $subject ? 'selected' : ''; ?>><?php echo e($subject); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="hm-field">
                    <label for="message">Message</label>
                    <textarea id="message" name="message" minlength="10" maxlength="2000" rows="6" required placeholder="Tell us what you're looking for. For an order, include your order number (e.g. HM-000123)."><?php echo e(hm_old('message')); ?></textarea>
                    <span class="hm-field-error" data-error-for="message"></span>
                </div>

                <button type="submit" class="hm-button" data-busy="Sending...">Send message</button>
            </form>
            <p class="cu-custom-hint">Planning a custom piece? The <a class="lx-link-line" href="<?php echo BASE_URL; ?>views/custom_request.php">custom furniture form</a> lets you add sizes, materials and photos.</p>
        </section>
    </div>

    <?php if (hm_map_enabled()): ?>
        <section class="lx-shell cu-map" aria-label="Where to find us">
            <?php echo hm_map_block(); ?>
        </section>
    <?php endif; ?>
</main>

<?php
hm_forget_old();
require_once __DIR__ . '/../layout/footer.php';
