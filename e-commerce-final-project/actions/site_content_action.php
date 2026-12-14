<?php
// AI use: approach discussed with AI; implemented and modified by me.
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/SettingController.php';

require_admin();

$tabs = hm_content_schema();
$tab = (string) ($_POST['tab'] ?? '');
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($tabs[$tab])) {
    redirect(BASE_URL . 'views/admin/site_content.php');
}
$back = BASE_URL . 'views/admin/site_content.php?tab=' . rawurlencode($tab);

if (empty($_POST['s']) && ($_POST['mode'] ?? '') !== 'reset' && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0 && empty($_FILES)) {
    $_SESSION['error'] = 'The photos were too large to upload together. Try one photo at a time (each up to 5 MB).';
    redirect($back);
}

$controller = new SettingController();

if (($_POST['mode'] ?? '') === 'reset') {
    if ($controller->resetTab($tab)) {
        $_SESSION['success'] = $tabs[$tab]['title'] . ' is back to the starting text.';
    } else {
        $_SESSION['error'] = 'Could not reset ' . $tabs[$tab]['title'] . '.';
    }
    redirect($back);
}

$errors = $controller->saveTab($tab, $_POST, $_FILES);
if ($errors) {
    $_SESSION['hm_content_old'] = ['tab' => $tab, 'values' => $_POST['s'] ?? [], 'errors' => $errors];
    $_SESSION['error'] = count($errors) === 1 ? reset($errors) : 'Nothing was saved yet: please fix the ' . count($errors) . ' fields marked below.';
    redirect($back);
}

$_SESSION['success'] = $tabs[$tab]['title'] . ' saved. The changes are live on the site.';
redirect($back);
