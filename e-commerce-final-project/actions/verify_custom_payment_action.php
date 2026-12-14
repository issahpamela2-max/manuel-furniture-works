<?php
// AI use: approach discussed with AI; implemented and modified by me.

require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/CustomRequestController.php';

if (!is_logged_in()) {
    $_SESSION['error'] = 'Please sign in to confirm your payment.';
    redirect(BASE_URL . 'views/login.php');
}

$reference = trim((string) ($_GET['reference'] ?? $_GET['trxref'] ?? ''));
$listPage = BASE_URL . 'views/account/custom_requests.php';

if ($reference === '' || strpos($reference, 'HC_') !== 0) {
    $_SESSION['error'] = 'The payment reference is missing.';
    redirect($listPage);
}

$controller = new CustomRequestController();

$requestId = (int) explode('_', $reference)[1];
if (!$controller->getRequestForCustomer($requestId, get_customer_id())) {
    $_SESSION['error'] = 'We could not find a request for this payment.';
    redirect($listPage);
}

$response = paystack_verify($reference);
if (empty($response['status']) || empty($response['data'])) {
    $_SESSION['error'] = 'We could not confirm this payment yet. If you were charged, contact us with reference ' . $reference . '.';
    redirect(BASE_URL . 'views/account/custom_request.php?id=' . $requestId);
}

$result = $controller->completeOnlinePayment($reference, $response['data']);
$_SESSION[$result['ok'] ? 'success' : 'error'] = $result['message'];
redirect(BASE_URL . 'views/account/custom_request.php?id=' . $requestId);
