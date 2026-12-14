<?php
// AI use: approach discussed with AI; implemented and modified by me.

date_default_timezone_set('Africa/Accra');

function hm_detect_base_url()
{
    $normalise = function ($path) {
        return rtrim(str_replace('\\', '/', (string) $path), '/');
    };

    $appRoot   = $normalise(realpath(dirname(__DIR__)));
    $script    = $normalise(realpath($_SERVER['SCRIPT_FILENAME'] ?? ''));
    $scriptUrl = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');

    if ($appRoot !== '' && $script !== '' && stripos($script, $appRoot . '/') === 0) {
        $inside = substr($script, strlen($appRoot));
        $tail   = substr($scriptUrl, -strlen($inside));

        if ($tail !== false && strcasecmp($tail, $inside) === 0) {
            return substr($scriptUrl, 0, strlen($scriptUrl) - strlen($inside)) . '/';
        }
    }

    return '/E-Commerce-2026-Pamela/e-commerce-final-project/';
}

define("BASE_URL", hm_detect_base_url());

define('HM_IS_LOCAL', in_array(
    strtolower(preg_replace('/:\d+$/', '', $_SERVER['HTTP_HOST'] ?? 'localhost')),
    ['localhost', '127.0.0.1', '::1'],
    true
));

define('HM_IS_HTTPS', !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');

require_once __DIR__ . '/security.php';
hm_send_security_headers();

const HM_IDLE_TIMEOUT = 1800;

error_reporting(E_ALL);
ini_set('display_errors', HM_IS_LOCAL ? '1' : '0');
ini_set('log_errors', '1');

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

function hm_render_error_page($code)
{
    if (!headers_sent()) {
        http_response_code($code);
    }
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    $errorCode = $code;
    require __DIR__ . '/../views/error_page.php';
    exit;
}

set_exception_handler(function ($e) {
    error_log('Store error: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());

    if (HM_IS_LOCAL) {
        echo '<pre style="padding:16px;white-space:pre-wrap">'
            . htmlspecialchars((string) $e, ENT_QUOTES, 'UTF-8') . '</pre>';
        exit;
    }

    hm_render_error_page(500);
});

if (session_status() === PHP_SESSION_NONE) {
    session_name('FURNITURESESSID');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => BASE_URL,
        'secure' => HM_IS_HTTPS,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    ini_set('session.use_strict_mode', '1');
    session_start();
}

if (isset($_SESSION['customer_id'])) {
    $lastActive = $_SESSION['last_active'] ?? time();

    if (time() - $lastActive > HM_IDLE_TIMEOUT) {
        $guestCart = $_SESSION['guest_cart'] ?? null;
        $_SESSION = [];
        session_regenerate_id(true);
        if ($guestCart !== null) {
            $_SESSION['guest_cart'] = $guestCart;
        }
        $_SESSION['error'] = 'You were signed out after 30 minutes without activity. Please sign in again.';
    } else {
        $_SESSION['last_active'] = time();
    }
}

function hm_csrf_token()
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function hm_csrf_field()
{
    return '<input type="hidden" name="csrf_token" value="'
        . htmlspecialchars(hm_csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}

function hm_is_ajax()
{
    return strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest'
        || stripos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false;
}

function hm_json($data, $status = 200)
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data);
    exit;
}

function hm_back_url($fallback = null)
{
    $fallback = $fallback ?: BASE_URL . 'index.php';
    $referer = $_SERVER['HTTP_REFERER'] ?? '';
    $path = parse_url($referer, PHP_URL_PATH) ?: '';
    $host = parse_url($referer, PHP_URL_HOST) ?: '';
    $ownHost = preg_replace('/:\d+$/', '', $_SERVER['HTTP_HOST'] ?? '');

    if ($referer !== '' && strcasecmp($host, $ownHost) === 0 && stripos($path, BASE_URL) === 0) {
        $query = parse_url($referer, PHP_URL_QUERY);
        return $path . ($query ? '?' . $query : '');
    }

    return $fallback;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && !defined('HM_SKIP_CSRF')) {
    $sentToken = (string) ($_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');

    if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $sentToken)) {
        $message = 'Your session expired. Please try again.';
        hm_security_log('csrf_refused', ['path' => $_SERVER['SCRIPT_NAME'] ?? '']);

        if (hm_is_ajax()) {
            hm_json(['ok' => false, 'message' => $message], 419);
        }

        $_SESSION['error'] = $message;
        header('Location: ' . hm_back_url());
        exit;
    }
}

require_once __DIR__ . '/site_config.php';
require_once __DIR__ . '/cookies.php';
require_once __DIR__ . '/validation.php';
require_once __DIR__ . '/catalogue.php';
require_once __DIR__ . '/order_helpers.php';
require_once __DIR__ . '/custom_helpers.php';
require_once __DIR__ . '/db_class.php';
require_once __DIR__ . '/product_images.php';

$paystackConfig = __DIR__ . '/paystack_config.php';
if (!is_file($paystackConfig)) {
    $paystackConfig = __DIR__ . '/paystack_config_example.php';
}
require_once $paystackConfig;
require_once __DIR__ . '/paystack.php';

$momoConfig = __DIR__ . '/momo_config.php';
if (!is_file($momoConfig)) {
    $momoConfig = __DIR__ . '/momo_config_example.php';
}
require_once $momoConfig;
require_once __DIR__ . '/momo.php';

function get_ip()
{
    return $_SERVER['REMOTE_ADDR'] ?? '';
}

function get_customer_id()
{
    return isset($_SESSION['customer_id'])
        ? (int) $_SESSION['customer_id']
        : 0;
}

function redirect($url)
{
    header("Location: $url");
    exit;
}

function hm_not_found()
{
    hm_render_error_page(404);
}

function absolute_url($path)
{
    $scheme = HM_IS_HTTPS ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';

    return $scheme . '://' . $host . '/' . ltrim($path, '/');
}

function hm_sign_in(array $customer)
{
    session_regenerate_id(true);

    $_SESSION['customer_id'] = (int) $customer['customer_id'];
    $_SESSION['customer_name'] = $customer['customer_name'];
    $_SESSION['customer_email'] = $customer['customer_email'];
    $_SESSION['user_role'] = (int) $customer['user_role'];
    $_SESSION['last_active'] = time();
    unset($_SESSION['csrf_token']);
}

function hm_safe_local_url($url)
{
    $url = (string) $url;
    return $url !== '' && strpos($url, BASE_URL) === 0 && strpos($url, '//') !== 0
        && strpbrk($url, "\\\r\n") === false && !preg_match('#^[a-z][a-z0-9+.-]*:#i', $url);
}

function hm_home_for_role()
{
    if (is_admin()) {
        return BASE_URL . 'views/admin/index.php';
    }
    return BASE_URL . 'index.php';
}

function is_logged_in()
{
    return isset($_SESSION['customer_id']);
}

function is_admin()
{
    return isset($_SESSION['user_role']) && (int) $_SESSION['user_role'] === 1;
}

function is_customer()
{
    return is_logged_in() && !is_admin();
}

function require_login()
{
    if (!is_logged_in()) {
        $_SESSION['error'] = 'Please sign in to continue.';
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
            $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'] ?? '';
        }
        redirect(BASE_URL . 'views/login.php');
    }
}

function require_customer()
{
    require_login();

    if (!is_customer()) {
        redirect(hm_home_for_role());
    }
}

function require_admin()
{
    if (!is_logged_in()) {
        $_SESSION['error'] = 'Please sign in to continue.';
        redirect(BASE_URL . 'views/login.php');
    }

    if (!is_admin()) {
        hm_security_log('admin_page_refused', ['path' => $_SERVER['SCRIPT_NAME'] ?? '']);
        $_SESSION['error'] = 'You do not have permission to access this page.';
        redirect(hm_home_for_role());
    }
}

function block_admin_purchase($redirectTo = null)
{
    if (is_admin()) {
        if (hm_is_ajax()) {
            hm_json(['ok' => false, 'message' => 'Staff accounts cannot place orders.'], 403);
        }
        redirect(hm_home_for_role());
    }
}

function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function hm_force_sign_out($message)
{
    $_SESSION = [];
    session_regenerate_id(true);
    $_SESSION['error'] = $message;
    redirect(BASE_URL . 'views/login.php');
}

function hm_form_error($message, array $fieldErrors = [], $backUrl = null)
{
    if (hm_is_ajax()) {
        hm_json(['ok' => false, 'message' => $message, 'errors' => $fieldErrors], 422);
    }

    $old = $_POST;
    foreach (array_keys($old) as $key) {
        if (stripos($key, 'pass') !== false || $key === 'csrf_token') {
            unset($old[$key]);
        }
    }
    $_SESSION['old_input'] = $old;
    $_SESSION['error'] = $message !== '' ? $message : (reset($fieldErrors) ?: 'Please check the form.');

    redirect($backUrl ?: hm_back_url());
}

function hm_form_success($redirectUrl, $message = '')
{
    if ($message !== '') {
        $_SESSION['success'] = $message;
    }
    unset($_SESSION['old_input']);

    if (hm_is_ajax()) {
        hm_json(['ok' => true, 'redirect' => $redirectUrl]);
    }
    redirect($redirectUrl);
}

function hm_old($key, $default = '')
{
    return $_SESSION['old_input'][$key] ?? $default;
}

function hm_forget_old()
{
    unset($_SESSION['old_input']);
}
