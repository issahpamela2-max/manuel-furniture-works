<?php
// AI use: approach discussed with AI; implemented and modified by me.
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../core/google_oauth.php';

if (is_logged_in()) {
    redirect(hm_home_for_role());
}

if (!hm_google_configured()) {
    $_SESSION['error'] = 'Signing in with Google is not available yet. Please use your email and password.';
    redirect(BASE_URL . 'views/login.php');
}

redirect(hm_google_auth_url());
