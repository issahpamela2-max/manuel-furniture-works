<?php
// AI use: approach discussed with AI; implemented and modified by me.
$metaDescription = $pageDescription ?? hm_t('store_summary');
$metaTitle = isset($pageTitle) && $pageTitle !== '' ? $pageTitle . ' | ' . HM_SITE_NAME : HM_SITE_NAME . ' | ' . HM_SITE_TAGLINE;
$metaImage = $pageImage ?? BASE_URL . 'images/home/hero-living.jpg';
if (strpos($metaImage, '://') === false) {
    $metaImage = absolute_url($metaImage);
}
?>
    <meta name="csrf-token" content="<?php echo e(hm_csrf_token()); ?>">
    <meta name="description" content="<?php echo e($metaDescription); ?>">
    <meta name="theme-color" content="#2E5E4E">
    <meta property="og:site_name" content="<?php echo e(HM_SITE_NAME); ?>">
    <meta property="og:type" content="<?php echo isset($pageImage) ? 'product' : 'website'; ?>">
    <meta property="og:title" content="<?php echo e($metaTitle); ?>">
    <meta property="og:description" content="<?php echo e($metaDescription); ?>">
    <meta property="og:url" content="<?php echo e(absolute_url($_SERVER['REQUEST_URI'] ?? BASE_URL)); ?>">
    <meta property="og:image" content="<?php echo e($metaImage); ?>">
    <meta name="twitter:card" content="summary_large_image">
    <link rel="icon" href="<?php echo BASE_URL; ?>images/favicon.svg?v=3" type="image/svg+xml">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>css/app.css?v=20261208-5">
