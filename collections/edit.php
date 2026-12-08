<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/auth.php';

require_role(['admin', 'clerk']);

$id = (int) get_param('id');
$stmt = $pdo->prepare('SELECT * FROM tea_collections WHERE id = ?');
$stmt->execute([$id]);
$collection = $stmt->fetch();

if (!$collection) {
    set_flash('danger', 'Collection record not found.');
    redirect('collections/index.php');
}

// A delivery that falls inside an already-paid period is locked for audit purposes.
$stmt = $pdo->prepare('SELECT COUNT(*) FROM payments WHERE farmer_id = ? AND ? BETWEEN period_start AND period_end');
$stmt->execute([$collection['farmer_id'], $collection['collection_date']]);
if ((int) $stmt->fetchColumn() > 0) {
    set_flash('danger', 'This delivery falls within a period that has already been paid. It cannot be edited.');
    redirect('collections/view.php?id=' . $id);
}

$page_title = 'Edit Tea Collection';
$active_menu = 'collections';
$errors = [];
$farmers = $pdo->query('SELECT id, farmer_code, full_name, collection_center_id, status FROM farmers ORDER BY full_name')->fetchAll();
$centers = $pdo->query('SELECT id, center_code, center_name FROM collection_centers ORDER BY center_name')->fetchAll();

if (is_post()) {
    verify_csrf();

    $collection = [
        'id' => $id,
        'farmer_id' => post_int('farmer_id'),
        'collection_center_id' => post('collection_center_id'),
        'collection_date' => (string) post('collection_date'),
        'collection_time' => (string) post('collection_time'),
        'quantity_kg' => post('quantity_kg'),
        'rate_per_kg' => post('rate_per_kg'),
        'quality_grade' => (string) post('quality_grade'),
        'remarks' => (string) post('remarks'),
        'status' => (string) ($collection['status'] ?? 'pending'),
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
            $stmt = $pdo->prepare(
                'UPDATE tea_collections SET farmer_id = ?, collection_center_id = ?, collection_date = ?, collection_time = ?,
                        quantity_kg = ?, rate_per_kg = ?, gross_amount = ?, quality_grade = ?, remarks = ?, updated_at = CURRENT_TIMESTAMP
                 WHERE id = ?'
            );
            $stmt->execute([
                $collection['farmer_id'],
                $centerId,
                $collection['collection_date'],
                $collection['collection_time'] !== '' ? $collection['collection_time'] : null,
                $quantity,
                $rate,
                $gross,
                $collection['quality_grade'] !== '' ? $collection['quality_grade'] : null,
                $collection['remarks'] !== '' ? $collection['remarks'] : null,
                $id,
            ]);

            $check = $pdo->prepare('SELECT id FROM tea_quality WHERE collection_id = ?');
            $check->execute([$id]);
            if ($check->fetch()) {
                $stmt = $pdo->prepare("UPDATE tea_quality SET farmer_id = ?, grade = ?, updated_at = CURRENT_TIMESTAMP WHERE collection_id = ? AND quality_status = 'pending'");
                $stmt->execute([$collection['farmer_id'], $collection['quality_grade'] !== '' ? $collection['quality_grade'] : null, $id]);
            } else {
                $stmt = $pdo->prepare("INSERT INTO tea_quality (collection_id, farmer_id, quality_status, grade) VALUES (?, ?, 'pending', ?)");
                $stmt->execute([$id, $collection['farmer_id'], $collection['quality_grade'] !== '' ? $collection['quality_grade'] : null]);
            }

            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            error_log('[TeaCMS] Collection update failed: ' . $e->getMessage());
            set_flash('danger', 'The changes could not be saved. Please try again.');
            redirect('collections/edit.php?id=' . $id);
        }

        log_activity('update', 'tea_collections', 'Updated collection #' . $id . ' (' . $quantity . ' kg)');
        set_flash('success', 'Collection updated.');
        redirect('collections/view.php?id=' . $id);
    }
}

include __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <div><h2>Edit collection</h2><p>Record #<?= $id ?> &middot; <?= e(format_date($collection['collection_date'] ?? '')) ?></p></div>
    <a class="btn btn-light border btn-sm no-print" href="<?= e(url('collections/view.php?id=' . $id)) ?>"><i class="fa-solid fa-arrow-left me-1"></i>Back</a>
</div>
<div class="row"><div class="col-lg-10"><?php $form_action = url('collections/edit.php?id=' . $id); $is_edit = true; include __DIR__ . '/_form.php'; ?></div></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
