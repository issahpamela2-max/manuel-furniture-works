<?php
// AI use: approach discussed with AI; implemented and modified by me.
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../controllers/EnquiryController.php';

require_admin();

$controller = new EnquiryController();
$filter = in_array($_GET['status'] ?? '', ['new', 'replied', 'closed'], true) ? $_GET['status'] : '';
$enquiries = $controller->getAll($filter);
$counts = $controller->countByStatus();
$openId = (int) ($_GET['open'] ?? 0);
$open = $openId ? $controller->get($openId) : false;
$tabs = ['' => 'All', 'new' => 'New', 'replied' => 'Replied', 'closed' => 'Closed'];
$labels = ['new' => 'New', 'replied' => 'Replied', 'closed' => 'Closed'];
$classes = ['new' => 'hm-status hm-status--wait', 'replied' => 'hm-status hm-status--good', 'closed' => 'hm-status'];
$actionUrl = BASE_URL . 'actions/admin_enquiry_action.php';

$pageTitle = 'Enquiries';
require_once __DIR__ . '/../layout/admin_header.php';
?>

<div class="admin-page-header">
    <div>
        <h1>Enquiries</h1>
        <p>Messages sent from the Contact page. Replies are emailed to the customer and kept here.</p>
    </div>
</div>

<?php if ($open): ?>
    <section class="admin-card eq-open">
        <div class="eq-open-head">
            <div>
                <p class="eq-meta"><span class="<?php echo $classes[$open['status']]; ?>"><?php echo e($labels[$open['status']]); ?></span> <?php echo e($open['subject']); ?> · <?php echo e(date('j F Y, g:i a', strtotime($open['created_at']))); ?></p>
                <h2><?php echo e($open['sender_name']); ?></h2>
                <p class="eq-contact">
                    <a href="mailto:<?php echo e($open['sender_email']); ?>"><?php echo e($open['sender_email']); ?></a>
                    <?php if ($open['sender_phone']): ?>
                        · <a href="tel:<?php echo e($open['sender_phone']); ?>"><?php echo e($open['sender_phone']); ?></a>
                        · <a href="https://wa.me/<?php echo e(preg_replace('/\D/', '', preg_replace('/^0/', '233', $open['sender_phone']))); ?>" target="_blank" rel="noopener">WhatsApp</a>
                    <?php endif; ?>
                    <?php echo $open['customer_id'] ? ' · Has an account' : ''; ?>
                </p>
            </div>
            <a class="admin-btn admin-btn-secondary" href="<?php echo BASE_URL; ?>views/admin/enquiries.php">Close</a>
        </div>

        <blockquote class="eq-message"><?php echo nl2br(e($open['message'])); ?></blockquote>

        <?php if ($open['reply']): ?>
            <div class="eq-reply-sent">
                <strong>Your reply, <?php echo e(date('j M Y, g:i a', strtotime($open['replied_at']))); ?></strong>
                <p><?php echo nl2br(e($open['reply'])); ?></p>
            </div>
        <?php endif; ?>

        <form class="admin-form" method="POST" action="<?php echo $actionUrl; ?>" data-ajax>
            <?php echo hm_csrf_field(); ?>
            <input type="hidden" name="mode" value="reply">
            <input type="hidden" name="message_id" value="<?php echo (int) $open['message_id']; ?>">
            <div class="hm-form-alert" role="alert" hidden></div>
            <div class="form-group">
                <label for="reply"><?php echo $open['reply'] ? 'Send another reply' : 'Reply by email'; ?></label>
                <textarea id="reply" name="reply" rows="6" maxlength="5000" required placeholder="Hello <?php echo e(strtok($open['sender_name'], ' ')); ?>, thank you for getting in touch..."></textarea>
            </div>
            <div class="eq-actions">
                <button type="submit" class="admin-btn admin-btn-primary" data-busy="Sending...">Send reply</button>
            </div>
        </form>

        <div class="eq-actions eq-actions--file">
            <?php foreach (($open['status'] === 'closed' ? ['reopen' => 'Reopen'] : ['close' => 'Mark as closed']) as $mode => $label): ?>
                <form method="POST" action="<?php echo $actionUrl; ?>">
                    <?php echo hm_csrf_field(); ?>
                    <input type="hidden" name="mode" value="<?php echo $mode; ?>">
                    <input type="hidden" name="message_id" value="<?php echo (int) $open['message_id']; ?>">
                    <button type="submit" class="admin-btn admin-btn-secondary"><?php echo $label; ?></button>
                </form>
            <?php endforeach; ?>
            <form method="POST" action="<?php echo $actionUrl; ?>" data-confirm="Delete this enquiry?" data-confirm-text="The message and any reply will be removed." data-confirm-button="Delete">
                <?php echo hm_csrf_field(); ?>
                <input type="hidden" name="mode" value="delete">
                <input type="hidden" name="message_id" value="<?php echo (int) $open['message_id']; ?>">
                <button type="submit" class="admin-btn admin-btn-danger">Delete</button>
            </form>
        </div>
    </section>
<?php endif; ?>

<nav class="admin-tabs" aria-label="Filter enquiries">
    <?php foreach ($tabs as $key => $label): ?>
        <?php $n = $key === '' ? array_sum($counts) : $counts[$key]; ?>
        <a class="<?php echo $filter === $key ? 'is-active' : ''; ?>" href="?<?php echo $key !== '' ? 'status=' . $key : ''; ?>"><?php echo e($label); ?> <b><?php echo (int) $n; ?></b></a>
    <?php endforeach; ?>
</nav>

<section class="admin-card">
    <?php if (!$enquiries): ?>
        <p class="admin-empty">No enquiries here. Messages from the Contact page will appear in this list.</p>
    <?php else: ?>
        <div class="admin-table-container">
            <table class="admin-table">
                <thead><tr><th>From</th><th>About</th><th>Message</th><th>Received</th><th>Status</th><th class="hm-num"><span class="visually-hidden">Open</span></th></tr></thead>
                <tbody>
                    <?php foreach ($enquiries as $row): ?>
                        <tr class="<?php echo $row['status'] === 'new' ? 'eq-unread' : ''; ?>">
                            <td><strong><?php echo e($row['sender_name']); ?></strong><br><small><?php echo e($row['sender_email']); ?></small></td>
                            <td><?php echo e($row['subject']); ?></td>
                            <td class="eq-snippet"><?php echo e(mb_strimwidth($row['message'], 0, 90, '...')); ?></td>
                            <td><?php echo e(date('j M Y', strtotime($row['created_at']))); ?></td>
                            <td><span class="<?php echo $classes[$row['status']]; ?>"><?php echo e($labels[$row['status']]); ?></span></td>
                            <td class="hm-num"><a class="admin-btn admin-btn-secondary" href="?open=<?php echo (int) $row['message_id']; ?><?php echo $filter ? '&status=' . $filter : ''; ?>"><?php echo $row['status'] === 'new' ? 'Reply' : 'Open'; ?></a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<style>
.eq-open-head { display: flex; justify-content: space-between; gap: 16px; align-items: flex-start; }
.eq-open-head h2 { margin: 6px 0 2px; }
.eq-meta { margin: 0; color: var(--brand-grey); font-size: 13px; display: flex; gap: 10px; align-items: center; flex-wrap: wrap; }
.eq-contact { margin: 0; font-size: 14px; }
.eq-contact a { color: var(--brand-primary-deep); }
.eq-message { margin: 18px 0; padding: 16px 18px; background: var(--brand-mist); border-left: 3px solid var(--brand-primary); border-radius: 0 10px 10px 0; line-height: 1.65; }
.eq-reply-sent { margin: 0 0 18px; padding: 14px 18px; border: 1px solid var(--brand-line); border-radius: 12px; }
.eq-reply-sent p { margin: 6px 0 0; line-height: 1.6; }
.eq-actions { display: flex; gap: 8px; flex-wrap: wrap; }
.eq-actions form { margin: 0; }
.eq-actions--file { margin-top: 14px; padding-top: 14px; border-top: 1px solid var(--brand-stone); }
.eq-unread td { font-weight: 600; }
.eq-snippet { color: var(--brand-grey); max-width: 360px; }
</style>

<?php require_once __DIR__ . '/../layout/admin_footer.php'; ?>
