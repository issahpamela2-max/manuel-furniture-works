<?php
// AI use: approach discussed with AI; implemented and modified by me.

require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/ProductController.php';

require_admin();

$pageUrl = BASE_URL . 'views/admin/options.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect($pageUrl);
}

$controller = new ProductController();
$mode = $_POST['mode'] ?? '';
$id = (int) ($_POST['option_id'] ?? 0);

if ($mode === 'delete') {
    if ($id > 0 && $controller->deleteOption($id)) {
        $_SESSION['success'] = 'Option deleted.';
    } else {
        $_SESSION['error'] = 'This option is used by a product, a cart or a past order, so it cannot be deleted.';
    }
    redirect($pageUrl);
}

$type = $_POST['option_type'] ?? '';
$name = trim(strip_tags($_POST['option_name'] ?? ''));
$sort = max(0, min(999, (int) ($_POST['sort_order'] ?? 0)));
$swatch = strtoupper(trim($_POST['swatch_hex'] ?? ''));
$backUrl = $pageUrl . ($id > 0 ? '?edit_id=' . $id : '');

if (!array_key_exists($type, HM_OPTION_TYPES)) {
    $_SESSION['error'] = 'Please choose a valid option type.';
    redirect($backUrl);
}

if ($name === '' || mb_strlen($name) > 50) {
    $_SESSION['error'] = 'Option names must be between 1 and 50 characters.';
    redirect($backUrl);
}

$swatch = ($type === 'colour' && preg_match('/^#[0-9A-F]{6}$/', $swatch)) ? $swatch : null;

if ($controller->optionExists($type, $name, $id)) {
    $_SESSION['error'] = 'There is already a ' . strtolower(hm_option_type_label($type)) . ' called "' . $name . '".';
    redirect($backUrl);
}

if ($id > 0) {
    if (!$controller->getOptionById($id)) {
        $_SESSION['error'] = 'Option not found.';
        redirect($pageUrl);
    }
    $saved = $controller->updateOption($id, $type, $name, $swatch, $sort);
    $message = 'Option updated.';
} else {
    $saved = $controller->addOption($type, $name, $swatch, $sort);
    $message = 'Option added.';
}

if ($saved) {
    $_SESSION['success'] = $message;
    redirect($pageUrl);
}

$_SESSION['error'] = 'The option could not be saved.';
redirect($backUrl);
