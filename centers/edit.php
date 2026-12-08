<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/auth.php';

require_role(['admin', 'clerk']);

$id = (int) get_param('id');
$stmt = $pdo->prepare('SELECT * FROM collection_centers WHERE id = ?');
$stmt->execute([$id]);
$center = $stmt->fetch();

if (!$center) {
    set_flash('danger', 'Collection centre not found.');
    redirect('centers/index.php');
}

$page_title = 'Edit Collection Centre';
$active_menu = 'centers';
$errors = [];

if (is_post()) {
    verify_csrf();
    $center = [
        'id' => $id,
        'center_code' => (string) post('center_code'),
        'center_name' => (string) post('center_name'),
        'location' => (string) post('location'),
        'clerk_in_charge' => (string) post('clerk_in_charge'),
        'status' => (string) post('status'),
    ];

    if ($center['center_code'] === '') {
        $errors[] = 'Centre code is required.';
    } else {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM collection_centers WHERE center_code = ? AND id <> ?');
        $stmt->execute([$center['center_code'], $id]);
        if ((int) $stmt->fetchColumn() > 0) {
            $errors[] = 'That centre code is already in use.';
        }
    }
    if ($center['center_name'] === '') {
        $errors[] = 'Centre name is required.';
    }
    if (!in_array($center['status'], ['active', 'inactive'], true)) {
        $errors[] = 'Invalid status selection.';
    }

    if (!$errors) {
        $stmt = $pdo->prepare(
            'UPDATE collection_centers SET center_code = ?, center_name = ?, location = ?, clerk_in_charge = ?, status = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?'
        );
        $stmt->execute([
            $center['center_code'],
            $center['center_name'],
            $center['location'] !== '' ? $center['location'] : null,
            $center['clerk_in_charge'] !== '' ? $center['clerk_in_charge'] : null,
            $center['status'],
            $id,
        ]);
        log_activity('update', 'collection_centers', 'Updated collection centre ' . $center['center_name']);
        set_flash('success', 'Collection centre updated.');
        redirect('centers/index.php');
    }
}

include __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <div><h2>Edit collection centre</h2><p><?= e($center['center_name'] ?? '') ?></p></div>
    <a class="btn btn-light border btn-sm no-print" href="<?= e(url('centers/index.php')) ?>"><i class="fa-solid fa-arrow-left me-1"></i>Back</a>
</div>
<div class="row"><div class="col-lg-9"><?php $form_action = url('centers/edit.php?id=' . $id); $is_edit = true; include __DIR__ . '/_form.php'; ?></div></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
