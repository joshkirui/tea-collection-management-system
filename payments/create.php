<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/auth.php';

require_role(['admin', 'accountant']);

$page_title = 'Record Payment';
$active_menu = 'payments';
$errors = [];

$form = [
    'farmer_id' => is_post() ? post_int('farmer_id') : (int) get_param('farmer_id'),
    'period_start' => is_post() ? (string) post('period_start') : (string) get_param('period_start', date('Y-m-01')),
    'period_end' => is_post() ? (string) post('period_end') : (string) get_param('period_end', date('Y-m-d')),
    'payment_date' => is_post() ? (string) post('payment_date') : date('Y-m-d'),
    'amount_paid' => is_post() ? (string) post('amount_paid') : '',
    'method' => is_post() ? (string) post('method') : 'cash',
    'reference' => is_post() ? (string) post('reference') : '',
    'notes' => is_post() ? (string) post('notes') : '',
];

if (!valid_date($form['period_start'])) {
    $form['period_start'] = date('Y-m-01');
}
if (!valid_date($form['period_end'])) {
    $form['period_end'] = date('Y-m-d');
}

$farmers = $pdo->query('SELECT id, farmer_code, full_name, status FROM farmers ORDER BY full_name')->fetchAll();
$selectedFarmer = null;
if ($form['farmer_id'] > 0) {
    $stmt = $pdo->prepare('SELECT * FROM farmers WHERE id = ?');
    $stmt->execute([$form['farmer_id']]);
    $selectedFarmer = $stmt->fetch() ?: null;
}

$preview = null;
if ($selectedFarmer && valid_date($form['period_start']) && valid_date($form['period_end']) && $form['period_start'] <= $form['period_end']) {
    $preview = payment_preview((int) $selectedFarmer['id'], $form['period_start'], $form['period_end']);
    if (!is_post() && $form['amount_paid'] === '') {
        $form['amount_paid'] = $preview['net_payable'] > 0 ? number_format($preview['net_payable'], 2, '.', '') : '';
    }
}

if (is_post()) {
    verify_csrf();

    if (!$selectedFarmer) {
        $errors[] = 'Select a valid farmer.';
    }
    if (!valid_date($form['period_start']) || !valid_date($form['period_end'])) {
        $errors[] = 'Enter a valid payment period.';
    } elseif ($form['period_start'] > $form['period_end']) {
        $errors[] = 'The period start date must be before the end date.';
    }
    if (!valid_date($form['payment_date'])) {
        $errors[] = 'Enter a valid payment date.';
    } elseif ($form['payment_date'] > date('Y-m-d')) {
        $errors[] = 'The payment date cannot be in the future.';
    }
    if (!isset(payment_methods()[$form['method']])) {
        $errors[] = 'Choose a valid payment method.';
    }
    if ($form['method'] !== 'cash' && $form['reference'] === '') {
        $errors[] = 'A transaction reference is required for non-cash payments.';
    }

    if ($preview) {
        if ($preview['deliveries'] === 0) {
            $errors[] = 'There are no accepted deliveries for this farmer in the selected period.';
        } elseif ($preview['net_payable'] <= 0) {
            $errors[] = 'There is no payable balance for this period (it may already be paid, or fully covered by deductions).';
        }
        if (!is_numeric($form['amount_paid']) || (float) $form['amount_paid'] <= 0) {
            $errors[] = 'Enter an amount greater than zero.';
        } elseif ((float) $form['amount_paid'] > $preview['net_payable'] + 0.005) {
            $errors[] = 'The amount paid cannot exceed the net payable of ' . money($preview['net_payable']) . '.';
        }
    }

    if (!$errors && $preview) {
        $amount = round((float) $form['amount_paid'], 2);
        $balance = round($preview['net_payable'] - $amount, 2);
        if ($balance < 0) {
            $balance = 0.0;
        }

        try {
            $pdo->beginTransaction();
            $paymentId = insert_returning_id(
                $pdo,
                'INSERT INTO payments (farmer_id, period_start, period_end, total_kg, gross_amount, total_deductions, net_payable, amount_paid, balance, payment_date, method, reference, notes, recorded_by)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [
                    (int) $selectedFarmer['id'],
                    $form['period_start'],
                    $form['period_end'],
                    round($preview['kgs'], 2),
                    round($preview['gross'], 2),
                    round($preview['deduction_total'], 2),
                    round($preview['net_payable'], 2),
                    $amount,
                    $balance,
                    $form['payment_date'],
                    $form['method'],
                    $form['reference'] !== '' ? $form['reference'] : null,
                    $form['notes'] !== '' ? $form['notes'] : null,
                    current_user()['id'],
                ]
            );

            $stmt = $pdo->prepare(
                'UPDATE deductions SET payment_id = ?, updated_at = CURRENT_TIMESTAMP
                 WHERE farmer_id = ? AND payment_id IS NULL AND deduction_date BETWEEN ? AND ?'
            );
            $stmt->execute([$paymentId, (int) $selectedFarmer['id'], $form['period_start'], $form['period_end']]);

            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            error_log('[TeaCMS] Payment create failed: ' . $e->getMessage());
            set_flash('danger', 'The payment could not be saved. Please try again.');
            redirect('payments/create.php?farmer_id=' . (int) $form['farmer_id']);
        }

        log_activity('create', 'payments', 'Recorded payment #' . $paymentId . ' of ' . $amount . ' for farmer #' . $selectedFarmer['id']);
        set_flash('success', 'Payment recorded successfully. Receipt #' . $paymentId . ' is ready.');
        redirect('payments/receipt.php?id=' . $paymentId);
    }
}

include __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <div><h2>Record a farmer payment</h2><p>Calculate a period payment, apply deductions and issue a receipt.</p></div>
    <a class="btn btn-light border btn-sm no-print" href="<?= e(url('payments/index.php')) ?>"><i class="fa-solid fa-arrow-left me-1"></i>Back</a>
</div>

<div class="card mb-3">
    <div class="card-header"><i class="fa-solid fa-magnifying-glass-dollar me-2 text-success"></i>Select farmer and period</div>
    <div class="card-body">
        <form method="get" action="<?= e(url('payments/create.php')) ?>">
            <div class="row g-2 align-items-end">
                <div class="col-md-5">
                    <label class="form-label" for="farmer_lookup">Farmer</label>
                    <select class="form-select" id="farmer_lookup" name="farmer_id" required>
                        <option value="">Select farmer…</option>
                        <?php foreach ($farmers as $farmer): ?>
                            <option value="<?= (int) $farmer['id'] ?>" <?= (int) $form['farmer_id'] === (int) $farmer['id'] ? 'selected' : '' ?>>
                                <?= e($farmer['farmer_code'] . ' — ' . $farmer['full_name']) ?><?= $farmer['status'] === 'inactive' ? ' (inactive)' : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="period_start_lookup">Period start</label>
                    <input type="date" class="form-control" id="period_start_lookup" name="period_start" max="<?= e(date('Y-m-d')) ?>" value="<?= e($form['period_start']) ?>">
                </div>
                <div class="col-md-2">
                    <label class="form-label" for="period_end_lookup">Period end</label>
                    <input type="date" class="form-control" id="period_end_lookup" name="period_end" max="<?= e(date('Y-m-d', strtotime('+1 year'))) ?>" value="<?= e($form['period_end']) ?>">
                </div>
                <div class="col-md-2">
                    <button class="btn btn-success w-100" type="submit"><i class="fa-solid fa-calculator me-1"></i>Load summary</button>
                </div>
            </div>
        </form>
    </div>
</div>

<?php if ($errors): ?>
    <div class="alert alert-danger">
        <strong><i class="fa-solid fa-circle-exclamation me-2"></i>Please correct the following:</strong>
        <ul class="mb-0 mt-2"><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul>
    </div>
<?php endif; ?>

<?php if ($selectedFarmer && $preview): ?>
    <div class="row g-3">
        <div class="col-lg-7">
            <div class="card">
                <div class="card-header"><i class="fa-solid fa-money-bill-transfer me-2 text-success"></i>Payment details</div>
                <div class="card-body">
                    <form method="post" data-once>
                        <?= csrf_field() ?>
                        <input type="hidden" name="farmer_id" value="<?= (int) $selectedFarmer['id'] ?>">
                        <input type="hidden" name="period_start" value="<?= e($form['period_start']) ?>">
                        <input type="hidden" name="period_end" value="<?= e($form['period_end']) ?>">

                        <div class="alert alert-light border d-flex justify-content-between align-items-center">
                            <div>
                                <div class="fw-semibold"><?= e($selectedFarmer['full_name']) ?></div>
                                <div class="text-muted" style="font-size:.76rem"><?= e($selectedFarmer['farmer_code']) ?> &middot; <?= e(format_date($form['period_start'])) ?> – <?= e(format_date($form['period_end'])) ?></div>
                            </div>
                            <?= status_badge($selectedFarmer['status']) ?>
                        </div>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label" for="amount_paid">Amount paid (<?= e(setting('currency', 'KES')) ?>) <span class="text-danger">*</span></label>
                                <input type="number" class="form-control form-control-lg" id="amount_paid" name="amount_paid" min="0.01" step="0.01"
                                       max="<?= e(number_format($preview['net_payable'], 2, '.', '')) ?>" required
                                       value="<?= e($form['amount_paid']) ?>" <?= $preview['net_payable'] <= 0 ? 'disabled' : '' ?>>
                                <div class="form-text">Maximum payable: <strong><?= money($preview['net_payable']) ?></strong></div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="payment_date">Payment date <span class="text-danger">*</span></label>
                                <input type="date" class="form-control" id="payment_date" name="payment_date" max="<?= e(date('Y-m-d')) ?>" required value="<?= e($form['payment_date']) ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="method">Payment method <span class="text-danger">*</span></label>
                                <select class="form-select" id="method" name="method" required>
                                    <?php foreach (payment_methods() as $value => $label): ?>
                                        <option value="<?= e($value) ?>" <?= $form['method'] === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="reference">Reference <span class="text-muted">(required for non-cash)</span></label>
                                <input type="text" class="form-control" id="reference" name="reference" maxlength="100" placeholder="M-Pesa code, cheque no., etc." value="<?= e($form['reference']) ?>">
                            </div>
                            <div class="col-12">
                                <label class="form-label" for="notes">Notes</label>
                                <textarea class="form-control" id="notes" name="notes" rows="2" maxlength="500"><?= e($form['notes']) ?></textarea>
                            </div>
                        </div>

                        <div class="d-flex justify-content-end gap-2 mt-4">
                            <a class="btn btn-light border" href="<?= e(url('payments/index.php')) ?>">Cancel</a>
                            <button class="btn btn-success" type="submit" <?= $preview['net_payable'] <= 0 ? 'disabled' : '' ?>>
                                <i class="fa-solid fa-check me-1"></i>Record payment
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card mb-3">
                <div class="card-header"><i class="fa-solid fa-calculator me-2 text-success"></i>Payment calculation</div>
                <div class="card-body">
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">Accepted deliveries</span><strong><?= number_format($preview['deliveries']) ?></strong></div>
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">Total quantity</span><strong><?= kg($preview['kgs']) ?></strong></div>
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">Gross value</span><strong><?= money($preview['gross']) ?></strong></div>
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">Deductions</span><strong class="text-danger">− <?= money($preview['deduction_total']) ?></strong></div>
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">Already paid in period</span><strong class="text-danger">− <?= money($preview['already_paid']) ?></strong></div>
                    <hr>
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="fw-semibold">Net payable</span>
                        <span class="fs-5 fw-bold text-success"><?= money($preview['net_payable']) ?></span>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><i class="fa-solid fa-scissors me-2 text-success"></i>Deductions in this period</div>
                <div class="table-responsive">
                    <table class="table table-sm align-middle">
                        <thead><tr><th>Date</th><th>Type</th><th class="text-end">Amount</th></tr></thead>
                        <tbody>
                            <?php if (!$preview['deductions']): ?>
                                <tr><td colspan="3" class="text-muted text-center py-3">No deductions recorded in this period.</td></tr>
                            <?php endif; ?>
                            <?php foreach ($preview['deductions'] as $deduction): ?>
                                <tr>
                                    <td><?= e(format_date($deduction['deduction_date'])) ?></td>
                                    <td>
                                        <?= e(deduction_types()[$deduction['deduction_type']] ?? ucfirst($deduction['deduction_type'])) ?>
                                        <?php if (!empty($deduction['payment_id'])): ?>
                                            <span class="badge text-bg-secondary ms-1">applied</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end"><?= money($deduction['amount']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <?php if ($preview['deductions']): ?>
                            <tfoot><tr><td colspan="2">Total</td><td class="text-end"><?= money($preview['deduction_total']) ?></td></tr></tfoot>
                        <?php endif; ?>
                    </table>
                </div>
            </div>
        </div>
    </div>
<?php else: ?>
    <div class="card">
        <div class="card-body">
            <div class="empty-state">
                <i class="fa-solid fa-hand-pointer"></i>
                Select a farmer and a period above to calculate the available balance.
            </div>
        </div>
    </div>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
