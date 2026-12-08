<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/auth.php';

require_role(['admin', 'accountant']);

$id = (int) get_param('id');
$stmt = $pdo->prepare('SELECT * FROM deductions WHERE id = ?');
$stmt->execute([$id]);
$deduction = $stmt->fetch();

if (!$deduction) {
    set_flash('danger', 'Deduction not found.');
    redirect('deductions/index.php');
}
if ($deduction['payment_id']) {
    set_flash('danger', 'This deduction has already been applied to a payment and cannot be changed.');
    redirect('deductions/index.php');
}

$page_title = 'Edit Deduction';
$active_menu = 'deductions';
$errors = [];
$farmers = $pdo->query('SELECT id, farmer_code, full_name FROM farmers ORDER BY full_name')->fetchAll();

if (is_post()) {
    verify_csrf();
    $deduction = [
        'id' => $id,
        'farmer_id' => post_int('farmer_id'),
        'deduction_date' => (string) post('deduction_date'),
        'deduction_type' => (string) post('deduction_type'),
        'amount' => (string) post('amount'),
        'description' => (string) post('description'),
        'payment_id' => $deduction['payment_id'],
    ];

    if ($deduction['farmer_id'] <= 0) {
        $errors[] = 'Select a farmer.';
    }
    if (!valid_date($deduction['deduction_date'])) {
        $errors[] = 'Enter a valid deduction date.';
    } elseif ($deduction['deduction_date'] > date('Y-m-d')) {
        $errors[] = 'Deduction date cannot be in the future.';
    }
    if (!isset(deduction_types()[$deduction['deduction_type']])) {
        $errors[] = 'Choose a valid deduction type.';
    }
    if (!is_numeric($deduction['amount']) || (float) $deduction['amount'] <= 0) {
        $errors[] = 'Amount must be greater than zero.';
    }
    if ($deduction['description'] === '') {
        $errors[] = 'Provide a short description for this deduction.';
    }

    if (!$errors) {
        $stmt = $pdo->prepare('UPDATE deductions SET farmer_id = ?, deduction_date = ?, deduction_type = ?, amount = ?, description = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?');
        $stmt->execute([
            $deduction['farmer_id'],
            $deduction['deduction_date'],
            $deduction['deduction_type'],
            round((float) $deduction['amount'], 2),
            $deduction['description'],
            $id,
        ]);
        log_activity('update', 'deductions', 'Updated deduction #' . $id);
        set_flash('success', 'Deduction updated.');
        redirect('deductions/index.php');
    }
}

include __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <div><h2>Edit deduction</h2><p>Deduction #<?= $id ?></p></div>
    <a class="btn btn-light border btn-sm no-print" href="<?= e(url('deductions/index.php')) ?>"><i class="fa-solid fa-arrow-left me-1"></i>Back</a>
</div>
<div class="row">
    <div class="col-lg-7">
        <div class="card">
            <div class="card-header"><i class="fa-solid fa-scissors me-2 text-success"></i>Deduction details</div>
            <div class="card-body">
                <?php if ($errors): ?>
                    <div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div>
                <?php endif; ?>
                <form method="post" data-once>
                    <?= csrf_field() ?>
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label" for="farmer_id">Farmer <span class="text-danger">*</span></label>
                            <select class="form-select" id="farmer_id" name="farmer_id" required>
                                <?php foreach ($farmers as $farmer): ?>
                                    <option value="<?= (int) $farmer['id'] ?>" <?= (int) $deduction['farmer_id'] === (int) $farmer['id'] ? 'selected' : '' ?>><?= e($farmer['farmer_code'] . ' — ' . $farmer['full_name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="deduction_date">Date</label>
                            <input type="date" class="form-control" id="deduction_date" name="deduction_date" max="<?= e(date('Y-m-d')) ?>" required value="<?= e($deduction['deduction_date']) ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="deduction_type">Type</label>
                            <select class="form-select" id="deduction_type" name="deduction_type" required>
                                <?php foreach (deduction_types() as $value => $label): ?>
                                    <option value="<?= e($value) ?>" <?= $deduction['deduction_type'] === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="amount">Amount (<?= e(setting('currency', 'KES')) ?>)</label>
                            <input type="number" class="form-control" id="amount" name="amount" min="0.01" step="0.01" required value="<?= e($deduction['amount']) ?>">
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="description">Description</label>
                            <input type="text" class="form-control" id="description" name="description" maxlength="255" required value="<?= e($deduction['description']) ?>">
                        </div>
                    </div>
                    <div class="d-flex justify-content-end gap-2 mt-4">
                        <a class="btn btn-light border" href="<?= e(url('deductions/index.php')) ?>">Cancel</a>
                        <button class="btn btn-success" type="submit"><i class="fa-solid fa-floppy-disk me-1"></i>Save changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
