<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/auth.php';

require_role('admin');

$page_title = 'Users';
$active_menu = 'users';
$q = (string) get_param('q');
$roleFilter = (string) get_param('role');
$statusFilter = (string) get_param('status');

$where = [];
$params = [];
if ($q !== '') {
    $like = '%' . strtolower($q) . '%';
    $where[] = '(LOWER(username) LIKE ? OR LOWER(full_name) LIKE ? OR LOWER(COALESCE(email, \'\')) LIKE ?)';
    array_push($params, $like, $like, $like);
}
if (in_array($roleFilter, ['admin', 'clerk', 'accountant'], true)) {
    $where[] = 'role = ?';
    $params[] = $roleFilter;
}
if (in_array($statusFilter, ['active', 'inactive'], true)) {
    $where[] = 'status = ?';
    $params[] = $statusFilter;
}
$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

$countStmt = $pdo->prepare('SELECT COUNT(*) FROM users' . $whereSql);
$countStmt->execute($params);
$total = (int) $countStmt->fetchColumn();
$p = pagination($total, 20);

$stmt = $pdo->prepare('SELECT * FROM users' . $whereSql . ' ORDER BY full_name ASC LIMIT ? OFFSET ?');
$i = 1;
foreach ($params as $value) {
    $stmt->bindValue($i++, $value);
}
$stmt->bindValue($i++, $p['per_page'], PDO::PARAM_INT);
$stmt->bindValue($i, $p['offset'], PDO::PARAM_INT);
$stmt->execute();
$users = $stmt->fetchAll();

$counts = ['active' => 0, 'inactive' => 0];
foreach ($pdo->query('SELECT status, COUNT(*) AS c FROM users GROUP BY status') as $row) {
    $counts[$row['status']] = (int) $row['c'];
}

include __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <div><h2>System users</h2><p>Create accounts and control role-based access.</p></div>
    <a class="btn btn-success btn-sm no-print" href="<?= e(url('users/create.php')) ?>"><i class="fa-solid fa-user-plus me-1"></i>New user</a>
</div>

<div class="summary-strip">
    <div class="summary-item"><div class="label">Matching users</div><div class="value"><?= number_format($total) ?></div></div>
    <div class="summary-item"><div class="label">Active</div><div class="value"><?= number_format($counts['active'] ?? 0) ?></div></div>
    <div class="summary-item"><div class="label">Inactive</div><div class="value"><?= number_format($counts['inactive'] ?? 0) ?></div></div>
</div>

<form class="filter-bar" method="get" action="<?= e(url('users/index.php')) ?>">
    <div class="row g-2 align-items-end">
        <div class="col-md-4">
            <label class="form-label" for="q">Search</label>
            <input type="text" class="form-control" id="q" name="q" value="<?= e($q) ?>" placeholder="Username, name or email">
        </div>
        <div class="col-md-3">
            <label class="form-label" for="role">Role</label>
            <select class="form-select" id="role" name="role">
                <option value="">All roles</option>
                <?php foreach (['admin' => 'Administrator', 'clerk' => 'Clerk / Collector', 'accountant' => 'Accountant'] as $value => $label): ?>
                    <option value="<?= e($value) ?>" <?= $roleFilter === $value ? 'selected' : '' ?>><?= e($label) ?></option>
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
            <button class="btn btn-success btn-sm flex-grow-1" type="submit"><i class="fa-solid fa-filter me-1"></i>Filter</button>
            <a class="btn btn-light border btn-sm" href="<?= e(url('users/index.php')) ?>"><i class="fa-solid fa-rotate-left"></i></a>
        </div>
    </div>
</form>

<div class="card table-card">
    <div class="table-responsive">
        <table class="table align-middle">
            <thead>
                <tr>
                    <th>User</th>
                    <th>Username</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Last login</th>
                    <th class="text-end no-print">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$users): ?>
                    <tr><td colspan="7"><div class="empty-state"><i class="fa-solid fa-user-gear"></i>No users match your filters.</div></td></tr>
                <?php endif; ?>
                <?php foreach ($users as $user): ?>
                    <tr>
                        <td class="fw-semibold"><?= e($user['full_name']) ?><?= (int) $user['id'] === (int) current_user()['id'] ? ' <span class="badge text-bg-light border">You</span>' : '' ?></td>
                        <td><?= e($user['username']) ?></td>
                        <td><?= e($user['email'] ?: '—') ?></td>
                        <td><?= role_badge($user['role']) ?></td>
                        <td><?= status_badge($user['status']) ?></td>
                        <td><?= e(format_datetime($user['last_login'])) ?></td>
                        <td class="text-end no-print">
                            <div class="dropdown">
                                <button class="btn btn-sm btn-light border" type="button" data-bs-toggle="dropdown"><i class="fa-solid fa-ellipsis"></i></button>
                                <ul class="dropdown-menu dropdown-menu-end">
                                    <li><a class="dropdown-item" href="<?= e(url('users/edit.php?id=' . (int) $user['id'])) ?>"><i class="fa-solid fa-pen me-2 text-muted"></i>Edit</a></li>
                                    <li><a class="dropdown-item" href="<?= e(url('users/reset_password.php?id=' . (int) $user['id'])) ?>"><i class="fa-solid fa-key me-2 text-muted"></i>Reset password</a></li>
                                    <?php if ((int) $user['id'] !== (int) current_user()['id']): ?>
                                        <li>
                                            <form method="post" action="<?= e(url('users/toggle.php')) ?>">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="id" value="<?= (int) $user['id'] ?>">
                                                <button class="dropdown-item" type="submit">
                                                    <i class="fa-solid <?= $user['status'] === 'active' ? 'fa-user-slash' : 'fa-user-check' ?> me-2 text-muted"></i>
                                                    <?= $user['status'] === 'active' ? 'Deactivate' : 'Activate' ?>
                                                </button>
                                            </form>
                                        </li>
                                        <li><hr class="dropdown-divider"></li>
                                        <li>
                                            <form method="post" action="<?= e(url('users/delete.php')) ?>" data-confirm="Delete this user account? This cannot be undone.">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="id" value="<?= (int) $user['id'] ?>">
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

<?= render_pagination($p, ['q' => $q, 'role' => $roleFilter, 'status' => $statusFilter]) ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
