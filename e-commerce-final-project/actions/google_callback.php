<?php
// AI use: approach discussed with AI; implemented and modified by me.
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../core/google_oauth.php';
require_once __DIR__ . '/../controllers/CustomerController.php';
require_once __DIR__ . '/../controllers/CartController.php';

$loginPage = BASE_URL . 'views/login.php';

if (!hm_google_configured()) {
    redirect($loginPage);
}

if (isset($_GET['error'])) {
    unset($_SESSION['google_oauth']);
    $_SESSION['info'] = 'Google sign-in was cancelled.';
    redirect($loginPage);
}

$profile = hm_google_finish($_GET['state'] ?? '', $_GET['code'] ?? '');
if (is_string($profile)) {
    hm_security_log('google_signin_refused', ['reason' => $profile]);
    $_SESSION['error'] = $profile;
    redirect($loginPage);
}

$result = (new CustomerController())->signInWithGoogle($profile);
if (isset($result['error'])) {
    hm_security_log('google_signin_refused', ['email' => $profile['email']]);
    $_SESSION['error'] = $result['error'];
    redirect($loginPage);
}

hm_sign_in($result['customer']);
(new CartController())->mergeGuestCartIntoCustomer((int) $result['customer']['customer_id']);

$redirectAfterLogin = $_SESSION['redirect_after_login'] ?? '';
unset($_SESSION['redirect_after_login']);
$firstName = strtok((string) $result['customer']['customer_name'], ' ');

if ($result['new'] || ($result['customer']['customer_region'] ?? '') === '' || ($result['customer']['customer_contact'] ?? '') === '') {
    if (hm_safe_local_url($redirectAfterLogin)) {
        $_SESSION['redirect_after_login'] = $redirectAfterLogin;
    }
    $_SESSION['info'] = 'Welcome, ' . $firstName . '. Please add your region and phone number so we can deliver your orders.';
    redirect(BASE_URL . 'views/account/edit_account.php');
}

$_SESSION['success'] = 'Welcome back, ' . $firstName . '.';
redirect(hm_safe_local_url($redirectAfterLogin) ? $redirectAfterLogin : hm_home_for_role());
