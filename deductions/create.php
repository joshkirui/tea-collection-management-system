<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/auth.php';

require_role(['admin', 'accountant']);

$page_title = 'Add Deduction';
$active_menu = 'deductions';
$errors = [];

$deduction = [
    'farmer_id' => (int) get_param('farmer_id'),
    'deduction_date' => date('Y-m-d'),
    'deduction_type' => 'transport',
    'amount' => '',
    'description' => '',
];

$farmers = $pdo->query('SELECT id, farmer_code, full_name FROM farmers ORDER BY full_name')->fetchAll();

if (is_post()) {
    verify_csrf();
    $deduction = [
        'farmer_id' => post_int('farmer_id'),
        'deduction_date' => (string) post('deduction_date'),
        'deduction_type' => (string) post('deduction_type'),
        'amount' => (string) post('amount'),
        'description' => (string) post('description'),
    ];

    if ($deduction['farmer_id'] <= 0) {
        $errors[] = 'Select a farmer.';
    } else {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM farmers WHERE id = ?');
        $stmt->execute([$deduction['farmer_id']]);
        if ((int) $stmt->fetchColumn() === 0) {
            $errors[] = 'The selected farmer does not exist.';
        }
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
        $stmt = $pdo->prepare('INSERT INTO deductions (farmer_id, deduction_date, deduction_type, amount, description, recorded_by) VALUES (?, ?, ?, ?, ?, ?)');
        $stmt->execute([
            $deduction['farmer_id'],
            $deduction['deduction_date'],
            $deduction['deduction_type'],
            round((float) $deduction['amount'], 2),
            $deduction['description'],
            current_user()['id'],
        ]);
        log_activity('create', 'deductions', 'Added ' . $deduction['deduction_type'] . ' deduction of ' . $deduction['amount'] . ' for farmer #' . $deduction['farmer_id']);
        set_flash('success', 'Deduction recorded.');
        redirect('deductions/index.php');
    }
}

include __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <div><h2>Record a deduction</h2><p>Deductions reduce the amount payable to a farmer.</p></div>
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
                                <option value="">Select farmer…</option>
                                <?php foreach ($farmers as $farmer): ?>
                                    <option value="<?= (int) $farmer['id'] ?>" <?= (int) $deduction['farmer_id'] === (int) $farmer['id'] ? 'selected' : '' ?>><?= e($farmer['farmer_code'] . ' — ' . $farmer['full_name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="deduction_date">Date <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" id="deduction_date" name="deduction_date" max="<?= e(date('Y-m-d')) ?>" required value="<?= e($deduction['deduction_date']) ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="deduction_type">Type <span class="text-danger">*</span></label>
                            <select class="form-select" id="deduction_type" name="deduction_type" required>
                                <?php foreach (deduction_types() as $value => $label): ?>
                                    <option value="<?= e($value) ?>" <?= $deduction['deduction_type'] === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="amount">Amount (<?= e(setting('currency', 'KES')) ?>) <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" id="amount" name="amount" min="0.01" step="0.01" required value="<?= e($deduction['amount']) ?>">
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="description">Description <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="description" name="description" maxlength="255" required
                                   placeholder="e.g. Transport for 12 bags" value="<?= e($deduction['description']) ?>">
                        </div>
                    </div>
                    <div class="d-flex justify-content-end gap-2 mt-4">
                        <a class="btn btn-light border" href="<?= e(url('deductions/index.php')) ?>">Cancel</a>
                        <button class="btn btn-success" type="submit"><i class="fa-solid fa-floppy-disk me-1"></i>Save deduction</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="alert alert-info">
            <strong><i class="fa-solid fa-circle-info me-1"></i>How deductions work</strong>
            <p class="mb-0 mt-2" style="font-size:.84rem">Deductions dated inside a payment period are automatically included in the payment preview. Once a payment is recorded, its deductions are locked to preserve the audit trail.</p>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
