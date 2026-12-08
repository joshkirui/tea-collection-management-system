<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/auth.php';

require_role('admin');

$page_title = 'Activity Logs';
$active_menu = 'logs';

$q = (string) get_param('q');
$moduleFilter = (string) get_param('module');
$actionFilter = (string) get_param('action');
$userFilter = (int) get_param('user_id');
$from = (string) get_param('from');
$to = (string) get_param('to');

$where = [];
$params = [];
if ($q !== '') {
    $like = '%' . strtolower($q) . '%';
    $where[] = '(LOWER(l.details) LIKE ? OR LOWER(u.full_name) LIKE ? OR LOWER(l.ip_address) LIKE ?)';
    array_push($params, $like, $like, $like);
}
if ($moduleFilter !== '') {
    $where[] = 'l.module = ?';
    $params[] = $moduleFilter;
}
if ($actionFilter !== '') {
    $where[] = 'l.action = ?';
    $params[] = $actionFilter;
}
if ($userFilter > 0) {
    $where[] = 'l.user_id = ?';
    $params[] = $userFilter;
}
if (valid_date($from)) {
    $where[] = 'l.created_at >= ?';
    $params[] = $from . ' 00:00:00';
}
if (valid_date($to)) {
    $where[] = 'l.created_at <= ?';
    $params[] = $to . ' 23:59:59';
}
$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
$baseFrom = ' FROM activity_logs l LEFT JOIN users u ON u.id = l.user_id';

$countStmt = $pdo->prepare('SELECT COUNT(*)' . $baseFrom . $whereSql);
$countStmt->execute($params);
$total = (int) $countStmt->fetchColumn();
$p = pagination($total, 30);

$stmt = $pdo->prepare('SELECT l.*, u.full_name, u.username, u.role' . $baseFrom . $whereSql . ' ORDER BY l.created_at DESC, l.id DESC LIMIT ? OFFSET ?');
$i = 1;
foreach ($params as $value) {
    $stmt->bindValue($i++, $value);
}
$stmt->bindValue($i++, $p['per_page'], PDO::PARAM_INT);
$stmt->bindValue($i, $p['offset'], PDO::PARAM_INT);
$stmt->execute();
$logs = $stmt->fetchAll();

$modules = $pdo->query('SELECT DISTINCT module FROM activity_logs ORDER BY module')->fetchAll(PDO::FETCH_COLUMN);
$actions = $pdo->query('SELECT DISTINCT action FROM activity_logs ORDER BY action')->fetchAll(PDO::FETCH_COLUMN);
$users = $pdo->query('SELECT id, full_name, username FROM users ORDER BY full_name')->fetchAll();

include __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <div><h2>Activity logs</h2><p>Audit trail of important actions performed in the system.</p></div>
    <a class="btn btn-light border btn-sm no-print" href="<?= e(url('logs/index.php')) ?>"><i class="fa-solid fa-rotate-left me-1"></i>Reset filters</a>
</div>

<div class="summary-strip">
    <div class="summary-item"><div class="label">Matching entries</div><div class="value"><?= number_format($total) ?></div></div>
    <div class="summary-item"><div class="label">Total logged</div><div class="value"><?= number_format((int) $pdo->query('SELECT COUNT(*) FROM activity_logs')->fetchColumn()) ?></div></div>
    <div class="summary-item"><div class="label">Modules tracked</div><div class="value"><?= number_format(count($modules)) ?></div></div>
</div>

<form class="filter-bar" method="get" action="<?= e(url('logs/index.php')) ?>">
    <div class="row g-2 align-items-end">
        <div class="col-6 col-md-2">
            <label class="form-label" for="from">From</label>
            <input type="date" class="form-control" id="from" name="from" value="<?= e($from) ?>">
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label" for="to">To</label>
            <input type="date" class="form-control" id="to" name="to" value="<?= e($to) ?>">
        </div>
        <div class="col-md-3">
            <label class="form-label" for="user_id">User</label>
            <select class="form-select" id="user_id" name="user_id">
                <option value="">All users</option>
                <?php foreach ($users as $user): ?>
                    <option value="<?= (int) $user['id'] ?>" <?= $userFilter === (int) $user['id'] ? 'selected' : '' ?>><?= e($user['full_name'] . ' (' . $user['username'] . ')') ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label" for="module">Module</label>
            <select class="form-select" id="module" name="module">
                <option value="">All modules</option>
                <?php foreach ($modules as $module): ?>
                    <option value="<?= e($module) ?>" <?= $moduleFilter === $module ? 'selected' : '' ?>><?= e($module) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label" for="action">Action</label>
            <select class="form-select" id="action" name="action">
                <option value="">All actions</option>
                <?php foreach ($actions as $action): ?>
                    <option value="<?= e($action) ?>" <?= $actionFilter === $action ? 'selected' : '' ?>><?= e(ucfirst($action)) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-1">
            <button class="btn btn-success w-100" type="submit"><i class="fa-solid fa-filter"></i></button>
        </div>
        <div class="col-md-4">
            <label class="form-label" for="q">Search details / IP</label>
            <input type="text" class="form-control" id="q" name="q" value="<?= e($q) ?>" placeholder="e.g. farmer, payment, 192.168…">
        </div>
    </div>
</form>

<div class="card table-card">
    <div class="table-responsive">
        <table class="table align-middle">
            <thead>
                <tr>
                    <th>When</th>
                    <th>User</th>
                    <th>Action</th>
                    <th>Module</th>
                    <th>Details</th>
                    <th>IP address</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$logs): ?>
                    <tr><td colspan="6"><div class="empty-state"><i class="fa-solid fa-clock-rotate-left"></i>No activity matches your filters.</div></td></tr>
                <?php endif; ?>
                <?php foreach ($logs as $log): ?>
                    <tr>
                        <td style="white-space:nowrap"><?= e(format_datetime($log['created_at'])) ?></td>
                        <td>
                            <?php if ($log['full_name']): ?>
                                <?= e($log['full_name']) ?>
                                <div class="text-muted" style="font-size:.7rem"><?= e($log['username']) ?> &middot; <?= e(role_label((string) $log['role'])) ?></div>
                            <?php else: ?>
                                <span class="text-muted">System</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php
                            $actionClass = ['create' => 'success', 'update' => 'primary', 'delete' => 'danger', 'login' => 'info', 'logout' => 'secondary', 'export' => 'warning'];
                            $cls = $actionClass[$log['action']] ?? 'secondary';
                            ?>
                            <span class="badge text-bg-<?= $cls ?>"><?= e(ucfirst($log['action'])) ?></span>
                        </td>
                        <td><span class="badge text-bg-light border"><?= e($log['module']) ?></span></td>
                        <td><?= e($log['details'] ?: '—') ?></td>
                        <td class="text-muted" style="font-size:.75rem"><?= e($log['ip_address']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?= render_pagination($p, ['q' => $q, 'module' => $moduleFilter, 'action' => $actionFilter, 'user_id' => $userFilter ?: '', 'from' => $from, 'to' => $to]) ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
