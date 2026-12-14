<?php
// AI use: approach discussed with AI; implemented and modified by me.

require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/CustomRequestController.php';

require_customer();

$requestId = (int) ($_POST['request_id'] ?? 0);
$page = BASE_URL . 'views/account/custom_request.php?id=' . $requestId;

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(BASE_URL . 'views/account/custom_requests.php');
}

$controller = new CustomRequestController();
$request = $controller->getRequestForCustomer($requestId, get_customer_id());

if (!$request) {
    $_SESSION['error'] = 'We could not find that request.';
    redirect(BASE_URL . 'views/account/custom_requests.php');
}

$mode = (string) ($_POST['mode'] ?? '');

if ($mode === 'decline') {
    $result = $controller->decline($request);
    if ($result === true) {
        $_SESSION['success'] = 'You declined the quote. We have let the workshop know.';
    } else {
        $_SESSION['error'] = $result;
    }
    redirect($page);
}

if ($mode === 'accept') {
    $method = (string) ($_POST['method'] ?? '');
    $result = $controller->accept($request, $method);
} elseif ($mode === 'pay') {
    $stage = $controller->paymentSummary($request)['due_stage'];
    $result = $stage ? $controller->startOnlinePayment($request, $stage) : 'There is nothing to pay right now.';
} else {
    redirect($page);
}

if (is_array($result) && !empty($result['redirect'])) {
    redirect($result['redirect']);
}

if ($result === true) {
    $_SESSION['success'] = 'Quote accepted. Pay the deposit at our workshop and we will start making your piece.';
} else {
    $_SESSION['error'] = $result;
}
redirect($page);
