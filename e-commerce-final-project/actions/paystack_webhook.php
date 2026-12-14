<?php
// AI use: approach discussed with AI; implemented and modified by me.

define('HM_SKIP_CSRF', true);

require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/OrderController.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit;
}

$payload = file_get_contents('php://input');
$signature = $_SERVER['HTTP_X_PAYSTACK_SIGNATURE'] ?? '';

if (!paystack_is_configured()
    || $signature === ''
    || !hash_equals(hash_hmac('sha512', $payload, PAYSTACK_SECRET_KEY), $signature)) {
    hm_security_log('webhook_bad_signature');
    http_response_code(401);
    exit;
}

$event = json_decode($payload, true);

http_response_code(200);

if (($event['event'] ?? '') !== 'charge.success') {
    exit;
}

$data = $event['data'] ?? [];
$reference = (string) ($data['reference'] ?? '');

if (strpos($reference, 'HC_') === 0) {
    require_once __DIR__ . '/../controllers/CustomRequestController.php';
    $result = (new CustomRequestController())->completeOnlinePayment($reference, $data);
    if (!$result['ok']) {
        error_log('Paystack webhook (custom): ' . $result['message'] . ' Reference ' . $reference);
    }
    exit;
}

$outcome = (new OrderController())->confirmPayment($reference, $data);
if ($outcome['result'] !== 'paid') {
    error_log('Paystack webhook: ' . $outcome['result'] . ' for reference ' . $reference);
}
