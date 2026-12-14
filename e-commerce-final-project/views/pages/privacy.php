<?php
// AI use: approach discussed with AI; implemented and modified by me.
require_once __DIR__ . '/../../core/core.php';

$pageTitle = 'Privacy policy';
$pageDescription = 'How ' . HM_SITE_NAME . ' collects, uses and protects your personal data.';
require_once __DIR__ . '/../layout/header.php';
?>

<main class="hm-info">
    <a class="hm-back" href="<?php echo BASE_URL; ?>index.php" data-back>Back</a>

    <h1>Privacy policy</h1>
    <?php if (hm_t('privacy_updated') !== ''): ?><p class="hm-updated">Last updated <?php echo e(hm_t('privacy_updated')); ?></p><?php endif; ?>

    <?php echo hm_rich('privacy_body'); ?>
</main>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
