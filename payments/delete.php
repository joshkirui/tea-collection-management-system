<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/auth.php';

require_role('admin');
require_post();
verify_csrf();

$id = (int) post('id');
$stmt = $pdo->prepare('SELECT * FROM payments WHERE id = ?');
$stmt->execute([$id]);
$payment = $stmt->fetch();

if (!$payment) {
    set_flash('danger', 'Payment not found.');
    redirect('payments/index.php');
}

// Deductions referencing this payment are released by ON DELETE SET NULL.
$pdo->prepare('DELETE FROM payments WHERE id = ?')->execute([$id]);
log_activity('delete', 'payments', 'Deleted payment #' . $id . ' for farmer #' . $payment['farmer_id']);
set_flash('success', 'Payment deleted and deductions released.');
redirect('payments/index.php');
