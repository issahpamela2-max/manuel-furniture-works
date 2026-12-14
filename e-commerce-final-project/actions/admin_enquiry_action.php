<?php
// AI use: approach discussed with AI; implemented and modified by me.

require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/EnquiryController.php';

require_admin();

$listUrl = BASE_URL . 'views/admin/enquiries.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect($listUrl);
}

$controller = new EnquiryController();
$id = (int) ($_POST['message_id'] ?? 0);
$enquiry = $controller->get($id);

if (!$enquiry) {
    $_SESSION['error'] = 'Enquiry not found.';
    redirect($listUrl);
}

$openUrl = $listUrl . '?open=' . $id;

switch ((string) ($_POST['mode'] ?? '')) {
    case 'reply':
        $result = $controller->reply($enquiry, $_POST['reply'] ?? '');
        if ($result === true) {
            hm_form_success($openUrl, 'Reply emailed to ' . $enquiry['sender_name'] . '.');
        }
        hm_form_error($result, [], $openUrl);
        break;
    case 'close':
        $controller->close($id);
        $_SESSION['success'] = 'Enquiry closed.';
        break;
    case 'reopen':
        $controller->reopen($id);
        $_SESSION['success'] = 'Enquiry moved back to new.';
        redirect($openUrl);
        break;
    case 'delete':
        $controller->delete($id);
        $_SESSION['success'] = 'Enquiry deleted.';
        break;
}

redirect($listUrl);
