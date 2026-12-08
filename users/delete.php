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
    set_flash('danger', 'You cannot delete your own account.');
    redirect('users/index.php');
}

// Never leave the system without an active administrator.
$stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE role = 'admin' AND status = 'active' AND id <> ?");
$stmt->execute([$id]);
$remainingAdmins = (int) $stmt->fetchColumn();

if ($user['role'] === 'admin' && $user['status'] === 'active' && $remainingAdmins === 0) {
    set_flash('danger', 'This is the last active administrator. Create or activate another administrator first.');
    redirect('users/index.php');
}

$pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$id]);
log_activity('delete', 'users', 'Deleted user ' . $user['username']);
set_flash('success', 'User account deleted.');
redirect('users/index.php');
