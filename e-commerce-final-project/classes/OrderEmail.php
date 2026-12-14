<?php
// AI use: approach discussed with AI; implemented and modified by me.

require_once __DIR__ . '/../core/email_layout.php';

class OrderEmail
{
    public static function sendConfirmation(array $order, array $items)
    {
        $number = hm_order_number($order);
        $firstName = self::firstName($order);

        return self::send($order, 'Your ' . HM_SITE_NAME . ' order ' . $number, [
            'label' => 'Order received',
            'title' => 'Thank you for your order',
            'intro' => 'Hello ' . $firstName . ', we have received your payment and your order is being prepared. '
                . (hm_is_pickup($order) ? 'We will email you when it is ready to collect from our workshop.' : 'We will email you when it is out for delivery.'),
            'highlight' => ['Order', $number],
            'lines' => self::lines($items),
            'details' => self::totals($order) + self::delivery($order),
            'button' => ['View your order', self::orderUrl($order)],
        ]);
    }

    public static function notifyStore(array $order, array $items, array $shortages = [])
    {
        $number = hm_order_number($order);
        $notes = [];
        if ($shortages) {
            $notes[] = 'Not enough stock for: ' . implode('; ', $shortages)
                . '. Contact the customer to agree a wait (made to order) or a refund.';
        }
        if (!empty($order['delivery_notes'])) {
            $notes[] = 'Customer note: ' . $order['delivery_notes'];
        }

        return hm_email_send(hm_store_inbox(), HM_SITE_NAME, ($shortages ? 'Action needed: ' : '') . 'New paid order ' . $number, [
            'label' => $shortages ? 'Stock problem' : 'New order',
            'title' => 'New order ' . $number,
            'intro' => trim(($order['customer_name'] ?? 'A customer') . ' has paid ' . hm_money($order['total_amount'])
                . ' for ' . (hm_is_pickup($order) ? 'in-store pickup.' : 'delivery.')),
            'lines' => self::lines($items),
            'details' => self::totals($order) + self::delivery($order),
            'notes' => $notes,
            'button' => ['Open the order', absolute_url(BASE_URL . 'views/admin/order_view.php?id=' . (int) $order['order_id'])],
        ]);
    }

    public static function sendStatusUpdate(array $order, array $items)
    {
        $number = hm_order_number($order);
        $status = $order['order_status'];
        $firstName = self::firstName($order);

        $messages = [
            'processing' => ['Your order is being prepared', 'Hello ' . $firstName . ', we are preparing your order. '
                . (hm_is_pickup($order) ? 'We will email you again when it is ready to collect.' : 'We will email you again when it leaves our workshop.')],
            'out_for_delivery' => ['Your order is on its way', 'Hello ' . $firstName . ', your order is out for delivery. Our rider will call you on ' . $order['delivery_phone'] . ' when they arrive.'],
            'ready_for_pickup' => ['Your order is ready to collect', 'Hello ' . $firstName . ', your order is ready. Collect it from our workshop in ' . HM_STUDIO_LOCATION . ' (' . HM_CONTACT_HOURS . '). Please bring your order number.'],
            'delivered' => hm_is_pickup($order)
                ? ['Your order has been collected', 'Hello ' . $firstName . ', thank you for collecting your order. We hope you enjoy your products.']
                : ['Your order has been delivered', 'Hello ' . $firstName . ', your order has been delivered. We hope you enjoy your products.'],
            'cancelled' => ['Your order has been cancelled', 'Hello ' . $firstName . ', your order has been cancelled. If you paid, your refund will be sent to the same card or mobile money account within 5 to 10 working days.'],
        ];

        if (!isset($messages[$status])) {
            return false;
        }

        [$title, $intro] = $messages[$status];

        return self::send($order, $title . ' (' . $number . ')', [
            'label' => hm_order_status_label($status, $order),
            'title' => $title,
            'intro' => $intro,
            'highlight' => ['Order', $number],
            'lines' => self::lines($items),
            'details' => self::totals($order),
            'button' => ['View your order', self::orderUrl($order)],
        ]);
    }

    public static function sendMomoInstructions(array $order, array $items)
    {
        $number = hm_order_number($order);
        $totals = self::totals($order);
        unset($totals['Total paid']);
        $totals['Amount to send'] = hm_money($order['total_amount']);

        return self::send($order, 'Pay for your ' . HM_SITE_NAME . ' order ' . $number . ' by MoMo', [
            'label' => 'Awaiting MoMo payment',
            'title' => 'Send ' . hm_money($order['total_amount']) . ' by MoMo',
            'intro' => 'Hello ' . self::firstName($order) . ', your items are reserved for ' . momo_hold_hours() . ' hours. '
                . 'Send the amount below to our MoMo number with ' . $number . ' as the reference, '
                . 'then enter the transaction ID from your MoMo message on the payment page. '
                . 'We will email your receipt as soon as we have checked the payment.',
            'highlight' => ['MoMo number', momo_number_display() . ' (' . MOMO_ACCOUNT_NAME . ')'],
            'lines' => self::lines($items),
            'details' => $totals + ['Reference' => $number],
            'notes' => ['Never share your MoMo PIN with anyone. We will never ask for it.'],
            'button' => ['Open the payment page', absolute_url(BASE_URL . 'views/momo_pay.php?order_id=' . (int) $order['order_id'])],
        ]);
    }

    public static function notifyStoreMomo(array $order)
    {
        $number = hm_order_number($order);

        return hm_email_send(hm_store_inbox(), HM_SITE_NAME, 'Check MoMo payment for ' . $number, [
            'label' => 'MoMo payment to check',
            'title' => 'Check the MoMo for ' . hm_money($order['total_amount']),
            'intro' => trim(($order['customer_name'] ?? 'A customer') . ' says they have sent ' . hm_money($order['total_amount'])
                . ' to ' . momo_number_display() . '. Check the MoMo messages on that phone, then confirm or reject the payment.'),
            'details' => [
                'Order' => $number,
                'Amount' => hm_money($order['total_amount']),
                'Transaction ID' => (string) $order['momo_txn_id'],
                'Paid from' => (string) $order['momo_payer_phone'],
            ],
            'button' => ['Confirm or reject', absolute_url(BASE_URL . 'views/admin/order_view.php?id=' . (int) $order['order_id'])],
        ]);
    }

    public static function sendMomoNotReceived(array $order, $txnId)
    {
        $number = hm_order_number($order);

        return self::send($order, 'We could not find your MoMo payment for ' . $number, [
            'label' => 'Payment not found',
            'title' => 'We could not find your MoMo payment',
            'intro' => 'Hello ' . self::firstName($order) . ', we checked our MoMo account but could not find a payment of '
                . hm_money($order['total_amount']) . ($txnId !== '' ? ' with transaction ID ' . $txnId : '') . '. '
                . 'Please check your MoMo message and enter the details again, or call us on ' . HM_CONTACT_PHONE . '. '
                . 'Your items stay reserved until the order closes.',
            'highlight' => ['Order', $number],
            'button' => ['Open the payment page', absolute_url(BASE_URL . 'views/momo_pay.php?order_id=' . (int) $order['order_id'])],
        ]);
    }

    private static function send(array $order, $subject, array $email)
    {
        $to = $order['customer_email'] ?? '';
        if ($to === '' || ($order['customer_status'] ?? 'active') !== 'active') {
            return false;
        }
        return hm_email_send($to, $order['customer_name'] ?? '', $subject, $email);
    }

    private static function firstName(array $order)
    {
        $name = $order['delivery_name'] ?: ($order['customer_name'] ?? '');
        return strtok((string) $name, ' ') ?: 'there';
    }

    private static function lines(array $items)
    {
        $lines = [];
        foreach ($items as $item) {
            $label = $item['product_title'];
            if (!empty($item['size_name'])) {
                $label .= ' (' . hm_option_label($item) . ')';
            }
            $label .= ' x ' . (int) $item['qty'];
            $lines[] = [$label, hm_money((int) $item['qty'] * (float) $item['product_price'])];
        }
        return $lines;
    }

    private static function totals(array $order)
    {
        $rows = ['Subtotal' => hm_money($order['subtotal'])];
        if ((float) ($order['discount_amount'] ?? 0) > 0) {
            $rows['Discount (' . $order['promo_code'] . ')'] = '−' . hm_money($order['discount_amount']);
        }
        if (hm_is_pickup($order)) {
            $rows['In-store pickup'] = 'Free';
        } elseif ((float) $order['delivery_fee'] > 0) {
            $rows['Delivery'] = hm_money($order['delivery_fee']);
        }
        $rows['Total paid'] = hm_money($order['total_amount']);
        return $rows;
    }

    private static function delivery(array $order)
    {
        if (hm_is_pickup($order)) {
            return [
                'Collected by' => trim($order['delivery_name'] . ', ' . $order['delivery_phone'], ', '),
                'Collect from' => 'Our workshop, ' . HM_STUDIO_LOCATION,
            ];
        }

        return [
            'Deliver to' => trim($order['delivery_name'] . ', ' . $order['delivery_phone'], ', '),
            'Address' => trim($order['delivery_address'] . ', ' . $order['delivery_city'], ', '),
        ];
    }

    private static function orderUrl(array $order)
    {
        return absolute_url(BASE_URL . 'views/account/order.php?id=' . (int) $order['order_id']);
    }
}
