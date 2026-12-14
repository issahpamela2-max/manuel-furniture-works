<?php
// AI use: approach discussed with AI; implemented and modified by me.

function momo_is_enabled()
{
    return defined('MOMO_ENABLED') && MOMO_ENABLED
        && defined('MOMO_NUMBER') && hm_normalise_phone(MOMO_NUMBER) !== false
        && defined('MOMO_ACCOUNT_NAME') && trim(MOMO_ACCOUNT_NAME) !== '';
}

function momo_number_display()
{
    $n = (string) hm_normalise_phone(MOMO_NUMBER);
    return substr($n, 0, 3) . ' ' . substr($n, 3, 3) . ' ' . substr($n, 6);
}

function momo_hold_hours()
{
    return defined('MOMO_HOLD_HOURS') ? max(1, (int) MOMO_HOLD_HOURS) : 48;
}

function momo_reference($orderId)
{
    return 'MOMO-' . (int) $orderId;
}

function momo_clean_txn_id($value)
{
    $value = strtoupper(preg_replace('/\s+/', '', (string) $value));
    return preg_match('/^[A-Z0-9][A-Z0-9.\-]{5,29}$/', $value) ? $value : '';
}

function momo_networks()
{
    $networks = [
        'MTN' => ['MTN MoMo', '*170#', 'Dial *170#, choose Transfer Money, then MoMo User.'],
        'Telecel' => ['Telecel Cash', '*110#', 'Dial *110#, choose Send Money, then the network of the number below.'],
        'AirtelTigo' => ['AirtelTigo Money', '*110#', 'Dial *110#, choose Send Money, then the network of the number below.'],
    ];
    $own = defined('MOMO_NETWORK') && isset($networks[MOMO_NETWORK]) ? MOMO_NETWORK : 'MTN';
    return [$own => $networks[$own]] + $networks;
}

function momo_is_order($order)
{
    return is_array($order) && ($order['payment_method'] ?? 'paystack') === 'momo';
}
