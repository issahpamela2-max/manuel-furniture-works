<?php
// AI use: approach discussed with AI; implemented and modified by me.
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/DeliveryController.php';
require_once __DIR__ . '/../controllers/ProductController.php';
require_once __DIR__ . '/../controllers/CustomerController.php';

$isCustomer = is_customer();
$isStaff = is_logged_in() && !$isCustomer;

$baseProduct = false;
$productId = (int) ($_GET['product'] ?? hm_old('product_id', 0));
if ($productId > 0) {
    $baseProduct = (new ProductController())->getProductById($productId);
}

$areasByRegion = (new DeliveryController())->getAreasByRegion();
$customer = $isCustomer ? (new CustomerController())->getCustomer(get_customer_id()) : null;

$wanted = ['width_cm' => '', 'depth_cm' => '', 'height_cm' => ''];
foreach (['width_cm' => 'w', 'depth_cm' => 'd', 'height_cm' => 'h'] as $key => $param) {
    $number = filter_var($_GET[$param] ?? '', FILTER_VALIDATE_FLOAT);
    if ($number !== false && $number > 0 && $number <= 2000) {
        $wanted[$key] = rtrim(rtrim(number_format($number, 1, '.', ''), '0'), '.');
    }
}
$wantedOption = false;
if ($baseProduct && (int) ($_GET['option'] ?? 0) > 0) {
    $wantedOption = (new ProductController())->getProductSize((int) $baseProduct['product_id'], (int) $_GET['option']);
}
$startDescription = '';
if ($baseProduct && array_filter($wanted)) {
    $startDescription = "I'd like the " . $baseProduct['product_title']
        . ($wantedOption ? ' in ' . hm_size_label($wantedOption['size_name']) : '')
        . ' made to my own size: '
        . implode(' x ', array_filter([
            $wanted['width_cm'] !== '' ? 'W ' . $wanted['width_cm'] : '',
            $wanted['depth_cm'] !== '' ? 'D ' . $wanted['depth_cm'] : '',
            $wanted['height_cm'] !== '' ? 'H ' . $wanted['height_cm'] : '',
        ])) . " cm.\n\n";
}

if (!is_logged_in()) {
    $back = array_filter([
        'product' => $baseProduct ? (int) $baseProduct['product_id'] : '',
        'option' => $wantedOption ? (int) $wantedOption['size_id'] : '',
        'w' => $wanted['width_cm'],
        'd' => $wanted['depth_cm'],
        'h' => $wanted['height_cm'],
    ], 'strlen');
    $_SESSION['redirect_after_login'] = BASE_URL . 'views/custom_request.php' . ($back ? '?' . http_build_query($back) : '');
}

$fulfilment = hm_old('fulfilment', 'pickup') === 'delivery' ? 'delivery' : 'pickup';
$pageTitle = 'Custom furniture';
$pageDescription = hm_t('cr_meta');
require_once __DIR__ . '/layout/header.php';
?>

<main class="cr-page">
    <section class="cr-intro">
        <div class="cr-intro-copy">
            <?php if (hm_t('cr_eyebrow') !== ''): ?><span class="lx-label"><?php echo e(hm_t('cr_eyebrow')); ?></span><?php endif; ?>
            <h1><?php echo e(hm_t('cr_heading')); ?><?php if (hm_t('cr_heading_em') !== ''): ?> <em><?php echo e(hm_t('cr_heading_em')); ?></em><?php endif; ?></h1>
            <?php if (hm_t('cr_intro') !== ''): ?><p><?php echo e(hm_t('cr_intro')); ?></p><?php endif; ?>
        </div>
        <img src="<?php echo e(hm_image('cr_image')); ?>" alt="<?php echo e(hm_t('cr_image_alt')); ?>">
    </section>

    <?php if (hm_list('cr_steps')): ?>
        <ol class="cr-steps">
            <?php foreach (hm_list('cr_steps') as $stepNo => $step): ?>
                <li><b><?php echo $stepNo + 1; ?></b><strong><?php echo e(hm_fill($step['title'] ?? '')); ?></strong><span><?php echo e(hm_fill($step['text'] ?? '')); ?></span></li>
            <?php endforeach; ?>
        </ol>
    <?php endif; ?>

    <?php if ($isStaff): ?>
        <section class="hm-panel cr-gate">
            <h2>Staff accounts can't send requests</h2>
            <p>Custom requests are sent by customers. You can manage them in the admin area.</p>
            <a class="hm-button" href="<?php echo BASE_URL; ?>views/admin/custom_requests.php">Go to custom requests</a>
        </section>
    <?php elseif (!$isCustomer): ?>
        <section class="hm-panel cr-gate">
            <h2>Sign in to send a request</h2>
            <p>Your request, quote and payments are kept in your account, so you can follow every step.</p>
            <div class="cr-gate-actions">
                <a class="hm-button" href="<?php echo BASE_URL; ?>views/login.php">Sign in</a>
                <a class="hm-button hm-button--outline" href="<?php echo BASE_URL; ?>views/register.php">Create an account</a>
            </div>
        </section>
    <?php else: ?>
        <section class="hm-panel cr-form-panel">
            <h2>Tell us about your piece</h2>
            <p class="hm-hint">Fields marked * are needed. The more you tell us, the more accurate your quote will be.</p>

            <form
                class="hm-form cr-form"
                action="<?php echo BASE_URL; ?>actions/custom_request_action.php"
                method="POST"
                enctype="multipart/form-data"
                data-ajax
                data-busy="Sending..."
                novalidate
            >
                <?php echo hm_csrf_field(); ?>
                <div class="hm-form-alert" role="alert" hidden></div>

                <?php if ($baseProduct): ?>
                    <input type="hidden" name="product_id" value="<?php echo (int) $baseProduct['product_id']; ?>">
                    <p class="cr-based-on">
                        Based on <a class="hm-link" href="<?php echo BASE_URL; ?>views/single_product.php?pro_id=<?php echo (int) $baseProduct['product_id']; ?>"><?php echo e($baseProduct['product_title']); ?></a>.
                        Tell us what you'd like changed.
                    </p>
                <?php endif; ?>

                <div class="hm-form-row">
                    <div class="hm-field">
                        <label for="furniture_type">What would you like made? *</label>
                        <select id="furniture_type" name="furniture_type" required data-required-message="Choose the kind of piece you would like.">
                            <option value="">Choose a piece</option>
                            <?php foreach (HM_CUSTOM_TYPES as $type): ?>
                                <option <?php echo hm_old('furniture_type') === $type ? 'selected' : ''; ?>><?php echo e($type); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <span class="hm-field-error" data-error-for="furniture_type"></span>
                    </div>
                    <div class="hm-field">
                        <label for="room">Which room is it for?</label>
                        <select id="room" name="room">
                            <option value="">Choose a room</option>
                            <?php foreach (HM_CUSTOM_ROOMS as $room): ?>
                                <option <?php echo hm_old('room') === $room ? 'selected' : ''; ?>><?php echo e($room); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="hm-field">
                    <label for="description">Describe your idea *</label>
                    <textarea id="description" name="description" rows="5" minlength="20" maxlength="3000" required data-required-message="Tell us a little more about the piece (at least 20 characters)."
                              placeholder="Style, features, how you'll use it, anything that matters to you"><?php echo e(hm_old('description', $startDescription)); ?></textarea>
                    <span class="hm-field-error" data-error-for="description"></span>
                </div>

                <fieldset class="cr-fieldset">
                    <legend>Size in centimetres (if you know it)</legend>
                    <div class="cr-sizes">
                        <?php foreach (['width_cm' => 'Width', 'depth_cm' => 'Depth', 'height_cm' => 'Height'] as $key => $label): ?>
                            <div class="hm-field">
                                <label for="<?php echo $key; ?>"><?php echo $label; ?></label>
                                <input type="number" id="<?php echo $key; ?>" name="<?php echo $key; ?>" min="1" max="2000" step="0.1" inputmode="decimal" value="<?php echo e(hm_old($key, $wanted[$key])); ?>">
                                <span class="hm-field-error" data-error-for="<?php echo $key; ?>"></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </fieldset>

                <div class="hm-form-row">
                    <div class="hm-field">
                        <label for="material">Preferred wood or material</label>
                        <input type="text" id="material" name="material" maxlength="120" placeholder="e.g. Odum, Mahogany, Sapele" value="<?php echo e(hm_old('material')); ?>">
                    </div>
                    <div class="hm-field">
                        <label for="finish">Colour or finish</label>
                        <input type="text" id="finish" name="finish" maxlength="120" placeholder="e.g. Natural oil, dark walnut stain" value="<?php echo e(hm_old('finish')); ?>">
                    </div>
                </div>

                <div class="cr-three">
                    <div class="hm-field">
                        <label for="quantity">Quantity *</label>
                        <input type="number" id="quantity" name="quantity" min="1" max="50" value="<?php echo (int) hm_old('quantity', 1); ?>" required>
                        <span class="hm-field-error" data-error-for="quantity"></span>
                    </div>
                    <div class="hm-field">
                        <label for="budget">Budget</label>
                        <select id="budget" name="budget">
                            <option value="">Choose a range</option>
                            <?php foreach (HM_CUSTOM_BUDGETS as $budget): ?>
                                <option <?php echo hm_old('budget') === $budget ? 'selected' : ''; ?>><?php echo e($budget); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="hm-field">
                        <label for="needed_by">Needed by</label>
                        <input type="date" id="needed_by" name="needed_by" min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>" value="<?php echo e(hm_old('needed_by')); ?>">
                        <span class="hm-field-error" data-error-for="needed_by"></span>
                    </div>
                </div>

                <div class="hm-field">
                    <label for="photos">Photos (optional, up to <?php echo HM_CUSTOM_MAX_PHOTOS; ?>)</label>
                    <input type="file" id="photos" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple data-max-files="<?php echo HM_CUSTOM_MAX_PHOTOS; ?>" data-photo-input>
                    <span class="hm-hint">Inspiration pictures, a sketch, or the space it will go in. JPEG, PNG or WebP, up to 5 MB each. Only you and our team can see them.</span>
                    <span class="hm-field-error" data-error-for="photos"></span>
                    <div class="cr-previews" data-photo-previews></div>
                </div>

                <fieldset class="checkout-choice cr-choice">
                    <legend><h3>How would you like to get it? *</h3></legend>
                    <label class="checkout-option">
                        <input type="radio" name="fulfilment" value="pickup" <?php echo $fulfilment === 'pickup' ? 'checked' : ''; ?> data-fulfilment>
                        <span>
                            <strong>Pickup from the workshop <em>Free</em></strong>
                            <small><?php echo e(HM_STUDIO_LOCATION); ?></small>
                        </span>
                    </label>
                    <label class="checkout-option">
                        <input type="radio" name="fulfilment" value="delivery" <?php echo $fulfilment === 'delivery' ? 'checked' : ''; ?> <?php echo $areasByRegion ? '' : 'disabled'; ?> data-fulfilment>
                        <span>
                            <strong>Delivery</strong>
                            <small>Anywhere in Ghana. The delivery fee is included in your quote.</small>
                        </span>
                    </label>
                </fieldset>

                <div class="hm-form-row" data-delivery-only>
                    <div class="hm-field">
                        <label for="delivery_area_id">Delivery area *</label>
                        <select id="delivery_area_id" name="delivery_area_id">
                            <option value="">Choose your area</option>
                            <?php foreach ($areasByRegion as $region => $areas): ?>
                                <optgroup label="<?php echo e($region); ?>">
                                    <?php foreach ($areas as $area): ?>
                                        <option value="<?php echo (int) $area['area_id']; ?>" <?php echo (int) hm_old('delivery_area_id') === (int) $area['area_id'] ? 'selected' : ''; ?>><?php echo e($area['area_name']); ?></option>
                                    <?php endforeach; ?>
                                </optgroup>
                            <?php endforeach; ?>
                        </select>
                        <span class="hm-field-error" data-error-for="delivery_area_id"></span>
                    </div>
                    <div class="hm-field">
                        <label for="delivery_address">Delivery address *</label>
                        <input type="text" id="delivery_address" name="delivery_address" maxlength="255" placeholder="Town, street and a nearby landmark" value="<?php echo e(hm_old('delivery_address')); ?>">
                        <span class="hm-field-error" data-error-for="delivery_address"></span>
                    </div>
                </div>

                <div class="hm-field cr-phone">
                    <label for="contact_phone">Phone number *</label>
                    <input type="tel" id="contact_phone" name="contact_phone" autocomplete="tel" placeholder="024 123 4567" required
                           value="<?php echo e(hm_old('contact_phone', $customer['customer_contact'] ?? '')); ?>">
                    <span class="hm-hint">We may call to check details before quoting.</span>
                    <span class="hm-field-error" data-error-for="contact_phone"></span>
                </div>

                <button type="submit" class="hm-button cr-submit">Send my request</button>
                <p class="hm-hint">Sending a request is free and doesn't commit you to anything. You only pay once you accept the quote.</p>
            </form>
        </section>

        <script <?php echo hm_nonce_attr(); ?>>
        (function () {
            var form = document.querySelector('.cr-form');
            if (!form) { return; }

            function update() {
                var checked = form.querySelector('[data-fulfilment]:checked');
                var pickup = !checked || checked.value === 'pickup';
                form.querySelectorAll('[data-delivery-only]').forEach(function (el) { el.hidden = pickup; });
            }
            form.querySelectorAll('[data-fulfilment]').forEach(function (r) { r.addEventListener('change', update); });
            update();

            var input = form.querySelector('[data-photo-input]');
            var previews = form.querySelector('[data-photo-previews]');
            input.addEventListener('change', function () {
                previews.innerHTML = '';
                Array.prototype.slice.call(input.files, 0, <?php echo HM_CUSTOM_MAX_PHOTOS; ?>).forEach(function (file) {
                    if (!/^image\//.test(file.type)) { return; }
                    var img = document.createElement('img');
                    img.alt = '';
                    img.src = URL.createObjectURL(file);
                    previews.appendChild(img);
                });
            });
        })();
        </script>
    <?php endif; ?>
</main>

<?php
hm_forget_old();
require_once __DIR__ . '/layout/footer.php';
