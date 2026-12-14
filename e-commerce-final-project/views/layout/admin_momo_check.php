<?php
// AI use: approach discussed with AI; implemented and modified by me.
if (!isset($momoOrder)) {
    http_response_code(404);
    exit;
}
$momoSubmitted = $momoOrder['payment_status'] === 'submitted';
?>
<div class="momo-admin-row">
    <dl class="momo-admin-facts">
        <div><dt>Order</dt><dd><a href="<?php echo BASE_URL; ?>views/admin/order_view.php?id=<?php echo (int) $momoOrder['order_id']; ?>"><?php echo e(hm_order_number($momoOrder)); ?></a></dd></div>
        <div><dt>Amount</dt><dd><strong><?php echo e(hm_money($momoOrder['total_amount'])); ?></strong></dd></div>
        <div><dt>Transaction ID</dt><dd><?php echo $momoSubmitted ? '<code>' . e($momoOrder['momo_txn_id']) . '</code>' : '<span class="admin-muted">Not sent yet</span>'; ?></dd></div>
        <div><dt>Paid from</dt><dd><?php echo $momoSubmitted ? e($momoOrder['momo_payer_phone']) : '<span class="admin-muted">&ndash;</span>'; ?></dd></div>
        <?php if ($momoSubmitted && !empty($momoOrder['momo_submitted_at'])): ?>
            <div><dt>Sent</dt><dd><?php echo e(date('j M, g:i a', strtotime($momoOrder['momo_submitted_at']))); ?></dd></div>
        <?php endif; ?>
    </dl>
    <div class="momo-admin-buttons">
        <form method="POST" action="<?php echo BASE_URL; ?>actions/momo_admin_action.php"
              data-confirm="Confirm <?php echo e(hm_money($momoOrder['total_amount'])); ?> arrived?"
              data-confirm-text="Only confirm once you have seen this payment in the MoMo messages on <?php echo e(momo_number_display()); ?>. The order becomes paid and the customer gets their receipt."
              data-confirm-button="Yes, it arrived" data-confirm-icon="question">
            <?php echo hm_csrf_field(); ?>
            <input type="hidden" name="order_id" value="<?php echo (int) $momoOrder['order_id']; ?>">
            <input type="hidden" name="do" value="confirm">
            <input type="hidden" name="back" value="<?php echo e($momoBack); ?>">
            <button type="submit" class="admin-btn admin-btn-primary">Confirm payment received</button>
        </form>
        <?php if ($momoSubmitted): ?>
            <form method="POST" action="<?php echo BASE_URL; ?>actions/momo_admin_action.php"
                  data-confirm="Payment not received?"
                  data-confirm-text="The customer is emailed and asked to check their details. The items stay reserved until the order closes."
                  data-confirm-button="Not received">
                <?php echo hm_csrf_field(); ?>
                <input type="hidden" name="order_id" value="<?php echo (int) $momoOrder['order_id']; ?>">
                <input type="hidden" name="do" value="reject">
                <input type="hidden" name="back" value="<?php echo e($momoBack); ?>">
                <button type="submit" class="admin-btn admin-btn-danger">Not received</button>
            </form>
        <?php endif; ?>
    </div>
</div>
