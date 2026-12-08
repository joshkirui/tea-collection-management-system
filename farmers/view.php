<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/auth.php';

require_login();

$id = (int) get_param('id');
$stmt = $pdo->prepare(
    'SELECT f.*, cc.center_name, cc.center_code, u.full_name AS created_by_name
     FROM farmers f
     LEFT JOIN collection_centers cc ON cc.id = f.collection_center_id
     LEFT JOIN users u ON u.id = f.created_by
     WHERE f.id = ?'
);
$stmt->execute([$id]);
$farmer = $stmt->fetch();

if (!$farmer) {
    set_flash('danger', 'Farmer not found.');
    redirect('farmers/index.php');
}

$page_title = 'Farmer Profile';
$active_menu = 'farmers';
$balance = farmer_balance($id);

$stmt = $pdo->prepare(
    'SELECT c.*, q.grade, q.quality_status
     FROM tea_collections c
     LEFT JOIN tea_quality q ON q.collection_id = c.id
     WHERE c.farmer_id = ?
     ORDER BY c.collection_date DESC, c.id DESC
     LIMIT 20'
);
$stmt->execute([$id]);
$deliveries = $stmt->fetchAll();

$stmt = $pdo->prepare('SELECT * FROM payments WHERE farmer_id = ? ORDER BY payment_date DESC, id DESC LIMIT 10');
$stmt->execute([$id]);
$payments = $stmt->fetchAll();

$stmt = $pdo->prepare('SELECT * FROM deductions WHERE farmer_id = ? ORDER BY deduction_date DESC, id DESC LIMIT 10');
$stmt->execute([$id]);
$deductions = $stmt->fetchAll();

include __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <div>
        <h2><?= e($farmer['full_name']) ?> <?= status_badge($farmer['status']) ?></h2>
        <p>Farmer <?= e($farmer['farmer_code']) ?> &middot; joined <?= e(format_date($farmer['date_registered'])) ?></p>
    </div>
    <div class="d-flex flex-wrap gap-2 no-print">
        <a class="btn btn-light border btn-sm" href="<?= e(url('farmers/index.php')) ?>"><i class="fa-solid fa-arrow-left me-1"></i>Back</a>
        <?php if (has_role(['admin', 'clerk'])): ?>
            <a class="btn btn-outline-success btn-sm" href="<?= e(url('farmers/edit.php?id=' . $id)) ?>"><i class="fa-solid fa-pen me-1"></i>Edit</a>
            <a class="btn btn-success btn-sm" href="<?= e(url('collections/create.php?farmer_id=' . $id)) ?>"><i class="fa-solid fa-leaf me-1"></i>Record delivery</a>
        <?php endif; ?>
        <?php if (has_role(['admin', 'accountant'])): ?>
            <a class="btn btn-outline-success btn-sm" href="<?= e(url('payments/create.php?farmer_id=' . $id)) ?>"><i class="fa-solid fa-money-bill-transfer me-1"></i>Pay farmer</a>
        <?php endif; ?>
        <?php if (has_role('admin')): ?>
            <form method="post" action="<?= e(url('farmers/delete.php')) ?>" data-confirm="Delete this farmer permanently? This is only allowed when no records exist.">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= $id ?>">
                <button class="btn btn-outline-danger btn-sm" type="submit"><i class="fa-solid fa-trash me-1"></i>Delete</button>
            </form>
        <?php endif; ?>
    </div>
</div>

<div class="summary-strip">
    <div class="summary-item"><div class="label">Accepted leaf</div><div class="value"><?= kg($balance['kgs']) ?></div></div>
    <div class="summary-item"><div class="label">Gross value</div><div class="value"><?= money($balance['gross']) ?></div></div>
    <div class="summary-item"><div class="label">Deductions</div><div class="value"><?= money($balance['deductions']) ?></div></div>
    <div class="summary-item"><div class="label">Paid</div><div class="value"><?= money($balance['paid']) ?></div></div>
    <div class="summary-item"><div class="label">Outstanding</div><div class="value <?= $balance['outstanding'] > 0 ? 'text-danger' : 'text-success' ?>"><?= money(max(0, $balance['outstanding'])) ?></div></div>
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header"><i class="fa-solid fa-id-card me-2 text-success"></i>Farmer information</div>
            <div class="card-body">
                <dl class="detail-list">
                    <dt>Farmer code</dt><dd><?= e($farmer['farmer_code']) ?></dd>
                    <dt>National ID</dt><dd><?= e($farmer['national_id'] ?: '—') ?></dd>
                    <dt>Phone</dt><dd><?= e($farmer['phone'] ?: '—') ?></dd>
                    <dt>Gender</dt><dd><?= e($farmer['gender'] ? ucfirst($farmer['gender']) : '—') ?></dd>
                    <dt>Village / location</dt><dd><?= e($farmer['village'] ?: '—') ?></dd>
                    <dt>Collection centre</dt>
                    <dd>
                        <?= e($farmer['center_name'] ?? 'Unassigned') ?>
                        <?php if ($farmer['center_code']): ?><span class="text-muted">(<?= e($farmer['center_code']) ?>)</span><?php endif; ?>
                    </dd>
                    <dt>Registered by</dt><dd><?= e($farmer['created_by_name'] ?? 'System') ?></dd>
                    <dt class="mb-0">Date registered</dt><dd class="mb-0"><?= e(format_date($farmer['date_registered'])) ?></dd>
                </dl>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card h-100 table-card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="fa-solid fa-leaf me-2 text-success"></i>Recent deliveries</span>
                <a class="btn btn-sm btn-outline-success no-print" href="<?= e(url('collections/index.php?farmer_id=' . $id)) ?>">View all</a>
            </div>
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead>
                        <tr><th>Date</th><th>Quantity</th><th>Grade</th><th class="text-end">Gross</th><th>Status</th></tr>
                    </thead>
                    <tbody>
                        <?php if (!$deliveries): ?>
                            <tr><td colspan="5"><div class="empty-state"><i class="fa-solid fa-leaf"></i>No deliveries recorded for this farmer.</div></td></tr>
                        <?php endif; ?>
                        <?php foreach ($deliveries as $row): ?>
                            <tr>
                                <td>
                                    <a href="<?= e(url('collections/view.php?id=' . (int) $row['id'])) ?>"><?= e(format_date($row['collection_date'])) ?></a>
                                    <div class="text-muted" style="font-size:.7rem"><?= e(format_time($row['collection_time'])) ?></div>
                                </td>
                                <td><?= kg($row['quantity_kg']) ?></td>
                                <td><?= e($row['grade'] ?: $row['quality_grade'] ?: '—') ?></td>
                                <td class="text-end"><?= money($row['gross_amount']) ?></td>
                                <td><?= status_badge($row['status']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card table-card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="fa-solid fa-money-bill-wave me-2 text-success"></i>Payment history</span>
                <?php if (has_role(['admin', 'accountant'])): ?>
                    <a class="btn btn-sm btn-outline-success no-print" href="<?= e(url('payments/index.php?farmer_id=' . $id)) ?>">All payments</a>
                <?php endif; ?>
            </div>
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead><tr><th>Date</th><th>Period</th><th class="text-end">Paid</th><th>Method</th><th>Receipt</th></tr></thead>
                    <tbody>
                        <?php if (!$payments): ?>
                            <tr><td colspan="5"><div class="empty-state"><i class="fa-solid fa-money-bill-wave"></i>No payments recorded.</div></td></tr>
                        <?php endif; ?>
                        <?php foreach ($payments as $payment): ?>
                            <tr>
                                <td><?= e(format_date($payment['payment_date'])) ?></td>
                                <td style="font-size:.78rem"><?= e(format_date($payment['period_start'])) ?> – <?= e(format_date($payment['period_end'])) ?></td>
                                <td class="text-end"><?= money($payment['amount_paid']) ?></td>
                                <td><?= e(payment_methods()[$payment['method']] ?? ucfirst($payment['method'])) ?></td>
                                <td><a class="btn btn-sm btn-light border no-print" href="<?= e(url('payments/receipt.php?id=' . (int) $payment['id'])) ?>"><i class="fa-solid fa-receipt"></i></a></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card table-card h-100">
            <div class="card-header"><i class="fa-solid fa-scissors me-2 text-success"></i>Recent deductions</div>
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead><tr><th>Date</th><th>Type</th><th class="text-end">Amount</th></tr></thead>
                    <tbody>
                        <?php if (!$deductions): ?>
                            <tr><td colspan="3"><div class="empty-state"><i class="fa-solid fa-scissors"></i>No deductions recorded.</div></td></tr>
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
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
