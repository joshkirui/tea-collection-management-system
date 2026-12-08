<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/auth.php';

require_login();

$page_title = 'Farmers';
$active_menu = 'farmers';

$q = (string) get_param('q');
$centerFilter = (int) get_param('center');
$statusFilter = (string) get_param('status');
$where = [];
$params = [];

if ($q !== '') {
    $like = '%' . strtolower($q) . '%';
    $where[] = '(LOWER(f.farmer_code) LIKE ? OR LOWER(f.full_name) LIKE ? OR f.phone LIKE ? OR f.national_id LIKE ?)';
    array_push($params, $like, $like, '%' . $q . '%', '%' . $q . '%');
}
if ($centerFilter > 0) {
    $where[] = 'f.collection_center_id = ?';
    $params[] = $centerFilter;
}
if (in_array($statusFilter, ['active', 'inactive'], true)) {
    $where[] = 'f.status = ?';
    $params[] = $statusFilter;
}
$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

$countStmt = $pdo->prepare('SELECT COUNT(*) FROM farmers f' . $whereSql);
$countStmt->execute($params);
$total = (int) $countStmt->fetchColumn();
$p = pagination($total, 15);

$sql = 'SELECT f.*, cc.center_name, cc.center_code
        FROM farmers f
        LEFT JOIN collection_centers cc ON cc.id = f.collection_center_id'
        . $whereSql .
        ' ORDER BY f.full_name ASC LIMIT ? OFFSET ?';
$stmt = $pdo->prepare($sql);
$i = 1;
foreach ($params as $value) {
    $stmt->bindValue($i++, $value);
}
$stmt->bindValue($i++, $p['per_page'], PDO::PARAM_INT);
$stmt->bindValue($i, $p['offset'], PDO::PARAM_INT);
$stmt->execute();
$farmers = $stmt->fetchAll();

$centers = $pdo->query('SELECT id, center_name FROM collection_centers ORDER BY center_name')->fetchAll();
$activeCount = (int) $pdo->query("SELECT COUNT(*) FROM farmers WHERE status = 'active'")->fetchColumn();
$inactiveCount = (int) $pdo->query("SELECT COUNT(*) FROM farmers WHERE status = 'inactive'")->fetchColumn();

include __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <div>
        <h2>Farmer register</h2>
        <p>Search, filter and manage all registered tea farmers.</p>
    </div>
    <?php if (has_role(['admin', 'clerk'])): ?>
        <a class="btn btn-success btn-sm no-print" href="<?= e(url('farmers/create.php')) ?>"><i class="fa-solid fa-user-plus me-1"></i>Register farmer</a>
    <?php endif; ?>
</div>

<div class="summary-strip">
    <div class="summary-item"><div class="label">Matching farmers</div><div class="value"><?= number_format($total) ?></div></div>
    <div class="summary-item"><div class="label">Active</div><div class="value"><?= number_format($activeCount) ?></div></div>
    <div class="summary-item"><div class="label">Inactive</div><div class="value"><?= number_format($inactiveCount) ?></div></div>
    <div class="summary-item"><div class="label">Centres</div><div class="value"><?= number_format(count($centers)) ?></div></div>
</div>

<form class="filter-bar" method="get" action="<?= e(url('farmers/index.php')) ?>">
    <div class="row g-2 align-items-end">
        <div class="col-md-4">
            <label class="form-label" for="q">Search</label>
            <input type="text" class="form-control" id="q" name="q" value="<?= e($q) ?>" placeholder="Name, code, phone or ID">
        </div>
        <div class="col-md-3">
            <label class="form-label" for="center">Collection centre</label>
            <select class="form-select" id="center" name="center">
                <option value="">All centres</option>
                <?php foreach ($centers as $center): ?>
                    <option value="<?= (int) $center['id'] ?>" <?= $centerFilter === (int) $center['id'] ? 'selected' : '' ?>><?= e($center['center_name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label" for="status">Status</label>
            <select class="form-select" id="status" name="status">
                <option value="">All</option>
                <option value="active" <?= $statusFilter === 'active' ? 'selected' : '' ?>>Active</option>
                <option value="inactive" <?= $statusFilter === 'inactive' ? 'selected' : '' ?>>Inactive</option>
            </select>
        </div>
        <div class="col-md-3 d-flex gap-2">
            <button class="btn btn-success btn-sm flex-grow-1" type="submit"><i class="fa-solid fa-magnifying-glass me-1"></i>Filter</button>
            <a class="btn btn-light border btn-sm" href="<?= e(url('farmers/index.php')) ?>" title="Reset filters"><i class="fa-solid fa-rotate-left"></i></a>
        </div>
    </div>
</form>

<div class="card table-card">
    <div class="table-responsive">
        <table class="table align-middle">
            <thead>
                <tr>
                    <th>Code</th>
                    <th>Farmer</th>
                    <th>Contact</th>
                    <th>Collection centre</th>
                    <th>Registered</th>
                    <th>Status</th>
                    <th class="text-end no-print">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$farmers): ?>
                    <tr><td colspan="7"><div class="empty-state"><i class="fa-solid fa-users"></i>No farmers match your filters.</div></td></tr>
                <?php endif; ?>
                <?php foreach ($farmers as $farmer): ?>
                    <tr>
                        <td><span class="badge text-bg-light border"><?= e($farmer['farmer_code']) ?></span></td>
                        <td>
                            <a class="fw-semibold" href="<?= e(url('farmers/view.php?id=' . (int) $farmer['id'])) ?>"><?= e($farmer['full_name']) ?></a>
                            <div class="text-muted" style="font-size:.7rem"><?= e($farmer['national_id'] ?: 'No national ID') ?></div>
                        </td>
                        <td>
                            <?= e($farmer['phone'] ?: '—') ?>
                            <div class="text-muted" style="font-size:.7rem"><?= e($farmer['village'] ?: '—') ?></div>
                        </td>
                        <td>
                            <?= e($farmer['center_name'] ?? 'Unassigned') ?>
                            <?php if ($farmer['center_code']): ?><div class="text-muted" style="font-size:.7rem"><?= e($farmer['center_code']) ?></div><?php endif; ?>
                        </td>
                        <td><?= e(format_date($farmer['date_registered'])) ?></td>
                        <td><?= status_badge($farmer['status']) ?></td>
                        <td class="text-end no-print">
                            <div class="dropdown">
                                <button class="btn btn-sm btn-light border" type="button" data-bs-toggle="dropdown"><i class="fa-solid fa-ellipsis"></i></button>
                                <ul class="dropdown-menu dropdown-menu-end">
                                    <li><a class="dropdown-item" href="<?= e(url('farmers/view.php?id=' . (int) $farmer['id'])) ?>"><i class="fa-solid fa-eye me-2 text-muted"></i>View profile</a></li>
                                    <?php if (has_role(['admin', 'clerk'])): ?>
                                        <li><a class="dropdown-item" href="<?= e(url('farmers/edit.php?id=' . (int) $farmer['id'])) ?>"><i class="fa-solid fa-pen me-2 text-muted"></i>Edit</a></li>
                                        <li><a class="dropdown-item" href="<?= e(url('collections/create.php?farmer_id=' . (int) $farmer['id'])) ?>"><i class="fa-solid fa-leaf me-2 text-muted"></i>Record delivery</a></li>
                                    <?php endif; ?>
                                    <?php if (has_role('admin')): ?>
                                        <li><hr class="dropdown-divider"></li>
                                        <li>
                                            <form method="post" action="<?= e(url('farmers/delete.php')) ?>" data-confirm="Delete this farmer? This cannot be undone.">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="id" value="<?= (int) $farmer['id'] ?>">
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
        </table>
    </div>
</div>

<?= render_pagination($p, ['q' => $q, 'center' => $centerFilter ?: '', 'status' => $statusFilter]) ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
