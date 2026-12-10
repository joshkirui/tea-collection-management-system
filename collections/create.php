<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/auth.php';

require_role(['admin', 'clerk']);

$page_title = 'Record Tea Collection';
$active_menu = 'collections';
$errors = [];

$collection = [
    'farmer_id' => (int) get_param('farmer_id'),
    'collection_center_id' => '',
    'collection_date' => date('Y-m-d'),
    'collection_time' => date('H:i'),
    'quantity_kg' => '',
    'rate_per_kg' => setting('default_rate', '25.00'),
    'quality_grade' => '',
    'remarks' => '',
    'gross_amount' => 0,
];

$farmers = $pdo->query('SELECT id, farmer_code, full_name, collection_center_id, status FROM farmers ORDER BY full_name')->fetchAll();
$centers = $pdo->query('SELECT id, center_code, center_name FROM collection_centers ORDER BY center_name')->fetchAll();

if (is_post()) {
    verify_csrf();

    $collection = [
        'farmer_id' => post_int('farmer_id'),
        'collection_center_id' => post('collection_center_id'),
        'collection_date' => (string) post('collection_date'),
        'collection_time' => (string) post('collection_time'),
        'quantity_kg' => post('quantity_kg'),
        'rate_per_kg' => post('rate_per_kg'),
        'quality_grade' => (string) post('quality_grade'),
        'remarks' => (string) post('remarks'),
        'gross_amount' => 0,
    ];

    $farmer = null;
    if ($collection['farmer_id'] <= 0) {
        $errors[] = 'Select a farmer.';
    } else {
        $stmt = $pdo->prepare('SELECT * FROM farmers WHERE id = ?');
        $stmt->execute([$collection['farmer_id']]);
        $farmer = $stmt->fetch();
        if (!$farmer) {
            $errors[] = 'The selected farmer does not exist.';
        } elseif ($farmer['status'] !== 'active') {
            $errors[] = 'The selected farmer is inactive and cannot deliver tea.';
        }
    }

    if (!valid_date($collection['collection_date'])) {
        $errors[] = 'Enter a valid collection date.';
    } elseif ($collection['collection_date'] > date('Y-m-d')) {
        $errors[] = 'Collection date cannot be in the future.';
    }

    if ($collection['collection_time'] !== '' && !valid_time($collection['collection_time'])) {
        $errors[] = 'Enter a valid collection time.';
    }

    if (!is_numeric($collection['quantity_kg']) || (float) $collection['quantity_kg'] <= 0) {
        $errors[] = 'Quantity must be greater than zero.';
    } elseif ((float) $collection['quantity_kg'] > 100000) {
        $errors[] = 'Quantity looks too large (maximum 100,000 kg).';
    }

    if (!is_numeric($collection['rate_per_kg']) || (float) $collection['rate_per_kg'] < 0) {
        $errors[] = 'Rate per kg must be zero or greater.';
    }

    if ($collection['quality_grade'] !== '' && !isset(quality_grades()[$collection['quality_grade']])) {
        $errors[] = 'Invalid grade selection.';
    }

    $centerId = $collection['collection_center_id'] !== '' ? (int) $collection['collection_center_id'] : null;
    if ($centerId === null && $farmer && $farmer['collection_center_id']) {
        $centerId = (int) $farmer['collection_center_id'];
    }
    if ($centerId !== null) {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM collection_centers WHERE id = ?');
        $stmt->execute([$centerId]);
        if ((int) $stmt->fetchColumn() === 0) {
            $errors[] = 'The selected collection centre does not exist.';
        }
    }

    if (!$errors) {
        $quantity = round((float) $collection['quantity_kg'], 2);
        $rate = round((float) $collection['rate_per_kg'], 2);
        $gross = round($quantity * $rate, 2);

        try {
            $pdo->beginTransaction();
            $collectionId = insert_returning_id(
                $pdo,
                'INSERT INTO tea_collections (farmer_id, collection_center_id, collection_date, collection_time, quantity_kg, rate_per_kg, gross_amount, quality_grade, remarks, status, recorded_by)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [
                    $collection['farmer_id'],
                    $centerId,
                    $collection['collection_date'],
                    $collection['collection_time'] !== '' ? $collection['collection_time'] : null,
                    $quantity,
                    $rate,
                    $gross,
                    $collection['quality_grade'] !== '' ? $collection['quality_grade'] : null,
                    $collection['remarks'] !== '' ? $collection['remarks'] : null,
                    'pending',
                    current_user()['id'],
                ]
            );

            $stmt = $pdo->prepare(
                "INSERT INTO tea_quality (collection_id, farmer_id, quality_status, grade, inspection_date)
                 VALUES (?, ?, 'pending', ?, NULL)"
            );
            $stmt->execute([
                $collectionId,
                $collection['farmer_id'],
                $collection['quality_grade'] !== '' ? $collection['quality_grade'] : null,
            ]);

            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            error_log('[TeaCMS] Collection create failed: ' . $e->getMessage());
            set_flash('danger', 'The collection could not be saved. Please try again.');
            redirect('collections/create.php');
        }

        log_activity('create', 'tea_collections', 'Recorded ' . $quantity . ' kg for farmer #' . $collection['farmer_id'] . ' (collection #' . $collectionId . ')');
        set_flash('success', 'Tea collection recorded successfully.');
        redirect('collections/view.php?id=' . $collectionId);
    }
}

include __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <div><h2>Record green-leaf delivery</h2><p>Capture a farmer’s daily tea collection and its initial grade.</p></div>
    <a class="btn btn-light border btn-sm no-print" href="<?= e(url('collections/index.php')) ?>"><i class="fa-solid fa-arrow-left me-1"></i>Back</a>
</div>
<div class="row"><div class="col-lg-10"><?php $form_action = url('collections/create.php'); $is_edit = false; include __DIR__ . '/_form.php'; ?></div></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
