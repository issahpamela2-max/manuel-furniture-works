<?php
// AI use: approach discussed with AI; implemented and modified by me.

require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/SupplierController.php';

require_admin();

$pageUrl = BASE_URL . 'views/admin/suppliers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect($pageUrl);
}

$controller = new SupplierController();
$id = (int) ($_POST['supplier_id'] ?? 0);

if (($_POST['mode'] ?? '') === 'delete') {
    if ($id > 0 && $controller->delete($id)) {
        $_SESSION['success'] = 'Supplier deleted.';
    } else {
        $_SESSION['error'] = 'This supplier still has products. Move them to another supplier first.';
    }
    redirect($pageUrl);
}

if ($id > 0 && !$controller->get($id)) {
    $_SESSION['error'] = 'Supplier not found.';
    redirect($pageUrl);
}

$result = $controller->save($id, $_POST);

if ($result === true) {
    hm_form_success($pageUrl, $id > 0 ? 'Supplier updated.' : 'Supplier added.');
}

hm_form_error($result, [], $pageUrl . ($id > 0 ? '?edit_id=' . $id : ''));
