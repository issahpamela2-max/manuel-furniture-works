<?php
// AI use: approach discussed with AI; implemented and modified by me.
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/OrderController.php';

require_admin();

$orderId = (int) ($_POST['order_id'] ?? 0);
$action = (string) ($_POST['do'] ?? '');
$back = (string) ($_POST['back'] ?? '') === 'list'
    ? BASE_URL . 'views/admin/orders.php'
    : BASE_URL . 'views/admin/order_view.php?id=' . $orderId;

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !in_array($action, ['confirm', 'reject'], true)) {
    redirect(BASE_URL . 'views/admin/orders.php');
}

$controller = new OrderController();
$result = $action === 'confirm'
    ? $controller->confirmMomoPayment($orderId)
    : $controller->rejectMomoPayment($orderId);

if ($result === true) {
    $order = $controller->getOrderById($orderId);
    $number = $order ? hm_order_number($order) : 'the order';
    $_SESSION['success'] = $action === 'confirm'
        ? 'MoMo payment confirmed. ' . $number . ' is now paid and the customer has been emailed their receipt.'
        : 'Payment marked as not received. The customer has been emailed and can send the details again.';
} else {
    $_SESSION['error'] = $result;
}

redirect($back);
