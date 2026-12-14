<?php
// AI use: approach discussed with AI; implemented and modified by me.

require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/OrderController.php';

if (!is_logged_in()) {
    $_SESSION['error'] = 'Please log in to pay for your order.';
    redirect(BASE_URL . 'views/login.php');
}
require_customer();

$orderId = (int) ($_GET['order_id'] ?? 0);
$controller = new OrderController();
$order = $controller->getOrderForCustomer($orderId, get_customer_id());

if (!$order) {
    hm_not_found();
}
if (!momo_is_order($order)) {
    redirect(BASE_URL . 'views/account/order.php?id=' . $orderId);
}
if ($order['payment_status'] === 'paid') {
    redirect(BASE_URL . 'views/payment_success.php?order_id=' . $orderId);
}

$items = $controller->getOrderItems($orderId);
$number = hm_order_number($order);
$amount = hm_money($order['total_amount']);
$isOpen = $order['order_status'] === 'pending';
$isWaiting = $isOpen && $order['payment_status'] === 'pending';
$isSubmitted = $isOpen && $order['payment_status'] === 'submitted';
$holdUntil = strtotime($order['created_at']) + momo_hold_hours() * 3600;
$networks = momo_networks();
$ownNetwork = reset($networks);
$momoNumber = (string) hm_normalise_phone(MOMO_NUMBER);

$pageTitle = 'Pay by MoMo';
require_once __DIR__ . '/layout/header.php';
?>

<main class="payment-result momo-pay" id="main-content">

    <div class="hm-page-nav">
        <a class="hm-back" href="<?php echo BASE_URL; ?>views/account/order.php?id=<?php echo $orderId; ?>">View order</a>
        <div class="hm-page-nav-links">
            <a href="<?php echo BASE_URL; ?>views/shop.php">Continue shopping</a>
        </div>
    </div>

    <?php if ($isWaiting): ?>

        <p class="momo-eyebrow">Order <?php echo e($number); ?> &middot; items reserved until <?php echo e(date('j M, g:i a', $holdUntil)); ?></p>
        <h1>Send <?php echo e($amount); ?> by MoMo</h1>
        <p class="payment-lead">Pay from your own phone, then tell us the transaction ID so we can match your payment.</p>

        <div class="momo-card">
            <div class="momo-card-row">
                <span>MoMo number</span>
                <strong class="momo-number"><?php echo e(momo_number_display()); ?></strong>
                <button type="button" class="momo-copy" data-copy="<?php echo e($momoNumber); ?>">Copy</button>
            </div>
            <div class="momo-card-row">
                <span>Name shown</span>
                <strong><?php echo e(MOMO_ACCOUNT_NAME); ?></strong>
            </div>
            <div class="momo-card-row">
                <span>Network</span>
                <strong><?php echo e($ownNetwork[0]); ?></strong>
            </div>
            <div class="momo-card-row">
                <span>Amount</span>
                <strong><?php echo e($amount); ?></strong>
                <button type="button" class="momo-copy" data-copy="<?php echo e(number_format((float) $order['total_amount'], 2, '.', '')); ?>">Copy</button>
            </div>
            <div class="momo-card-row">
                <span>Reference</span>
                <strong><?php echo e($number); ?></strong>
                <button type="button" class="momo-copy" data-copy="<?php echo e($number); ?>">Copy</button>
            </div>
        </div>

        <a class="payment-btn momo-dial" href="tel:<?php echo rawurlencode($ownNetwork[1]); ?>">
            Open the <?php echo e($ownNetwork[0]); ?> menu (<?php echo e($ownNetwork[1]); ?>)
        </a>
        <p class="momo-small">On a phone this opens the dialler with <?php echo e($ownNetwork[1]); ?> ready. On a computer, dial it on your phone.</p>

        <ol class="momo-steps">
            <li><?php echo e($ownNetwork[2]); ?> On another network? Use your own network's menu: <?php
                $others = [];
                foreach (array_slice($networks, 1) as $net) {
                    $others[] = $net[0] . ' ' . $net[1];
                }
                echo e(implode(', ', $others));
            ?>.</li>
            <li>Send to <strong><?php echo e(momo_number_display()); ?></strong> and check the name shown is <strong><?php echo e(MOMO_ACCOUNT_NAME); ?></strong>.</li>
            <li>Enter exactly <strong><?php echo e($amount); ?></strong>, and <strong><?php echo e($number); ?></strong> as the reference.</li>
            <li>Confirm with your PIN <em>on your phone</em>. Never type your PIN on a website.</li>
            <li>Copy the <strong>transaction ID</strong> from the MoMo message you receive, and enter it below.</li>
        </ol>

        <form class="momo-form" method="POST" action="<?php echo BASE_URL; ?>actions/momo_submit_action.php">
            <?php echo hm_csrf_field(); ?>
            <input type="hidden" name="order_id" value="<?php echo $orderId; ?>">
            <h2>I have paid</h2>
            <div class="checkout-field">
                <label for="txn_id">Transaction ID</label>
                <input type="text" id="txn_id" name="txn_id" required minlength="6" maxlength="30"
                       inputmode="text" autocomplete="off" placeholder="For example 51234567890"
                       value="<?php echo e(hm_old('txn_id')); ?>">
                <small>In the MoMo message, after "Transaction ID" or "Financial Transaction Id".</small>
            </div>
            <div class="checkout-field">
                <label for="payer_phone">MoMo number you paid from</label>
                <input type="tel" id="payer_phone" name="payer_phone" required autocomplete="tel"
                       value="<?php echo e(hm_old('payer_phone', $order['delivery_phone'])); ?>">
            </div>
            <button type="submit" class="payment-btn">Send payment details</button>
            <p class="momo-small">We check every payment against our MoMo account, then email your receipt.</p>
        </form>

    <?php elseif ($isSubmitted): ?>

        <div class="payment-icon momo-icon" aria-hidden="true">&#8987;</div>
        <h1>We are checking your payment</h1>
        <p class="payment-lead">
            Thank you, <?php echo e(strtok((string) $order['delivery_name'], ' ')); ?>. We will match your MoMo payment
            and email your receipt as soon as it is confirmed. Your items stay reserved.
        </p>
        <div class="payment-details">
            <p><span>Order number</span><strong><?php echo e($number); ?></strong></p>
            <p><span>Amount</span><strong><?php echo e($amount); ?></strong></p>
            <p><span>Transaction ID</span><strong><?php echo e($order['momo_txn_id']); ?></strong></p>
            <p><span>Paid from</span><strong><?php echo e($order['momo_payer_phone']); ?></strong></p>
        </div>
        <p class="payment-help">Something wrong? Call us on <?php echo e(HM_CONTACT_PHONE); ?> with your order number.</p>
        <div class="payment-actions">
            <a class="payment-btn" href="<?php echo BASE_URL; ?>views/account/order.php?id=<?php echo $orderId; ?>">View order</a>
        </div>

    <?php else: ?>

        <div class="payment-icon" aria-hidden="true">&#10005;</div>
        <h1>This order is closed</h1>
        <p class="payment-lead">
            Order <?php echo e($number); ?> is <?php echo e(strtolower(hm_order_status_label($order['order_status'], $order))); ?>,
            so it can no longer be paid. If you already sent money for it, call us on <?php echo e(HM_CONTACT_PHONE); ?>.
        </p>
        <div class="payment-actions">
            <a class="payment-btn" href="<?php echo BASE_URL; ?>views/shop.php">Go to the shop</a>
        </div>

    <?php endif; ?>

    <?php if ($isOpen && $items): ?>
        <details class="momo-items">
            <summary>What you are paying for (<?php echo count($items); ?> <?php echo count($items) === 1 ? 'item' : 'items'; ?>)</summary>
            <ul>
                <?php foreach ($items as $item): ?>
                    <li>
                        <span><?php echo e($item['product_title']); ?><?php echo !empty($item['size_name']) ? ' (' . e(hm_option_label($item)) . ')' : ''; ?> &times; <?php echo (int) $item['qty']; ?></span>
                        <strong><?php echo e(hm_money((int) $item['qty'] * (float) $item['product_price'])); ?></strong>
                    </li>
                <?php endforeach; ?>
            </ul>
        </details>
    <?php endif; ?>

</main>

<script <?php echo hm_nonce_attr(); ?>>
document.querySelectorAll('[data-copy]').forEach(function (btn) {
    btn.addEventListener('click', function () {
        if (!navigator.clipboard) { return; }
        navigator.clipboard.writeText(btn.dataset.copy).then(function () {
            btn.textContent = 'Copied';
            setTimeout(function () { btn.textContent = 'Copy'; }, 1500);
        });
    });
});
</script>

<?php hm_forget_old(); require_once __DIR__ . '/layout/footer.php'; ?>
