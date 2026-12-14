<?php
// AI use: approach discussed with AI; implemented and modified by me.

require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/CustomRequestController.php';

require_admin();

$requestId = (int) ($_POST['request_id'] ?? 0);
$page = BASE_URL . 'views/admin/custom_request.php?id=' . $requestId;

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(BASE_URL . 'views/admin/custom_requests.php');
}

$controller = new CustomRequestController();
$request = $controller->getRequest($requestId);

if (!$request) {
    $_SESSION['error'] = 'Request not found.';
    redirect(BASE_URL . 'views/admin/custom_requests.php');
}

switch ((string) ($_POST['mode'] ?? '')) {
    case 'review':
        $result = $controller->startReview($request);
        $success = 'Marked as under review. The customer has been emailed.';
        break;
    case 'reject':
        $result = $controller->reject($request, $_POST['reject_reason'] ?? '');
        $success = 'Request rejected. The customer has been emailed the reason.';
        break;
    case 'quote':
        $result = $controller->quote($request, $_POST);
        $success = 'Quote sent. The customer has been emailed.';
        break;
    case 'record_payment':
        $result = $controller->recordInPersonPayment($request, get_customer_id());
        $success = 'Payment recorded. The customer has been emailed.';
        break;
    case 'ready':
        $result = $controller->markReady($request);
        $success = 'Marked as ready. The customer has been emailed.';
        break;
    case 'complete':
        $result = $controller->markCompleted($request);
        $success = 'Order completed.';
        break;
    case 'cancel':
        $result = $controller->cancel($request, $_POST['cancel_note'] ?? '');
        $success = 'Request cancelled. The customer has been emailed.';
        break;
    default:
        redirect($page);
}

if ($result === true) {
    hm_form_success($page, $success);
}

hm_form_error($result, [], $page);
