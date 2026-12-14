<?php
// AI use: approach discussed with AI; implemented and modified by me.
$brandWords = explode(' ', HM_SITE_NAME, 2);
?>
<span class="lx-brand-name">
    <strong><?php echo e($brandWords[0]); ?></strong>
    <?php if (isset($brandWords[1])): ?>
        <span class="lx-brand-sub"><?php echo e($brandWords[1]); ?></span>
    <?php endif; ?>
</span>
