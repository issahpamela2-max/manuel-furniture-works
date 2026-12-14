<?php
// AI use: approach discussed with AI; implemented and modified by me.

require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/PromoController.php';

require_admin();

$pageUrl = BASE_URL . 'views/admin/promotions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect($pageUrl);
}

$controller = new PromoController();
$id = (int) ($_POST['promo_id'] ?? 0);

if (($_POST['mode'] ?? '') === 'delete') {
    if ($id > 0 && $controller->delete($id)) {
        $_SESSION['success'] = 'Promo code deleted.';
    } else {
        $_SESSION['error'] = 'This code has been used on an order, so it is kept for the records. Untick "Can be used" to switch it off.';
    }
    redirect($pageUrl);
}

if ($id > 0 && !$controller->get($id)) {
    $_SESSION['error'] = 'Promo code not found.';
    redirect($pageUrl);
}

$result = $controller->save($id, [
    'code' => $_POST['code'] ?? '',
    'description' => $_POST['description'] ?? '',
    'type' => $_POST['discount_type'] ?? '',
    'value' => $_POST['discount_value'] ?? '',
    'min' => $_POST['min_subtotal'] ?? '',
    'max' => $_POST['max_discount'] ?? '',
    'limit' => $_POST['usage_limit'] ?? '',
    'starts' => $_POST['starts_on'] ?? '',
    'ends' => $_POST['ends_on'] ?? '',
    'active' => !empty($_POST['is_active']),
]);

if ($result === true) {
    hm_form_success($pageUrl, $id > 0 ? 'Promo code updated.' : 'Promo code added.');
}

hm_form_error($result, [], $pageUrl . ($id > 0 ? '?edit_id=' . $id : ''));
