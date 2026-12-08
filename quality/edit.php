<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/auth.php';

require_role(['admin', 'clerk']);

$collectionId = (int) get_param('id');
$stmt = $pdo->prepare(
    'SELECT c.*, f.full_name, f.farmer_code, cc.center_name,
            q.id AS quality_id, q.quality_status, q.grade, q.moisture_percent, q.leaf_quality_notes,
            q.deduction_reason, q.inspection_date
     FROM tea_collections c
     JOIN farmers f ON f.id = c.farmer_id
     LEFT JOIN collection_centers cc ON cc.id = c.collection_center_id
     LEFT JOIN tea_quality q ON q.collection_id = c.id
     WHERE c.id = ?'
);
$stmt->execute([$collectionId]);
$record = $stmt->fetch();

if (!$record) {
    set_flash('danger', 'Collection record not found.');
    redirect('quality/index.php');
}

$page_title = 'Quality Inspection';
$active_menu = 'quality';
$errors = [];

$form = [
    'quality_status' => $record['quality_status'] ?: 'pending',
    'grade' => $record['grade'] ?: ($record['quality_grade'] ?: ''),
    'moisture_percent' => $record['moisture_percent'],
    'leaf_quality_notes' => $record['leaf_quality_notes'],
    'deduction_reason' => $record['deduction_reason'],
    'inspection_date' => $record['inspection_date'] ?: date('Y-m-d'),
];

if (is_post()) {
    verify_csrf();
    $form = [
        'quality_status' => (string) post('quality_status'),
        'grade' => (string) post('grade'),
        'moisture_percent' => (string) post('moisture_percent'),
        'leaf_quality_notes' => (string) post('leaf_quality_notes'),
        'deduction_reason' => (string) post('deduction_reason'),
        'inspection_date' => (string) post('inspection_date'),
    ];

    if (!in_array($form['quality_status'], ['pending', 'accepted', 'rejected'], true)) {
        $errors[] = 'Choose a valid quality status.';
    }
    if ($form['grade'] !== '' && !isset(quality_grades()[$form['grade']])) {
        $errors[] = 'Choose a valid grade.';
    }
    if ($form['moisture_percent'] !== '') {
        if (!is_numeric($form['moisture_percent']) || (float) $form['moisture_percent'] < 0 || (float) $form['moisture_percent'] > 100) {
            $errors[] = 'Moisture must be a number between 0 and 100.';
        }
    }
    if (!valid_date($form['inspection_date'])) {
        $errors[] = 'Enter a valid inspection date.';
    }
    if ($form['quality_status'] === 'rejected' && $form['deduction_reason'] === '') {
        $errors[] = 'Give a reason when rejecting a delivery.';
    }

    if (!$errors) {
        try {
            $pdo->beginTransaction();
            if ($record['quality_id']) {
                $stmt = $pdo->prepare(
                    'UPDATE tea_quality SET quality_status = ?, grade = ?, moisture_percent = ?, leaf_quality_notes = ?,
                            deduction_reason = ?, inspected_by = ?, inspection_date = ?, updated_at = CURRENT_TIMESTAMP
                     WHERE collection_id = ?'
                );
                $stmt->execute([
                    $form['quality_status'],
                    $form['grade'] !== '' ? $form['grade'] : null,
                    $form['moisture_percent'] !== '' ? (float) $form['moisture_percent'] : null,
                    $form['leaf_quality_notes'] !== '' ? $form['leaf_quality_notes'] : null,
                    $form['deduction_reason'] !== '' ? $form['deduction_reason'] : null,
                    current_user()['id'],
                    $form['inspection_date'],
                    $collectionId,
                ]);
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO tea_quality (collection_id, farmer_id, quality_status, grade, moisture_percent, leaf_quality_notes, deduction_reason, inspected_by, inspection_date)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute([
                    $collectionId,
                    $record['farmer_id'],
                    $form['quality_status'],
                    $form['grade'] !== '' ? $form['grade'] : null,
                    $form['moisture_percent'] !== '' ? (float) $form['moisture_percent'] : null,
                    $form['leaf_quality_notes'] !== '' ? $form['leaf_quality_notes'] : null,
                    $form['deduction_reason'] !== '' ? $form['deduction_reason'] : null,
                    current_user()['id'],
                    $form['inspection_date'],
                ]);
            }

            $stmt = $pdo->prepare('UPDATE tea_collections SET status = ?, quality_grade = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?');
            $stmt->execute([
                $form['quality_status'],
                $form['grade'] !== '' ? $form['grade'] : null,
                $collectionId,
            ]);

            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            error_log('[TeaCMS] Quality save failed: ' . $e->getMessage());
            set_flash('danger', 'The inspection could not be saved. Please try again.');
            redirect('quality/edit.php?id=' . $collectionId);
        }

        log_activity('update', 'tea_quality', 'Inspected collection #' . $collectionId . ' — ' . $form['quality_status']);
        set_flash('success', 'Quality inspection saved. The delivery status is now ' . $form['quality_status'] . '.');
        redirect('collections/view.php?id=' . $collectionId);
    }
}

include __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <div>
        <h2>Inspect delivery #<?= $collectionId ?></h2>
        <p><?= e($record['full_name']) ?> (<?= e($record['farmer_code']) ?>) &middot; <?= kg($record['quantity_kg']) ?> &middot; <?= e(format_date($record['collection_date'])) ?></p>
    </div>
    <a class="btn btn-light border btn-sm no-print" href="<?= e(url('collections/view.php?id=' . $collectionId)) ?>"><i class="fa-solid fa-arrow-left me-1"></i>Back</a>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card">
            <div class="card-header"><i class="fa-solid fa-ranking-star me-2 text-success"></i>Inspection form</div>
            <div class="card-body">
                <?php if ($errors): ?>
                    <div class="alert alert-danger">
                        <ul class="mb-0"><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul>
                    </div>
                <?php endif; ?>

                <form method="post" data-once>
                    <?= csrf_field() ?>
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label" for="quality_status">Quality status <span class="text-danger">*</span></label>
                            <select class="form-select" id="quality_status" name="quality_status" required>
                                <?php foreach (['pending', 'accepted', 'rejected'] as $s): ?>
                                    <option value="<?= $s ?>" <?= $form['quality_status'] === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="grade">Grade</label>
                            <select class="form-select" id="grade" name="grade">
                                <option value="">No grade</option>
                                <?php foreach (quality_grades() as $value => $label): ?>
                                    <option value="<?= e($value) ?>" <?= $form['grade'] === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="moisture_percent">Moisture (%)</label>
                            <input type="number" class="form-control" id="moisture_percent" name="moisture_percent" min="0" max="100" step="0.1"
                                   value="<?= e($form['moisture_percent'] ?? '') ?>">
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="leaf_quality_notes">Leaf quality notes</label>
                            <textarea class="form-control" id="leaf_quality_notes" name="leaf_quality_notes" rows="2" maxlength="500"
                                      placeholder="Colour, aroma, withering, foreign matter…"><?= e($form['leaf_quality_notes'] ?? '') ?></textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="deduction_reason">Deduction reason / remarks</label>
                            <textarea class="form-control" id="deduction_reason" name="deduction_reason" rows="2" maxlength="500"
                                      placeholder="Required when rejecting a delivery"><?= e($form['deduction_reason'] ?? '') ?></textarea>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="inspection_date">Inspection date <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" id="inspection_date" name="inspection_date" max="<?= e(date('Y-m-d')) ?>"
                                   value="<?= e($form['inspection_date']) ?>" required>
                        </div>
                    </div>
                    <div class="d-flex justify-content-end gap-2 mt-4">
                        <a class="btn btn-light border" href="<?= e(url('collections/view.php?id=' . $collectionId)) ?>">Cancel</a>
                        <button class="btn btn-success" type="submit"><i class="fa-solid fa-floppy-disk me-1"></i>Save inspection</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-header"><i class="fa-solid fa-leaf me-2 text-success"></i>Delivery summary</div>
            <div class="card-body">
                <dl class="detail-list">
                    <dt>Farmer</dt><dd><?= e($record['full_name']) ?> (<?= e($record['farmer_code']) ?>)</dd>
                    <dt>Collection centre</dt><dd><?= e($record['center_name'] ?? '—') ?></dd>
                    <dt>Collection date</dt><dd><?= e(format_date($record['collection_date'])) ?></dd>
                    <dt>Quantity</dt><dd><?= kg($record['quantity_kg']) ?></dd>
                    <dt>Rate per kg</dt><dd><?= money($record['rate_per_kg']) ?></dd>
                    <dt>Gross amount</dt><dd class="fw-bold"><?= money($record['gross_amount']) ?></dd>
                    <dt class="mb-0">Current status</dt><dd class="mb-0"><?= status_badge($record['status']) ?></dd>
                </dl>
                <div class="alert alert-info mb-0 mt-2">
                    <i class="fa-solid fa-circle-info me-1"></i>Only <strong>accepted</strong> deliveries count towards a farmer’s payable balance.
                </div>
            </div>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
