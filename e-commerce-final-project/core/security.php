<?php
// AI use: approach discussed with AI; implemented and modified by me.

function hm_csp_nonce()
{
    static $nonce = null;
    if ($nonce === null) {
        $nonce = rtrim(strtr(base64_encode(random_bytes(18)), '+/', '-_'), '=');
    }
    return $nonce;
}

function hm_nonce_attr()
{
    return 'nonce="' . hm_csp_nonce() . '"';
}

function hm_send_security_headers()
{
    if (headers_sent() || PHP_SAPI === 'cli') {
        return;
    }

    $policy = [
        "default-src 'self'",
        "script-src 'self' 'nonce-" . hm_csp_nonce() . "'",
        "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com",
        "font-src 'self' https://fonts.gstatic.com",
        "img-src 'self' data:",
        "connect-src 'self'",
        "frame-src https://www.google.com https://maps.google.com",
        "form-action 'self' https://checkout.paystack.com https://*.paystack.com https://*.paystack.co",
        "frame-ancestors 'none'",
        "base-uri 'self'",
        "object-src 'none'",
    ];

    header('Content-Security-Policy: ' . implode('; ', $policy));
    header('X-Frame-Options: DENY');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=()');
    header('Cross-Origin-Opener-Policy: same-origin-allow-popups');
    if (HM_IS_HTTPS) {
        header('Strict-Transport-Security: max-age=31536000');
    }
    header_remove('X-Powered-By');
}

function hm_security_log($event, array $details = [])
{
    $line = sprintf(
        "[%s] %s ip=%s user=%s %s\n",
        date('Y-m-d H:i:s'),
        preg_replace('/[^a-z0-9_.-]/i', '', (string) $event),
        $_SERVER['REMOTE_ADDR'] ?? 'cli',
        isset($_SESSION['customer_id']) ? (int) $_SESSION['customer_id'] : '-',
        str_replace(["\r", "\n"], ' ', json_encode($details, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE))
    );
    @file_put_contents(__DIR__ . '/../error/security.log', $line, FILE_APPEND | LOCK_EX);
}
