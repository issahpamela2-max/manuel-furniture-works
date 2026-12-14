<?php
// AI use: approach discussed with AI; implemented and modified by me.
require_once __DIR__ . '/../../core/core.php';

$questions = hm_list('faq_items');

$pageTitle = 'Frequently asked questions';
$pageDescription = 'Answers about ' . HM_SITE_NAME . ' products, delivery, payment and returns.';
require_once __DIR__ . '/../layout/header.php';
?>

<main class="hm-info">
    <a class="hm-back" href="<?php echo BASE_URL; ?>index.php" data-back>Back</a>

    <h1>Frequently asked questions</h1>
    <?php if (hm_setting('faq_intro') !== ''): ?><p class="hm-info-lead"><?php echo hm_format_inline(hm_t('faq_intro')); ?></p><?php endif; ?>

    <div class="hm-faq">
        <?php foreach ($questions as $item): ?>
            <?php if (trim($item['question'] ?? '') === '') { continue; } ?>
            <details>
                <summary><?php echo e(hm_fill($item['question'])); ?></summary>
                <div class="hm-rich"><?php echo hm_format($item['answer'] ?? '', 3); ?></div>
            </details>
        <?php endforeach; ?>
    </div>
</main>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
