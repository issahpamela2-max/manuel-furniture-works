<?php
// AI use: approach discussed with AI; implemented and modified by me.

require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/WishlistController.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(BASE_URL . 'views/account/wishlist.php');
}

$productId = (int) ($_POST['product_id'] ?? 0);
$back = hm_back_url(BASE_URL . 'views/shop.php');

if (!is_logged_in()) {
    $message = 'Sign in to save pieces to your wishlist.';
    $_SESSION['redirect_after_login'] = $back;
    if (hm_is_ajax()) {
        hm_json(['ok' => false, 'message' => $message, 'redirect' => BASE_URL . 'views/login.php'], 401);
    }
    $_SESSION['info'] = $message;
    redirect(BASE_URL . 'views/login.php');
}

if (is_admin()) {
    if (hm_is_ajax()) {
        hm_json(['ok' => false, 'message' => 'Staff accounts do not have a wishlist.'], 403);
    }
    redirect(hm_home_for_role());
}

$controller = new WishlistController();
$customerId = get_customer_id();

if ($productId <= 0) {
    hm_form_error('That piece could not be found.', [], $back);
}

if (($_POST['mode'] ?? '') === 'remove') {
    $controller->remove($customerId, $productId);
    $saved = false;
} else {
    $saved = $controller->toggle($customerId, $productId);
}

$message = $saved ? 'Saved to your wishlist.' : 'Removed from your wishlist.';

if (hm_is_ajax()) {
    hm_json(['ok' => true, 'saved' => $saved, 'count' => $controller->count($customerId), 'message' => $message]);
}

$_SESSION['success'] = $message;
redirect($back);
