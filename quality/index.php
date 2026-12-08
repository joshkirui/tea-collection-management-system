<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/auth.php';

require_role(['admin', 'clerk']);

$page_title = 'Quality & Grades';
$active_menu = 'quality';

$statusFilter = (string) get_param('status');
$gradeFilter = (string) get_param('grade');
$from = (string) get_param('from');
$to = (string) get_param('to');
$farmerFilter = (int) get_param('farmer_id');

$where = [];
$params = [];
if (in_array($statusFilter, ['pending', 'accepted', 'rejected'], true)) {
    $where[] = 'q.quality_status = ?';
    $params[] = $statusFilter;
}
if ($gradeFilter !== '' && isset(quality_grades()[$gradeFilter])) {
    $where[] = 'q.grade = ?';
    $params[] = $gradeFilter;
}
if (valid_date($from)) {
    $where[] = 'c.collection_date >= ?';
    $params[] = $from;
}
if (valid_date($to)) {
    $where[] = 'c.collection_date <= ?';
    $params[] = $to;
}
if ($farmerFilter > 0) {
    $where[] = 'c.farmer_id = ?';
    $params[] = $farmerFilter;
}
$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

$baseFrom = ' FROM tea_quality q JOIN tea_collections c ON c.id = q.collection_id JOIN farmers f ON f.id = q.farmer_id';

$countStmt = $pdo->prepare('SELECT COUNT(*)' . $baseFrom . $whereSql);
$countStmt->execute($params);
$total = (int) $countStmt->fetchColumn();
$p = pagination($total, 20);

$sql = 'SELECT q.*, c.collection_date, c.quantity_kg, c.gross_amount, c.status AS collection_status,
               f.full_name, f.farmer_code, u.full_name AS inspector_name'
    . $baseFrom
    . ' LEFT JOIN users u ON u.id = q.inspected_by'
    . $whereSql
    . ' ORDER BY c.collection_date DESC, c.id DESC LIMIT ? OFFSET ?';
$stmt = $pdo->prepare($sql);
$i = 1;
foreach ($params as $value) {
    $stmt->bindValue($i++, $value);
}
$stmt->bindValue($i++, $p['per_page'], PDO::PARAM_INT);
$stmt->bindValue($i, $p['offset'], PDO::PARAM_INT);
$stmt->execute();
$records = $stmt->fetchAll();

$counts = ['pending' => 0, 'accepted' => 0, 'rejected' => 0];
foreach ($pdo->query('SELECT quality_status, COUNT(*) AS c FROM tea_quality GROUP BY quality_status') as $row) {
    $counts[$row['quality_status']] = (int) $row['c'];
}

$farmers = $pdo->query('SELECT id, farmer_code, full_name FROM farmers ORDER BY full_name')->fetchAll();

include __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <div><h2>Quality and grade management</h2><p>Inspect deliveries, assign grades and accept or reject green leaf.</p></div>
    <a class="btn btn-light border btn-sm no-print" href="<?= e(url('collections/index.php')) ?>"><i class="fa-solid fa-leaf me-1"></i>All collections</a>
</div>

<div class="summary-strip">
    <div class="summary-item"><div class="label">Pending inspection</div><div class="value text-warning"><?= number_format($counts['pending'] ?? 0) ?></div></div>
    <div class="summary-item"><div class="label">Accepted</div><div class="value text-success"><?= number_format($counts['accepted'] ?? 0) ?></div></div>
    <div class="summary-item"><div class="label">Rejected</div><div class="value text-danger"><?= number_format($counts['rejected'] ?? 0) ?></div></div>
    <div class="summary-item"><div class="label">Total records</div><div class="value"><?= number_format(array_sum($counts)) ?></div></div>
</div>

<form class="filter-bar" method="get" action="<?= e(url('quality/index.php')) ?>">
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
            <label class="form-label" for="status">Status</label>
            <select class="form-select" id="status" name="status">
                <option value="">All</option>
                <?php foreach (['pending', 'accepted', 'rejected'] as $s): ?>
                    <option value="<?= $s ?>" <?= $statusFilter === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-1">
            <label class="form-label" for="grade">Grade</label>
            <select class="form-select" id="grade" name="grade">
                <option value="">All</option>
                <?php foreach (quality_grades() as $value => $label): ?>
                    <option value="<?= e($value) ?>" <?= $gradeFilter === $value ? 'selected' : '' ?>><?= e($value) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2 d-flex gap-2">
            <button class="btn btn-success btn-sm flex-grow-1" type="submit"><i class="fa-solid fa-filter me-1"></i>Filter</button>
            <a class="btn btn-light border btn-sm" href="<?= e(url('quality/index.php')) ?>"><i class="fa-solid fa-rotate-left"></i></a>
        </div>
    </div>
</form>

<div class="card table-card">
    <div class="table-responsive">
        <table class="table align-middle">
            <thead>
                <tr>
                    <th>Delivery</th>
                    <th>Farmer</th>
                    <th class="text-end">Qty</th>
                    <th>Grade</th>
                    <th>Moisture</th>
                    <th>Status</th>
                    <th>Inspected by</th>
                    <th>Inspection date</th>
                    <th class="text-end no-print">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$records): ?>
                    <tr><td colspan="9"><div class="empty-state"><i class="fa-solid fa-ranking-star"></i>No quality records match your filters.</div></td></tr>
                <?php endif; ?>
                <?php foreach ($records as $row): ?>
                    <tr>
                        <td>
                            <a class="fw-semibold" href="<?= e(url('collections/view.php?id=' . (int) $row['collection_id'])) ?>">#<?= (int) $row['collection_id'] ?></a>
                            <div class="text-muted" style="font-size:.7rem"><?= e(format_date($row['collection_date'])) ?></div>
                        </td>
                        <td>
                            <?= e($row['full_name']) ?>
                            <div class="text-muted" style="font-size:.7rem"><?= e($row['farmer_code']) ?></div>
                        </td>
                        <td class="text-end"><?= kg($row['quantity_kg']) ?></td>
                        <td><?= e($row['grade'] ? 'Grade ' . $row['grade'] : '—') ?></td>
                        <td><?= $row['moisture_percent'] !== null ? e($row['moisture_percent']) . '%' : '—' ?></td>
                        <td><?= status_badge($row['quality_status']) ?></td>
                        <td><?= e($row['inspector_name'] ?? '—') ?></td>
                        <td><?= e(format_date($row['inspection_date'])) ?></td>
                        <td class="text-end no-print">
                            <a class="btn btn-sm btn-outline-success" href="<?= e(url('quality/edit.php?id=' . (int) $row['collection_id'])) ?>"><i class="fa-solid fa-pen-to-square me-1"></i>Inspect</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?= render_pagination($p, ['from' => $from, 'to' => $to, 'farmer_id' => $farmerFilter ?: '', 'status' => $statusFilter, 'grade' => $gradeFilter]) ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
