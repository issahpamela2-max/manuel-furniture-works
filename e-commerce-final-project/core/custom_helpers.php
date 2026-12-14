<?php
// AI use: approach discussed with AI; implemented and modified by me.

define('HM_CUSTOM_DEPOSIT_RATE', max(0.1, min(1.0, (float) hm_setting('deposit_percent') / 100)));

const HM_CUSTOM_MAX_PHOTOS = 5;
const HM_CUSTOM_MAX_PHOTO_BYTES = 5 * 1024 * 1024;

const HM_CUSTOM_PHOTO_DIR = __DIR__ . '/../uploads/custom/';

define('HM_CUSTOM_TYPES', hm_list('cr_types'));
define('HM_CUSTOM_ROOMS', hm_list('cr_rooms'));
define('HM_CUSTOM_BUDGETS', hm_list('cr_budgets'));

const HM_CUSTOM_STATUSES = [
    'submitted' => 'Pending review',
    'under_review' => 'Under review',
    'quoted' => 'Quotation sent',
    'awaiting_deposit' => 'Accepted, awaiting deposit',
    'in_production' => 'In production',
    'ready' => 'Ready, balance due',
    'completed' => 'Completed',
    'declined' => 'Quotation declined',
    'rejected' => 'Rejected',
    'cancelled' => 'Cancelled',
];

const HM_CUSTOM_STEPS = ['submitted', 'under_review', 'quoted', 'awaiting_deposit', 'in_production', 'ready', 'completed'];

function hm_custom_status_label($status)
{
    return HM_CUSTOM_STATUSES[$status] ?? ucfirst(str_replace('_', ' ', (string) $status));
}

function hm_custom_status_class($status)
{
    switch ($status) {
        case 'completed':
        case 'in_production':
            return 'hm-status hm-status--good';
        case 'declined':
        case 'rejected':
        case 'cancelled':
            return 'hm-status hm-status--bad';
        case 'under_review':
        case 'quoted':
        case 'awaiting_deposit':
        case 'ready':
            return 'hm-status hm-status--wait';
        default:
            return 'hm-status';
    }
}

function hm_custom_number($request)
{
    return 'CR-' . str_pad((string) (int) $request['request_id'], 6, '0', STR_PAD_LEFT);
}

function hm_custom_rate($request = null)
{
    $rate = is_array($request) ? (float) ($request['quote_deposit_rate'] ?? 0) : 0.0;
    return $rate > 0 ? $rate : HM_CUSTOM_DEPOSIT_RATE;
}

function hm_custom_rate_label($request = null)
{
    return rtrim(rtrim(number_format(hm_custom_rate($request) * 100, 2, '.', ''), '0'), '.') . '%';
}

function hm_custom_deposit($total, $request = null)
{
    return round((float) $total * hm_custom_rate($request), 2);
}

function hm_custom_balance($total, $request = null)
{
    return round((float) $total - hm_custom_deposit($total, $request), 2);
}

function hm_custom_dimensions($request)
{
    $parts = [];
    foreach (['width_cm' => 'W', 'depth_cm' => 'D', 'height_cm' => 'H'] as $key => $letter) {
        if (isset($request[$key]) && $request[$key] !== null && (float) $request[$key] > 0) {
            $parts[] = $letter . ' ' . rtrim(rtrim(number_format((float) $request[$key], 1, '.', ''), '0'), '.');
        }
    }
    return $parts ? implode(' × ', $parts) . ' cm' : '';
}

function hm_custom_payment_method_label($method)
{
    return $method === 'in_person' ? 'In person at the workshop' : 'Online (Paystack)';
}
