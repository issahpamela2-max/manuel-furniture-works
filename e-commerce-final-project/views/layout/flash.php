<?php
// AI use: approach discussed with AI; implemented and modified by me.
$flashSuccess = $_SESSION['success'] ?? '';
$flashError = $_SESSION['error'] ?? '';
$flashInfo = $_SESSION['info'] ?? '';
unset($_SESSION['success'], $_SESSION['error'], $_SESSION['info']);
?>
<?php if ($flashSuccess !== '' || $flashError !== '' || $flashInfo !== ''): ?>
    <div
        id="hm-flash"
        hidden
        data-success="<?php echo e($flashSuccess); ?>"
        data-error="<?php echo e($flashError); ?>"
        data-info="<?php echo e($flashInfo); ?>"
    ></div>
    <noscript>
        <div class="hm-flash-fallback">
            <?php echo e(trim($flashError . ' ' . $flashSuccess . ' ' . $flashInfo)); ?>
        </div>
    </noscript>
<?php endif; ?>
