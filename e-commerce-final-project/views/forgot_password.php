<?php
// AI use: approach discussed with AI; implemented and modified by me.

require_once __DIR__ . '/../core/core.php';

if (is_logged_in()) {
    redirect(hm_home_for_role());
}

$pageTitle = 'Reset your password';
require_once __DIR__ . '/layout/header.php';
?>

<main class="hm-auth au-split" id="main-content">
    <?php require __DIR__ . '/layout/auth_aside.php'; ?>
    <div class="hm-auth-card">
        <a class="hm-back" href="<?php echo BASE_URL; ?>views/login.php" data-back>Back</a>

        <h1>Reset your password</h1>
        <p class="hm-auth-lead">Enter the email address of your account and we will send you a link to choose a new password.</p>

        <form
            class="hm-form"
            action="<?php echo BASE_URL; ?>actions/forgot_password_action.php"
            method="POST"
            data-ajax
            novalidate
        >
            <?php echo hm_csrf_field(); ?>
            <div class="hm-form-alert" role="alert" hidden></div>

            <div class="hm-field">
                <label for="email">Email address</label>
                <input type="email" id="email" name="email" value="<?php echo e(hm_old('email')); ?>" autocomplete="email" required>
            </div>

            <button type="submit" class="hm-button" data-busy="Sending...">Send reset link</button>
        </form>

        <p class="hm-auth-switch">
            Remembered it?
            <a class="hm-link" href="<?php echo BASE_URL; ?>views/login.php">Sign in</a>
        </p>
    </div>
</main>

<?php
hm_forget_old();
require_once __DIR__ . '/layout/footer.php';
