<?php
// AI use: approach discussed with AI; implemented and modified by me.

require_once __DIR__ . '/core/core.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(is_logged_in() ? hm_home_for_role() : BASE_URL . 'index.php');
}

$_SESSION = [];
session_regenerate_id(true);

$_SESSION['success'] = 'You have been signed out.';

redirect(BASE_URL . 'index.php');
