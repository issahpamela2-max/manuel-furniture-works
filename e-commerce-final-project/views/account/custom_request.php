<?php
// AI use: approach discussed with AI; implemented and modified by me.

require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../controllers/CustomRequestController.php';

require_customer();

$controller = new CustomRequestController();
$request = $controller->getRequestForCustomer((int) ($_GET['id'] ?? 0), get_customer_id());

if (!$request) {
    hm_not_found();
}

$requestId = (int) $request['request_id'];
$status = $request['status'];
$images = $controller->getImages($requestId);
$money = $controller->paymentSummary($request);
$paidPayments = array_filter($controller->getPayments($requestId), function ($p) { return $p['status'] === 'paid'; });
$isPickup = $request['fulfilment'] === 'pickup';
$stepIndex = array_search($status, HM_CUSTOM_STEPS, true);
$actionUrl = BASE_URL . 'actions/custom_quote_action.php';

$pageTitle = 'Custom request ' . hm_custom_number($request);
require_once __DIR__ . '/../layout/header.php';
?>

<main class="hm-account ac-shell" id="main-content">
    <?php $accountPage = 'custom'; require __DIR__ . '/../layout/account_menu.php'; ?>
    <div class="ac-content">
    <div class="hm-page-nav">
        <a class="hm-back" href="<?php echo BASE_URL; ?>views/account/custom_requests.php">Back to my custom requests</a>
    </div>

    <div class="hm-account-head">
        <div>
            <h1><?php echo e($request['furniture_type']); ?></h1>
            <p>Request <?php echo e(hm_custom_number($request)); ?>, sent on <?php echo e(date('j F Y', strtotime($request['created_at']))); ?></p>
        </div>
        <span class="<?php echo hm_custom_status_class($status); ?>"><?php echo e(hm_custom_status_label($status)); ?></span>
    </div>

    <?php if ($stepIndex !== false): ?>
        <ol class="hm-steps" aria-label="Progress">
            <?php foreach (HM_CUSTOM_STEPS as $i => $step): ?>
                <li class="<?php echo $i <= $stepIndex ? 'is-done' : ''; ?>"><?php echo e(hm_custom_status_label($step)); ?></li>
            <?php endforeach; ?>
        </ol>
    <?php endif; ?>

    <div class="hm-account-grid cr-detail">
        <section class="hm-panel" aria-labelledby="quote-title">
            <h2 id="quote-title"><?php echo $request['quote_total'] !== null ? 'Your quote' : 'Quote'; ?></h2>

            <?php if ($status === 'submitted'): ?>
                <p>Thank you. Our workshop team will review your request to check the design, materials and sizes. If we can make it, we will email you a quotation, usually <?php echo e(hm_t('quote_time')); ?>.</p>
                <p class="hm-hint">We may call you on <?php echo e($request['contact_phone']); ?> if we have questions.</p>

            <?php elseif ($status === 'under_review'): ?>
                <p>Our workshop team is reviewing your request now. We will email you a quotation, or contact you if we need more details.</p>
                <p class="hm-hint">We may call you on <?php echo e($request['contact_phone']); ?> if we have questions.</p>

            <?php elseif (in_array($status, ['declined', 'rejected', 'cancelled'], true)): ?>
                <p><?php echo ['declined' => 'You declined this quote.', 'rejected' => 'After reviewing your request, our workshop is not able to make this piece as described.', 'cancelled' => 'This request was cancelled.'][$status]; ?></p>
                <?php if (in_array($status, ['cancelled', 'rejected'], true) && !empty($request['admin_note'])): ?>
                    <p class="hm-hint"><?php echo e($request['admin_note']); ?></p>
                <?php endif; ?>
                <?php if ($status === 'cancelled' && $money['deposit_paid']): ?>
                    <p class="hm-hint">You paid a deposit. We will contact you about your refund.</p>
                <?php endif; ?>
                <p><a class="hm-button hm-button--small" href="<?php echo BASE_URL; ?>views/custom_request.php">Send a new request</a></p>
            <?php endif; ?>

            <?php if ($request['quote_total'] !== null && !in_array($status, ['submitted', 'under_review'], true)): ?>
                <div class="hm-totals cr-quote">
                    <div><span>Price<?php echo (int) $request['quantity'] > 1 ? ' (' . (int) $request['quantity'] . ' pieces)' : ''; ?></span><span><?php echo e(hm_money($request['quote_price'])); ?></span></div>
                    <div><span><?php echo $isPickup ? 'Pickup from the workshop' : 'Delivery'; ?></span><span><?php echo $isPickup ? 'Free' : e(hm_money($request['quote_delivery_fee'])); ?></span></div>
                    <div class="is-total"><span>Total</span><span><?php echo e(hm_money($money['total'])); ?></span></div>
                    <div><span>Deposit to start (<?php echo e($money['rate_label']); ?>)<?php echo $money['deposit_paid'] ? ' ✓ paid' : ''; ?></span><span><?php echo e(hm_money($money['deposit'])); ?></span></div>
                    <div><span>Balance when ready<?php echo $money['balance_paid'] ? ' ✓ paid' : ''; ?></span><span><?php echo e(hm_money($money['balance'])); ?></span></div>
                </div>
                <?php if (!empty($request['quote_lead_time'])): ?>
                    <p class="cr-lead"><strong>Time to make:</strong> <?php echo e($request['quote_lead_time']); ?>, from when we receive the deposit.</p>
                <?php endif; ?>
                <?php if (!empty($request['quote_notes'])): ?>
                    <div class="cr-note"><strong>Note from the workshop</strong><p><?php echo nl2br(e($request['quote_notes'])); ?></p></div>
                <?php endif; ?>
            <?php endif; ?>

            <?php if ($status === 'quoted'): ?>
                <form class="cr-accept" method="POST" action="<?php echo $actionUrl; ?>">
                    <?php echo hm_csrf_field(); ?>
                    <input type="hidden" name="request_id" value="<?php echo $requestId; ?>">
                    <input type="hidden" name="mode" value="accept">
                    <fieldset class="checkout-choice cr-pay-choice">
                        <legend><h3>Accept and pay the <?php echo e(hm_money($money['deposit'])); ?> deposit</h3></legend>
                        <label class="checkout-option">
                            <input type="radio" name="method" value="online" checked>
                            <span><strong>Pay online now</strong><small>Card or mobile money (MTN, Telecel, AirtelTigo) through Paystack.</small></span>
                        </label>
                        <label class="checkout-option">
                            <input type="radio" name="method" value="in_person">
                            <span><strong>Pay in person</strong><small>At our workshop in <?php echo e(HM_STUDIO_LOCATION); ?>.</small></span>
                        </label>
                    </fieldset>
                    <button type="submit" class="hm-button">Accept quote</button>
                </form>
                <form class="cr-decline" method="POST" action="<?php echo $actionUrl; ?>"
                      data-confirm="Decline this quote?" data-confirm-text="We will let the workshop know. You can send a new request at any time." data-confirm-button="Decline quote">
                    <?php echo hm_csrf_field(); ?>
                    <input type="hidden" name="request_id" value="<?php echo $requestId; ?>">
                    <input type="hidden" name="mode" value="decline">
                    <button type="submit" class="hm-link cr-text-button">Decline the quote</button>
                </form>

            <?php elseif ($money['due_stage']): ?>
                <div class="cr-due">
                    <p class="cr-due-label"><?php echo $money['due_stage'] === 'deposit' ? 'Deposit due to start production' : 'Your piece is ready. Balance due'; ?></p>
                    <p class="cr-due-amount"><?php echo e(hm_money($money['due_amount'])); ?></p>

                    <?php if ($money['due_stage'] === 'deposit' && $request['deposit_method'] === 'in_person'): ?>
                        <p>You chose to pay at the workshop: <?php echo e(HM_STUDIO_LOCATION); ?>, <?php echo e(HM_CONTACT_HOURS); ?>. Production starts once it's paid.</p>
                    <?php else: ?>
                        <p>Pay online with card or mobile money, or in person at the workshop (<?php echo e(HM_STUDIO_LOCATION); ?>, <?php echo e(HM_CONTACT_HOURS); ?>).</p>
                    <?php endif; ?>

                    <form method="POST" action="<?php echo $actionUrl; ?>">
                        <?php echo hm_csrf_field(); ?>
                        <input type="hidden" name="request_id" value="<?php echo $requestId; ?>">
                        <input type="hidden" name="mode" value="pay">
                        <button type="submit" class="hm-button" <?php echo paystack_is_configured() ? '' : 'disabled'; ?>>
                            Pay <?php echo e(hm_money($money['due_amount'])); ?> online
                        </button>
                    </form>
                    <?php if ($money['due_stage'] === 'deposit' && $request['deposit_method'] !== 'in_person'): ?>
                        <form method="POST" action="<?php echo $actionUrl; ?>">
                            <?php echo hm_csrf_field(); ?>
                            <input type="hidden" name="request_id" value="<?php echo $requestId; ?>">
                            <input type="hidden" name="mode" value="accept">
                            <input type="hidden" name="method" value="in_person">
                            <button type="submit" class="hm-link cr-text-button">I'll pay at the workshop instead</button>
                        </form>
                    <?php endif; ?>
                </div>

            <?php elseif ($status === 'in_production'): ?>
                <p class="cr-state">Your deposit is paid and our craftsmen are making your piece. We'll email you as soon as it's ready.</p>
            <?php elseif ($status === 'ready'): ?>
                <p class="cr-state">Fully paid. <?php echo $isPickup ? 'Collect it from our workshop: ' . e(HM_STUDIO_LOCATION) . ', ' . e(HM_CONTACT_HOURS) . '.' : 'We will call you to arrange delivery.'; ?></p>
            <?php elseif ($status === 'completed'): ?>
                <p class="cr-state">Completed. Thank you for choosing <?php echo e(HM_SITE_NAME); ?>, and enjoy your new piece!</p>
            <?php endif; ?>

            <?php if ($paidPayments): ?>
                <h3 class="cr-subhead">Payments</h3>
                <ul class="cr-payments">
                    <?php foreach ($paidPayments as $payment): ?>
                        <li>
                            <span><?php echo $payment['stage'] === 'deposit' ? 'Deposit' : 'Balance'; ?> · <?php echo e(hm_custom_payment_method_label($payment['method'])); ?><?php echo $payment['channel'] ? ' (' . e(str_replace('_', ' ', $payment['channel'])) . ')' : ''; ?></span>
                            <span><?php echo e(hm_money($payment['amount'])); ?> · <?php echo e(date('j M Y', strtotime($payment['paid_at']))); ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>

        <section class="hm-panel" aria-labelledby="request-title">
            <h2 id="request-title">What you asked for</h2>
            <dl class="hm-details">
                <?php if (!empty($request['product_title'])): ?>
                    <div><dt>Based on</dt><dd><a class="hm-link" href="<?php echo BASE_URL; ?>views/single_product.php?pro_id=<?php echo (int) $request['product_id']; ?>"><?php echo e($request['product_title']); ?></a></dd></div>
                <?php endif; ?>
                <div><dt>Piece</dt><dd><?php echo e($request['furniture_type']); ?><?php echo (int) $request['quantity'] > 1 ? ' × ' . (int) $request['quantity'] : ''; ?></dd></div>
                <?php if ($request['room']): ?><div><dt>Room</dt><dd><?php echo e($request['room']); ?></dd></div><?php endif; ?>
                <?php if (hm_custom_dimensions($request) !== ''): ?><div><dt>Size</dt><dd><?php echo e(hm_custom_dimensions($request)); ?></dd></div><?php endif; ?>
                <?php if ($request['material']): ?><div><dt>Material</dt><dd><?php echo e($request['material']); ?></dd></div><?php endif; ?>
                <?php if ($request['finish']): ?><div><dt>Finish</dt><dd><?php echo e($request['finish']); ?></dd></div><?php endif; ?>
                <?php if ($request['budget']): ?><div><dt>Budget</dt><dd><?php echo e($request['budget']); ?></dd></div><?php endif; ?>
                <?php if ($request['needed_by']): ?><div><dt>Needed by</dt><dd><?php echo e(date('j F Y', strtotime($request['needed_by']))); ?></dd></div><?php endif; ?>
                <div><dt>Get it by</dt><dd><?php echo $isPickup ? 'Pickup from the workshop' : 'Delivery to ' . e(trim(($request['area_name'] ?? '') . ', ' . ($request['delivery_address'] ?? ''), ', ')); ?></dd></div>
                <div><dt>Phone</dt><dd><?php echo e($request['contact_phone']); ?></dd></div>
            </dl>
            <h3 class="cr-subhead">Description</h3>
            <p class="cr-description"><?php echo nl2br(e($request['description'])); ?></p>

            <?php if ($images): ?>
                <h3 class="cr-subhead">Your photos</h3>
                <div class="cr-photos">
                    <?php foreach ($images as $image): ?>
                        <?php $src = BASE_URL . 'views/custom_photo.php?id=' . (int) $image['image_id']; ?>
                        <a href="<?php echo $src; ?>" target="_blank" rel="noopener"><img src="<?php echo $src; ?>" alt="Photo you sent with this request" loading="lazy"></a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </div>
    </div>
</main>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
