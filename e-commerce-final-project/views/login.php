<?php
// AI use: approach discussed with AI; implemented and modified by me.

require_once __DIR__ . '/../core/core.php';

if (is_logged_in()) {
    redirect(hm_home_for_role());
}

$pageTitle = 'Sign in';
require_once __DIR__ . '/layout/header.php';
?>

<main class="hm-auth au-split" id="main-content">
    <?php require __DIR__ . '/layout/auth_aside.php'; ?>
    <div class="hm-auth-card">
        <a class="hm-back" href="<?php echo BASE_URL; ?>index.php" data-back>Back</a>

        <h1>Sign in</h1>
        <p class="hm-auth-lead">Sign in to check out and track your orders.</p>

        <?php require __DIR__ . '/layout/google_button.php'; ?>

        <form
            class="hm-form"
            action="<?php echo BASE_URL; ?>actions/login_action.php"
            method="POST"
            data-ajax
            novalidate
        >
            <?php echo hm_csrf_field(); ?>
            <div class="hm-form-alert" role="alert" hidden></div>

            <div class="hm-field">
                <label for="email">Email address</label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    value="<?php echo e(hm_old('email')); ?>"
                    autocomplete="email"
                    required
                >
            </div>

            <div class="hm-field">
                <label for="pass">Password</label>
                <input type="password" id="pass" name="pass" autocomplete="current-password" required>
            </div>

            <a class="hm-link hm-auth-forgot" href="<?php echo BASE_URL; ?>views/forgot_password.php">Forgot your password?</a>

            <button type="submit" class="hm-button" data-busy="Signing in...">Sign in</button>
        </form>

        <p class="hm-auth-switch">
            New to <?php echo e(HM_SITE_NAME); ?>?
            <a class="hm-link" href="<?php echo BASE_URL; ?>views/register.php">Create an account</a>
        </p>
    </div>
</main>

<?php
hm_forget_old();
require_once __DIR__ . '/layout/footer.php';
