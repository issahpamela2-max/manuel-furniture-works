<?php
// AI use: approach discussed with AI; implemented and modified by me.

$errorCode = (int) ($errorCode ?? 500);
$errorBase = defined('BASE_URL') ? BASE_URL : '/';

$errorTitles = [
    403 => 'This page is not available',
    404 => 'Page not found',
    500 => 'Something went wrong',
];
$errorTexts = [
    403 => 'You do not have access to this page.',
    404 => 'The page you are looking for does not exist or has been moved.',
    500 => 'We could not complete your request. Please try again in a moment.',
];

$errorTitle = $errorTitles[$errorCode] ?? $errorTitles[500];
$errorText = $errorTexts[$errorCode] ?? $errorTexts[500];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex">
    <title><?php echo htmlspecialchars($errorTitle); ?> | <?php echo htmlspecialchars(defined('HM_SITE_NAME') ? HM_SITE_NAME : 'Store'); ?></title>
    <link rel="icon" href="<?php echo $errorBase; ?>images/favicon.svg?v=3" type="image/svg+xml">
    <link rel="stylesheet" href="<?php echo $errorBase; ?>css/app.css?v=20261208-5">
</head>
<body class="hm-error-body">
    <main class="hm-error-page">
        <a class="hm-error-logo" href="<?php echo $errorBase; ?>index.php"><?php echo htmlspecialchars(defined('HM_SITE_NAME') ? HM_SITE_NAME : 'Store'); ?></a>
        <p class="hm-error-code"><?php echo $errorCode; ?></p>
        <h1><?php echo htmlspecialchars($errorTitle); ?></h1>
        <p><?php echo htmlspecialchars($errorText); ?></p>
        <div class="hm-error-actions">
            <a class="hm-button hm-button--primary" href="<?php echo $errorBase; ?>index.php">Back to home</a>
            <a class="hm-button hm-button--outline" href="<?php echo $errorBase; ?>views/shop.php">Go to the shop</a>
        </div>
    </main>
</body>
</html>
