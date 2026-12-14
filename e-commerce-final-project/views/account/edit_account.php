<?php
// AI use: approach discussed with AI; implemented and modified by me.

require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../controllers/CustomerController.php';

require_customer();

$customer = (new CustomerController())->getCustomer(get_customer_id());
if (!$customer) {
    hm_force_sign_out('We could not find your account. Please sign in again.');
}

$settingsPage = 'details';
$pageTitle = 'Your details';
require_once __DIR__ . '/../layout/header.php';
?>

<main class="hm-account ac-shell" id="main-content">
    <?php require __DIR__ . '/../layout/account_settings_nav.php'; ?>

        <section class="hm-panel">
            <h2>Your details</h2>

            <form
                class="hm-form"
                action="<?php echo BASE_URL; ?>actions/edit_account_action.php"
                method="POST"
                data-ajax
                novalidate
            >
                <?php echo hm_csrf_field(); ?>
                <div class="hm-form-alert" role="alert" hidden></div>

                <div class="hm-field">
                    <label for="name">Full name</label>
                    <input type="text" id="name" name="name" value="<?php echo e(hm_old('name', $customer['customer_name'])); ?>" autocomplete="name" maxlength="100" required>
                    <span class="hm-field-error" data-error-for="name"></span>
                </div>

                <div class="hm-field">
                    <label for="email">Email address</label>
                    <input type="email" id="email" name="email" value="<?php echo e(hm_old('email', $customer['customer_email'])); ?>" autocomplete="email" maxlength="100" required data-original="<?php echo e($customer['customer_email']); ?>">
                    <span class="hm-field-error" data-error-for="email"></span>
                </div>

                <div class="hm-field" id="email-password-field" hidden>
                    <label for="current_password">Current password</label>
                    <input type="password" id="current_password" name="current_password" autocomplete="current-password">
                    <p class="hm-hint">Needed to change your email address.</p>
                    <span class="hm-field-error" data-error-for="current_password"></span>
                </div>

                <div class="hm-form-row">
                    <div class="hm-field">
                        <label for="contact">Phone number</label>
                        <input type="tel" id="contact" name="contact" value="<?php echo e(hm_old('contact', $customer['customer_contact'])); ?>" autocomplete="tel" required>
                        <span class="hm-field-error" data-error-for="contact"></span>
                    </div>

                    <div class="hm-field">
                        <label for="region">Region</label>
                        <select id="region" name="region" required autocomplete="address-level1" data-required-message="Choose your region.">
                            <option value="">Choose your region</option>
                            <?php $currentRegion = hm_old('region', $customer['customer_region'] ?? ''); ?>
                            <?php foreach (HM_GHANA_REGIONS as $regionName): ?>
                                <option value="<?php echo e($regionName); ?>" <?php echo $currentRegion === $regionName ? 'selected' : ''; ?>><?php echo e($regionName); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <span class="hm-field-error" data-error-for="region"></span>
                    </div>
                </div>

                <div class="hm-field">
                    <label for="city">Town or area <small>(optional)</small></label>
                    <input type="text" id="city" name="city" value="<?php echo e(hm_old('city', $customer['customer_city'] ?? '')); ?>" maxlength="80" autocomplete="address-level2" placeholder="e.g. Obuasi, Adum or East Legon">
                    <span class="hm-field-error" data-error-for="city"></span>
                </div>

                <button type="submit" class="hm-button" data-busy="Saving...">Save changes</button>
            </form>
        </section>

    </div>
</div>
</main>

<script <?php echo hm_nonce_attr(); ?>>
(function () {
    var email = document.getElementById('email');
    var field = document.getElementById('email-password-field');
    function update() {
        field.hidden = email.value.trim().toLowerCase() === email.dataset.original.toLowerCase();
    }
    email.addEventListener('input', update);
    update();
})();
</script>
<?php
hm_forget_old();
require_once __DIR__ . '/../layout/footer.php';
