<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/auth.php';

require_role('admin');
require_post();
verify_csrf();

$id = (int) post('id');
$stmt = $pdo->prepare('SELECT * FROM farmers WHERE id = ?');
$stmt->execute([$id]);
$farmer = $stmt->fetch();

if (!$farmer) {
    set_flash('danger', 'Farmer not found.');
    redirect('farmers/index.php');
}

$stmt = $pdo->prepare(
    'SELECT
        (SELECT COUNT(*) FROM tea_collections WHERE farmer_id = ?) AS collections,
        (SELECT COUNT(*) FROM payments WHERE farmer_id = ?) AS payments,
        (SELECT COUNT(*) FROM deductions WHERE farmer_id = ?) AS deductions'
);
$stmt->execute([$id, $id, $id]);
$linked = $stmt->fetch();

if ((int) $linked['collections'] > 0 || (int) $linked['payments'] > 0 || (int) $linked['deductions'] > 0) {
    set_flash('danger', 'This farmer has collection, deduction or payment records. Set the status to inactive instead of deleting.');
    redirect('farmers/view.php?id=' . $id);
}

$pdo->prepare('DELETE FROM farmers WHERE id = ?')->execute([$id]);
log_activity('delete', 'farmers', 'Deleted farmer ' . $farmer['full_name'] . ' (' . $farmer['farmer_code'] . ')');
set_flash('success', 'Farmer deleted.');
redirect('farmers/index.php');
