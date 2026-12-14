<?php
// AI use: approach discussed with AI; implemented and modified by me.
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../controllers/CustomRequestController.php';

require_admin();

$controller = new CustomRequestController();
$request = $controller->getRequest((int) ($_GET['id'] ?? 0));

$pageTitle = $request ? 'Custom request ' . hm_custom_number($request) : 'Request not found';
require_once __DIR__ . '/../layout/admin_header.php';

if (!$request): ?>
    <div class="admin-page-header"><div><h1>Request not found</h1></div>
        <a class="admin-btn" href="<?php echo BASE_URL; ?>views/admin/custom_requests.php">Back to requests</a></div>
    <section class="admin-card"><p class="admin-empty">This request does not exist.</p></section>
    <?php require_once __DIR__ . '/../layout/admin_footer.php';
    return;
endif;

$requestId = (int) $request['request_id'];
$status = $request['status'];
$images = $controller->getImages($requestId);
$payments = $controller->getPayments($requestId);
$money = $controller->paymentSummary($request);
$isPickup = $request['fulfilment'] === 'pickup';
$handedOver = $isPickup ? 'collected' : 'delivered';
$canQuote = in_array($status, ['submitted', 'under_review', 'quoted'], true);
$canReject = in_array($status, ['submitted', 'under_review', 'quoted'], true);
$actionUrl = BASE_URL . 'actions/admin_custom_request_action.php';

$suggestedFee = $request['quote_delivery_fee'];
if ($suggestedFee === null && !$isPickup && $request['delivery_area_id']) {
    $area = (new DeliveryController())->getArea($request['delivery_area_id']);
    $suggestedFee = $area ? $area['delivery_fee'] : '';
}
?>

<div class="admin-page-header">
    <div>
        <h1><?php echo e($request['furniture_type']); ?> for <?php echo e($request['customer_name']); ?></h1>
        <p><?php echo e(hm_custom_number($request)); ?>, sent on <?php echo e(date('j F Y, g:i a', strtotime($request['created_at']))); ?></p>
    </div>
    <a class="admin-btn" href="<?php echo BASE_URL; ?>views/admin/custom_requests.php">Back to requests</a>
</div>

<section class="admin-card cr-next">
    <div class="cr-next-status">
        <span class="<?php echo hm_custom_status_class($status); ?>"><?php echo e(hm_custom_status_label($status)); ?></span>
        <span class="admin-muted">
            <?php
            $hints = [
                'submitted' => 'New request. Mark it as under review while you check whether it can be made, then send a quotation or reject it.',
                'under_review' => 'Check the design, materials and sizes, then send a quotation below or reject the request.',
                'quoted' => 'Waiting for the customer to accept. You can still revise the quote.',
                'awaiting_deposit' => $request['deposit_method'] === 'in_person' ? 'The customer will pay the deposit at the workshop. Record it when they do.' : 'The customer chose to pay online but has not finished paying.',
                'in_production' => 'Deposit paid. Mark it ready when the piece is finished.',
                'ready' => $money['balance_paid'] ? 'Fully paid. Complete the order once it has been ' . $handedOver . '.' : 'Waiting for the balance, online or at the workshop.',
                'completed' => 'This order is finished.',
                'declined' => 'The customer declined the quote.',
                'rejected' => 'The workshop could not make this piece. The customer was told why.',
                'cancelled' => 'This request was cancelled.',
            ];
            echo e($hints[$status] ?? '');
            ?>
        </span>
    </div>

    <div class="cr-next-actions">
        <?php if ($status === 'submitted'): ?>
            <form method="POST" action="<?php echo $actionUrl; ?>">
                <?php echo hm_csrf_field(); ?>
                <input type="hidden" name="request_id" value="<?php echo $requestId; ?>">
                <input type="hidden" name="mode" value="review">
                <button type="submit" class="admin-btn admin-btn-primary">Start review</button>
            </form>
        <?php endif; ?>
        <?php if ($money['due_stage']): ?>
            <form method="POST" action="<?php echo $actionUrl; ?>"
                  data-confirm="Record <?php echo e(hm_money($money['due_amount'])); ?> paid in person?"
                  data-confirm-text="Only do this once the money has been received at the workshop. The customer will be emailed."
                  data-confirm-button="Record payment" data-confirm-icon="question">
                <?php echo hm_csrf_field(); ?>
                <input type="hidden" name="request_id" value="<?php echo $requestId; ?>">
                <input type="hidden" name="mode" value="record_payment">
                <button type="submit" class="admin-btn admin-btn-primary">Record <?php echo $money['due_stage']; ?> paid in person (<?php echo e(hm_money($money['due_amount'])); ?>)</button>
            </form>
        <?php endif; ?>

        <?php if ($status === 'in_production'): ?>
            <form method="POST" action="<?php echo $actionUrl; ?>"
                  data-confirm="Mark as ready?" data-confirm-text="The customer will be emailed<?php echo $money['balance_paid'] ? '' : ' and asked to pay the balance'; ?>." data-confirm-button="Mark ready" data-confirm-icon="question">
                <?php echo hm_csrf_field(); ?>
                <input type="hidden" name="request_id" value="<?php echo $requestId; ?>">
                <input type="hidden" name="mode" value="ready">
                <button type="submit" class="admin-btn admin-btn-primary">Mark ready</button>
            </form>
        <?php endif; ?>

        <?php if ($status === 'ready' && $money['balance_paid']): ?>
            <form method="POST" action="<?php echo $actionUrl; ?>"
                  data-confirm="Complete this order?" data-confirm-text="Do this once the piece has been <?php echo $isPickup ? 'collected' : 'delivered'; ?>." data-confirm-button="Complete" data-confirm-icon="question">
                <?php echo hm_csrf_field(); ?>
                <input type="hidden" name="request_id" value="<?php echo $requestId; ?>">
                <input type="hidden" name="mode" value="complete">
                <button type="submit" class="admin-btn admin-btn-primary">Mark <?php echo $isPickup ? 'collected' : 'delivered'; ?> and complete</button>
            </form>
        <?php endif; ?>
    </div>
</section>

<?php if ($canQuote): ?>
    <section class="admin-card">
        <div class="admin-card-header"><h2><?php echo $status === 'quoted' ? 'Revise the quote' : 'Send a quote'; ?></h2></div>
        <form class="admin-form cr-quote-form" method="POST" action="<?php echo $actionUrl; ?>">
            <?php echo hm_csrf_field(); ?>
            <input type="hidden" name="request_id" value="<?php echo $requestId; ?>">
            <input type="hidden" name="mode" value="quote">

            <div class="form-group">
                <label for="quote_price">Price for <?php echo (int) $request['quantity'] > 1 ? 'all ' . (int) $request['quantity'] . ' pieces' : 'the piece'; ?> (GH₵)</label>
                <input type="number" id="quote_price" name="quote_price" min="1" step="0.01" required value="<?php echo e(hm_old('quote_price', $request['quote_price'] ?? '')); ?>" data-quote-price>
            </div>
            <?php if (!$isPickup): ?>
                <div class="form-group">
                    <label for="quote_delivery_fee">Delivery fee (GH₵)</label>
                    <input type="number" id="quote_delivery_fee" name="quote_delivery_fee" min="0" step="0.01" required value="<?php echo e(hm_old('quote_delivery_fee', $suggestedFee ?? '')); ?>" data-quote-fee>
                    <small class="admin-muted">Suggested from <?php echo e($request['area_name'] ?? 'the area'); ?>; adjust for large pieces.</small>
                </div>
            <?php endif; ?>
            <div class="form-group">
                <label for="quote_lead_time">Time to make</label>
                <input type="text" id="quote_lead_time" name="quote_lead_time" maxlength="60" required placeholder="e.g. 3 to 4 weeks" value="<?php echo e(hm_old('quote_lead_time', $request['quote_lead_time'] ?? '')); ?>">
            </div>
            <div class="form-group cr-wide">
                <label for="quote_notes">Note to the customer (optional)</label>
                <textarea id="quote_notes" name="quote_notes" rows="3" maxlength="2000" placeholder="Materials, finish, what is included, anything to confirm"><?php echo e(hm_old('quote_notes', $request['quote_notes'] ?? '')); ?></textarea>
            </div>
            <p class="cr-wide cr-quote-preview" data-quote-preview></p>
            <div class="form-actions cr-wide">
                <button type="submit" class="admin-btn admin-btn-primary"><?php echo $status === 'quoted' ? 'Send revised quote' : 'Send quote'; ?></button>
                <span class="admin-muted">The customer is emailed and can accept it from their account.</span>
            </div>
        </form>
    </section>
    <script <?php echo hm_nonce_attr(); ?>>
    (function () {
        var price = document.querySelector('[data-quote-price]');
        var fee = document.querySelector('[data-quote-fee]');
        var out = document.querySelector('[data-quote-preview]');
        function money(n) { return 'GH₵' + n.toLocaleString('en-GH', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); }
        function update() {
            var total = (parseFloat(price.value) || 0) + (fee ? parseFloat(fee.value) || 0 : 0);
            var deposit = Math.round(total * <?php echo HM_CUSTOM_DEPOSIT_RATE * 100; ?>) / 100;
            out.textContent = total > 0 ? 'Total ' + money(total) + ' · deposit ' + money(deposit) + ' · balance ' + money(total - deposit) : '';
        }
        price.addEventListener('input', update);
        if (fee) { fee.addEventListener('input', update); }
        update();
    })();
    </script>
<?php endif; ?>

<div class="admin-detail-grid">
    <section class="admin-card">
        <div class="admin-card-header"><h2>The request</h2></div>
        <dl class="admin-dl">
            <?php if (!empty($request['product_title'])): ?>
                <div><dt>Based on</dt><dd><a href="<?php echo BASE_URL; ?>views/single_product.php?pro_id=<?php echo (int) $request['product_id']; ?>" target="_blank" rel="noopener"><?php echo e($request['product_title']); ?></a></dd></div>
            <?php endif; ?>
            <div><dt>Piece</dt><dd><?php echo e($request['furniture_type']); ?> × <?php echo (int) $request['quantity']; ?></dd></div>
            <div><dt>Room</dt><dd><?php echo e($request['room'] ?: '—'); ?></dd></div>
            <div><dt>Size</dt><dd><?php echo e(hm_custom_dimensions($request) ?: '—'); ?></dd></div>
            <div><dt>Material</dt><dd><?php echo e($request['material'] ?: '—'); ?></dd></div>
            <div><dt>Finish</dt><dd><?php echo e($request['finish'] ?: '—'); ?></dd></div>
            <div><dt>Budget</dt><dd><?php echo e($request['budget'] ?: '—'); ?></dd></div>
            <div><dt>Needed by</dt><dd><?php echo $request['needed_by'] ? e(date('j F Y', strtotime($request['needed_by']))) : '—'; ?></dd></div>
            <div><dt>Description</dt><dd><?php echo nl2br(e($request['description'])); ?></dd></div>
        </dl>
        <?php if ($images): ?>
            <div class="cr-photos">
                <?php foreach ($images as $image): ?>
                    <?php $src = BASE_URL . 'views/custom_photo.php?id=' . (int) $image['image_id']; ?>
                    <a href="<?php echo $src; ?>" target="_blank" rel="noopener"><img src="<?php echo $src; ?>" alt="Sent by the customer" loading="lazy"></a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <div>
        <section class="admin-card">
            <div class="admin-card-header"><h2>Customer &amp; <?php echo $isPickup ? 'pickup' : 'delivery'; ?></h2></div>
            <dl class="admin-dl">
                <div><dt>Name</dt><dd><?php echo e($request['customer_name']); ?></dd></div>
                <div><dt>Email</dt><dd><a href="mailto:<?php echo e($request['customer_email']); ?>"><?php echo e($request['customer_email']); ?></a></dd></div>
                <div><dt>Phone</dt><dd><a href="tel:<?php echo e($request['contact_phone']); ?>"><?php echo e($request['contact_phone']); ?></a></dd></div>
                <div><dt>How</dt><dd><?php echo $isPickup ? 'Pickup from the workshop' : 'Delivery'; ?></dd></div>
                <?php if (!$isPickup): ?>
                    <div><dt>Area</dt><dd><?php echo e(trim(($request['area_name'] ?? '') . ', ' . ($request['area_region'] ?? ''), ', ') ?: '—'); ?></dd></div>
                    <div><dt>Address</dt><dd><?php echo e($request['delivery_address'] ?: '—'); ?></dd></div>
                <?php endif; ?>
            </dl>
        </section>

        <section class="admin-card">
            <div class="admin-card-header"><h2>Money</h2></div>
            <?php if ($request['quote_total'] === null): ?>
                <p class="admin-empty">No quote yet.</p>
            <?php else: ?>
                <dl class="admin-dl">
                    <div><dt>Price</dt><dd><?php echo e(hm_money($request['quote_price'])); ?></dd></div>
                    <?php if (!$isPickup): ?><div><dt>Delivery</dt><dd><?php echo e(hm_money($request['quote_delivery_fee'])); ?></dd></div><?php endif; ?>
                    <div><dt>Total</dt><dd><strong><?php echo e(hm_money($money['total'])); ?></strong></dd></div>
                    <div><dt>Deposit (<?php echo e($money['rate_label']); ?>)</dt><dd><?php echo e(hm_money($money['deposit'])); ?> · <?php echo $money['deposit_paid'] ? '<span class="hm-status hm-status--good">Paid</span>' : 'Not paid'; ?></dd></div>
                    <div><dt>Balance</dt><dd><?php echo e(hm_money($money['balance'])); ?> · <?php echo $money['balance_paid'] ? '<span class="hm-status hm-status--good">Paid</span>' : 'Not paid'; ?></dd></div>
                    <div><dt>Time to make</dt><dd><?php echo e($request['quote_lead_time'] ?: '—'); ?></dd></div>
                    <?php if ($request['deposit_method']): ?><div><dt>Deposit by</dt><dd><?php echo e(hm_custom_payment_method_label($request['deposit_method'])); ?></dd></div><?php endif; ?>
                </dl>
            <?php endif; ?>

            <?php if ($payments): ?>
                <h3 class="cr-subhead">Payment attempts</h3>
                <div class="admin-table-container">
                    <table class="admin-table">
                        <thead><tr><th>Stage</th><th>How</th><th>Amount</th><th>Status</th><th>Date</th></tr></thead>
                        <tbody>
                            <?php foreach ($payments as $payment): ?>
                                <tr>
                                    <td><?php echo ucfirst(e($payment['stage'])); ?></td>
                                    <?php
                                    $how = $payment['method'] === 'in_person' ? 'In person' : 'Online';
                                    if ($payment['method'] === 'online' && $payment['channel']) {
                                        $how .= ' (' . str_replace('_', ' ', $payment['channel']) . ')';
                                    }
                                    $badge = ['paid' => 'hm-status hm-status--good', 'failed' => 'hm-status hm-status--bad'][$payment['status']] ?? 'hm-status hm-status--wait';
                                    ?>
                                    <td><?php echo e($how); ?>
                                        <?php if ($payment['reference']): ?><br><small class="admin-muted"><?php echo e($payment['reference']); ?></small><?php endif; ?></td>
                                    <td><?php echo e(hm_money($payment['amount'])); ?></td>
                                    <td><span class="<?php echo $badge; ?>"><?php echo e(ucfirst($payment['status'])); ?></span></td>
                                    <td class="cr-nowrap"><?php echo e(date('j M Y', strtotime($payment['paid_at'] ?: $payment['created_at']))); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    </div>
</div>

<?php if ($canReject): ?>
    <section class="admin-card cr-cancel">
        <details>
            <summary>We can't make this piece</summary>
            <form class="admin-form" method="POST" action="<?php echo $actionUrl; ?>"
                  data-confirm="Reject this request?" data-confirm-text="The customer will be emailed the reason below." data-confirm-button="Reject request">
                <?php echo hm_csrf_field(); ?>
                <input type="hidden" name="request_id" value="<?php echo $requestId; ?>">
                <input type="hidden" name="mode" value="reject">
                <div class="form-group">
                    <label for="reject_reason">Reason, shown to the customer</label>
                    <textarea id="reject_reason" name="reject_reason" rows="2" maxlength="1000" required
                              placeholder="e.g. We can't source that wood at the moment. We could make it in mahogany instead."></textarea>
                </div>
                <button type="submit" class="admin-btn admin-btn-danger">Reject request</button>
            </form>
        </details>
    </section>
<?php endif; ?>

<?php if (!in_array($status, ['completed', 'declined', 'rejected', 'cancelled'], true)): ?>
    <section class="admin-card cr-cancel">
        <details>
            <summary>Cancel this request</summary>
            <form class="admin-form" method="POST" action="<?php echo $actionUrl; ?>"
                  data-confirm="Cancel this request?" data-confirm-text="The customer will be emailed.<?php echo $money['deposit_paid'] ? ' A deposit was paid: arrange the refund with the customer.' : ''; ?>" data-confirm-button="Cancel request">
                <?php echo hm_csrf_field(); ?>
                <input type="hidden" name="request_id" value="<?php echo $requestId; ?>">
                <input type="hidden" name="mode" value="cancel">
                <div class="form-group">
                    <label for="cancel_note">Reason, shown to the customer (optional)</label>
                    <textarea id="cancel_note" name="cancel_note" rows="2" maxlength="1000"></textarea>
                </div>
                <button type="submit" class="admin-btn admin-btn-danger">Cancel request</button>
            </form>
        </details>
    </section>
<?php elseif (in_array($status, ['cancelled', 'rejected'], true) && $request['admin_note']): ?>
    <section class="admin-card"><p><strong><?php echo $status === 'rejected' ? 'Reason given' : 'Cancellation note'; ?>:</strong> <?php echo e($request['admin_note']); ?></p></section>
<?php endif; ?>

<style>
.cr-next { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 14px; }
.cr-next-status { display: flex; flex-wrap: wrap; align-items: center; gap: 12px; }
.cr-next-actions { display: flex; flex-wrap: wrap; gap: 10px; }
.cr-next-actions form { margin: 0; }
.cr-quote-form { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 0 16px; align-items: start; }
.cr-quote-form .cr-wide { grid-column: 1 / -1; }
.cr-quote-form .form-actions { display: flex; align-items: center; gap: 14px; flex-wrap: wrap; }
.cr-quote-preview { margin: 0 0 12px; font-weight: 600; color: var(--brand-primary-deep); }
.cr-photos { display: grid; grid-template-columns: repeat(auto-fill, minmax(110px, 1fr)); gap: 10px; margin-top: 16px; }
.cr-photos img { width: 100%; aspect-ratio: 1; object-fit: cover; border-radius: 10px; border: 1px solid var(--brand-line); display: block; }
.cr-subhead { margin: 20px 0 10px; font-size: 15px; }
.cr-nowrap { white-space: nowrap; }
.cr-cancel summary { cursor: pointer; font-weight: 600; color: #A33A2B; }
.cr-cancel form { margin-top: 14px; max-width: 520px; }
@media (max-width: 800px) { .cr-quote-form { grid-template-columns: 1fr; } }
</style>

<?php
hm_forget_old();
require_once __DIR__ . '/../layout/admin_footer.php';
