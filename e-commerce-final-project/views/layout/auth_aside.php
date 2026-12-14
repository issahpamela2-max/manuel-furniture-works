<?php // AI use: approach discussed with AI; implemented and modified by me. ?>
<aside class="au-aside" aria-hidden="true">
    <img src="<?php echo e(hm_image('auth_image')); ?>" alt="">
    <div class="au-aside-copy">
        <p class="au-aside-label"><?php echo e(hm_t('auth_label')); ?></p>
        <p class="au-aside-title"><?php echo e(hm_t('auth_heading')); ?></p>
        <?php if (hm_list('auth_points')): ?>
            <ul>
                <?php foreach (hm_list('auth_points') as $authPoint): ?>
                    <li><?php echo e(hm_fill($authPoint)); ?></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
</aside>
