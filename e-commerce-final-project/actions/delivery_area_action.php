<?php
// AI use: approach discussed with AI; implemented and modified by me.

require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/DeliveryController.php';

require_admin();

$pageUrl = BASE_URL . 'views/admin/delivery_areas.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect($pageUrl);
}

$controller = new DeliveryController();
$mode = $_POST['mode'] ?? '';
$id = (int) ($_POST['area_id'] ?? 0);

if ($mode === 'delete') {
    if ($id > 0 && $controller->deleteArea($id)) {
        $_SESSION['success'] = 'Delivery area deleted.';
    } else {
        $_SESSION['error'] = 'This area has been used by an order, so it cannot be deleted. Untick "Show at checkout" to hide it instead.';
    }
    redirect($pageUrl);
}

$backUrl = $pageUrl . ($id > 0 ? '?edit_id=' . $id : '');

if ($id > 0 && !$controller->getArea($id)) {
    $_SESSION['error'] = 'Delivery area not found.';
    redirect($pageUrl);
}

$result = $controller->saveArea($id, [
    'region' => $_POST['region'] ?? '',
    'name' => $_POST['area_name'] ?? '',
    'fee' => $_POST['delivery_fee'] ?? '',
    'days' => $_POST['delivery_days'] ?? '',
    'active' => !empty($_POST['is_active']),
    'sort' => $_POST['sort_order'] ?? 0,
]);

if ($result === true) {
    hm_form_success($pageUrl, $id > 0 ? 'Delivery area updated.' : 'Delivery area added.');
}

hm_form_error($result, [], $backUrl);
