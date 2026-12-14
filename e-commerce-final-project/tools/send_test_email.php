<?php
// AI use: approach discussed with AI; implemented and modified by me.

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$to = $argv[1] ?? '';
if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Usage: php tools/send_test_email.php someone@example.com\n");
    exit(1);
}

$_SERVER['HTTP_HOST'] = 'localhost';
$_SERVER['REQUEST_METHOD'] = 'GET';
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../core/email_layout.php';

if (defined('MAIL_DEV_LOG') && MAIL_DEV_LOG !== '') {
    echo "MAIL_DEV_LOG is set in core/mail_config.php, so emails go to a file instead of being sent.\n"
        . "Set it to '' to send real email.\n";
    exit(1);
}
if (!hm_mail_configured()) {
    echo "Email is not set up yet. In core/mail_config.php fill in:\n"
        . "  SMTP_USER  the Gmail address the store sends from\n"
        . "  SMTP_PASS  a Gmail app password (https://myaccount.google.com/apppasswords)\n";
    exit(1);
}

echo 'Sending a test email from ' . SMTP_USER . ' to ' . $to . ' through ' . SMTP_HOST . ':' . SMTP_PORT . "...\n\n";

[$html, $text] = hm_email_build([
    'label' => 'Test email',
    'title' => 'Email is working',
    'intro' => 'This message was sent by PHPMailer from your ' . HM_SITE_NAME . ' store. Order receipts, '
        . 'status updates, custom-order quotes and password resets will arrive like this.',
    'details' => ['Sent' => date('j F Y, g:i a'), 'From account' => SMTP_USER],
]);

ob_start();
$ok = hm_send_mail($to, '', HM_SITE_NAME . ' test email', $html, $text, true);
$log = ob_get_clean();

foreach (preg_split('/\R/', $log) as $line) {
    if (strpos($line, 'CLIENT -> SERVER:') !== false
        && !preg_match('/CLIENT -> SERVER: (EHLO|STARTTLS|MAIL FROM|RCPT TO|DATA|QUIT)\b/', $line)) {
        continue;
    }
    if (preg_match('/SERVER -> CLIENT: 334/', $line)) {
        continue;
    }
    if (trim($line) !== '') {
        echo '  ', $line, "\n";
    }
}

if ($ok) {
    echo "\nSENT. Check the inbox (and spam folder) of $to.\n";
    exit(0);
}

echo "\nNOT SENT.\n";
if (stripos($log, '535') !== false || stripos($log, 'Username and Password not accepted') !== false) {
    echo "Gmail refused the login: check SMTP_USER, and that SMTP_PASS is an app password for that account.\n";
} elseif (stripos($log, 'connect') !== false) {
    echo "Could not reach the mail server: check your internet connection, or try SMTP_PORT 465.\n";
}
exit(1);
