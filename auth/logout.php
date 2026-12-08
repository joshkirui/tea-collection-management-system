<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/auth.php';

require_post();
verify_csrf();
require_login();

if (is_logged_in()) {
    log_activity('logout', 'auth', 'Signed out');
}
logout_user();

// Start a fresh session so the goodbye message can be displayed.
session_start();
set_flash('success', 'You have been signed out successfully.');
redirect('login.php');
