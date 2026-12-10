<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/auth.php';

require_role(['admin', 'clerk']);

$page_title = 'Register Farmer';
$active_menu = 'farmers';
$errors = [];

$farmer = [
    'farmer_code' => next_code('farmers', 'farmer_code', 'F'),
    'full_name' => '',
    'national_id' => '',
    'phone' => '',
    'gender' => '',
    'village' => '',
    'collection_center_id' => '',
    'date_registered' => date('Y-m-d'),
    'status' => 'active',
];

$centers = $pdo->query('SELECT id, center_code, center_name FROM collection_centers ORDER BY center_name')->fetchAll();

if (is_post()) {
    verify_csrf();

    $farmer = [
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
    } elseif (strlen($farmer['farmer_code']) > 30) {
        $errors[] = 'Farmer code must not exceed 30 characters.';
    } else {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM farmers WHERE farmer_code = ?');
        $stmt->execute([$farmer['farmer_code']]);
        if ((int) $stmt->fetchColumn() > 0) {
            $errors[] = 'That farmer code is already in use.';
        }
    }

    if ($farmer['full_name'] === '') {
        $errors[] = 'Full name is required.';
    } elseif (strlen($farmer['full_name']) > 120) {
        $errors[] = 'Full name must not exceed 120 characters.';
    }

    if ($farmer['national_id'] !== '') {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM farmers WHERE national_id = ?');
        $stmt->execute([$farmer['national_id']]);
        if ((int) $stmt->fetchColumn() > 0) {
            $errors[] = 'That national ID is already registered.';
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
    } else {
        $farmer['collection_center_id'] = '';
    }

    if (!$errors) {
        $newId = insert_returning_id(
            $pdo,
            'INSERT INTO farmers (farmer_code, full_name, national_id, phone, gender, village, collection_center_id, date_registered, status, created_by)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $farmer['farmer_code'],
                $farmer['full_name'],
                $farmer['national_id'] !== '' ? $farmer['national_id'] : null,
                $farmer['phone'] !== '' ? $farmer['phone'] : null,
                $farmer['gender'] !== '' ? $farmer['gender'] : null,
                $farmer['village'] !== '' ? $farmer['village'] : null,
                $centerId,
                $farmer['date_registered'],
                $farmer['status'],
                current_user()['id'],
            ]
        );
        log_activity('create', 'farmers', 'Registered farmer ' . $farmer['full_name'] . ' (' . $farmer['farmer_code'] . ')');
        set_flash('success', 'Farmer registered successfully.');
        redirect('farmers/view.php?id=' . $newId);
    }
}

$form_action = url('farmers/create.php');
$is_edit = false;
include __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <div>
        <h2>Register a new farmer</h2>
        <p>Create a farmer record and assign a collection centre.</p>
    </div>
    <a class="btn btn-light border btn-sm no-print" href="<?= e(url('farmers/index.php')) ?>"><i class="fa-solid fa-arrow-left me-1"></i>Back</a>
</div>

<div class="row">
    <div class="col-lg-10 col-xl-9">
        <?php include __DIR__ . '/_form.php'; ?>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
