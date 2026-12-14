<?php
// AI use: approach discussed with AI; implemented and modified by me.
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/OrderController.php';

require_customer();

$orderId = (int) ($_POST['order_id'] ?? 0);
$page = BASE_URL . 'views/momo_pay.php?order_id=' . $orderId;

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect($page);
}

$result = (new OrderController())->submitMomoPayment(
    $orderId,
    get_customer_id(),
    (string) ($_POST['txn_id'] ?? ''),
    (string) ($_POST['payer_phone'] ?? '')
);

if ($result !== true) {
    hm_form_error($result, [], $page);
}

$_SESSION['success'] = 'Thank you. We have your payment details and will email your receipt once it is confirmed.';
redirect($page);
