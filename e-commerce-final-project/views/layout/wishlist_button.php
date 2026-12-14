<?php
// AI use: approach discussed with AI; implemented and modified by me.
if (is_logged_in() && is_admin()) {
    return;
}
$wishSaved = !empty($wishSaved);
$wishWithLabel = !empty($wishLabel);
?>
<form class="hm-wish <?php echo e($wishClass ?? ''); ?>" method="POST" action="<?php echo BASE_URL; ?>actions/wishlist_action.php" data-wishlist>
    <?php echo hm_csrf_field(); ?>
    <input type="hidden" name="product_id" value="<?php echo (int) $wishProductId; ?>">
    <button type="submit" class="hm-wish-btn<?php echo $wishSaved ? ' is-saved' : ''; ?>" aria-pressed="<?php echo $wishSaved ? 'true' : 'false'; ?>"
            aria-label="<?php echo $wishSaved ? 'Remove from wishlist' : 'Save to wishlist'; ?>" title="<?php echo $wishSaved ? 'Saved to your wishlist' : 'Save to wishlist'; ?>">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 20.3s-7.8-4.6-8.9-10A4.9 4.9 0 0 1 12 6.6a4.9 4.9 0 0 1 8.9 3.7c-1.1 5.4-8.9 10-8.9 10z"/></svg>
        <?php if ($wishWithLabel): ?><span data-wish-text><?php echo $wishSaved ? 'Saved' : 'Save'; ?></span><?php endif; ?>
    </button>
</form>
<?php unset($wishClass, $wishLabel, $wishSaved); ?>
