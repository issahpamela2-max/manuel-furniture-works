<?php
// AI use: approach discussed with AI; implemented and modified by me.
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/CartController.php';

$cartController = new CartController();

block_admin_purchase();

$cartItems = $cartController->getCartItems(get_customer_id());

$subtotal = 0.0;
$pieces = 0;
foreach ($cartItems as $item) {
    $subtotal += (int) $item['qty'] * (float) $item['product_price'];
    $pieces += (int) $item['qty'];
}

$stockProblems = array_filter($cartItems, function ($item) {
    return (int) $item['qty'] > (int) $item['stock'];
});

$pageTitle = 'Your cart';
require_once __DIR__ . '/layout/header.php';
?>

<main class="ct-page" id="main-content">
    <div class="lx-shell">
        <ol class="ct-steps" aria-label="Checkout steps">
            <li class="is-current" aria-current="step"><b>1</b>Cart</li>
            <li><b>2</b>Delivery &amp; details</li>
            <li><b>3</b>Payment</li>
        </ol>

        <div class="ct-head">
            <h1>Your cart</h1>
            <?php if ($cartItems): ?><p><?php echo $pieces; ?> piece<?php echo $pieces === 1 ? '' : 's'; ?></p><?php endif; ?>
        </div>

        <?php if (!$cartItems): ?>
            <section class="ct-empty">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2.5 4h2.6l2.3 10.6a1.6 1.6 0 0 0 1.6 1.3h8.4a1.6 1.6 0 0 0 1.6-1.2L21 8H6"/><circle cx="9.5" cy="19.6" r="1.4"/><circle cx="17" cy="19.6" r="1.4"/></svg>
                <h2>Your cart is empty</h2>
                <p>Find a piece for your home, or ask our workshop to make one for you.</p>
                <div class="sh-empty-actions">
                    <a class="lx-btn lx-btn--primary" href="<?php echo BASE_URL; ?>views/shop.php">Browse the collection</a>
                    <a class="lx-btn lx-btn--ghost" href="<?php echo BASE_URL; ?>views/custom_request.php">Request a custom piece</a>
                </div>
            </section>
        <?php else: ?>
            <div class="ct-layout">
                <section class="ct-items" aria-label="Items in your cart">
                    <?php foreach ($cartItems as $item): ?>
                        <?php
                        $sizeId = (int) ($item['size_id'] ?? 0);
                        $sizeName = $item['size_name'] ?? '';
                        $line = (int) $item['p_id'] . ':' . $sizeId;
                        $qty = (int) $item['qty'];
                        $stock = (int) $item['stock'];
                        $image = hm_cart_image($item, (string) $sizeName);
                        $url = BASE_URL . 'views/single_product.php?pro_id=' . (int) $item['p_id'] . ($sizeId ? '&size=' . $sizeId : '');
                        $sourced = ($item['origin'] ?? '') === 'sourced';
                        ?>
                        <article class="ct-item">
                            <a class="ct-thumb" href="<?php echo $url; ?>" tabindex="-1" aria-hidden="true">
                                <?php if ($image): ?><img src="<?php echo hm_e($image); ?>" alt=""><?php endif; ?>
                            </a>

                            <div class="ct-info">
                                <?php if (isset($item['origin'])): ?>
                                    <p class="sh-card-origin<?php echo $sourced ? ' is-sourced' : ''; ?>"><?php echo $sourced ? 'Sourced décor' : 'Made in our workshop'; ?></p>
                                <?php endif; ?>
                                <h2><a href="<?php echo $url; ?>"><?php echo hm_e($item['product_title']); ?></a></h2>
                                <?php if ($sizeName): ?><p class="ct-option"><?php echo hm_e(hm_option_label($item)); ?></p><?php endif; ?>
                                <p class="ct-unit"><?php echo hm_money($item['product_price']); ?> each</p>
                                <?php if ($stock <= 0): ?>
                                    <p class="ct-stock is-out">Out of stock. Remove it to check out.</p>
                                <?php elseif ($qty > $stock): ?>
                                    <p class="ct-stock is-out">Only <?php echo $stock; ?> left. Lower the quantity to check out.</p>
                                <?php elseif ($stock <= HM_LOW_STOCK): ?>
                                    <p class="ct-stock">Only <?php echo $stock; ?> left</p>
                                <?php endif; ?>
                            </div>

                            <div class="ct-controls">
                                <form method="POST" action="<?php echo BASE_URL; ?>actions/update_qty_action.php" data-qty-form>
                                    <?php echo hm_csrf_field(); ?>
                                    <input type="hidden" name="line" value="<?php echo hm_e($line); ?>">
                                    <div class="pd-qty ct-qty">
                                        <button type="button" data-step="-1" aria-label="Decrease quantity" <?php echo $qty <= 1 ? 'disabled' : ''; ?>>&minus;</button>
                                        <input type="number" name="qty" value="<?php echo $qty; ?>" min="1" max="<?php echo max(1, min(99, $stock)); ?>" inputmode="numeric" aria-label="Quantity of <?php echo hm_e($item['product_title']); ?>">
                                        <button type="button" data-step="1" aria-label="Increase quantity">+</button>
                                    </div>
                                </form>
                                <p class="ct-line-total"><?php echo hm_money($qty * (float) $item['product_price']); ?></p>
                                <form method="POST" action="<?php echo BASE_URL; ?>actions/remove_from_cart_action.php">
                                    <?php echo hm_csrf_field(); ?>
                                    <input type="hidden" name="line" value="<?php echo hm_e($line); ?>">
                                    <button type="submit" class="ct-remove" aria-label="Remove <?php echo hm_e($item['product_title']); ?>">Remove</button>
                                </form>
                            </div>
                        </article>
                    <?php endforeach; ?>

                    <a class="ct-continue" href="<?php echo BASE_URL; ?>views/shop.php">&larr; Continue shopping</a>
                </section>

                <aside class="ct-summary" aria-labelledby="ct-summary-title">
                    <h2 id="ct-summary-title">Summary</h2>
                    <dl>
                        <div><dt>Items (<?php echo $pieces; ?>)</dt><dd><?php echo hm_money($subtotal); ?></dd></div>
                        <div><dt>Delivery or pickup</dt><dd class="ct-muted">Next step</dd></div>
                        <div class="ct-total"><dt>Total so far</dt><dd><?php echo hm_money($subtotal); ?></dd></div>
                    </dl>

                    <?php if ($stockProblems): ?>
                        <p class="ct-stock is-out">Some items are no longer available in the quantity in your cart.</p>
                        <span class="lx-btn lx-btn--primary ct-checkout is-disabled" aria-disabled="true">Continue to checkout</span>
                    <?php else: ?>
                        <a class="lx-btn lx-btn--primary ct-checkout" href="<?php echo BASE_URL; ?>views/checkout.php">Continue to checkout</a>
                    <?php endif; ?>

                    <ul class="pd-promise">
                        <li><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 6.5h11v9H3z"/><path d="M14 9.5h3.5l3 3v3H14"/><circle cx="7" cy="17.5" r="1.8"/><circle cx="17" cy="17.5" r="1.8"/></svg><span><strong>Delivery anywhere in Ghana</strong>Choose your area at checkout to see the fee.</span></li>
                        <li><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 10l1.5-5h13L20 10"/><path d="M5 10v9.5h14V10"/><path d="M10 19.5v-5h4v5"/></svg><span><strong>Or collect for free</strong>From our workshop in <?php echo hm_e(HM_STUDIO_LOCATION); ?>.</span></li>
                        <li><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 11V8a5 5 0 0 1 10 0v3"/><rect x="5" y="11" width="14" height="9.5" rx="2"/></svg><span><strong>Secure payment</strong>Card or mobile money through Paystack.</span></li>
                    </ul>
                </aside>
            </div>
        <?php endif; ?>
    </div>
</main>

<script <?php echo hm_nonce_attr(); ?>>
document.querySelectorAll('[data-qty-form]').forEach(function (form) {
    var input = form.querySelector('input[name="qty"]');
    form.addEventListener('click', function (e) {
        var step = e.target.closest('[data-step]');
        if (!step) { return; }
        var max = parseInt(input.max, 10) || 99;
        var next = Math.max(1, Math.min(max, (parseInt(input.value, 10) || 1) + parseInt(step.dataset.step, 10)));
        if (String(next) !== input.value) {
            input.value = next;
            form.submit();
        }
    });
    input.addEventListener('change', function () {
        input.value = Math.max(1, Math.min(99, parseInt(input.value, 10) || 1));
        form.submit();
    });
});
</script>

<?php require_once __DIR__ . '/layout/footer.php'; ?>
