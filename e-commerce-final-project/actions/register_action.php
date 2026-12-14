<?php
// AI use: approach discussed with AI; implemented and modified by me.

require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../core/validation.php';
require_once __DIR__ . '/../controllers/CustomerController.php';
require_once __DIR__ . '/../controllers/CartController.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(BASE_URL . 'views/register.php');
}

$registerPage = BASE_URL . 'views/register.php';

$name = trim(preg_replace('/\s+/', ' ', (string) ($_POST['name'] ?? '')));
$email = strtolower(trim((string) ($_POST['email'] ?? '')));
$pass = (string) ($_POST['pass'] ?? '');
$passConfirm = (string) ($_POST['pass_confirm'] ?? '');
$contact = (string) ($_POST['contact'] ?? '');
$agreed = !empty($_POST['agree']);
$region = (string) ($_POST['region'] ?? '');
$town = trim(preg_replace('/\s+/', ' ', (string) ($_POST['city'] ?? '')));

$errors = array_filter([
    'name' => hm_check_name($name),
    'email' => hm_check_email($email),
    'pass' => hm_check_password($pass),
    'pass_confirm' => $passConfirm === '' ? 'Enter your password again.'
        : ($passConfirm !== $pass ? 'The two passwords do not match.' : ''),
    'contact' => hm_check_phone($contact),
    'region' => hm_check_region($region),
    'city' => hm_check_town($town),
    'agree' => $agreed ? '' : 'Please accept the terms of use and privacy policy.',
]);

if ($errors) {
    hm_form_error('Please check the highlighted fields.', $errors, $registerPage);
}

$result = (new CustomerController())->register([
    'name' => $name,
    'email' => $email,
    'pass' => $pass,
    'region' => $region,
    'city' => $town,
    'contact' => hm_normalise_phone($contact),
]);

if (!$result['success']) {
    hm_form_error($result['error'], [], $registerPage);
}

hm_sign_in($result['customer']);
(new CartController())->mergeGuestCartIntoCustomer((int) $result['customer']['customer_id']);

$target = BASE_URL . 'views/account/my_account.php';
$redirectAfterLogin = $_SESSION['redirect_after_login'] ?? '';
unset($_SESSION['redirect_after_login']);

if (hm_safe_local_url($redirectAfterLogin)) {
    $target = $redirectAfterLogin;
}

hm_form_success($target, 'Your account has been created. Welcome to ' . HM_SITE_NAME . '.');
