<?php
// AI use: approach discussed with AI; implemented and modified by me.

require_once __DIR__ . '/../core/email_layout.php';

class CustomEmail
{
    public static function received(array $request)
    {
        return self::toCustomer($request, 'We received your custom request ' . hm_custom_number($request), [
            'label' => 'Request received',
            'title' => 'Thank you for your request',
            'intro' => 'Hello ' . self::firstName($request) . ', our workshop team will look at your request and send you a quote, usually ' . hm_t('quote_time') . '.',
            'details' => self::summary($request),
            'button' => ['View your request', self::url($request)],
        ]);
    }

    public static function newRequestForStore(array $request)
    {
        return hm_email_send(hm_store_inbox(), HM_SITE_NAME, 'New custom request ' . hm_custom_number($request), [
            'label' => 'New custom request',
            'title' => $request['furniture_type'] . ' for ' . $request['customer_name'],
            'intro' => 'A customer has sent a custom furniture request. Open it in the admin area to send a quote.',
            'details' => self::summary($request) + ['Customer' => $request['customer_name'] . ', ' . $request['contact_phone']],
            'button' => ['Open the request', absolute_url(BASE_URL . 'views/admin/custom_request.php?id=' . (int) $request['request_id'])],
        ]);
    }

    public static function quoteSent(array $request)
    {
        $total = (float) $request['quote_total'];
        $details = ['Price' => hm_money($request['quote_price'])];
        if ($request['fulfilment'] === 'delivery') {
            $details['Delivery'] = hm_money($request['quote_delivery_fee']);
        }
        $details += [
            'Total' => hm_money($total),
            'Deposit to start (' . hm_custom_rate_label($request) . ')' => hm_money(hm_custom_deposit($total, $request)),
            'Balance when ready' => hm_money(hm_custom_balance($total, $request)),
            'Estimated time' => $request['quote_lead_time'] ?: 'To be confirmed',
        ];

        return self::toCustomer($request, 'Your quote for ' . hm_custom_number($request), [
            'label' => 'Your quote is ready',
            'title' => 'Here is your quote',
            'intro' => 'Hello ' . self::firstName($request) . ', we have priced your ' . strtolower($request['furniture_type'])
                . '. Accept the quote and pay the ' . hm_custom_rate_label($request) . ' deposit online (card or mobile money) or in person at our workshop, and we will start making it.',
            'details' => $details,
            'notes' => $request['quote_notes'] ? [$request['quote_notes']] : [],
            'button' => ['View and accept the quote', self::url($request)],
        ]);
    }

    public static function payInPerson(array $request)
    {
        return self::toCustomer($request, 'Next step for ' . hm_custom_number($request), [
            'label' => 'Quote accepted',
            'title' => 'Pay your deposit at the workshop',
            'intro' => 'Hello ' . self::firstName($request) . ', thank you for accepting your quote. Visit our workshop in '
                . HM_STUDIO_LOCATION . ' (' . HM_CONTACT_HOURS . ') to pay the deposit, and we will start production. You can still pay online from your account if that is easier.',
            'highlight' => ['Deposit', hm_money(hm_custom_deposit($request['quote_total'], $request))],
            'button' => ['View your request', self::url($request)],
        ]);
    }

    public static function paymentReceived(array $request, $stage, $amount, $method)
    {
        $isDeposit = $stage === 'deposit';
        return self::toCustomer($request, ($isDeposit ? 'Deposit' : 'Payment') . ' received for ' . hm_custom_number($request), [
            'label' => $isDeposit ? 'Deposit received' : 'Balance received',
            'title' => $isDeposit ? 'Your piece is now in production' : 'Thank you, your order is fully paid',
            'intro' => 'Hello ' . self::firstName($request) . ', we have received your ' . ($isDeposit ? 'deposit' : 'final payment') . '. '
                . ($isDeposit
                    ? 'Our team has started making your ' . strtolower($request['furniture_type']) . '. We will email you when it is ready.'
                    : ($request['fulfilment'] === 'delivery' ? 'We will be in touch to arrange delivery.' : 'You can collect it from our workshop.')),
            'details' => [
                'Amount' => hm_money($amount),
                'Paid' => hm_custom_payment_method_label($method),
            ],
            'button' => ['View your request', self::url($request)],
        ]);
    }

    public static function ready(array $request, $balanceDue)
    {
        $pickup = $request['fulfilment'] === 'pickup';
        return self::toCustomer($request, 'Your piece is ready (' . hm_custom_number($request) . ')', [
            'label' => 'Ready',
            'title' => 'Your ' . strtolower($request['furniture_type']) . ' is ready',
            'intro' => 'Hello ' . self::firstName($request) . ', your piece is finished. '
                . ($balanceDue > 0
                    ? 'Please pay the balance online (card or mobile money) or in person at the workshop. '
                    : '')
                . ($pickup ? 'You can collect it from our workshop in ' . HM_STUDIO_LOCATION . ' (' . HM_CONTACT_HOURS . ').' : 'We will call you to arrange delivery.'),
            'highlight' => $balanceDue > 0 ? ['Balance due', hm_money($balanceDue)] : null,
            'button' => ['View your request', self::url($request)],
        ]);
    }

    public static function completed(array $request)
    {
        return self::toCustomer($request, 'Thank you for your order (' . hm_custom_number($request) . ')', [
            'label' => 'Completed',
            'title' => 'Enjoy your new piece',
            'intro' => 'Hello ' . self::firstName($request) . ', your custom order is complete. Thank you for choosing ' . HM_SITE_NAME . '.',
            'button' => ['View your request', self::url($request)],
        ]);
    }

    public static function underReview(array $request)
    {
        return self::toCustomer($request, 'We are reviewing your request ' . hm_custom_number($request), [
            'label' => 'Under review',
            'title' => 'Our workshop is looking at your request',
            'intro' => 'Hello ' . self::firstName($request) . ', our team is now reviewing your ' . strtolower($request['furniture_type'])
                . ' request to check the design, materials and sizes. We will send you a quotation, or contact you if we have questions.',
            'details' => self::summary($request),
            'button' => ['View your request', self::url($request)],
        ]);
    }

    public static function rejected(array $request, $reason)
    {
        return self::toCustomer($request, 'About your custom request ' . hm_custom_number($request), [
            'label' => 'Request reviewed',
            'title' => 'We are not able to make this piece',
            'intro' => 'Hello ' . self::firstName($request) . ', thank you for your request. After reviewing it, our workshop is not able to make this piece as described.',
            'notes' => [$reason, 'You are welcome to send a new request or contact us to talk about other options.'],
            'button' => ['View your request', self::url($request)],
        ]);
    }

    public static function cancelled(array $request, $note)
    {
        return self::toCustomer($request, 'Your custom request ' . hm_custom_number($request) . ' was cancelled', [
            'label' => 'Cancelled',
            'title' => 'Your request has been cancelled',
            'intro' => 'Hello ' . self::firstName($request) . ', your custom request has been cancelled. '
                . 'If you paid a deposit, we will contact you about your refund.',
            'notes' => $note !== '' ? [$note] : [],
            'button' => ['View your request', self::url($request)],
        ]);
    }

    public static function declinedForStore(array $request)
    {
        return hm_email_send(hm_store_inbox(), HM_SITE_NAME, 'Quote declined for ' . hm_custom_number($request), [
            'label' => 'Quote declined',
            'title' => $request['customer_name'] . ' declined the quote',
            'intro' => 'The customer declined the quote of ' . hm_money($request['quote_total']) . ' for their ' . strtolower($request['furniture_type']) . '.',
            'button' => ['Open the request', absolute_url(BASE_URL . 'views/admin/custom_request.php?id=' . (int) $request['request_id'])],
        ]);
    }

    private static function summary(array $request)
    {
        $rows = [
            'Request' => hm_custom_number($request),
            'Piece' => $request['furniture_type'] . ((int) $request['quantity'] > 1 ? ' x ' . (int) $request['quantity'] : ''),
        ];
        $size = hm_custom_dimensions($request);
        if ($size !== '') {
            $rows['Size'] = $size;
        }
        $rows['Get it by'] = $request['fulfilment'] === 'pickup' ? 'Pickup from the workshop' : 'Delivery to ' . ($request['area_name'] ?? 'your area');
        return $rows;
    }

    private static function toCustomer(array $request, $subject, array $email)
    {
        if (($request['customer_status'] ?? 'active') !== 'active' || empty($request['customer_email'])) {
            return false;
        }
        $email = array_filter($email, function ($value) { return $value !== null; });
        return hm_email_send($request['customer_email'], $request['customer_name'], $subject, $email);
    }

    private static function firstName(array $request)
    {
        return strtok((string) $request['customer_name'], ' ') ?: 'there';
    }

    private static function url(array $request)
    {
        return absolute_url(BASE_URL . 'views/account/custom_request.php?id=' . (int) $request['request_id']);
    }
}
