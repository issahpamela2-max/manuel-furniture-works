<?php
// AI use: approach discussed with AI; implemented and modified by me.
require_once __DIR__ . '/../../core/core.php';

$pageTitle = 'Terms of use';
$pageDescription = 'The terms for using the ' . HM_SITE_NAME . ' website and placing orders.';
require_once __DIR__ . '/../layout/header.php';
?>

<main class="hm-info">
    <a class="hm-back" href="<?php echo BASE_URL; ?>index.php" data-back>Back</a>

    <h1>Terms of use</h1>
    <?php if (hm_t('terms_updated') !== ''): ?><p class="hm-updated">Last updated <?php echo e(hm_t('terms_updated')); ?></p><?php endif; ?>

    <?php echo hm_rich('terms_body'); ?>
</main>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
