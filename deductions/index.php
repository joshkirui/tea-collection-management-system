<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/auth.php';

require_role(['admin', 'accountant']);

$page_title = 'Deductions';
$active_menu = 'deductions';

$farmerFilter = (int) get_param('farmer_id');
$typeFilter = (string) get_param('type');
$appliedFilter = (string) get_param('applied');
$from = (string) get_param('from');
$to = (string) get_param('to');

$where = [];
$params = [];
if ($farmerFilter > 0) {
    $where[] = 'd.farmer_id = ?';
    $params[] = $farmerFilter;
}
if ($typeFilter !== '' && isset(deduction_types()[$typeFilter])) {
    $where[] = 'd.deduction_type = ?';
    $params[] = $typeFilter;
}
if ($appliedFilter === 'yes') {
    $where[] = 'd.payment_id IS NOT NULL';
} elseif ($appliedFilter === 'no') {
    $where[] = 'd.payment_id IS NULL';
}
if (valid_date($from)) {
    $where[] = 'd.deduction_date >= ?';
    $params[] = $from;
}
if (valid_date($to)) {
    $where[] = 'd.deduction_date <= ?';
    $params[] = $to;
}
$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

$baseFrom = ' FROM deductions d JOIN farmers f ON f.id = d.farmer_id';

$countStmt = $pdo->prepare('SELECT COUNT(*)' . $baseFrom . $whereSql);
$countStmt->execute($params);
$total = (int) $countStmt->fetchColumn();

$sumStmt = $pdo->prepare('SELECT COALESCE(SUM(d.amount),0) AS amount, COALESCE(SUM(CASE WHEN d.payment_id IS NULL THEN d.amount ELSE 0 END),0) AS pending_amount' . $baseFrom . $whereSql);
$sumStmt->execute($params);
$sums = $sumStmt->fetch();

$p = pagination($total, 20);
$sql = 'SELECT d.*, f.full_name, f.farmer_code, u.full_name AS recorder_name'
    . $baseFrom
    . ' LEFT JOIN users u ON u.id = d.recorded_by'
    . $whereSql
    . ' ORDER BY d.deduction_date DESC, d.id DESC LIMIT ? OFFSET ?';
$stmt = $pdo->prepare($sql);
$i = 1;
foreach ($params as $value) {
    $stmt->bindValue($i++, $value);
}
$stmt->bindValue($i++, $p['per_page'], PDO::PARAM_INT);
$stmt->bindValue($i, $p['offset'], PDO::PARAM_INT);
$stmt->execute();
$deductions = $stmt->fetchAll();

$farmers = $pdo->query('SELECT id, farmer_code, full_name FROM farmers ORDER BY full_name')->fetchAll();

include __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <div><h2>Deductions</h2><p>Transport, fertilizer advances, loans and other charges against farmers.</p></div>
    <a class="btn btn-success btn-sm no-print" href="<?= e(url('deductions/create.php')) ?>"><i class="fa-solid fa-plus me-1"></i>Add deduction</a>
</div>

<div class="summary-strip">
    <div class="summary-item"><div class="label">Matching deductions</div><div class="value"><?= number_format($total) ?></div></div>
    <div class="summary-item"><div class="label">Total value</div><div class="value"><?= money($sums['amount']) ?></div></div>
    <div class="summary-item"><div class="label">Not yet applied</div><div class="value text-warning"><?= money($sums['pending_amount']) ?></div></div>
</div>

<form class="filter-bar" method="get" action="<?= e(url('deductions/index.php')) ?>">
    <div class="row g-2 align-items-end">
        <div class="col-6 col-md-2">
            <label class="form-label" for="from">From date</label>
            <input type="date" class="form-control" id="from" name="from" value="<?= e($from) ?>">
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label" for="to">To date</label>
            <input type="date" class="form-control" id="to" name="to" value="<?= e($to) ?>">
        </div>
        <div class="col-md-4">
            <label class="form-label" for="farmer_id">Farmer</label>
            <select class="form-select" id="farmer_id" name="farmer_id">
                <option value="">All farmers</option>
                <?php foreach ($farmers as $farmer): ?>
                    <option value="<?= (int) $farmer['id'] ?>" <?= $farmerFilter === (int) $farmer['id'] ? 'selected' : '' ?>><?= e($farmer['farmer_code'] . ' — ' . $farmer['full_name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label" for="type">Type</label>
            <select class="form-select" id="type" name="type">
                <option value="">All types</option>
                <?php foreach (deduction_types() as $value => $label): ?>
                    <option value="<?= e($value) ?>" <?= $typeFilter === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label" for="applied">Applied to payment</label>
            <select class="form-select" id="applied" name="applied">
                <option value="">All</option>
                <option value="no" <?= $appliedFilter === 'no' ? 'selected' : '' ?>>Not applied</option>
                <option value="yes" <?= $appliedFilter === 'yes' ? 'selected' : '' ?>>Applied</option>
            </select>
        </div>
        <div class="col-md-12 d-flex gap-2 justify-content-end">
            <button class="btn btn-success btn-sm" type="submit"><i class="fa-solid fa-filter me-1"></i>Apply</button>
            <a class="btn btn-light border btn-sm" href="<?= e(url('deductions/index.php')) ?>"><i class="fa-solid fa-rotate-left me-1"></i>Reset</a>
        </div>
    </div>
</form>

<div class="card table-card">
    <div class="table-responsive">
        <table class="table align-middle">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Farmer</th>
                    <th>Type</th>
                    <th>Description</th>
                    <th class="text-end">Amount</th>
                    <th>Status</th>
                    <th>Recorded by</th>
                    <th class="text-end no-print">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$deductions): ?>
                    <tr><td colspan="8"><div class="empty-state"><i class="fa-solid fa-scissors"></i>No deductions match your filters.</div></td></tr>
                <?php endif; ?>
                <?php foreach ($deductions as $row): ?>
                    <tr>
                        <td><?= e(format_date($row['deduction_date'])) ?></td>
                        <td>
                            <a href="<?= e(url('farmers/view.php?id=' . (int) $row['farmer_id'])) ?>"><?= e($row['full_name']) ?></a>
                            <div class="text-muted" style="font-size:.7rem"><?= e($row['farmer_code']) ?></div>
                        </td>
                        <td><span class="badge text-bg-light border"><?= e(deduction_types()[$row['deduction_type']] ?? ucfirst($row['deduction_type'])) ?></span></td>
                        <td><?= e($row['description'] ?: '—') ?></td>
                        <td class="text-end fw-semibold"><?= money($row['amount']) ?></td>
                        <td>
                            <?php if ($row['payment_id']): ?>
                                <a class="badge text-bg-success text-decoration-none" href="<?= e(url('payments/receipt.php?id=' . (int) $row['payment_id'])) ?>">Applied #<?= (int) $row['payment_id'] ?></a>
                            <?php else: ?>
                                <span class="badge text-bg-warning">Not applied</span>
                            <?php endif; ?>
                        </td>
                        <td><?= e($row['recorder_name'] ?? '—') ?></td>
                        <td class="text-end no-print">
                            <?php if (!$row['payment_id']): ?>
                                <a class="btn btn-sm btn-light border" href="<?= e(url('deductions/edit.php?id=' . (int) $row['id'])) ?>" title="Edit"><i class="fa-solid fa-pen"></i></a>
                                <form class="d-inline" method="post" action="<?= e(url('deductions/delete.php')) ?>" data-confirm="Delete this deduction?">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                                    <button class="btn btn-sm btn-light border text-danger" type="submit" title="Delete"><i class="fa-solid fa-trash"></i></button>
                                </form>
                            <?php else: ?>
                                <span class="text-muted" style="font-size:.72rem"><i class="fa-solid fa-lock me-1"></i>Locked</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?= render_pagination($p, ['from' => $from, 'to' => $to, 'farmer_id' => $farmerFilter ?: '', 'type' => $typeFilter, 'applied' => $appliedFilter]) ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
