<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/auth.php';

require_role(['admin', 'clerk']);

$id = (int) get_param('id');
$stmt = $pdo->prepare('SELECT * FROM farmers WHERE id = ?');
$stmt->execute([$id]);
$farmer = $stmt->fetch();

if (!$farmer) {
    set_flash('danger', 'Farmer not found.');
    redirect('farmers/index.php');
}

$page_title = 'Edit Farmer';
$active_menu = 'farmers';
$errors = [];
$centers = $pdo->query('SELECT id, center_code, center_name FROM collection_centers ORDER BY center_name')->fetchAll();

if (is_post()) {
    verify_csrf();

    $farmer = [
        'id' => $id,
        'farmer_code' => (string) post('farmer_code'),
        'full_name' => (string) post('full_name'),
        'national_id' => (string) post('national_id'),
        'phone' => (string) post('phone'),
        'gender' => (string) post('gender'),
        'village' => (string) post('village'),
        'collection_center_id' => post('collection_center_id'),
        'date_registered' => (string) post('date_registered'),
        'status' => (string) post('status'),
    ];

    if ($farmer['farmer_code'] === '') {
        $errors[] = 'Farmer code is required.';
    } else {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM farmers WHERE farmer_code = ? AND id <> ?');
        $stmt->execute([$farmer['farmer_code'], $id]);
        if ((int) $stmt->fetchColumn() > 0) {
            $errors[] = 'That farmer code is already in use.';
        }
    }

    if ($farmer['full_name'] === '') {
        $errors[] = 'Full name is required.';
    }

    if ($farmer['national_id'] !== '') {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM farmers WHERE national_id = ? AND id <> ?');
        $stmt->execute([$farmer['national_id'], $id]);
        if ((int) $stmt->fetchColumn() > 0) {
            $errors[] = 'That national ID is already registered to another farmer.';
        }
    }

    if ($farmer['phone'] !== '' && !preg_match('/^[0-9+\-\s()]{7,20}$/', $farmer['phone'])) {
        $errors[] = 'Enter a valid phone number.';
    }

    if ($farmer['gender'] !== '' && !isset(gender_options()[$farmer['gender']])) {
        $errors[] = 'Invalid gender selection.';
    }

    if (!valid_date($farmer['date_registered'])) {
        $errors[] = 'Enter a valid date registered.';
    }

    if (!in_array($farmer['status'], ['active', 'inactive'], true)) {
        $errors[] = 'Invalid status selection.';
    }

    $centerId = $farmer['collection_center_id'] !== '' ? (int) $farmer['collection_center_id'] : null;
    if ($centerId !== null) {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM collection_centers WHERE id = ?');
        $stmt->execute([$centerId]);
        if ((int) $stmt->fetchColumn() === 0) {
            $errors[] = 'The selected collection centre does not exist.';
        }
    }

    if (!$errors) {
        $stmt = $pdo->prepare(
            'UPDATE farmers SET farmer_code = ?, full_name = ?, national_id = ?, phone = ?, gender = ?, village = ?,
                    collection_center_id = ?, date_registered = ?, status = ?, updated_at = CURRENT_TIMESTAMP
             WHERE id = ?'
        );
        $stmt->execute([
            $farmer['farmer_code'],
            $farmer['full_name'],
            $farmer['national_id'] !== '' ? $farmer['national_id'] : null,
            $farmer['phone'] !== '' ? $farmer['phone'] : null,
            $farmer['gender'] !== '' ? $farmer['gender'] : null,
            $farmer['village'] !== '' ? $farmer['village'] : null,
            $centerId,
            $farmer['date_registered'],
            $farmer['status'],
            $id,
        ]);
        log_activity('update', 'farmers', 'Updated farmer ' . $farmer['full_name'] . ' (' . $farmer['farmer_code'] . ')');
        set_flash('success', 'Farmer details updated.');
        redirect('farmers/view.php?id=' . $id);
    }
}

include __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <div>
        <h2>Edit farmer</h2>
        <p><?= e($farmer['full_name'] ?? '') ?> &middot; <?= e($farmer['farmer_code'] ?? '') ?></p>
    </div>
    <a class="btn btn-light border btn-sm no-print" href="<?= e(url('farmers/view.php?id=' . $id)) ?>"><i class="fa-solid fa-arrow-left me-1"></i>Back to profile</a>
</div>

<div class="row">
    <div class="col-lg-10 col-xl-9">
        <?php $form_action = url('farmers/edit.php?id=' . $id); $is_edit = true; include __DIR__ . '/_form.php'; ?>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
