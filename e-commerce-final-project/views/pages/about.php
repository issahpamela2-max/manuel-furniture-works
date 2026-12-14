<?php
// AI use: approach discussed with AI; implemented and modified by me.
require_once __DIR__ . '/../../core/core.php';

$sections = hm_list('about_sections');
$pageTitle = 'About us';
$pageDescription = hm_t('about_meta');
require_once __DIR__ . '/../layout/header.php';
?>

<main class="ab-page" id="main-content">
    <section class="ab-hero">
        <div class="lx-shell ab-hero-grid">
            <div>
                <?php if (hm_t('about_eyebrow') !== ''): ?><span class="hp-eyebrow"><?php echo e(hm_t('about_eyebrow')); ?></span><?php endif; ?>
                <h1><?php echo e(hm_t('about_heading')); ?></h1>
                <?php if (hm_t('about_intro') !== ''): ?><p><?php echo e(hm_t('about_intro')); ?></p><?php endif; ?>
            </div>
            <img src="<?php echo e(hm_image('about_image')); ?>" alt="<?php echo e(hm_t('about_image_alt')); ?>">
        </div>
    </section>

    <div class="lx-shell ab-body">
        <?php foreach ($sections as $sectionNo => $section): ?>
            <?php $sectionImage = hm_image_path_url($section['image'] ?? ''); ?>
            <section class="ab-block<?php echo $sectionImage !== '' ? ' ab-block--pic' : ''; ?>">
                <span class="ab-num"><?php echo str_pad((string) ($sectionNo + 1), 2, '0', STR_PAD_LEFT); ?></span>
                <div class="hm-rich">
                    <?php if (($section['heading'] ?? '') !== ''): ?><h2><?php echo e(hm_fill($section['heading'])); ?></h2><?php endif; ?>
                    <?php echo hm_format($section['body'] ?? '', 3); ?>
                    <?php if (($section['button'] ?? '') !== ''): ?>
                        <p><a class="lx-btn lx-btn--primary" href="<?php echo e(hm_link($section['link'] ?? 'page:shop')); ?>"<?php echo hm_link_is_external($section['link'] ?? '') ? ' target="_blank" rel="noopener"' : ''; ?>><?php echo e(hm_fill($section['button'])); ?></a></p>
                    <?php endif; ?>
                </div>
                <?php if ($sectionImage !== ''): ?>
                    <img src="<?php echo e($sectionImage); ?>" alt="" loading="lazy">
                <?php endif; ?>
            </section>
        <?php endforeach; ?>

        <section class="ab-block" id="location">
            <span class="ab-num"><?php echo str_pad((string) (count($sections) + 1), 2, '0', STR_PAD_LEFT); ?></span>
            <div>
                <h2><?php echo e(hm_t('about_visit_heading')); ?></h2>
                <?php if (hm_t('about_visit_text') !== ''): ?><p><?php echo e(hm_t('about_visit_text')); ?></p><?php endif; ?>
                <dl class="ab-details">
                    <?php if (HM_CONTACT_HOURS !== ''): ?><div><dt>Opening hours</dt><dd><?php echo e(HM_CONTACT_HOURS); ?></dd></div><?php endif; ?>
                    <div><dt>Phone</dt><dd><a href="<?php echo e(hm_phone_href()); ?>"><?php echo e(HM_CONTACT_PHONE); ?></a></dd></div>
                    <?php if (hm_has_whatsapp()): ?><div><dt>WhatsApp</dt><dd><a href="<?php echo e(hm_whatsapp_url()); ?>" target="_blank" rel="noopener">Send us a message</a></dd></div><?php endif; ?>
                    <div><dt>Email</dt><dd><a href="mailto:<?php echo e(HM_CONTACT_EMAIL); ?>"><?php echo hm_email_html(); ?></a></dd></div>
                    <div><dt>Map</dt><dd><a href="<?php echo e(hm_directions_url()); ?>" target="_blank" rel="noopener">Get directions</a></dd></div>
                </dl>
                <?php echo hm_map_block('ab-map'); ?>
            </div>
        </section>

        <?php if (hm_t('about_closing') !== ''): ?><p class="ab-closing"><?php echo e(hm_t('about_closing')); ?></p><?php endif; ?>
    </div>
</main>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
