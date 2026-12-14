<?php
// AI use: approach discussed with AI; implemented and modified by me.
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../controllers/SubscriberController.php';

require_admin();

$subscribers = (new SubscriberController())->getAll();
$current = array_filter($subscribers, function ($row) { return $row['unsubscribed_at'] === null; });
$thisMonth = array_filter($current, function ($row) { return strtotime($row['subscribed_at']) >= strtotime('first day of this month 00:00'); });

$pageTitle = 'Newsletter';
require_once __DIR__ . '/../layout/admin_header.php';
?>

<div class="admin-page-header">
    <div>
        <h1>Newsletter</h1>
        <p>People who signed up for news and offers in the shop footer.</p>
    </div>
    <?php if ($current): ?>
        <a class="admin-btn admin-btn-primary" href="<?php echo BASE_URL; ?>actions/admin_subscriber_action.php">Download CSV</a>
    <?php endif; ?>
</div>

<div class="sub-stats">
    <section class="admin-card"><p>Subscribed</p><strong><?php echo count($current); ?></strong></section>
    <section class="admin-card"><p>New this month</p><strong><?php echo count($thisMonth); ?></strong></section>
    <section class="admin-card"><p>Unsubscribed</p><strong><?php echo count($subscribers) - count($current); ?></strong></section>
</div>

<section class="admin-card">
    <?php if (!$subscribers): ?>
        <p class="admin-empty">Nobody has subscribed yet. The sign-up form is at the bottom of every shop page.</p>
    <?php else: ?>
        <div class="admin-table-container">
            <table class="admin-table">
                <thead><tr><th>Email</th><th>Signed up</th><th>Customer account</th><th>Status</th><th class="hm-num">Actions</th></tr></thead>
                <tbody>
                    <?php foreach ($subscribers as $row): ?>
                        <tr>
                            <td><?php echo e($row['email']); ?></td>
                            <td><?php echo e(date('j M Y', strtotime($row['subscribed_at']))); ?></td>
                            <td><?php echo $row['has_account'] ? 'Yes' : 'No'; ?></td>
                            <td>
                                <?php if ($row['unsubscribed_at'] === null): ?>
                                    <span class="hm-status hm-status--good">Subscribed</span>
                                <?php else: ?>
                                    <span class="hm-status">Unsubscribed <?php echo e(date('j M Y', strtotime($row['unsubscribed_at']))); ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="hm-num">
                                <form method="POST" action="<?php echo BASE_URL; ?>actions/admin_subscriber_action.php" style="margin:0"
                                      data-confirm="Remove <?php echo e($row['email']); ?>?" data-confirm-text="Their email address will be deleted from the list." data-confirm-button="Remove">
                                    <?php echo hm_csrf_field(); ?>
                                    <input type="hidden" name="mode" value="delete">
                                    <input type="hidden" name="subscriber_id" value="<?php echo (int) $row['subscriber_id']; ?>">
                                    <button type="submit" class="admin-btn admin-btn-danger">Remove</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<style>
.sub-stats { display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; margin-bottom: 4px; }
.sub-stats .admin-card p { margin: 0; color: var(--brand-muted, #666A67); font-size: 13px; }
.sub-stats .admin-card strong { display: block; font: 600 var(--fs-h3)/1.2 var(--brand-heading); margin-top: 4px; }
@media (max-width: 640px) { .sub-stats { grid-template-columns: 1fr; } }
</style>

<?php require_once __DIR__ . '/../layout/admin_footer.php'; ?>
