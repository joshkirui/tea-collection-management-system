<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/auth.php';

require_role(['admin', 'clerk']);
require_post();
verify_csrf();

$id = (int) post('id');
$stmt = $pdo->prepare('SELECT * FROM tea_collections WHERE id = ?');
$stmt->execute([$id]);
$collection = $stmt->fetch();

if (!$collection) {
    set_flash('danger', 'Collection record not found.');
    redirect('collections/index.php');
}

// Do not allow deleting a delivery that has already been included in a payment period.
$stmt = $pdo->prepare('SELECT COUNT(*) FROM payments WHERE farmer_id = ? AND ? BETWEEN period_start AND period_end');
$stmt->execute([$collection['farmer_id'], $collection['collection_date']]);
if ((int) $stmt->fetchColumn() > 0) {
    set_flash('danger', 'This delivery falls within a period that has already been paid. It cannot be deleted.');
    redirect('collections/view.php?id=' . $id);
}

$pdo->prepare('DELETE FROM tea_collections WHERE id = ?')->execute([$id]);
log_activity('delete', 'tea_collections', 'Deleted collection #' . $id . ' for farmer #' . $collection['farmer_id']);
set_flash('success', 'Collection record deleted.');
redirect('collections/index.php');
