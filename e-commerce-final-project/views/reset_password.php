<?php
// AI use: approach discussed with AI; implemented and modified by me.

require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/CustomerController.php';

$token = (string) ($_GET['token'] ?? '');
$reset = (new CustomerController())->findPasswordReset($token);

$pageTitle = 'Choose a new password';
require_once __DIR__ . '/layout/header.php';
?>

<main class="hm-auth au-split" id="main-content">
    <?php require __DIR__ . '/layout/auth_aside.php'; ?>
    <div class="hm-auth-card">
        <?php if (!$reset): ?>
            <h1>This link has expired</h1>
            <p class="hm-auth-lead">Password reset links work once, for one hour. Ask for a new link to continue.</p>
            <a class="hm-button hm-button--block" href="<?php echo BASE_URL; ?>views/forgot_password.php">Send a new link</a>
            <p class="hm-auth-switch">
                <a class="hm-link" href="<?php echo BASE_URL; ?>views/login.php">Back to sign in</a>
            </p>
        <?php else: ?>
            <h1>Choose a new password</h1>
            <p class="hm-auth-lead">For the account <?php echo e($reset['customer_email']); ?>.</p>

            <form
                class="hm-form"
                action="<?php echo BASE_URL; ?>actions/reset_password_action.php"
                method="POST"
                data-ajax
                novalidate
            >
                <?php echo hm_csrf_field(); ?>
                <input type="hidden" name="token" value="<?php echo e($token); ?>">
                <div class="hm-form-alert" role="alert" hidden></div>

                <div class="hm-field">
                    <label for="pass">New password</label>
                    <input type="password" id="pass" name="pass" autocomplete="new-password" required data-password-rules="reset-rules">
                    <span class="hm-field-error" data-error-for="pass"></span>
                </div>

                <ul class="hm-password-rules" id="reset-rules" aria-label="Password rules">
                    <li data-rule="length">At least 8 characters</li>
                    <li data-rule="upper">An uppercase letter</li>
                    <li data-rule="lower">A lowercase letter</li>
                    <li data-rule="number">A number</li>
                    <li data-rule="symbol">A symbol, such as ! or @</li>
                </ul>

                <div class="hm-field">
                    <label for="pass_confirm">Confirm new password</label>
                    <input type="password" id="pass_confirm" name="pass_confirm" autocomplete="new-password" required data-match="pass">
                    <span class="hm-field-error" data-error-for="pass_confirm"></span>
                </div>

                <button type="submit" class="hm-button" data-busy="Saving...">Save new password</button>
            </form>
        <?php endif; ?>
    </div>
</main>

<?php require_once __DIR__ . '/layout/footer.php'; ?>
