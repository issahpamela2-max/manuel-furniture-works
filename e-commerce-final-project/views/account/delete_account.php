<?php
// AI use: approach discussed with AI; implemented and modified by me.

require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../controllers/CustomerController.php';

require_customer();

$ordersInProgress = (new CustomerController())->countOrdersInProgress(get_customer_id());

$settingsPage = 'close';
$pageTitle = 'Close account';
require_once __DIR__ . '/../layout/header.php';
?>

<main class="hm-account ac-shell" id="main-content">
    <?php require __DIR__ . '/../layout/account_settings_nav.php'; ?>

        <section class="hm-panel hm-danger-panel">
            <h2>Close your account</h2>

            <ul class="hm-danger-list">
                <li>You will be signed out and will not be able to sign in again with this account.</li>
                <li>Your name, email address, phone number, and saved cart are removed.</li>
                <li>Records of past orders and payments are kept without your personal details, as the law requires for sales records.</li>
            </ul>

            <?php if ($ordersInProgress > 0): ?>
                <p class="hm-form-alert">
                    You have <?php echo $ordersInProgress === 1 ? 'an order' : $ordersInProgress . ' orders'; ?> on the way.
                    You can close your account once <?php echo $ordersInProgress === 1 ? 'it has' : 'they have'; ?> been delivered.
                </p>
                <p><a class="hm-link" href="<?php echo BASE_URL; ?>views/account/orders.php">View my orders</a></p>
            <?php else: ?>
                <form
                    class="hm-form"
                    action="<?php echo BASE_URL; ?>actions/delete_account_action.php"
                    method="POST"
                    data-ajax
                    data-confirm="Close your account?"
                    data-confirm-text="This cannot be undone."
                    data-confirm-button="Close my account"
                    novalidate
                >
                    <?php echo hm_csrf_field(); ?>
                    <div class="hm-form-alert" role="alert" hidden></div>

                    <div class="hm-field">
                        <label for="current_password">Enter your password to confirm</label>
                        <input type="password" id="current_password" name="current_password" autocomplete="current-password" required>
                        <span class="hm-field-error" data-error-for="current_password"></span>
                    </div>

                    <button type="submit" class="hm-button hm-button--danger" data-busy="Closing...">Close my account</button>
                </form>
            <?php endif; ?>
        </section>

    </div>
</div>
</main>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
