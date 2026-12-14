<?php
// AI use: approach discussed with AI; implemented and modified by me.

const HM_ORDER_STATUSES = [
    'pending' => 'Awaiting payment',
    'paid' => 'Order received',
    'processing' => 'Being prepared',
    'out_for_delivery' => 'Out for delivery',
    'ready_for_pickup' => 'Ready for pickup',
    'delivered' => 'Delivered',
    'cancelled' => 'Cancelled',
    'failed' => 'Payment not completed',
];

const HM_ORDER_NEXT_STATUSES = [
    'pending' => ['cancelled'],
    'paid' => ['processing', 'cancelled'],
    'processing' => ['out_for_delivery', 'ready_for_pickup', 'cancelled'],
    'out_for_delivery' => ['delivered'],
    'ready_for_pickup' => ['delivered'],
    'delivered' => [],
    'cancelled' => [],
    'failed' => [],
];

const HM_ORDER_STEPS = ['paid', 'processing', 'out_for_delivery', 'delivered'];

function hm_is_pickup($order)
{
    return is_array($order) && ($order['fulfilment'] ?? 'delivery') === 'pickup';
}

function hm_fulfilment_label($order)
{
    return hm_is_pickup($order) ? 'In-store pickup' : 'Delivery';
}

function hm_order_next_statuses($order)
{
    $next = HM_ORDER_NEXT_STATUSES[$order['order_status'] ?? ''] ?? [];
    $skip = hm_is_pickup($order) ? 'out_for_delivery' : 'ready_for_pickup';
    return array_values(array_diff($next, [$skip]));
}

function hm_order_steps($order)
{
    return hm_is_pickup($order)
        ? ['paid', 'processing', 'ready_for_pickup', 'delivered']
        : HM_ORDER_STEPS;
}

function hm_order_status_label($status, $order = null)
{
    if ($status === 'delivered' && hm_is_pickup($order)) {
        return 'Collected';
    }
    if ($status === 'pending' && ($order['payment_status'] ?? '') === 'submitted') {
        return 'Payment being checked';
    }
    return HM_ORDER_STATUSES[$status] ?? ucfirst(str_replace('_', ' ', (string) $status));
}

function hm_order_status_class($status)
{
    switch ($status) {
        case 'delivered':
            return 'hm-status hm-status--good';
        case 'cancelled':
        case 'failed':
            return 'hm-status hm-status--bad';
        case 'pending':
            return 'hm-status hm-status--wait';
        default:
            return 'hm-status';
    }
}

function hm_order_number($order)
{
    return 'HM-' . str_pad((string) ($order['invoice_no'] ?: $order['order_id']), 6, '0', STR_PAD_LEFT);
}
