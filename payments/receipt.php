<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/auth.php';

require_login();

$id = (int) get_param('id');
$stmt = $pdo->prepare(
    'SELECT p.*, f.full_name, f.farmer_code, f.phone, f.village, cc.center_name, u.full_name AS recorder_name
     FROM payments p
     JOIN farmers f ON f.id = p.farmer_id
     LEFT JOIN collection_centers cc ON cc.id = f.collection_center_id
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

$coopName = setting('cooperative_name', 'Green Leaf Tea Cooperative');
$logoPath = setting('logo', '');
$receiptNo = 'PAY-' . str_pad((string) $id, 6, '0', STR_PAD_LEFT);
$balance = (float) $payment['balance'];
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Receipt <?= e($receiptNo) ?> &middot; <?= e($coopName) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <link href="<?= e(url('assets/css/style.css')) ?>" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-4 receipt-wrap">
    <div class="d-flex justify-content-end gap-2 mb-3 no-print">
        <a class="btn btn-light border btn-sm" href="<?= e(url('payments/view.php?id=' . $id)) ?>"><i class="fa-solid fa-arrow-left me-1"></i>Back</a>
        <button class="btn btn-success btn-sm" type="button" data-print><i class="fa-solid fa-print me-1"></i>Print receipt</button>
    </div>

    <div class="receipt">
        <div class="receipt-head">
            <div class="d-flex gap-3 align-items-start">
                <?php if ($logoPath !== '' && is_file(APP_ROOT . '/' . ltrim($logoPath, '/'))): ?>
                    <img src="<?= e(url($logoPath)) ?>" alt="Logo" style="width:56px;height:56px;object-fit:cover;border-radius:10px">
                <?php else: ?>
                    <div style="width:56px;height:56px;border-radius:10px;background:#e8f6ec;display:grid;place-items:center;color:#15803d;font-size:1.5rem">
                        <i class="fa-solid fa-leaf"></i>
                    </div>
                <?php endif; ?>
                <div>
                    <h2><?= e($coopName) ?></h2>
                    <div class="muted"><?= e(setting('address', '')) ?></div>
                    <div class="muted"><?= e(setting('phone', '')) ?><?= setting('email', '') !== '' ? ' · ' . e(setting('email', '')) : '' ?></div>
                </div>
            </div>
            <div class="text-end">
                <h2>PAYMENT RECEIPT</h2>
                <div class="muted"><strong><?= e($receiptNo) ?></strong></div>
                <div class="muted"><?= e(format_date($payment['payment_date'])) ?></div>
            </div>
        </div>

        <div class="row mb-3">
            <div class="col-sm-7">
                <div class="muted" style="font-size:.68rem;text-transform:uppercase;letter-spacing:.6px;font-weight:700">Paid to</div>
                <div class="fw-bold"><?= e($payment['full_name']) ?></div>
                <div style="font-size:.8rem">Farmer code: <?= e($payment['farmer_code']) ?></div>
                <div style="font-size:.8rem">Phone: <?= e($payment['phone'] ?: '—') ?> &middot; <?= e($payment['village'] ?: '—') ?></div>
                <div style="font-size:.8rem">Collection centre: <?= e($payment['center_name'] ?? '—') ?></div>
            </div>
            <div class="col-sm-5 text-sm-end">
                <div class="muted" style="font-size:.68rem;text-transform:uppercase;letter-spacing:.6px;font-weight:700">Payment period</div>
                <div style="font-size:.85rem"><?= e(format_date($payment['period_start'])) ?> – <?= e(format_date($payment['period_end'])) ?></div>
                <div class="muted" style="font-size:.7rem">Method: <?= e(payment_methods()[$payment['method']] ?? ucfirst($payment['method'])) ?></div>
                <div class="muted" style="font-size:.7rem">Reference: <?= e($payment['reference'] ?: '—') ?></div>
            </div>
        </div>

        <table>
            <tbody>
                <tr><td>Green leaf quantity</td><td class="text-end"><?= kg($payment['total_kg']) ?></td></tr>
                <tr><td>Gross value of accepted deliveries</td><td class="text-end"><?= money($payment['gross_amount']) ?></td></tr>
                <?php foreach ($deductions as $deduction): ?>
                    <tr>
                        <td class="ps-3 text-muted" style="font-size:.8rem">Deduction — <?= e(deduction_types()[$deduction['deduction_type']] ?? ucfirst($deduction['deduction_type'])) ?> (<?= e(format_date($deduction['deduction_date'])) ?>)</td>
                        <td class="text-end text-muted">− <?= money($deduction['amount']) ?></td>
                    </tr>
                <?php endforeach; ?>
                <tr><td>Total deductions</td><td class="text-end">− <?= money($payment['total_deductions']) ?></td></tr>
                <tr><td>Net payable</td><td class="text-end"><?= money($payment['net_payable']) ?></td></tr>
                <tr class="total-row"><td>Amount paid</td><td class="text-end"><?= money($payment['amount_paid']) ?></td></tr>
                <tr><td class="fw-semibold">Outstanding balance</td><td class="text-end fw-semibold"><?= money($payment['balance']) ?></td></tr>
            </tbody>
        </table>

        <?php if ($payment['notes']): ?>
            <div class="mt-3" style="font-size:.8rem">
                <strong>Notes:</strong> <?= nl2br(e($payment['notes'])) ?>
            </div>
        <?php endif; ?>

        <div class="mt-3" style="font-size:.8rem">
            <strong>Status:</strong>
            <?= $balance > 0 ? 'PARTIAL PAYMENT — the balance remains payable.' : 'PAID IN FULL.' ?>
        </div>

        <div class="receipt-sign">
            <div>Farmer / beneficiary signature</div>
            <div>Recorded by: <?= e($payment['recorder_name'] ?? 'System') ?></div>
        </div>

        <div class="text-center text-muted mt-4" style="font-size:.72rem">
            <?= e(setting('receipt_footer', 'Thank you for your continued service to the cooperative.')) ?>
        </div>
    </div>
</div>

<script src="<?= e(url('assets/js/app.js')) ?>"></script>
</body>
</html>
