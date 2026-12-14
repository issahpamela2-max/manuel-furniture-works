<?php
// AI use: approach discussed with AI; implemented and modified by me.

require_once __DIR__ . '/site_content.php';

define('HM_SITE_NAME', hm_setting('store_name') !== '' ? hm_setting('store_name') : 'Manuel Furniture Works');
define('HM_SITE_TAGLINE', hm_t('store_tagline'));
define('HM_CONTACT_EMAIL', hm_setting('contact_email'));
define('HM_CONTACT_PHONE', hm_setting('contact_phone'));
define('HM_CONTACT_HOURS', hm_setting('contact_hours'));
define('HM_STUDIO_LOCATION', hm_setting('store_location'));

define('HM_WHATSAPP_NUMBER', preg_replace('/\D+/', '', (string) hm_setting('whatsapp_number')));

define('HM_PAYMENT_METHODS', hm_t('payment_methods'));

define('HM_LOW_STOCK', max(0, (int) hm_setting('low_stock')));

function hm_whatsapp_url($message = '')
{
    return 'https://wa.me/' . HM_WHATSAPP_NUMBER . ($message !== '' ? '?text=' . rawurlencode($message) : '');
}

function hm_has_whatsapp()
{
    return strlen(HM_WHATSAPP_NUMBER) >= 8;
}

function hm_phone_href()
{
    return 'tel:' . preg_replace('/[^\d+]/', '', HM_CONTACT_PHONE);
}

function hm_email_html()
{
    return str_replace('@', '<wbr>@', e(HM_CONTACT_EMAIL));
}
