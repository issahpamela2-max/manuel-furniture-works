<?php
// AI use: approach discussed with AI; implemented and modified by me.
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/CartController.php';
require_once __DIR__ . '/../controllers/CustomerController.php';
require_once __DIR__ . '/../controllers/DeliveryController.php';

if (!is_logged_in()) {
    $_SESSION['info'] = 'Please sign in or create an account to check out. Your cart is saved.';
    $_SESSION['redirect_after_login'] = BASE_URL . 'views/checkout.php';
    redirect(BASE_URL . 'views/login.php');
}

block_admin_purchase();

$customerId = get_customer_id();

$cartController = new CartController();
$customerController = new CustomerController();

$cartItems = $cartController->getCartItems($customerId);
$customer = $customerController->getCustomer($customerId);

if (empty($cartItems)) {
    $_SESSION['error'] = 'Your cart is empty. Add a product before checking out.';
    redirect(BASE_URL . 'views/cart.php');
}

if (!$customer) {
    hm_force_sign_out('We could not find your account. Please sign in again.');
}

if ($cartController->stockProblems($customerId)) {
    $_SESSION['error'] = 'Some items in your cart are no longer available in that quantity. Please update your cart.';
    redirect(BASE_URL . 'views/cart.php');
}

$subtotal = 0.0;

foreach ($cartItems as $item) {
    $subtotal += (int) $item['qty'] * (float) $item['product_price'];
}

$areasByRegion = (new DeliveryController())->getAreasByRegion();
$hasAreas = !empty($areasByRegion);
$fulfilment = hm_old('fulfilment', $hasAreas ? 'delivery' : 'pickup') === 'pickup' ? 'pickup' : 'delivery';
$chosenAreaId = (int) hm_old('delivery_area_id', 0);

$deliveryFee = 0.0;
if ($fulfilment === 'delivery') {
    foreach ($areasByRegion as $areas) {
        foreach ($areas as $area) {
            if ((int) $area['area_id'] === $chosenAreaId) {
                $deliveryFee = (float) $area['delivery_fee'];
            }
        }
    }
}
$total = $subtotal + $deliveryFee;

$paystackReady = paystack_is_configured();
$momoReady = momo_is_enabled();
$canPay = $paystackReady || $momoReady;
$payMethod = hm_old('payment_method', $paystackReady ? 'paystack' : 'momo');
if (($payMethod === 'momo' && !$momoReady) || ($payMethod !== 'momo' && !$paystackReady)) {
    $payMethod = $momoReady && !$paystackReady ? 'momo' : 'paystack';
}

$pageTitle = 'Checkout';
require_once __DIR__ . '/layout/header.php';
?>

<main class="shop-page checkout-page">

    <ol class="ct-steps" aria-label="Checkout steps">
        <li class="is-done"><b>&#10003;</b><a href="<?php echo BASE_URL; ?>views/cart.php">Cart</a></li>
        <li class="is-current" aria-current="step"><b>2</b>Delivery &amp; details</li>
        <li><b>3</b>Payment</li>
    </ol>

    <div class="checkout-heading">
        <div>
            <h1>Checkout</h1>
            <p>Choose delivery or in-store pickup, confirm your details and pay securely<?php echo $momoReady ? ' with Paystack or MoMo' : ' with Paystack'; ?>.</p>
        </div>
    </div>

    <?php if (!$canPay): ?>
        <div class="checkout-warning">
            Paystack test keys are not configured yet. Add your test keys to
            <code>core/paystack_config.php</code> to enable payment.
        </div>
    <?php endif; ?>

    <div class="checkout-grid">

        <section class="checkout-form-panel surface-panel">
            <form
                class="checkout-form"
                id="checkout-form"
                action="<?php echo BASE_URL; ?>actions/process_payment_action.php"
                method="POST"
                data-checkout
                data-subtotal="<?php echo e(number_format($subtotal, 2, '.', '')); ?>"
            >
                <?php echo hm_csrf_field(); ?>

                <fieldset class="checkout-choice">
                    <legend><h2>How would you like to get your order?</h2></legend>

                    <label class="checkout-option">
                        <input type="radio" name="fulfilment" value="delivery" <?php echo $fulfilment === 'delivery' ? 'checked' : ''; ?> <?php echo $hasAreas ? '' : 'disabled'; ?> data-fulfilment>
                        <span>
                            <strong>Delivery</strong>
                            <small><?php echo $hasAreas ? 'To your door anywhere in Ghana. The fee depends on your area.' : 'Delivery is not available at the moment.'; ?></small>
                        </span>
                    </label>

                    <label class="checkout-option">
                        <input type="radio" name="fulfilment" value="pickup" <?php echo $fulfilment === 'pickup' ? 'checked' : ''; ?> data-fulfilment>
                        <span>
                            <strong>In-store pickup <em>Free</em></strong>
                            <small>Collect from our workshop in <?php echo e(HM_STUDIO_LOCATION); ?>. We'll email you when it's ready.</small>
                        </span>
                    </label>
                </fieldset>

                <div class="checkout-field" data-delivery-only>
                    <label for="delivery_area_id">Delivery area</label>
                    <select id="delivery_area_id" name="delivery_area_id" data-required-message="Choose your delivery area." data-area <?php echo $fulfilment === 'delivery' ? 'required' : ''; ?>>
                        <option value="">Choose your area</option>
                        <?php foreach ($areasByRegion as $region => $areas): ?>
                            <optgroup label="<?php echo e($region); ?>">
                                <?php foreach ($areas as $area): ?>
                                    <option
                                        value="<?php echo (int) $area['area_id']; ?>"
                                        data-fee="<?php echo e(number_format((float) $area['delivery_fee'], 2, '.', '')); ?>"
                                        <?php echo (int) $area['area_id'] === $chosenAreaId ? 'selected' : ''; ?>
                                    ><?php echo e($area['area_name'] . ' · ' . hm_money($area['delivery_fee']) . (!empty($area['delivery_days']) ? ' · ' . $area['delivery_days'] : '')); ?></option>
                                <?php endforeach; ?>
                            </optgroup>
                        <?php endforeach; ?>
                    </select>
                    <small>Large furniture is delivered by our own team or a trusted partner, who will call before arriving.</small>
                </div>

                <div class="checkout-pickup-note" data-pickup-only>
                    <strong>Pickup from our workshop</strong>
                    <span><?php echo e(HM_STUDIO_LOCATION); ?></span>
                    <span><?php echo e(HM_CONTACT_HOURS); ?></span>
                    <span>Bring your order number. Someone else can collect it if you put their name below.</span>
                </div>

                <h2 class="checkout-subhead">Your details</h2>
                <div class="checkout-field">
                    <label for="delivery_name">Full name</label>
                    <input
                        type="text"
                        id="delivery_name"
                        name="delivery_name"
                        value="<?php echo e(hm_old('delivery_name', $customer['customer_name'])); ?>"
                        autocomplete="name"
                        required
                    >
                </div>

                <div class="checkout-field">
                    <label for="delivery_email">Email address</label>
                    <input
                        type="email"
                        id="delivery_email"
                        value="<?php echo htmlspecialchars($customer['customer_email']); ?>"
                        readonly
                    >
                    <small>We send your receipt to this address.</small>
                </div>

                <div class="checkout-field">
                    <label for="delivery_phone">Phone number</label>
                    <input
                        type="tel"
                        id="delivery_phone"
                        name="delivery_phone"
                        value="<?php echo e(hm_old('delivery_phone', $customer['customer_contact'])); ?>"
                        autocomplete="tel"
                        placeholder="024 123 4567"
                        required
                    >
                    <small>We call this number about your order<span data-delivery-only> and when the delivery arrives</span>.</small>
                </div>

                <div class="checkout-field" data-delivery-only>
                    <label for="delivery_address">Delivery address</label>
                    <textarea
                        id="delivery_address"
                        name="delivery_address"
                        placeholder="Town, house number, street and a nearby landmark"
                        autocomplete="street-address"
                        maxlength="255"
                        data-address
                        data-required-message="Enter your delivery address."
                        <?php echo $fulfilment === 'delivery' ? 'required' : ''; ?>
                    ><?php echo e(hm_old('delivery_address')); ?></textarea>
                    <small>Include a landmark so the driver can find you.</small>
                </div>

                <div class="checkout-field">
                    <label for="delivery_notes">Notes (optional)</label>
                    <textarea
                        id="delivery_notes"
                        name="delivery_notes"
                        placeholder="Anything we should know, such as stairs, gate codes or a pickup time"
                        maxlength="255"
                    ><?php echo e(hm_old('delivery_notes')); ?></textarea>
                </div>

                <?php if ($momoReady): ?>
                    <fieldset class="checkout-choice checkout-pay-choice">
                        <legend><h2>How would you like to pay?</h2></legend>

                        <label class="checkout-option">
                            <input type="radio" name="payment_method" value="paystack" <?php echo $payMethod === 'paystack' ? 'checked' : ''; ?> <?php echo $paystackReady ? '' : 'disabled'; ?> data-pay-method>
                            <span>
                                <strong>Card or MoMo with Paystack</strong>
                                <small><?php echo $paystackReady ? 'Pay on Paystack\'s secure page. Confirmed straight away.' : 'Not available at the moment.'; ?></small>
                            </span>
                        </label>

                        <label class="checkout-option">
                            <input type="radio" name="payment_method" value="momo" <?php echo $payMethod === 'momo' ? 'checked' : ''; ?> data-pay-method>
                            <span>
                                <strong>Pay with MoMo directly</strong>
                                <small>Send the total to our <?php echo e(MOMO_NETWORK); ?> MoMo number from your phone. We confirm it, then email your receipt.</small>
                            </span>
                        </label>
                    </fieldset>
                <?php endif; ?>

                <button
                    type="submit"
                    class="checkout-pay-btn"
                    <?php echo $canPay ? '' : 'disabled'; ?>
                    data-pay-button
                >
                    <span data-pay-text="paystack" <?php echo $payMethod === 'paystack' ? '' : 'hidden'; ?>>Pay <span data-total-label><?php echo e(hm_money($total)); ?></span> with Paystack</span>
                    <span data-pay-text="momo" <?php echo $payMethod === 'momo' ? '' : 'hidden'; ?>>Continue to pay <span data-total-label><?php echo e(hm_money($total)); ?></span> by MoMo</span>
                </button>

                <p class="checkout-secure-note" data-pay-note="paystack" <?php echo $payMethod === 'paystack' ? '' : 'hidden'; ?>>
                    Payments are processed by Paystack. We do not store
                    your card details.
                </p>
                <p class="checkout-secure-note" data-pay-note="momo" <?php echo $payMethod === 'momo' ? '' : 'hidden'; ?>>
                    Your items are reserved while you pay. You enter your PIN only on
                    your own phone, never on this website.
                </p>
            </form>
        </section>

        <aside class="checkout-summary surface-panel">
            <h2>Order summary</h2>

            <ul class="checkout-items">
                <?php foreach ($cartItems as $item): ?>
                    <?php
                    $lineImage = hm_cart_image($item, (string) ($item['size_name'] ?? ''));
                    $hasImage = $lineImage !== null;
                    ?>
                    <li class="checkout-line">
                        <?php if ($hasImage): ?>
                            <img
                                class="checkout-line-img"
                                src="<?php echo htmlspecialchars($lineImage); ?>"
                                alt="<?php echo htmlspecialchars($item['product_title']); ?>"
                            >
                        <?php else: ?>
                            <span class="checkout-line-img checkout-line-img--empty" aria-hidden="true"></span>
                        <?php endif; ?>

                        <div class="checkout-line-copy">
                            <strong><?php echo htmlspecialchars($item['product_title']); ?></strong>
                            <span>
                                <?php if (!empty($item['size_name'])): ?><?php echo htmlspecialchars(hm_option_label($item)); ?>, <?php endif; ?>
                                Qty <?php echo (int) $item['qty']; ?>
                            </span>
                        </div>

                        <strong class="checkout-line-price">
                            GH₵<?php
                            echo number_format(
                                (int) $item['qty'] * (float) $item['product_price'],
                                2
                            );
                            ?>
                        </strong>
                    </li>
                <?php endforeach; ?>
            </ul>

            <div class="checkout-summary-row">
                <span>Subtotal</span>
                <span>GH₵<?php echo number_format($subtotal, 2); ?></span>
            </div>

            <div class="checkout-promo" data-promo data-check-url="<?php echo BASE_URL; ?>actions/check_promo_action.php">
                <label for="promo_code">Promo code</label>
                <div class="checkout-promo-row">
                    <input type="text" id="promo_code" name="promo_code" form="checkout-form" maxlength="30"
                           autocomplete="off" spellcheck="false" placeholder="e.g. WELCOME10"
                           value="<?php echo e(hm_old('promo_code')); ?>" data-promo-input>
                    <button type="button" class="checkout-promo-apply" data-promo-apply>Apply</button>
                </div>
                <p class="checkout-promo-note" data-promo-note aria-live="polite"></p>
            </div>

            <div class="checkout-summary-row checkout-discount" data-discount-row hidden>
                <span>Discount <small data-discount-code></small></span>
                <span data-discount-label></span>
            </div>

            <div class="checkout-summary-row">
                <span data-fee-name><?php echo $fulfilment === 'pickup' ? 'In-store pickup' : 'Delivery'; ?></span>
                <span data-fee-label><?php
                    echo $fulfilment === 'pickup'
                        ? 'Free'
                        : ($chosenAreaId > 0 ? e(hm_money($deliveryFee)) : 'Choose an area');
                ?></span>
            </div>

            <div class="checkout-summary-row checkout-total">
                <span>Total</span>
                <span data-total-label><?php echo e(hm_money($total)); ?></span>
            </div>

            <p class="checkout-delivery-note">
                The delivery fee is paid with your order. Delivery times are
                estimates and start once your order is ready; made-to-order
                pieces take longer.
            </p>
        </aside>

    </div>

</main>

<script <?php echo hm_nonce_attr(); ?>>
(function () {
    var form = document.querySelector('[data-checkout]');
    if (!form) { return; }

    var subtotal = parseFloat(form.getAttribute('data-subtotal')) || 0;
    var radios = form.querySelectorAll('[data-fulfilment]');
    var area = form.querySelector('[data-area]');
    var address = form.querySelector('[data-address]');

    function money(amount) {
        return 'GH₵' + amount.toLocaleString('en-GH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function update() {
        var checked = form.querySelector('[data-fulfilment]:checked');
        var pickup = checked && checked.value === 'pickup';

        document.querySelectorAll('[data-delivery-only]').forEach(function (el) { el.hidden = pickup; });
        document.querySelectorAll('[data-pickup-only]').forEach(function (el) { el.hidden = !pickup; });
        area.required = !pickup;
        address.required = !pickup;

        var option = area.options[area.selectedIndex];
        var hasArea = !pickup && option && option.value !== '';
        var fee = hasArea ? parseFloat(option.getAttribute('data-fee')) || 0 : 0;

        document.querySelector('[data-fee-name]').textContent = pickup ? 'In-store pickup' : 'Delivery';
        document.querySelector('[data-fee-label]').textContent = pickup ? 'Free' : (hasArea ? money(fee) : 'Choose an area');
        document.querySelectorAll('[data-total-label]').forEach(function (el) {
            el.textContent = money(subtotal - discount + fee);
        });
    }

    function showPayMethod() {
        var chosen = form.querySelector('[data-pay-method]:checked');
        var method = chosen ? chosen.value : 'paystack';
        form.querySelectorAll('[data-pay-text], [data-pay-note]').forEach(function (el) {
            el.hidden = (el.dataset.payText || el.dataset.payNote) !== method;
        });
    }
    form.querySelectorAll('[data-pay-method]').forEach(function (r) { r.addEventListener('change', showPayMethod); });

    var discount = 0;
    var promo = document.querySelector('[data-promo]');
    var promoInput = promo.querySelector('[data-promo-input]');
    var promoButton = promo.querySelector('[data-promo-apply]');
    var promoNote = promo.querySelector('[data-promo-note]');
    var discountRow = document.querySelector('[data-discount-row]');

    function setDiscount(amount, code, label) {
        discount = amount;
        discountRow.hidden = amount <= 0;
        document.querySelector('[data-discount-code]').textContent = code ? '(' + code + ')' : '';
        document.querySelector('[data-discount-label]').textContent = label ? '−' + label : '';
        update();
    }

    function applyPromo() {
        var code = promoInput.value.trim();
        promoNote.className = 'checkout-promo-note';
        if (code === '') {
            setDiscount(0);
            promoNote.textContent = '';
            return;
        }
        promoButton.disabled = true;
        var body = new FormData();
        body.append('promo_code', code);
        hmFetch(promo.dataset.checkUrl, { method: 'POST', body: body })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (data.ok) {
                    promoInput.value = data.code;
                    setDiscount(parseFloat(data.discount) || 0, data.code, data.label);
                    promoNote.textContent = data.message;
                    promoNote.classList.add('is-ok');
                } else {
                    setDiscount(0);
                    promoNote.textContent = data.message || 'That promo code is not valid.';
                    promoNote.classList.add('is-error');
                }
            })
            .catch(function () {
                promoNote.textContent = 'We could not check the code. You can still pay; it will be checked then.';
            })
            .then(function () { promoButton.disabled = false; });
    }

    promoButton.addEventListener('click', applyPromo);
    promoInput.addEventListener('keydown', function (e) {
        if (e.key === 'Enter') { e.preventDefault(); applyPromo(); }
    });
    promoInput.addEventListener('input', function () {
        if (discount > 0) { setDiscount(0); promoNote.textContent = 'Press Apply to use this code.'; }
    });

    radios.forEach(function (radio) { radio.addEventListener('change', update); });
    area.addEventListener('change', update);
    update();
    if (promoInput.value.trim() !== '') { applyPromo(); }
})();
</script>

<?php
hm_forget_old();
require_once __DIR__ . '/layout/footer.php';
