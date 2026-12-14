<?php
// AI use: approach discussed with AI; implemented and modified by me.
$signoutClass = $signoutClass ?? 'hm-text-link';
?>
<form class="hm-signout-form" action="<?php echo BASE_URL; ?>logout.php" method="POST">
    <?php echo hm_csrf_field(); ?>
    <button type="submit" class="<?php echo e($signoutClass); ?>">Sign out</button>
</form>
