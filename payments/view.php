<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/auth.php';

require_login();

$id = (int) get_param('id');
$stmt = $pdo->prepare(
    'SELECT p.*, f.full_name, f.farmer_code, f.phone, f.village, u.full_name AS recorder_name
     FROM payments p
     JOIN farmers f ON f.id = p.farmer_id
     LEFT JOIN users u ON u.id = p.recorded_by
     WHERE p.id = ?'
);
$stmt->execute([$id]);
$payment = $stmt->fetch();

if (!$payment) {
    set_flash('danger', 'Payment not found.');
    redirect('payments/index.php');
}

$stmt = $pdo->prepare('SELECT * FROM deductions WHERE payment_id = ? ORDER BY deduction_date ASC, id ASC');
$stmt->execute([$id]);
$deductions = $stmt->fetchAll();

$stmt = $pdo->prepare(
    "SELECT collection_date, quantity_kg, rate_per_kg, gross_amount, quality_grade
     FROM tea_collections
     WHERE farmer_id = ? AND status = 'accepted' AND collection_date BETWEEN ? AND ?
     ORDER BY collection_date ASC, id ASC"
);
$stmt->execute([$payment['farmer_id'], $payment['period_start'], $payment['period_end']]);
$deliveries = $stmt->fetchAll();

$page_title = 'Payment Details';
$active_menu = 'payments';

include __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <div>
        <h2>Payment #<?= $id ?> <?= ((float) $payment['balance'] > 0) ? '<span class="badge text-bg-warning">Partial</span>' : '<span class="badge text-bg-success">Paid</span>' ?></h2>
        <p><?= e($payment['full_name']) ?> &middot; <?= e(format_date($payment['payment_date'])) ?></p>
    </div>
    <div class="d-flex flex-wrap gap-2 no-print">
        <a class="btn btn-light border btn-sm" href="<?= e(url('payments/index.php')) ?>"><i class="fa-solid fa-arrow-left me-1"></i>Back</a>
        <a class="btn btn-success btn-sm" href="<?= e(url('payments/receipt.php?id=' . $id)) ?>"><i class="fa-solid fa-print me-1"></i>Print receipt</a>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card mb-3">
            <div class="card-header"><i class="fa-solid fa-money-bill-transfer me-2 text-success"></i>Payment summary</div>
            <div class="card-body">
                <div class="row">
                    <div class="col-sm-6">
                        <dl class="detail-list">
                            <dt>Farmer</dt><dd><a href="<?= e(url('farmers/view.php?id=' . (int) $payment['farmer_id'])) ?>"><?= e($payment['full_name']) ?></a> (<?= e($payment['farmer_code']) ?>)</dd>
                            <dt>Payment period</dt><dd><?= e(format_date($payment['period_start'])) ?> – <?= e(format_date($payment['period_end'])) ?></dd>
                            <dt>Quantity paid for</dt><dd><?= kg($payment['total_kg']) ?></dd>
                            <dt>Gross value</dt><dd><?= money($payment['gross_amount']) ?></dd>
                        </dl>
                    </div>
                    <div class="col-sm-6">
                        <dl class="detail-list">
                            <dt>Total deductions</dt><dd class="text-danger">− <?= money($payment['total_deductions']) ?></dd>
                            <dt>Net payable</dt><dd><?= money($payment['net_payable']) ?></dd>
                            <dt>Amount paid</dt><dd class="fw-bold text-success"><?= money($payment['amount_paid']) ?></dd>
                            <dt>Balance</dt><dd class="fw-bold"><?= money($payment['balance']) ?></dd>
                        </dl>
                    </div>
                </div>

                <div class="row">
                    <div class="col-sm-6">
                        <dl class="detail-list mb-0">
                            <dt>Payment method</dt><dd><?= e(payment_methods()[$payment['method']] ?? ucfirst($payment['method'])) ?></dd>
                            <dt class="mb-0">Reference</dt><dd class="mb-0"><?= e($payment['reference'] ?: '—') ?></dd>
                        </dl>
                    </div>
                    <div class="col-sm-6">
                        <dl class="detail-list mb-0">
                            <dt>Payment date</dt><dd><?= e(format_date($payment['payment_date'])) ?></dd>
                            <dt class="mb-0">Recorded by</dt><dd class="mb-0"><?= e($payment['recorder_name'] ?? 'System') ?></dd>
                        </dl>
                    </div>
                </div>

                <?php if ($payment['notes']): ?>
                    <div class="section-title">Notes</div>
                    <p class="mb-0 text-muted"><?= nl2br(e($payment['notes'])) ?></p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card mb-3">
            <div class="card-header"><i class="fa-solid fa-scissors me-2 text-success"></i>Deductions applied</div>
            <div class="table-responsive">
                <table class="table table-sm align-middle">
                    <thead><tr><th>Date</th><th>Type</th><th class="text-end">Amount</th></tr></thead>
                    <tbody>
                        <?php if (!$deductions): ?>
                            <tr><td colspan="3" class="text-center text-muted py-3">No deductions applied.</td></tr>
                        <?php endif; ?>
                        <?php foreach ($deductions as $deduction): ?>
                            <tr>
                                <td><?= e(format_date($deduction['deduction_date'])) ?></td>
                                <td><?= e(deduction_types()[$deduction['deduction_type']] ?? ucfirst($deduction['deduction_type'])) ?></td>
                                <td class="text-end"><?= money($deduction['amount']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><i class="fa-solid fa-leaf me-2 text-success"></i>Accepted deliveries in period</div>
            <div class="table-responsive" style="max-height:280px;overflow:auto">
                <table class="table table-sm align-middle">
                    <thead><tr><th>Date</th><th class="text-end">Kg</th><th class="text-end">Gross</th></tr></thead>
                    <tbody>
                        <?php if (!$deliveries): ?>
                            <tr><td colspan="3" class="text-center text-muted py-3">No deliveries.</td></tr>
                        <?php endif; ?>
                        <?php foreach ($deliveries as $delivery): ?>
                            <tr>
                                <td><?= e(format_date($delivery['collection_date'])) ?></td>
                                <td class="text-end"><?= number_format((float) $delivery['quantity_kg'], 2) ?></td>
                                <td class="text-end"><?= money($delivery['gross_amount']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
