<?php
// AI use: approach discussed with AI; implemented and modified by me.

require_once __DIR__ . '/../classes/CustomRequestClass.php';
require_once __DIR__ . '/../classes/CustomEmail.php';
require_once __DIR__ . '/DeliveryController.php';
require_once __DIR__ . '/../core/validation.php';

class CustomRequestController
{
    private $model;

    public function __construct()
    {
        $this->model = new CustomRequestClass();
    }

    public function getRequest($requestId)
    {
        return $this->model->getRequest($requestId);
    }

    public function getRequestForCustomer($requestId, $customerId)
    {
        $request = $this->model->getRequest($requestId);
        return $request && (int) $request['customer_id'] === (int) $customerId ? $request : false;
    }

    public function getRequestsForCustomer($customerId)
    {
        return $this->model->getRequestsForCustomer($customerId);
    }

    public function getAllRequests($status = '')
    {
        return $this->model->getAllRequests(array_key_exists($status, HM_CUSTOM_STATUSES) ? $status : '');
    }

    public function countByStatus()
    {
        return $this->model->countByStatus();
    }

    public function getImages($requestId)
    {
        return $this->model->getImages($requestId);
    }

    public function getImage($imageId)
    {
        return $this->model->getImage($imageId);
    }

    public function getPayments($requestId)
    {
        return $this->model->getPayments($requestId);
    }

    public function paymentSummary(array $request)
    {
        $total = (float) ($request['quote_total'] ?? 0);
        $depositPaid = $this->model->stagePaid($request['request_id'], 'deposit');
        $balancePaid = $this->model->stagePaid($request['request_id'], 'balance');

        $dueStage = null;
        if (in_array($request['status'], ['quoted', 'awaiting_deposit'], true) && !$depositPaid) {
            $dueStage = 'deposit';
        } elseif ($request['status'] === 'ready' && $depositPaid && !$balancePaid) {
            $dueStage = 'balance';
        }

        return [
            'total' => $total,
            'deposit' => hm_custom_deposit($total, $request),
            'balance' => hm_custom_balance($total, $request),
            'rate_label' => hm_custom_rate_label($request),
            'deposit_paid' => $depositPaid,
            'balance_paid' => $balancePaid,
            'due_stage' => $dueStage,
            'due_amount' => $dueStage === 'deposit' ? hm_custom_deposit($total, $request) : ($dueStage === 'balance' ? hm_custom_balance($total, $request) : 0.0),
        ];
    }

    public function submit($customerId, array $post, array $files)
    {
        $errors = [];
        $text = function ($key, $max) use ($post) {
            return mb_substr(trim(strip_tags((string) ($post[$key] ?? ''))), 0, $max);
        };

        $type = (string) ($post['furniture_type'] ?? '');
        if (!in_array($type, HM_CUSTOM_TYPES, true)) {
            $errors['furniture_type'] = 'Choose the kind of piece you would like.';
        }

        $room = (string) ($post['room'] ?? '');
        $room = in_array($room, HM_CUSTOM_ROOMS, true) ? $room : null;

        $description = trim(strip_tags((string) ($post['description'] ?? '')));
        if (mb_strlen($description) < 20) {
            $errors['description'] = 'Tell us a little more about the piece (at least 20 characters).';
        } elseif (mb_strlen($description) > 3000) {
            $errors['description'] = 'Please keep the description under 3,000 characters.';
        }

        $sizes = [];
        foreach (['width_cm', 'depth_cm', 'height_cm'] as $key) {
            $value = trim((string) ($post[$key] ?? ''));
            if ($value === '') {
                $sizes[$key] = null;
            } elseif (!is_numeric($value) || (float) $value <= 0 || (float) $value > 2000) {
                $errors[$key] = 'Enter a size in centimetres between 1 and 2,000, or leave it empty.';
                $sizes[$key] = null;
            } else {
                $sizes[$key] = round((float) $value, 1);
            }
        }

        $quantity = (int) ($post['quantity'] ?? 1);
        if ($quantity < 1 || $quantity > 50) {
            $errors['quantity'] = 'Choose a quantity between 1 and 50.';
        }

        $budget = (string) ($post['budget'] ?? '');
        $budget = in_array($budget, HM_CUSTOM_BUDGETS, true) ? $budget : null;

        $neededBy = trim((string) ($post['needed_by'] ?? ''));
        if ($neededBy !== '') {
            $date = DateTime::createFromFormat('Y-m-d', $neededBy);
            if (!$date || $date->format('Y-m-d') !== $neededBy || $neededBy <= date('Y-m-d')) {
                $errors['needed_by'] = 'Choose a date in the future, or leave it empty.';
            }
        }

        $phone = (string) ($post['contact_phone'] ?? '');
        $phoneError = hm_check_phone($phone);
        if ($phoneError) {
            $errors['contact_phone'] = $phoneError;
        }

        $fulfilment = ($post['fulfilment'] ?? '') === 'delivery' ? 'delivery' : 'pickup';
        $areaId = null;
        $address = null;
        if ($fulfilment === 'delivery') {
            $choice = (new DeliveryController())->resolveChoice('delivery', (int) ($post['delivery_area_id'] ?? 0));
            if (is_string($choice)) {
                $errors['delivery_area_id'] = $choice;
            } else {
                $areaId = (int) $choice['area']['area_id'];
            }
            $address = $text('delivery_address', 255);
            if ($address === '') {
                $errors['delivery_address'] = 'Enter the delivery address.';
            }
        }

        $productId = (int) ($post['product_id'] ?? 0) ?: null;

        $photos = $this->collectPhotos($files['photos'] ?? null, $photoError);
        if ($photoError) {
            $errors['photos'] = $photoError;
        }

        if ($errors) {
            return ['ok' => false, 'message' => 'Please check the highlighted fields.', 'errors' => $errors];
        }

        $id = $this->model->createRequest([
            'customer_id' => (int) $customerId,
            'product_id' => $productId,
            'furniture_type' => $type,
            'room' => $room,
            'description' => $description,
            'width_cm' => $sizes['width_cm'],
            'depth_cm' => $sizes['depth_cm'],
            'height_cm' => $sizes['height_cm'],
            'material' => $text('material', 120) ?: null,
            'finish' => $text('finish', 120) ?: null,
            'quantity' => $quantity,
            'budget' => $budget,
            'needed_by' => $neededBy !== '' ? $neededBy : null,
            'contact_phone' => hm_normalise_phone($phone),
            'fulfilment' => $fulfilment,
            'delivery_area_id' => $areaId,
            'delivery_address' => $address,
        ]);

        if (!$id) {
            return ['ok' => false, 'message' => 'We could not save your request. Please try again.', 'errors' => []];
        }

        foreach ($photos as $tmp => $extension) {
            $name = 'req' . $id . '_' . bin2hex(random_bytes(12)) . '.' . $extension;
            if (move_uploaded_file($tmp, HM_CUSTOM_PHOTO_DIR . $name)) {
                $this->model->addImage($id, $name);
            } else {
                error_log('Custom request ' . $id . ': could not save an uploaded photo.');
            }
        }

        $request = $this->model->getRequest($id);
        CustomEmail::received($request);
        CustomEmail::newRequestForStore($request);

        return ['ok' => true, 'id' => $id];
    }

    private function collectPhotos($upload, &$error)
    {
        $error = '';
        $photos = [];
        if (!$upload || !is_array($upload['name'] ?? null)) {
            return $photos;
        }

        $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        $finfo = new finfo(FILEINFO_MIME_TYPE);

        foreach ($upload['name'] as $i => $name) {
            $code = $upload['error'][$i] ?? UPLOAD_ERR_NO_FILE;
            if ($code === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            if ($code !== UPLOAD_ERR_OK) {
                $error = 'One of the photos could not be uploaded. Each photo must be under 5 MB.';
                return [];
            }
            if ($upload['size'][$i] > HM_CUSTOM_MAX_PHOTO_BYTES) {
                $error = 'Each photo must be under 5 MB.';
                return [];
            }
            $mime = $finfo->file($upload['tmp_name'][$i]);
            if (!isset($allowed[$mime])) {
                $error = 'Photos must be JPEG, PNG or WebP images.';
                return [];
            }
            $photos[$upload['tmp_name'][$i]] = $allowed[$mime];
        }

        if (count($photos) > HM_CUSTOM_MAX_PHOTOS) {
            $error = 'You can attach up to ' . HM_CUSTOM_MAX_PHOTOS . ' photos.';
            return [];
        }

        if ($photos && !is_dir(HM_CUSTOM_PHOTO_DIR) && !mkdir(HM_CUSTOM_PHOTO_DIR, 0755, true)) {
            $error = 'Photos cannot be saved right now. Please try again later.';
            return [];
        }

        return $photos;
    }

    public function accept(array $request, $method)
    {
        if (!in_array($method, ['online', 'in_person'], true)) {
            return 'Choose how you would like to pay the deposit.';
        }
        if (!in_array($request['status'], ['quoted', 'awaiting_deposit'], true)) {
            return 'This quote can no longer be accepted.';
        }

        $this->model->acceptQuote($request['request_id'], $method);
        $request = $this->model->getRequest($request['request_id']);

        if ($method === 'in_person') {
            CustomEmail::payInPerson($request);
            return true;
        }

        return $this->startOnlinePayment($request, 'deposit');
    }

    public function decline(array $request)
    {
        if (!$this->model->changeStatus($request['request_id'], ['quoted'], 'declined')) {
            return 'This quote can no longer be declined.';
        }
        CustomEmail::declinedForStore($request);
        return true;
    }

    public function startOnlinePayment(array $request, $stage)
    {
        $summary = $this->paymentSummary($request);
        if ($summary['due_stage'] !== $stage || $summary['due_amount'] <= 0) {
            return 'There is nothing to pay for this request right now.';
        }
        if (!paystack_is_configured()) {
            return 'Online payment is not available right now. You can pay in person at the workshop.';
        }

        $reference = 'HC_' . (int) $request['request_id'] . '_' . $stage . '_' . time() . '_' . bin2hex(random_bytes(4));
        $paymentId = $this->model->addPayment($request['request_id'], $stage, 'online', $summary['due_amount'], 'pending', $reference);
        if (!$paymentId) {
            return 'We could not start the payment. Please try again.';
        }

        $response = paystack_initialize(
            $request['customer_email'],
            paystack_amount($summary['due_amount']),
            $reference,
            absolute_url(BASE_URL . 'actions/verify_custom_payment_action.php'),
            ['request_id' => (int) $request['request_id'], 'stage' => $stage, 'customer_id' => (int) $request['customer_id']],
            ['card', 'mobile_money']
        );

        if (empty($response['status']) || empty($response['data']['authorization_url'])) {
            $this->model->markPaymentFailed($paymentId);
            return 'Payment could not be started: ' . ($response['message'] ?? 'Paystack did not reply.');
        }

        return ['redirect' => $response['data']['authorization_url']];
    }

    public function completeOnlinePayment($reference, array $transaction)
    {
        $payment = $this->model->getPaymentByReference($reference);
        if (!$payment) {
            return ['ok' => false, 'request_id' => 0, 'message' => 'We could not find a payment with this reference.'];
        }
        $requestId = (int) $payment['request_id'];

        if ($payment['status'] === 'paid') {
            return ['ok' => true, 'request_id' => $requestId, 'message' => 'Payment already recorded.'];
        }

        $paidAmount = (int) ($transaction['amount'] ?? 0);
        $currency = strtoupper((string) ($transaction['currency'] ?? ''));

        if (($transaction['status'] ?? '') !== 'success') {
            $this->model->markPaymentFailed($payment['payment_id']);
            return ['ok' => false, 'request_id' => $requestId, 'message' => 'Your payment was not completed. You can try again.'];
        }
        if ($paidAmount !== paystack_amount($payment['amount']) || $currency !== strtoupper(PAYSTACK_CURRENCY)) {
            $this->model->markPaymentFailed($payment['payment_id']);
            error_log('Custom payment ' . $reference . ': amount or currency did not match.');
            return ['ok' => false, 'request_id' => $requestId, 'message' => 'The amount paid did not match. Please contact us with reference ' . $reference . '.'];
        }

        $paidAt = !empty($transaction['paid_at']) && strtotime($transaction['paid_at']) !== false
            ? date('Y-m-d H:i:s', strtotime($transaction['paid_at']))
            : date('Y-m-d H:i:s');

        if ($this->model->markPaymentPaid($payment['payment_id'], $transaction['channel'] ?? null, $paidAt)) {
            $this->afterPayment($requestId, $payment['stage'], (float) $payment['amount'], 'online');
        }

        return ['ok' => true, 'request_id' => $requestId, 'message' => 'Payment received. Thank you!'];
    }

    private function afterPayment($requestId, $stage, $amount, $method)
    {
        if ($stage === 'deposit') {
            $this->model->changeStatus($requestId, ['quoted', 'awaiting_deposit'], 'in_production');
        }
        $request = $this->model->getRequest($requestId);
        CustomEmail::paymentReceived($request, $stage, $amount, $method);
    }

    public function quote(array $request, array $post)
    {
        if (!in_array($request['status'], ['submitted', 'under_review', 'quoted'], true)) {
            return 'A quote can only be sent before the customer accepts it.';
        }

        $price = trim((string) ($post['quote_price'] ?? ''));
        if (!is_numeric($price) || (float) $price <= 0 || (float) $price > 1000000) {
            return 'Enter the price of the piece in cedis.';
        }

        $fee = 0.0;
        if ($request['fulfilment'] === 'delivery') {
            $feeText = trim((string) ($post['quote_delivery_fee'] ?? ''));
            if (!is_numeric($feeText) || (float) $feeText < 0 || (float) $feeText > 100000) {
                return 'Enter the delivery fee in cedis (0 for free delivery).';
            }
            $fee = round((float) $feeText, 2);
        }

        $lead = mb_substr(trim(strip_tags((string) ($post['quote_lead_time'] ?? ''))), 0, 60);
        if ($lead === '') {
            return 'Enter how long it will take to make, for example "3 to 4 weeks".';
        }
        $notes = mb_substr(trim(strip_tags((string) ($post['quote_notes'] ?? ''))), 0, 2000);

        $price = round((float) $price, 2);
        if (!$this->model->saveQuote($request['request_id'], $price, $fee, $price + $fee, $lead, $notes !== '' ? $notes : null)) {
            return 'The quote could not be saved.';
        }

        CustomEmail::quoteSent($this->model->getRequest($request['request_id']));
        return true;
    }

    public function recordInPersonPayment(array $request, $adminId)
    {
        $summary = $this->paymentSummary($request);
        if (!$summary['due_stage']) {
            return 'There is no payment due for this request.';
        }

        $paid = $this->model->addPayment(
            $request['request_id'], $summary['due_stage'], 'in_person', $summary['due_amount'], 'paid',
            null, (int) $adminId, date('Y-m-d H:i:s')
        );
        if (!$paid) {
            return 'The payment could not be recorded.';
        }

        $this->afterPayment($request['request_id'], $summary['due_stage'], $summary['due_amount'], 'in_person');
        return true;
    }

    public function markReady(array $request)
    {
        if (!$this->model->changeStatus($request['request_id'], ['in_production'], 'ready')) {
            return 'Only pieces in production can be marked ready.';
        }
        $request = $this->model->getRequest($request['request_id']);
        $summary = $this->paymentSummary($request);
        CustomEmail::ready($request, $summary['balance_paid'] ? 0 : $summary['balance']);
        return true;
    }

    public function markCompleted(array $request)
    {
        if (!$this->model->stagePaid($request['request_id'], 'balance')) {
            return 'Record the balance payment before completing the order.';
        }
        if (!$this->model->changeStatus($request['request_id'], ['ready'], 'completed')) {
            return 'Only ready orders can be completed.';
        }
        CustomEmail::completed($request);
        return true;
    }

    public function startReview(array $request)
    {
        if (!$this->model->changeStatus($request['request_id'], ['submitted'], 'under_review')) {
            return 'Only new requests can be moved to "Under review".';
        }
        CustomEmail::underReview($request);
        return true;
    }

    public function reject(array $request, $reason)
    {
        $reason = mb_substr(trim(strip_tags((string) $reason)), 0, 1000);
        if ($reason === '') {
            return 'Tell the customer why the request cannot be made.';
        }
        if (!$this->model->changeStatus($request['request_id'], ['submitted', 'under_review', 'quoted'], 'rejected')) {
            return 'A request can only be rejected before the customer accepts a quotation.';
        }
        $this->model->setAdminNote($request['request_id'], $reason);
        CustomEmail::rejected($request, $reason);
        return true;
    }

    public function cancel(array $request, $note)
    {
        $note = mb_substr(trim(strip_tags((string) $note)), 0, 1000);
        if (!$this->model->changeStatus($request['request_id'], ['submitted', 'under_review', 'quoted', 'awaiting_deposit', 'in_production', 'ready'], 'cancelled')) {
            return 'This request can no longer be cancelled.';
        }
        if ($note !== '') {
            $this->model->setAdminNote($request['request_id'], $note);
        }
        CustomEmail::cancelled($request, $note);
        return true;
    }
}
