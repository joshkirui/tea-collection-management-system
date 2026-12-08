<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/auth.php';

require_role(['admin', 'clerk']);

$page_title = 'Create Collection Centre';
$active_menu = 'centers';
$errors = [];
$center = [
    'center_code' => next_code('collection_centers', 'center_code', 'C'),
    'center_name' => '',
    'location' => '',
    'clerk_in_charge' => '',
    'status' => 'active',
];

if (is_post()) {
    verify_csrf();
    $center = [
        'center_code' => (string) post('center_code'),
        'center_name' => (string) post('center_name'),
        'location' => (string) post('location'),
        'clerk_in_charge' => (string) post('clerk_in_charge'),
        'status' => (string) post('status'),
    ];

    if ($center['center_code'] === '') {
        $errors[] = 'Centre code is required.';
    } else {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM collection_centers WHERE center_code = ?');
        $stmt->execute([$center['center_code']]);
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
        $stmt = $pdo->prepare('INSERT INTO collection_centers (center_code, center_name, location, clerk_in_charge, status) VALUES (?, ?, ?, ?, ?)');
        $stmt->execute([
            $center['center_code'],
            $center['center_name'],
            $center['location'] !== '' ? $center['location'] : null,
            $center['clerk_in_charge'] !== '' ? $center['clerk_in_charge'] : null,
            $center['status'],
        ]);
        log_activity('create', 'collection_centers', 'Created collection centre ' . $center['center_name']);
        set_flash('success', 'Collection centre created successfully.');
        redirect('centers/index.php');
    }
}

include __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <div><h2>Create collection centre</h2><p>Add a buying centre to the cooperative network.</p></div>
    <a class="btn btn-light border btn-sm no-print" href="<?= e(url('centers/index.php')) ?>"><i class="fa-solid fa-arrow-left me-1"></i>Back</a>
</div>
<div class="row"><div class="col-lg-9"><?php $form_action = url('centers/create.php'); $is_edit = false; include __DIR__ . '/_form.php'; ?></div></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
