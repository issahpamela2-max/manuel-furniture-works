<?php
// AI use: approach discussed with AI; implemented and modified by me.

require_once __DIR__ . '/mailer.php';
require_once __DIR__ . '/site_config.php';

function hm_email_build(array $email)
{
    $e = function ($value) {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    };

    $rowsHtml = function (array $pairs) use ($e) {
        $rows = '';
        foreach ($pairs as $pair) {
            [$label, $value] = $pair;
            $rows .= '<tr>'
                . '<td style="padding:12px 0;border-top:1px solid #D6DCD7;color:#666A67;font-size:14px;">' . $e($label) . '</td>'
                . '<td style="padding:12px 0;border-top:1px solid #D6DCD7;color:#262624;font-size:14px;font-weight:bold;text-align:right;">' . $e($value) . '</td>'
                . '</tr>';
        }
        return $rows;
    };

    $details = [];
    foreach ($email['details'] ?? [] as $label => $value) {
        $details[] = [$label, $value];
    }

    $html = '<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>' . $e($email['title']) . '</title></head>
<body style="margin:0;padding:0;background:#F6F7F5;font-family:Arial,Helvetica,sans-serif;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#F6F7F5;">
<tr><td align="center" style="padding:32px 16px;">
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#FFFFFF;border:1px solid #D6DCD7;border-radius:16px;">
    <tr><td style="padding:28px 32px 8px;">
      <p style="margin:0 0 24px;font-family:Arial,Helvetica,sans-serif;font-size:22px;font-weight:bold;letter-spacing:1px;text-transform:uppercase;color:#262624;">' . htmlspecialchars(HM_SITE_NAME, ENT_QUOTES, 'UTF-8') . '</p>
      <p style="margin:0 0 8px;font-size:12px;font-weight:bold;letter-spacing:2px;text-transform:uppercase;color:#234A3D;">' . $e($email['label'] ?? '') . '</p>
      <h1 style="margin:0 0 14px;font-family:Arial,Helvetica,sans-serif;font-size:24px;line-height:1.25;color:#262624;">' . $e($email['title']) . '</h1>
      <p style="margin:0 0 24px;font-size:15px;line-height:1.6;color:#666A67;">' . $e($email['intro'] ?? '') . '</p>
    </td></tr>';

    if (!empty($email['highlight'])) {
        $html .= '
    <tr><td style="padding:0 32px;">
      <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#2E5E4E;border-radius:10px;">
        <tr>
          <td style="padding:16px 20px;color:#FFFFFF;font-size:12px;letter-spacing:2px;text-transform:uppercase;">' . $e($email['highlight'][0]) . '</td>
          <td style="padding:16px 20px;color:#FFFFFF;font-size:20px;font-weight:bold;text-align:right;white-space:nowrap;">' . $e($email['highlight'][1]) . '</td>
        </tr>
      </table>
    </td></tr>';
    }

    if (!empty($email['lines'])) {
        $html .= '
    <tr><td style="padding:12px 32px 0;">
      <table role="presentation" width="100%" cellpadding="0" cellspacing="0">' . $rowsHtml($email['lines']) . '</table>
    </td></tr>';
    }

    if ($details) {
        $html .= '
    <tr><td style="padding:12px 32px 8px;">
      <table role="presentation" width="100%" cellpadding="0" cellspacing="0">' . $rowsHtml($details) . '</table>
    </td></tr>';
    }

    if (!empty($email['button'])) {
        $html .= '
    <tr><td style="padding:20px 32px 8px;">
      <a href="' . $e($email['button'][1]) . '" style="display:inline-block;padding:13px 26px;border-radius:8px;background:#2E5E4E;color:#FFFFFF;font-size:15px;font-weight:bold;text-decoration:none;">' . $e($email['button'][0]) . '</a>
    </td></tr>';
    }

    $notes = $email['notes'] ?? [];
    $notes[] = 'Questions? Contact us at ' . HM_CONTACT_EMAIL . ' or ' . HM_CONTACT_PHONE . '.';
    $notesHtml = '';
    foreach ($notes as $note) {
        $notesHtml .= '<p style="margin:0 0 10px;font-size:14px;line-height:1.6;color:#666A67;">' . $e($note) . '</p>';
    }

    $html .= '
    <tr><td style="padding:18px 32px 26px;">' . $notesHtml . '</td></tr>
  </table>
  <p style="margin:20px 0 0;font-size:12px;color:#666A67;">' . htmlspecialchars(HM_SITE_NAME . '. ' . HM_SITE_TAGLINE, ENT_QUOTES, 'UTF-8') . '</p>
</td></tr>
</table>
</body>
</html>';

    $text = [$email['title'], '', $email['intro'] ?? '', ''];
    if (!empty($email['highlight'])) {
        $text[] = $email['highlight'][0] . ': ' . $email['highlight'][1];
    }
    foreach ($email['lines'] ?? [] as [$label, $value]) {
        $text[] = $label . ': ' . $value;
    }
    foreach ($details as [$label, $value]) {
        $text[] = $label . ': ' . $value;
    }
    if (!empty($email['button'])) {
        $text[] = '';
        $text[] = $email['button'][0] . ': ' . $email['button'][1];
    }
    $text[] = '';
    foreach ($notes as $note) {
        $text[] = $note;
    }
    $text[] = '';
    $text[] = HM_SITE_NAME;

    return [$html, implode("\n", $text)];
}

function hm_email_send($toEmail, $toName, $subject, array $email, $replyTo = '')
{
    [$html, $text] = hm_email_build($email);

    return hm_send_mail($toEmail, $toName, $subject, $html, $text, false, $replyTo);
}
