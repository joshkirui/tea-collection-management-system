<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/auth.php';

require_role(['admin', 'accountant']);

$page_title = 'Payments';
$active_menu = 'payments';

$q = (string) get_param('q');
$farmerFilter = (int) get_param('farmer_id');
$methodFilter = (string) get_param('method');
$from = (string) get_param('from');
$to = (string) get_param('to');

$where = [];
$params = [];
if ($farmerFilter > 0) {
    $where[] = 'p.farmer_id = ?';
    $params[] = $farmerFilter;
}
if ($methodFilter !== '' && isset(payment_methods()[$methodFilter])) {
    $where[] = 'p.method = ?';
    $params[] = $methodFilter;
}
if (valid_date($from)) {
    $where[] = 'p.payment_date >= ?';
    $params[] = $from;
}
if (valid_date($to)) {
    $where[] = 'p.payment_date <= ?';
    $params[] = $to;
}
if ($q !== '') {
    $like = '%' . strtolower($q) . '%';
    $where[] = '(LOWER(f.full_name) LIKE ? OR LOWER(f.farmer_code) LIKE ? OR p.reference LIKE ?)';
    array_push($params, $like, $like, '%' . $q . '%');
}
$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
$baseFrom = ' FROM payments p JOIN farmers f ON f.id = p.farmer_id';

$countStmt = $pdo->prepare('SELECT COUNT(*)' . $baseFrom . $whereSql);
$countStmt->execute($params);
$total = (int) $countStmt->fetchColumn();

$sumStmt = $pdo->prepare('SELECT COALESCE(SUM(p.amount_paid),0) AS paid, COALESCE(SUM(p.balance),0) AS balance, COALESCE(SUM(p.total_deductions),0) AS deductions' . $baseFrom . $whereSql);
$sumStmt->execute($params);
$sums = $sumStmt->fetch();

$p = pagination($total, 20);
$sql = 'SELECT p.*, f.full_name, f.farmer_code'
    . $baseFrom
    . $whereSql
    . ' ORDER BY p.payment_date DESC, p.id DESC LIMIT ? OFFSET ?';
$stmt = $pdo->prepare($sql);
$i = 1;
foreach ($params as $value) {
    $stmt->bindValue($i++, $value);
}
$stmt->bindValue($i++, $p['per_page'], PDO::PARAM_INT);
$stmt->bindValue($i, $p['offset'], PDO::PARAM_INT);
$stmt->execute();
$payments = $stmt->fetchAll();

$farmers = $pdo->query('SELECT id, farmer_code, full_name FROM farmers ORDER BY full_name')->fetchAll();

include __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <div><h2>Farmer payments</h2><p>Payment history, balances and printable receipts.</p></div>
    <a class="btn btn-success btn-sm no-print" href="<?= e(url('payments/create.php')) ?>"><i class="fa-solid fa-plus me-1"></i>Record payment</a>
</div>

<div class="summary-strip">
    <div class="summary-item"><div class="label">Payments shown</div><div class="value"><?= number_format($total) ?></div></div>
    <div class="summary-item"><div class="label">Total paid</div><div class="value"><?= money($sums['paid']) ?></div></div>
    <div class="summary-item"><div class="label">Deductions applied</div><div class="value"><?= money($sums['deductions']) ?></div></div>
    <div class="summary-item"><div class="label">Remaining balances</div><div class="value"><?= money($sums['balance']) ?></div></div>
</div>

<form class="filter-bar" method="get" action="<?= e(url('payments/index.php')) ?>">
    <div class="row g-2 align-items-end">
        <div class="col-6 col-md-2">
            <label class="form-label" for="from">From date</label>
            <input type="date" class="form-control" id="from" name="from" value="<?= e($from) ?>">
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label" for="to">To date</label>
            <input type="date" class="form-control" id="to" name="to" value="<?= e($to) ?>">
        </div>
        <div class="col-md-3">
            <label class="form-label" for="farmer_id">Farmer</label>
            <select class="form-select" id="farmer_id" name="farmer_id">
                <option value="">All farmers</option>
                <?php foreach ($farmers as $farmer): ?>
                    <option value="<?= (int) $farmer['id'] ?>" <?= $farmerFilter === (int) $farmer['id'] ? 'selected' : '' ?>><?= e($farmer['farmer_code'] . ' — ' . $farmer['full_name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label" for="method">Method</label>
            <select class="form-select" id="method" name="method">
                <option value="">All methods</option>
                <?php foreach (payment_methods() as $value => $label): ?>
                    <option value="<?= e($value) ?>" <?= $methodFilter === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label" for="q">Search farmer / reference</label>
            <input type="text" class="form-control" id="q" name="q" value="<?= e($q) ?>">
        </div>
        <div class="col-md-12 d-flex gap-2 justify-content-end">
            <button class="btn btn-success btn-sm" type="submit"><i class="fa-solid fa-filter me-1"></i>Apply filters</button>
            <a class="btn btn-light border btn-sm" href="<?= e(url('payments/index.php')) ?>"><i class="fa-solid fa-rotate-left me-1"></i>Reset</a>
        </div>
    </div>
</form>

<div class="card table-card">
    <div class="table-responsive">
        <table class="table align-middle">
            <thead>
                <tr>
                    <th>Receipt</th>
                    <th>Date</th>
                    <th>Farmer</th>
                    <th>Period</th>
                    <th class="text-end">Net payable</th>
                    <th class="text-end">Paid</th>
                    <th class="text-end">Balance</th>
                    <th>Method</th>
                    <th class="text-end no-print">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$payments): ?>
                    <tr><td colspan="9"><div class="empty-state"><i class="fa-solid fa-money-bill-wave"></i>No payments match your filters.</div></td></tr>
                <?php endif; ?>
                <?php foreach ($payments as $payment): ?>
                    <tr>
                        <td><a class="fw-semibold" href="<?= e(url('payments/view.php?id=' . (int) $payment['id'])) ?>">#<?= (int) $payment['id'] ?></a></td>
                        <td><?= e(format_date($payment['payment_date'])) ?></td>
                        <td>
                            <?= e($payment['full_name']) ?>
                            <div class="text-muted" style="font-size:.7rem"><?= e($payment['farmer_code']) ?></div>
                        </td>
                        <td style="font-size:.76rem"><?= e(format_date($payment['period_start'])) ?> – <?= e(format_date($payment['period_end'])) ?></td>
                        <td class="text-end"><?= money($payment['net_payable']) ?></td>
                        <td class="text-end fw-semibold"><?= money($payment['amount_paid']) ?></td>
                        <td class="text-end <?= (float) $payment['balance'] > 0 ? 'text-danger' : 'text-success' ?>"><?= money($payment['balance']) ?></td>
                        <td><?= e(payment_methods()[$payment['method']] ?? ucfirst($payment['method'])) ?></td>
                        <td class="text-end no-print">
                            <a class="btn btn-sm btn-light border" href="<?= e(url('payments/receipt.php?id=' . (int) $payment['id'])) ?>" title="Receipt"><i class="fa-solid fa-receipt"></i></a>
                            <?php if (has_role('admin')): ?>
                                <form class="d-inline" method="post" action="<?= e(url('payments/delete.php')) ?>" data-confirm="Delete this payment? Applied deductions will be released again.">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= (int) $payment['id'] ?>">
                                    <button class="btn btn-sm btn-light border text-danger" type="submit" title="Delete"><i class="fa-solid fa-trash"></i></button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?= render_pagination($p, ['from' => $from, 'to' => $to, 'farmer_id' => $farmerFilter ?: '', 'method' => $methodFilter, 'q' => $q]) ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
