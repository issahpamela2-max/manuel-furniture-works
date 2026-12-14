<?php
// AI use: approach discussed with AI; implemented and modified by me.
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../controllers/ReviewController.php';

require_admin();

$controller = new ReviewController();
$filter = in_array($_GET['status'] ?? '', ['pending', 'approved', 'hidden'], true) ? $_GET['status'] : '';
$reviews = $controller->getAll($filter);
$counts = $controller->countByStatus();
$tabs = ['' => 'All', 'pending' => 'Waiting', 'approved' => 'Approved', 'hidden' => 'Hidden'];
$statusLabels = ['pending' => 'Waiting', 'approved' => 'Approved', 'hidden' => 'Hidden'];

$pageTitle = 'Reviews';
require_once __DIR__ . '/../layout/admin_header.php';
?>

<div class="admin-page-header">
    <div>
        <h1>Reviews</h1>
        <p>Check what customers wrote before it appears on the shop. Only customers who paid for a piece can review it.</p>
    </div>
</div>

<nav class="admin-tabs" aria-label="Filter reviews">
    <?php foreach ($tabs as $key => $label): ?>
        <?php $n = $key === '' ? array_sum($counts) : $counts[$key]; ?>
        <a class="<?php echo $filter === $key ? 'is-active' : ''; ?>" href="?<?php echo $key !== '' ? 'status=' . $key : ''; ?>" <?php echo $filter === $key ? 'aria-current="page"' : ''; ?>>
            <?php echo e($label); ?> <b><?php echo (int) $n; ?></b>
        </a>
    <?php endforeach; ?>
</nav>

<?php if (!$reviews): ?>
    <section class="admin-card">
        <p class="admin-empty"><?php echo $filter === 'pending' ? 'No reviews are waiting. Nice work.' : 'No reviews here yet. They appear once customers rate pieces they have bought.'; ?></p>
    </section>
<?php endif; ?>

<?php foreach ($reviews as $review): ?>
    <section class="admin-card rv-card">
        <div class="rv-head">
            <div>
                <p class="rv-stars" aria-label="<?php echo (int) $review['rating']; ?> out of 5 stars"><?php echo str_repeat('★', (int) $review['rating']); ?><span><?php echo str_repeat('★', 5 - (int) $review['rating']); ?></span></p>
                <h2><?php echo e($review['title'] !== '' ? $review['title'] : 'No headline'); ?></h2>
                <p class="rv-meta">
                    <a href="<?php echo BASE_URL; ?>views/single_product.php?pro_id=<?php echo (int) $review['product_id']; ?>#reviews" target="_blank" rel="noopener"><?php echo e($review['product_title']); ?></a>
                    · <?php echo e($review['customer_name']); ?> (<?php echo e($review['customer_email']); ?>)
                    · <?php echo e(date('j M Y, H:i', strtotime($review['updated_at']))); ?>
                </p>
            </div>
            <span class="hm-status<?php echo $review['status'] === 'approved' ? ' hm-status--good' : ($review['status'] === 'pending' ? ' hm-status--wait' : ''); ?>"><?php echo e($statusLabels[$review['status']]); ?></span>
        </div>

        <p class="rv-body"><?php echo nl2br(e($review['body'])); ?></p>

        <form class="rv-reply" method="POST" action="<?php echo BASE_URL; ?>actions/admin_review_action.php">
            <?php echo hm_csrf_field(); ?>
            <input type="hidden" name="mode" value="reply">
            <input type="hidden" name="review_id" value="<?php echo (int) $review['review_id']; ?>">
            <label for="reply-<?php echo (int) $review['review_id']; ?>">Public reply <small>(optional, shown under the review)</small></label>
            <textarea id="reply-<?php echo (int) $review['review_id']; ?>" name="admin_reply" rows="2" maxlength="500" placeholder="e.g. Thank you! We're glad the table fits your dining room."><?php echo e($review['admin_reply'] ?? ''); ?></textarea>
            <button type="submit" class="admin-btn admin-btn-secondary">Save reply</button>
        </form>

        <div class="rv-actions">
            <?php foreach (['approved' => ['Approve', 'admin-btn-primary'], 'hidden' => ['Hide', 'admin-btn-secondary']] as $mode => [$label, $class]): ?>
                <?php if ($review['status'] !== $mode): ?>
                    <form method="POST" action="<?php echo BASE_URL; ?>actions/admin_review_action.php">
                        <?php echo hm_csrf_field(); ?>
                        <input type="hidden" name="mode" value="<?php echo $mode; ?>">
                        <input type="hidden" name="review_id" value="<?php echo (int) $review['review_id']; ?>">
                        <button type="submit" class="admin-btn <?php echo $class; ?>"><?php echo $label; ?></button>
                    </form>
                <?php endif; ?>
            <?php endforeach; ?>
            <form method="POST" action="<?php echo BASE_URL; ?>actions/admin_review_action.php"
                  data-confirm="Delete this review?" data-confirm-text="The customer will be able to write a new one." data-confirm-button="Delete">
                <?php echo hm_csrf_field(); ?>
                <input type="hidden" name="mode" value="delete">
                <input type="hidden" name="review_id" value="<?php echo (int) $review['review_id']; ?>">
                <button type="submit" class="admin-btn admin-btn-danger">Delete</button>
            </form>
        </div>
    </section>
<?php endforeach; ?>

<?php require_once __DIR__ . '/../layout/admin_footer.php'; ?>
