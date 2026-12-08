<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/auth.php';

require_login();

$page_title = 'Tea Collections';
$active_menu = 'collections';

$from = (string) get_param('from');
$to = (string) get_param('to');
$farmerFilter = (int) get_param('farmer_id');
$centerFilter = (int) get_param('center_id');
$statusFilter = (string) get_param('status');
$q = (string) get_param('q');

$where = [];
$params = [];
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
if ($centerFilter > 0) {
    $where[] = 'c.collection_center_id = ?';
    $params[] = $centerFilter;
}
if (in_array($statusFilter, ['pending', 'accepted', 'rejected'], true)) {
    $where[] = 'c.status = ?';
    $params[] = $statusFilter;
}
if ($q !== '') {
    $like = '%' . strtolower($q) . '%';
    $where[] = '(LOWER(f.full_name) LIKE ? OR LOWER(f.farmer_code) LIKE ?)';
    array_push($params, $like, $like);
}
$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

$baseFrom = ' FROM tea_collections c JOIN farmers f ON f.id = c.farmer_id LEFT JOIN collection_centers cc ON cc.id = c.collection_center_id';

$countStmt = $pdo->prepare('SELECT COUNT(*)' . $baseFrom . $whereSql);
$countStmt->execute($params);
$total = (int) $countStmt->fetchColumn();

$sumStmt = $pdo->prepare('SELECT COALESCE(SUM(c.quantity_kg), 0) AS kgs, COALESCE(SUM(c.gross_amount), 0) AS gross' . $baseFrom . $whereSql);
$sumStmt->execute($params);
$totals = $sumStmt->fetch();

$p = pagination($total, 20);
$sql = 'SELECT c.*, f.full_name, f.farmer_code, cc.center_name, q.grade, q.quality_status'
    . $baseFrom
    . ' LEFT JOIN tea_quality q ON q.collection_id = c.id'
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
$collections = $stmt->fetchAll();

$farmers = $pdo->query('SELECT id, farmer_code, full_name FROM farmers ORDER BY full_name')->fetchAll();
$centers = $pdo->query('SELECT id, center_name FROM collection_centers ORDER BY center_name')->fetchAll();

include __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <div><h2>Tea collection records</h2><p>Daily green-leaf deliveries, grades and values.</p></div>
    <?php if (has_role(['admin', 'clerk'])): ?>
        <a class="btn btn-success btn-sm no-print" href="<?= e(url('collections/create.php')) ?>"><i class="fa-solid fa-plus me-1"></i>Record delivery</a>
    <?php endif; ?>
</div>

<div class="summary-strip">
    <div class="summary-item"><div class="label">Matching records</div><div class="value"><?= number_format($total) ?></div></div>
    <div class="summary-item"><div class="label">Total quantity</div><div class="value"><?= kg($totals['kgs']) ?></div></div>
    <div class="summary-item"><div class="label">Total gross value</div><div class="value"><?= money($totals['gross']) ?></div></div>
</div>

<form class="filter-bar" method="get" action="<?= e(url('collections/index.php')) ?>">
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
            <label class="form-label" for="center_id">Centre</label>
            <select class="form-select" id="center_id" name="center_id">
                <option value="">All</option>
                <?php foreach ($centers as $center): ?>
                    <option value="<?= (int) $center['id'] ?>" <?= $centerFilter === (int) $center['id'] ? 'selected' : '' ?>><?= e($center['center_name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-1">
            <label class="form-label" for="status">Status</label>
            <select class="form-select" id="status" name="status">
                <option value="">All</option>
                <?php foreach (['pending', 'accepted', 'rejected'] as $s): ?>
                    <option value="<?= $s ?>" <?= $statusFilter === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label" for="q">Search farmer</label>
            <input type="text" class="form-control" id="q" name="q" value="<?= e($q) ?>" placeholder="Name or code">
        </div>
        <div class="col-md-12 d-flex gap-2 justify-content-end">
            <button class="btn btn-success btn-sm" type="submit"><i class="fa-solid fa-filter me-1"></i>Apply filters</button>
            <a class="btn btn-light border btn-sm" href="<?= e(url('collections/index.php')) ?>"><i class="fa-solid fa-rotate-left me-1"></i>Reset</a>
        </div>
    </div>
</form>

<div class="card table-card">
    <div class="table-responsive">
        <table class="table align-middle">
            <thead>
                <tr>
                    <th>Date / time</th>
                    <th>Farmer</th>
                    <th>Centre</th>
                    <th class="text-end">Qty (kg)</th>
                    <th class="text-end">Rate</th>
                    <th class="text-end">Gross</th>
                    <th>Grade</th>
                    <th>Status</th>
                    <th class="text-end no-print">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$collections): ?>
                    <tr><td colspan="9"><div class="empty-state"><i class="fa-solid fa-leaf"></i>No collection records match your filters.</div></td></tr>
                <?php endif; ?>
                <?php foreach ($collections as $row): ?>
                    <tr>
                        <td>
                            <a class="fw-semibold" href="<?= e(url('collections/view.php?id=' . (int) $row['id'])) ?>"><?= e(format_date($row['collection_date'])) ?></a>
                            <div class="text-muted" style="font-size:.7rem"><?= e(format_time($row['collection_time'])) ?></div>
                        </td>
                        <td>
                            <?= e($row['full_name']) ?>
                            <div class="text-muted" style="font-size:.7rem"><?= e($row['farmer_code']) ?></div>
                        </td>
                        <td><?= e($row['center_name'] ?? '—') ?></td>
                        <td class="text-end"><?= number_format((float) $row['quantity_kg'], 2) ?></td>
                        <td class="text-end"><?= number_format((float) $row['rate_per_kg'], 2) ?></td>
                        <td class="text-end"><?= money($row['gross_amount']) ?></td>
                        <td><?= e($row['grade'] ?: $row['quality_grade'] ?: '—') ?></td>
                        <td><?= status_badge($row['status']) ?></td>
                        <td class="text-end no-print">
                            <div class="dropdown">
                                <button class="btn btn-sm btn-light border" type="button" data-bs-toggle="dropdown"><i class="fa-solid fa-ellipsis"></i></button>
                                <ul class="dropdown-menu dropdown-menu-end">
                                    <li><a class="dropdown-item" href="<?= e(url('collections/view.php?id=' . (int) $row['id'])) ?>"><i class="fa-solid fa-eye me-2 text-muted"></i>View</a></li>
                                    <?php if (has_role(['admin', 'clerk'])): ?>
                                        <li><a class="dropdown-item" href="<?= e(url('collections/edit.php?id=' . (int) $row['id'])) ?>"><i class="fa-solid fa-pen me-2 text-muted"></i>Edit</a></li>
                                        <li><a class="dropdown-item" href="<?= e(url('quality/edit.php?id=' . (int) $row['id'])) ?>"><i class="fa-solid fa-ranking-star me-2 text-muted"></i>Inspect quality</a></li>
                                        <li><hr class="dropdown-divider"></li>
                                        <li>
                                            <form method="post" action="<?= e(url('collections/delete.php')) ?>" data-confirm="Delete this collection record?">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                                                <button class="dropdown-item text-danger" type="submit"><i class="fa-solid fa-trash me-2"></i>Delete</button>
                                            </form>
                                        </li>
                                    <?php endif; ?>
                                </ul>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
            <?php if ($collections): ?>
                <tfoot>
                    <tr>
                        <td colspan="3">Totals for this page</td>
                        <td class="text-end"><?= number_format(array_sum(array_map(fn($r) => (float) $r['quantity_kg'], $collections)), 2) ?></td>
                        <td></td>
                        <td class="text-end"><?= money(array_sum(array_map(fn($r) => (float) $r['gross_amount'], $collections))) ?></td>
                        <td colspan="3"></td>
                    </tr>
                </tfoot>
            <?php endif; ?>
        </table>
    </div>
</div>

<?= render_pagination($p, ['from' => $from, 'to' => $to, 'farmer_id' => $farmerFilter ?: '', 'center_id' => $centerFilter ?: '', 'status' => $statusFilter, 'q' => $q]) ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
