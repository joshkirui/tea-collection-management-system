<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/config/auth.php';

if (is_logged_in()) {
    redirect('dashboard.php');
}
redirect('login.php');
