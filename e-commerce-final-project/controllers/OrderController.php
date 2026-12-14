<?php
// AI use: approach discussed with AI; implemented and modified by me.

require_once __DIR__ . '/../classes/OrderClass.php';
require_once __DIR__ . '/../classes/StockClass.php';
require_once __DIR__ . '/../classes/CartClass.php';
require_once __DIR__ . '/../classes/OrderEmail.php';
require_once __DIR__ . '/PromoController.php';
require_once __DIR__ . '/CartController.php';
require_once __DIR__ . '/DeliveryController.php';
require_once __DIR__ . '/../core/validation.php';

class OrderController
{
    private $orderModel;

    public function __construct()
    {
        $this->orderModel = new OrderClass();
    }

    public function createOrder(
        $customerId,
        $items,
        $delivery,
        $subtotal,
        $deliveryFee,
        $total,
        $promo = null
    ) {
        return $this->orderModel->createOrder(
            $customerId,
            $items,
            $delivery,
            $subtotal,
            $deliveryFee,
            $total,
            $promo
        );
    }

    public function getOrderById($orderId)
    {
        return $this->orderModel->getOrderById($orderId);
    }

    public function getAllOrders()
    {
        return $this->orderModel->getAllOrders();
    }

    public function getOrderCount()
    {
        return $this->orderModel->getOrderCount();
    }

    public function getPaidOrderCount()
    {
        return $this->orderModel->getPaidOrderCount();
    }

    public function getOrderWithCustomer($orderId)
    {
        return $this->orderModel->getOrderWithCustomer($orderId);
    }

    public function getOrderForCustomer($orderId, $customerId)
    {
        return $this->orderModel->getOrderForCustomer(
            $orderId,
            $customerId
        );
    }

    public function getOrderByReference($reference)
    {
        return $this->orderModel->getOrderByReference($reference);
    }

    public function getStatusHistory($orderId)
    {
        return $this->orderModel->getStatusHistory($orderId);
    }

    public function getOrderItems($orderId)
    {
        return $this->orderModel->getOrderItems($orderId);
    }

    public function setPaymentReference($orderId, $reference)
    {
        return $this->orderModel->setPaymentReference(
            $orderId,
            $reference
        );
    }

    public function markPaid($orderId, $reference, $channel, $paidAt)
    {
        return $this->orderModel->markPaid(
            $orderId,
            $reference,
            $channel,
            $paidAt
        );
    }

    public function markFailed($orderId, $reference)
    {
        return $this->orderModel->markFailed($orderId, $reference);
    }

    public function getOrdersForCustomer($customerId)
    {
        return $this->orderModel->getOrdersForCustomer((int) $customerId);
    }

    public function startCheckout($customerId, array $customer, array $post)
    {
        $payByMomo = ($post['payment_method'] ?? '') === 'momo';
        if ($payByMomo && !momo_is_enabled()) {
            return ['error' => 'Paying with MoMo directly is not available at the moment. Please pay with Paystack.', 'back' => 'checkout'];
        }
        if (!$payByMomo && !paystack_is_configured()) {
            return ['error' => 'Paystack test keys are not configured. Add them to core/paystack_config.php.', 'back' => 'checkout'];
        }

        $cartController = new CartController();
        $cartItems = $cartController->getCartItems($customerId);
        if (!$cartItems) {
            return ['error' => 'Your cart is empty. Add a product before checking out.', 'back' => 'cart'];
        }

        $deliveryName = trim(preg_replace('/\s+/', ' ', (string) ($post['delivery_name'] ?? '')));
        $deliveryPhone = (string) ($post['delivery_phone'] ?? '');
        $deliveryAddress = trim((string) ($post['delivery_address'] ?? ''));
        $deliveryNotes = trim(strip_tags((string) ($post['delivery_notes'] ?? '')));

        $choice = (new DeliveryController())->resolveChoice((string) ($post['fulfilment'] ?? ''), (int) ($post['delivery_area_id'] ?? 0));
        if (is_string($choice)) {
            return ['error' => $choice, 'back' => 'checkout'];
        }
        $isPickup = $choice['fulfilment'] === 'pickup';
        if ($isPickup) {
            $deliveryAddress = '';
        }

        $problems = array_filter([
            hm_check_name($deliveryName),
            hm_check_phone($deliveryPhone),
            !$isPickup && $deliveryAddress === '' ? 'Enter your delivery address.' : '',
            mb_strlen($deliveryAddress) > 255 || mb_strlen($deliveryNotes) > 255 ? 'The address and notes must be 255 characters or fewer.' : '',
        ]);
        if ($problems) {
            return ['error' => reset($problems), 'back' => 'checkout'];
        }

        if ($cartController->stockProblems($customerId)) {
            return ['error' => 'Some items in your cart are no longer available in that quantity. Please update your cart.', 'back' => 'cart'];
        }

        $subtotal = 0.0;
        foreach ($cartItems as $item) {
            $subtotal += (int) $item['qty'] * (float) $item['product_price'];
        }

        $promo = null;
        $promoCode = PromoController::clean($post['promo_code'] ?? '');
        if ($promoCode !== '') {
            $promo = (new PromoController())->evaluate($promoCode, $subtotal);
            if (is_string($promo)) {
                return ['error' => $promo, 'back' => 'checkout'];
            }
        }
        $discount = $promo ? (float) $promo['discount'] : 0.0;
        $deliveryFee = $choice['fee'];
        $total = round($subtotal - $discount + $deliveryFee, 2);
        $area = $choice['area'];
        $phone = hm_normalise_phone($deliveryPhone);

        $orderId = $this->orderModel->createOrder(
            $customerId,
            $cartItems,
            [
                'name' => $deliveryName,
                'phone' => $phone,
                'city' => $area ? $area['area_name'] . ($area['region'] !== '' && $area['region'] !== $area['area_name'] ? ', ' . $area['region'] : '') : '',
                'address' => $deliveryAddress,
                'notes' => $deliveryNotes,
                'fulfilment' => $choice['fulfilment'],
                'area_id' => $area ? (int) $area['area_id'] : null,
            ],
            $subtotal,
            $deliveryFee,
            $total,
            $promo ? ['code' => $promo['code'], 'discount' => $discount] : null
        );
        if (!$orderId) {
            return ['error' => 'We could not create your order. Please try again.', 'back' => 'checkout'];
        }

        if ($payByMomo) {
            return $this->startMomoPayment($orderId, $customerId, $cartItems);
        }

        $reference = paystack_reference($orderId);
        $this->orderModel->setPaymentReference($orderId, $reference);

        $response = paystack_initialize(
            $customer['customer_email'],
            paystack_amount($total),
            $reference,
            absolute_url(BASE_URL . 'actions/verify_payment_action.php'),
            ['order_id' => $orderId, 'customer_id' => $customerId, 'fulfilment' => $choice['fulfilment'], 'delivery_name' => $deliveryName, 'delivery_phone' => $phone]
        );

        if (empty($response['status']) || empty($response['data']['authorization_url'])) {
            $this->orderModel->markFailed($orderId, $reference);
            return ['error' => 'Payment could not be started: ' . ($response['message'] ?? 'Paystack did not return a checkout page.'), 'back' => 'checkout'];
        }

        return ['redirect' => $response['data']['authorization_url']];
    }

    const PENDING_HOURS = 24;

    public function expireStalePending()
    {
        $closed = $this->orderModel->expirePending(self::PENDING_HOURS, momo_hold_hours());
        $stock = new StockClass();
        foreach ($closed as $orderId) {
            $stock->restockForOrder($orderId);
        }
        return count($closed);
    }

    private function startMomoPayment($orderId, $customerId, array $cartItems)
    {
        $this->orderModel->setMomoMethod($orderId, momo_reference($orderId));
        (new StockClass())->deductForOrder($orderId);

        $cart = new CartClass();
        foreach ($cartItems as $item) {
            $cart->removeFromCart((int) $item['p_id'], (int) $customerId, (int) ($item['size_id'] ?? 0));
        }

        $order = $this->orderModel->getOrderWithCustomer($orderId);
        if ($order) {
            OrderEmail::sendMomoInstructions($order, $this->orderModel->getOrderItems($orderId));
        }

        return ['redirect' => BASE_URL . 'views/momo_pay.php?order_id=' . (int) $orderId];
    }

    public function submitMomoPayment($orderId, $customerId, $txnId, $payerPhone)
    {
        $order = $this->orderModel->getOrderForCustomer((int) $orderId, (int) $customerId);
        if (!$order || !momo_is_order($order)) {
            return 'We could not find that order.';
        }
        if ($order['order_status'] !== 'pending' || $order['payment_status'] !== 'pending') {
            return 'This order is not waiting for a payment.';
        }

        $txnId = momo_clean_txn_id($txnId);
        if ($txnId === '') {
            return 'Enter the transaction ID from your MoMo message. It is a long number, for example 51234567890.';
        }
        $phone = hm_normalise_phone($payerPhone);
        if ($phone === false) {
            return 'Enter the MoMo number you paid from: 10 digits starting with 0.';
        }
        $used = 'That transaction ID has already been used for another order. Please check your MoMo message.';
        if ($this->orderModel->momoTxnUsed($txnId, (int) $orderId)) {
            return $used;
        }

        $result = $this->orderModel->submitMomo((int) $orderId, (int) $customerId, $txnId, $phone);
        if ($result === 'duplicate') {
            return $used;
        }
        if ($result !== 'ok') {
            return 'We could not save your payment details. Please try again.';
        }

        $order = $this->orderModel->getOrderWithCustomer((int) $orderId);
        if ($order) {
            OrderEmail::notifyStoreMomo($order);
        }
        return true;
    }

    public function getMomoToConfirm()
    {
        return $this->orderModel->getMomoToConfirm();
    }

    public function confirmMomoPayment($orderId)
    {
        $order = $this->orderModel->getOrderById((int) $orderId);
        if (!$order || !momo_is_order($order)) {
            return 'We could not find that MoMo order.';
        }
        if ($order['payment_status'] === 'paid') {
            return true;
        }
        if ($order['order_status'] !== 'pending') {
            return 'This order is closed, so the payment cannot be confirmed here. If the money arrived, refund the customer by MoMo or contact them.';
        }

        $reference = $order['payment_reference'] ?: momo_reference($orderId);
        return $this->completePayment($order, $reference, 'momo_direct', date('Y-m-d H:i:s'))
            ? true : 'The payment could not be recorded. Please try again.';
    }

    public function rejectMomoPayment($orderId)
    {
        $order = $this->orderModel->getOrderWithCustomer((int) $orderId);
        if (!$order || !momo_is_order($order)) {
            return 'We could not find that MoMo order.';
        }
        $txnId = (string) $order['momo_txn_id'];
        if (!$this->orderModel->rejectMomo((int) $orderId)) {
            return 'This payment is not waiting to be checked.';
        }
        OrderEmail::sendMomoNotReceived($order, $txnId);
        return true;
    }

    public function confirmPayment($reference, array $transaction, $customerId = null)
    {
        $order = $reference !== '' ? $this->orderModel->getOrderByReference($reference) : false;
        if (!$order || ($customerId !== null && (int) $order['customer_id'] !== (int) $customerId)) {
            return ['result' => 'not_found', 'order' => false];
        }
        if ($order['payment_status'] === 'paid') {
            return ['result' => 'paid', 'order' => $order];
        }

        if ((string) ($transaction['status'] ?? '') !== 'success') {
            $this->orderModel->markFailed((int) $order['order_id'], $reference);
            return ['result' => 'failed', 'order' => $order];
        }

        $paidAmount = (int) ($transaction['amount'] ?? 0);
        $currency = strtoupper((string) ($transaction['currency'] ?? ''));
        if ($paidAmount !== paystack_amount($order['total_amount']) || $currency !== strtoupper(PAYSTACK_CURRENCY)) {
            hm_security_log('payment_mismatch', ['reference' => $reference, 'paid' => $paidAmount, 'currency' => $currency]);
            $this->orderModel->markFailed((int) $order['order_id'], $reference);
            return ['result' => 'mismatch', 'order' => $order];
        }

        $paidAt = !empty($transaction['paid_at']) && strtotime($transaction['paid_at']) !== false
            ? date('Y-m-d H:i:s', strtotime($transaction['paid_at']))
            : date('Y-m-d H:i:s');

        $ok = $this->completePayment($order, $reference, $transaction['channel'] ?? null, $paidAt);
        return ['result' => $ok ? 'paid' : 'error', 'order' => $order];
    }

    public function completePayment($order, $reference, $channel, $paidAt)
    {
        $orderId = (int) $order['order_id'];
        $result = $this->orderModel->markPaid($orderId, $reference, $channel, $paidAt);

        if ($result === false) {
            return false;
        }

        if ($result === 'new') {
            $items = $this->orderModel->getOrderItems($orderId);

            $stock = new StockClass();
            $shortages = [];
            foreach (empty($order['stock_deducted']) ? $items : [] as $item) {
                $left = $stock->getAvailable((int) $item['product_id'], (int) $item['size_id']);
                if ($left < (int) $item['qty']) {
                    $shortages[] = $item['product_title'] . (!empty($item['size_name']) ? ' (' . hm_option_label($item) . ')' : '')
                        . ': ordered ' . (int) $item['qty'] . ', ' . $left . ' in stock';
                }
            }
            $stock->deductForOrder($orderId);

            if (!empty($order['promo_code'])) {
                (new PromoController())->recordUse($order['promo_code']);
            }

            $cart = new CartClass();
            foreach ($items as $item) {
                $cart->removeFromCart((int) $item['product_id'], (int) $order['customer_id'], (int) $item['size_id']);
            }

            $paidOrder = $this->orderModel->getOrderWithCustomer($orderId);
            if ($paidOrder) {
                OrderEmail::sendConfirmation($paidOrder, $items);
                OrderEmail::notifyStore($paidOrder, $items, $shortages);
            }
        }

        return true;
    }

    public function updateStatus($orderId, $newStatus)
    {
        $orderId = (int) $orderId;

        if (!$this->orderModel->updateStatus($orderId, $newStatus)) {
            return 'This order cannot be moved to that status.';
        }

        if ($newStatus === 'cancelled') {
            (new StockClass())->restockForOrder($orderId);
        }

        $order = $this->orderModel->getOrderWithCustomer($orderId);
        if ($order && in_array($newStatus, ['processing', 'out_for_delivery', 'ready_for_pickup', 'delivered', 'cancelled'], true)) {
            OrderEmail::sendStatusUpdate($order, $this->orderModel->getOrderItems($orderId));
        }

        return true;
    }
}
