<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/auth.php';

require_role('admin');
require_post();
verify_csrf();

$id = (int) post('id');
$stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
$stmt->execute([$id]);
$user = $stmt->fetch();

if (!$user) {
    set_flash('danger', 'User not found.');
    redirect('users/index.php');
}

if ((int) $user['id'] === (int) current_user()['id']) {
    set_flash('danger', 'You cannot deactivate your own account.');
    redirect('users/index.php');
}

$newStatus = $user['status'] === 'active' ? 'inactive' : 'active';
$stmt = $pdo->prepare('UPDATE users SET status = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?');
$stmt->execute([$newStatus, $id]);
log_activity('update', 'users', ucfirst($newStatus) . ' user ' . $user['username']);
set_flash('success', 'User ' . $user['full_name'] . ' is now ' . $newStatus . '.');
redirect('users/index.php');
