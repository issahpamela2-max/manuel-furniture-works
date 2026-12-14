<?php
// AI use: approach discussed with AI; implemented and modified by me.

require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../controllers/OrderController.php';

require_customer();

$controller = new OrderController();
$order = $controller->getOrderForCustomer((int) ($_GET['id'] ?? 0), get_customer_id());

if (!$order) {
    hm_not_found();
}

$items = $controller->getOrderItems((int) $order['order_id']);
$status = $order['order_status'];
$steps = hm_order_steps($order);
$stepIndex = array_search($status, $steps, true);
$isPickup = hm_is_pickup($order);

$reachedAt = [];
foreach ($controller->getStatusHistory((int) $order['order_id']) as $entry) {
    $reachedAt[$entry['status']] = $reachedAt[$entry['status']] ?? $entry['changed_at'];
}

$pageTitle = 'Order ' . hm_order_number($order);
require_once __DIR__ . '/../layout/header.php';
?>

<main class="hm-account ac-shell" id="main-content">
    <?php $accountPage = 'orders'; require __DIR__ . '/../layout/account_menu.php'; ?>
    <div class="ac-content">
    <div class="hm-page-nav">
        <a class="hm-back" href="<?php echo BASE_URL; ?>views/account/orders.php">Back to my orders</a>
        <div class="hm-page-nav-links">
            <a href="<?php echo BASE_URL; ?>views/shop.php">Continue shopping</a>
        </div>
    </div>

    <div class="hm-account-head">
        <div>
            <h1>Order <?php echo e(hm_order_number($order)); ?></h1>
            <p>Placed on <?php echo e(date('j F Y', strtotime($order['order_date']))); ?></p>
        </div>
        <div class="ac-order-actions">
            <span class="<?php echo hm_order_status_class($status); ?>"><?php echo e(hm_order_status_label($status, $order)); ?></span>
            <a class="hm-button hm-button--small hm-button--outline" href="<?php echo BASE_URL; ?>views/invoice.php?id=<?php echo (int) $order['order_id']; ?>" target="_blank" rel="noopener"><?php echo $order['payment_status'] === 'paid' ? 'Receipt' : 'Invoice'; ?></a>
        </div>
    </div>

    <?php if ($stepIndex !== false): ?>
        <ol class="hm-steps" aria-label="Order progress">
            <?php foreach ($steps as $i => $step): ?>
                <li class="<?php echo $i <= $stepIndex ? 'is-done' : ''; ?>">
                    <?php echo e(hm_order_status_label($step, $order)); ?>
                    <?php if (isset($reachedAt[$step])): ?><small class="hm-step-date"><?php echo e(date('j M, g:i a', strtotime($reachedAt[$step]))); ?></small><?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ol>
    <?php endif; ?>

    <div class="hm-account-grid">
        <section class="hm-panel" aria-labelledby="items-title">
            <h2 id="items-title">Items</h2>
            <div class="hm-order-items">
                <?php foreach ($items as $item): ?>
                    <?php $image = hm_cart_image($item, (string) ($item['size_name'] ?? '')); ?>
                    <div class="hm-order-item">
                        <?php if ($image): ?>
                            <img src="<?php echo e($image); ?>" alt="">
                        <?php else: ?>
                            <span aria-hidden="true"></span>
                        <?php endif; ?>
                        <div>
                            <a class="hm-link" href="<?php echo BASE_URL; ?>views/single_product.php?pro_id=<?php echo (int) $item['product_id']; ?>"><?php echo e($item['product_title']); ?></a>
                            <small>
                                <?php echo !empty($item['size_name']) ? e(hm_option_label($item)) . ', ' : ''; ?>
                                quantity <?php echo (int) $item['qty']; ?>
                            </small>
                        </div>
                        <strong><?php echo e(hm_money((int) $item['qty'] * (float) $item['product_price'])); ?></strong>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="hm-totals">
                <div><span>Subtotal</span><span><?php echo e(hm_money($order['subtotal'])); ?></span></div>
                <?php if ((float) ($order['discount_amount'] ?? 0) > 0): ?>
                    <div><span>Discount (<?php echo e($order['promo_code']); ?>)</span><span>&minus;<?php echo e(hm_money($order['discount_amount'])); ?></span></div>
                <?php endif; ?>
                <?php if ($isPickup): ?>
                    <div><span>In-store pickup</span><span>Free</span></div>
                <?php elseif ((float) $order['delivery_fee'] > 0): ?>
                    <div><span>Delivery</span><span><?php echo e(hm_money($order['delivery_fee'])); ?></span></div>
                <?php endif; ?>
                <div class="is-total"><span>Total</span><span><?php echo e(hm_money($order['total_amount'])); ?></span></div>
            </div>
        </section>

        <section class="hm-panel" aria-labelledby="delivery-title">
            <h2 id="delivery-title"><?php echo $isPickup ? 'Pickup' : 'Delivery'; ?></h2>
            <dl class="hm-details">
                <div><dt>Name</dt><dd><?php echo e($order['delivery_name']); ?></dd></div>
                <div><dt>Phone</dt><dd><?php echo e($order['delivery_phone']); ?></dd></div>
                <?php if ($isPickup): ?>
                    <div><dt>Collect from</dt><dd>Our workshop, <?php echo e(HM_STUDIO_LOCATION); ?></dd></div>
                    <div><dt>Opening hours</dt><dd><?php echo e(HM_CONTACT_HOURS); ?></dd></div>
                <?php else: ?>
                    <?php if (!empty($order['delivery_city'])): ?>
                        <div><dt>Area</dt><dd><?php echo e($order['delivery_city']); ?></dd></div>
                    <?php endif; ?>
                    <div><dt>Address</dt><dd><?php echo e($order['delivery_address']); ?></dd></div>
                <?php endif; ?>
                <?php if (!empty($order['delivery_notes'])): ?>
                    <div><dt>Notes</dt><dd><?php echo e($order['delivery_notes']); ?></dd></div>
                <?php endif; ?>
                <?php if (!empty($order['paid_at'])): ?>
                    <div><dt>Paid</dt><dd><?php echo e(date('j F Y, g:i a', strtotime($order['paid_at']))); ?></dd></div>
                <?php endif; ?>
            </dl>
            <?php if (momo_is_order($order) && $status === 'pending'): ?>
                <p class="hm-hint" style="margin-top:16px">
                    <?php echo $order['payment_status'] === 'submitted'
                        ? 'You sent your MoMo payment details. We are checking the payment and will email your receipt.'
                        : 'Your items are reserved. Send ' . e(hm_money($order['total_amount'])) . ' by MoMo to complete this order.'; ?>
                </p>
                <p><a class="hm-button hm-button--small" href="<?php echo BASE_URL; ?>views/momo_pay.php?order_id=<?php echo (int) $order['order_id']; ?>"><?php echo $order['payment_status'] === 'submitted' ? 'See payment details' : 'Pay with MoMo'; ?></a></p>
            <?php elseif (momo_is_order($order) && $status === 'failed'): ?>
                <p class="hm-hint" style="margin-top:16px">This order closed because the MoMo payment was not received in time. The items are back on sale if you would like to order again.</p>
                <p><a class="hm-button hm-button--small" href="<?php echo BASE_URL; ?>views/shop.php">Go to the shop</a></p>
            <?php elseif ($status === 'pending' || $status === 'failed'): ?>
                <p class="hm-hint" style="margin-top:16px">This order was not paid. The items are still in your cart if you would like to try again.</p>
                <p><a class="hm-button hm-button--small" href="<?php echo BASE_URL; ?>views/cart.php">Go to cart</a></p>
            <?php endif; ?>
        </section>
    </div>
    </div>
</main>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
