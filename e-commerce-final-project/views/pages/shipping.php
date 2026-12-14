<?php
// AI use: approach discussed with AI; implemented and modified by me.
require_once __DIR__ . '/../../core/core.php';
$pageTitle = 'Delivery and returns';
$pageDescription = 'How ' . HM_SITE_NAME . ' orders are delivered, and our returns and refunds.';
require_once __DIR__ . '/../layout/header.php';
?>

<main class="hm-info">
    <a class="hm-back" href="<?php echo BASE_URL; ?>index.php" data-back>Back</a>

    <h1>Delivery and returns</h1>
    <?php if (hm_t('shipping_lead') !== ''): ?><p class="hm-info-lead"><?php echo e(hm_t('shipping_lead')); ?></p><?php endif; ?>

    <?php echo hm_rich('shipping_body'); ?>
</main>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
