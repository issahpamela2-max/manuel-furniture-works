<?php
// AI use: approach discussed with AI; implemented and modified by me.

require_once __DIR__ . '/../core/core.php';

if (is_logged_in()) {
    redirect(hm_home_for_role());
}

$pageTitle = 'Create an account';
require_once __DIR__ . '/layout/header.php';
?>

<main class="hm-auth au-split" id="main-content">
    <?php require __DIR__ . '/layout/auth_aside.php'; ?>
    <div class="hm-auth-card hm-auth-card--wide">
        <a class="hm-back" href="<?php echo BASE_URL; ?>index.php" data-back>Back</a>

        <h1>Create an account</h1>
        <p class="hm-auth-lead">Save your cart, check out faster and keep track of your orders.</p>

        <?php require __DIR__ . '/layout/google_button.php'; ?>

        <form
            id="register-form"
            class="hm-form"
            action="<?php echo BASE_URL; ?>actions/register_action.php"
            method="POST"
            data-ajax
            novalidate
        >
            <?php echo hm_csrf_field(); ?>
            <div class="hm-form-alert" role="alert" hidden></div>

            <div class="hm-field">
                <label for="name">Full name</label>
                <input type="text" id="name" name="name" value="<?php echo e(hm_old('name')); ?>" autocomplete="name" maxlength="100" required>
                <span class="hm-field-error" data-error-for="name"></span>
            </div>

            <div class="hm-field">
                <label for="email">Email address</label>
                <input type="email" id="email" name="email" value="<?php echo e(hm_old('email')); ?>" autocomplete="email" maxlength="100" required>
                <span class="hm-field-error" data-error-for="email"></span>
            </div>

            <div class="hm-form-row">
                <div class="hm-field">
                    <label for="pass">Password</label>
                    <input type="password" id="pass" name="pass" autocomplete="new-password" required data-password-rules="register-rules">
                    <span class="hm-field-error" data-error-for="pass"></span>
                </div>

                <div class="hm-field">
                    <label for="pass_confirm">Confirm password</label>
                    <input type="password" id="pass_confirm" name="pass_confirm" autocomplete="new-password" required data-match="pass">
                    <span class="hm-field-error" data-error-for="pass_confirm"></span>
                </div>
            </div>

            <ul class="hm-password-rules" id="register-rules" aria-label="Password rules">
                <li data-rule="length">At least 8 characters</li>
                <li data-rule="upper">An uppercase letter</li>
                <li data-rule="lower">A lowercase letter</li>
                <li data-rule="number">A number</li>
                <li data-rule="symbol">A symbol, such as ! or @</li>
            </ul>

            <div class="hm-form-row">
                <div class="hm-field">
                    <label for="contact">Phone number</label>
                    <input type="tel" id="contact" name="contact" value="<?php echo e(hm_old('contact')); ?>" autocomplete="tel" placeholder="024 123 4567" required>
                    <span class="hm-field-error" data-error-for="contact"></span>
                </div>

                <div class="hm-field">
                    <label for="region">Region</label>
                    <select id="region" name="region" required autocomplete="address-level1" data-required-message="Choose your region.">
                        <option value="">Choose your region</option>
                        <?php foreach (HM_GHANA_REGIONS as $regionName): ?>
                            <option value="<?php echo e($regionName); ?>" <?php echo hm_old('region') === $regionName ? 'selected' : ''; ?>><?php echo e($regionName); ?></option>
                        <?php endforeach; ?>
                    </select>
                    <span class="hm-field-error" data-error-for="region"></span>
                </div>
            </div>

            <div class="hm-field">
                <label for="city">Town or area <small>(optional)</small></label>
                <input type="text" id="city" name="city" value="<?php echo e(hm_old('city')); ?>" maxlength="80" autocomplete="address-level2" placeholder="e.g. Obuasi, Adum or East Legon">
                <span class="hm-field-error" data-error-for="city"></span>
            </div>

            <div class="hm-field">
                <label class="hm-check">
                    <input type="checkbox" name="agree" value="1" required>
                    <span>
                        I accept the
                        <a class="hm-link" href="<?php echo BASE_URL; ?>views/pages/terms.php" target="_blank" rel="noopener">terms of use</a>
                        and the
                        <a class="hm-link" href="<?php echo BASE_URL; ?>views/pages/privacy.php" target="_blank" rel="noopener">privacy policy</a>.
                    </span>
                </label>
                <span class="hm-field-error" data-error-for="agree"></span>
            </div>

            <button type="submit" class="hm-button" data-busy="Creating your account...">Create account</button>
        </form>

        <p class="hm-auth-switch">
            Already have an account?
            <a class="hm-link" href="<?php echo BASE_URL; ?>views/login.php">Sign in</a>
        </p>
    </div>
</main>

<?php
hm_forget_old();
require_once __DIR__ . '/layout/footer.php';
