<?php
// AI use: approach discussed with AI; implemented and modified by me.

require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/EnquiryController.php';
require_once __DIR__ . '/../core/validation.php';

$page = BASE_URL . 'views/pages/contact.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect($page);
}

$name = trim(preg_replace('/\s+/', ' ', (string) ($_POST['name'] ?? '')));
$email = strtolower(trim((string) ($_POST['email'] ?? '')));
$phone = trim((string) ($_POST['phone'] ?? ''));
$subject = (string) ($_POST['subject'] ?? '');
$message = trim((string) ($_POST['message'] ?? ''));

$errors = array_filter([
    'name' => hm_check_name($name),
    'email' => hm_check_email($email),
    'phone' => $phone !== '' ? hm_check_phone($phone) : '',
    'message' => mb_strlen($message) < 10 ? 'Write a message of at least 10 characters.'
        : (mb_strlen($message) > 2000 ? 'Keep your message under 2,000 characters.' : ''),
]);

$subjects = hm_list('contact_subjects') ?: ['Something else'];
if (!in_array($subject, $subjects, true)) {
    $subject = end($subjects);
}

if ($errors) {
    hm_form_error('Please check the highlighted fields.', $errors, $page);
}

if (time() - ($_SESSION['contact_sent_at'] ?? 0) < 60) {
    hm_form_error('Please wait a minute before sending another message.', [], $page);
}

$saved = (new EnquiryController())->receive(
    get_customer_id(),
    $name,
    $email,
    $phone !== '' ? hm_normalise_phone($phone) : '',
    $subject,
    $message
);

if (!$saved) {
    hm_form_error('We could not send your message. Please call or WhatsApp us instead.', [], $page);
}

$_SESSION['contact_sent_at'] = time();

hm_form_success($page, hm_t('contact_thanks'));
