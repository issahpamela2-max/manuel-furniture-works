<?php
// AI use: approach discussed with AI; implemented and modified by me.

define('MAIL_DEV_LOG', '');

define('MAIL_ENABLED', true);

define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USER', 'manuelfurnitureworks@gmail.com');
define('SMTP_PASS', '');

define('MAIL_FROM', SMTP_USER);
define('MAIL_FROM_NAME', defined('HM_SITE_NAME') ? HM_SITE_NAME : 'Manuel Furniture Works');

define('MAIL_REPLY_TO', SMTP_USER);
