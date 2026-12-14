<?php
// AI use: approach discussed with AI; implemented and modified by me.

const HM_COOKIE_CART = 'hm_cart';
const HM_COOKIE_RECENT = 'hm_recent';
const HM_COOKIE_NOTICE = 'hm_cookies_ok';
const HM_COOKIE_DAYS = 30;

function hm_app_secret()
{
    static $secret = null;
    if ($secret !== null) {
        return $secret;
    }

    $file = __DIR__ . '/app_secret.php';
    if (is_file($file)) {
        $value = include $file;
        if (is_string($value) && strlen($value) >= 32) {
            return $secret = $value;
        }
    }

    $value = bin2hex(random_bytes(32));
    $written = @file_put_contents($file, "<?php\n// Private key for signing cookies. Made automatically; do not share or commit.\nreturn '" . $value . "';\n", LOCK_EX);
    if ($written === false) {
        error_log('core/app_secret.php could not be written; using a derived cookie key.');
        $value = hash('sha256', __FILE__ . php_uname() . (defined('PAYSTACK_SECRET_KEY') ? PAYSTACK_SECRET_KEY : ''));
    }
    return $secret = $value;
}

function hm_set_cookie($name, $value, $days, $httpOnly = true)
{
    if (headers_sent()) {
        return false;
    }
    $expires = $days > 0 ? time() + (int) $days * 86400 : time() - 3600;
    $_COOKIE[$name] = $days > 0 ? $value : null;
    return setcookie($name, $days > 0 ? $value : '', [
        'expires' => $expires,
        'path' => BASE_URL,
        'secure' => HM_IS_HTTPS,
        'httponly' => $httpOnly,
        'samesite' => 'Lax',
    ]);
}

function hm_set_signed_cookie($name, array $data, $days)
{
    $payload = rtrim(strtr(base64_encode(json_encode($data)), '+/', '-_'), '=');
    return hm_set_cookie($name, $payload . '.' . hash_hmac('sha256', $name . '|' . $payload, hm_app_secret()), $days);
}

function hm_get_signed_cookie($name)
{
    $raw = (string) ($_COOKIE[$name] ?? '');
    if ($raw === '' || strlen($raw) > 3800 || substr_count($raw, '.') !== 1) {
        return null;
    }
    [$payload, $signature] = explode('.', $raw);
    if (!hash_equals(hash_hmac('sha256', $name . '|' . $payload, hm_app_secret()), $signature)) {
        return null;
    }
    $data = json_decode((string) base64_decode(strtr($payload, '-_', '+/')), true);
    return is_array($data) ? $data : null;
}

function hm_recent_products()
{
    $ids = array_filter(array_map('intval', explode('.', (string) ($_COOKIE[HM_COOKIE_RECENT] ?? ''))));
    return array_slice(array_values(array_unique($ids)), 0, 8);
}

function hm_remember_product($productId)
{
    $productId = (int) $productId;
    if ($productId < 1) {
        return;
    }
    $ids = array_slice(array_values(array_diff(hm_recent_products(), [$productId])), 0, 7);
    array_unshift($ids, $productId);
    hm_set_cookie(HM_COOKIE_RECENT, implode('.', $ids), HM_COOKIE_DAYS);
}
