<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/auth.php';

require_role(['admin', 'accountant']);
require_post();
verify_csrf();

$id = (int) post('id');
$stmt = $pdo->prepare('SELECT * FROM deductions WHERE id = ?');
$stmt->execute([$id]);
$deduction = $stmt->fetch();

if (!$deduction) {
    set_flash('danger', 'Deduction not found.');
    redirect('deductions/index.php');
}
if ($deduction['payment_id']) {
    set_flash('danger', 'This deduction is already applied to a payment and cannot be deleted.');
    redirect('deductions/index.php');
}

$pdo->prepare('DELETE FROM deductions WHERE id = ?')->execute([$id]);
log_activity('delete', 'deductions', 'Deleted deduction #' . $id . ' for farmer #' . $deduction['farmer_id']);
set_flash('success', 'Deduction deleted.');
redirect('deductions/index.php');
