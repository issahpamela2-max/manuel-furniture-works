<?php
// AI use: approach discussed with AI; implemented and modified by me.

require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/SubscriberController.php';

$email = (new SubscriberController())->unsubscribe($_GET['token'] ?? '');

$pageTitle = 'Newsletter';
$pageDescription = 'Unsubscribe from the ' . HM_SITE_NAME . ' newsletter.';
require_once __DIR__ . '/layout/header.php';
?>

<main class="lx-shell hm-notice-page" id="main-content">
    <?php if ($email !== false): ?>
        <h1>You have been unsubscribed</h1>
        <p>We won't send any more newsletters to <strong><?php echo e($email); ?></strong>. Order and delivery emails still reach you as usual.</p>
        <p>Changed your mind? Sign up again at the bottom of any page.</p>
    <?php else: ?>
        <h1>This link has expired</h1>
        <p>We couldn't find that subscription. If you keep receiving emails, <a class="lx-link-line" href="<?php echo BASE_URL; ?>views/pages/contact.php">contact us</a> and we'll remove you.</p>
    <?php endif; ?>
    <a class="lx-btn lx-btn--primary" href="<?php echo BASE_URL; ?>views/shop.php">Back to the shop</a>
</main>

<?php require_once __DIR__ . '/layout/footer.php'; ?>
