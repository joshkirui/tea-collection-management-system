<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/auth.php';

require_role('admin');
require_post();
verify_csrf();

$id = (int) post('id');
$stmt = $pdo->prepare('SELECT * FROM collection_centers WHERE id = ?');
$stmt->execute([$id]);
$center = $stmt->fetch();

if (!$center) {
    set_flash('danger', 'Collection centre not found.');
    redirect('centers/index.php');
}

$stmt = $pdo->prepare(
    'SELECT
        (SELECT COUNT(*) FROM farmers WHERE collection_center_id = ?) AS farmers,
        (SELECT COUNT(*) FROM tea_collections WHERE collection_center_id = ?) AS collections'
);
$stmt->execute([$id, $id]);
$linked = $stmt->fetch();

if ((int) $linked['farmers'] > 0 || (int) $linked['collections'] > 0) {
    set_flash('danger', 'This centre is linked to farmers or collections. Set it to inactive instead of deleting.');
    redirect('centers/index.php');
}

$pdo->prepare('DELETE FROM collection_centers WHERE id = ?')->execute([$id]);
log_activity('delete', 'collection_centers', 'Deleted collection centre ' . $center['center_name']);
set_flash('success', 'Collection centre deleted.');
redirect('centers/index.php');
