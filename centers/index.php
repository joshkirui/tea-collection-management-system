<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/auth.php';

require_login();
if (!has_role(['admin', 'clerk'])) {
    set_flash('danger', 'You do not have permission to manage collection centres.');
    redirect('dashboard.php');
}

$page_title = 'Collection Centres';
$active_menu = 'centers';

$monthStart = date('Y-m-01');
$nextMonth = date('Y-m-d', strtotime($monthStart . ' +1 month'));

$stmt = $pdo->prepare(
    'SELECT cc.*,
        (SELECT COUNT(*) FROM farmers f WHERE f.collection_center_id = cc.id) AS farmer_count,
        (SELECT COALESCE(SUM(c.quantity_kg), 0) FROM tea_collections c WHERE c.collection_center_id = cc.id AND c.collection_date >= ? AND c.collection_date < ?) AS month_kg
     FROM collection_centers cc
     ORDER BY cc.center_name ASC'
);
$stmt->execute([$monthStart, $nextMonth]);
$centers = $stmt->fetchAll();

$activeCount = 0;
foreach ($centers as $center) {
    if ($center['status'] === 'active') {
        $activeCount++;
    }
}

include __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <div><h2>Collection centres</h2><p>Buying centres, locations and clerks in charge.</p></div>
    <?php if (has_role(['admin', 'clerk'])): ?>
        <a class="btn btn-success btn-sm no-print" href="<?= e(url('centers/create.php')) ?>"><i class="fa-solid fa-plus me-1"></i>New centre</a>
    <?php endif; ?>
</div>

<div class="summary-strip">
    <div class="summary-item"><div class="label">Total centres</div><div class="value"><?= number_format(count($centers)) ?></div></div>
    <div class="summary-item"><div class="label">Active</div><div class="value"><?= number_format($activeCount) ?></div></div>
    <div class="summary-item"><div class="label">Unassigned farmers</div><div class="value"><?= number_format((int) $pdo->query('SELECT COUNT(*) FROM farmers WHERE collection_center_id IS NULL')->fetchColumn()) ?></div></div>
</div>

<div class="card table-card">
    <div class="table-responsive">
        <table class="table align-middle">
            <thead>
                <tr>
                    <th>Code</th>
                    <th>Centre</th>
                    <th>Location</th>
                    <th>Clerk in charge</th>
                    <th class="text-end">Farmers</th>
                    <th class="text-end">This month</th>
                    <th>Status</th>
                    <th class="text-end no-print">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$centers): ?>
                    <tr><td colspan="8"><div class="empty-state"><i class="fa-solid fa-house-chimney"></i>No collection centres created yet.</div></td></tr>
                <?php endif; ?>
                <?php foreach ($centers as $center): ?>
                    <tr>
                        <td><span class="badge text-bg-light border"><?= e($center['center_code']) ?></span></td>
                        <td class="fw-semibold"><?= e($center['center_name']) ?></td>
                        <td><?= e($center['location'] ?: '—') ?></td>
                        <td><?= e($center['clerk_in_charge'] ?: '—') ?></td>
                        <td class="text-end"><?= number_format((int) $center['farmer_count']) ?></td>
                        <td class="text-end"><?= kg($center['month_kg']) ?></td>
                        <td><?= status_badge($center['status']) ?></td>
                        <td class="text-end no-print">
                            <?php if (has_role(['admin', 'clerk'])): ?>
                                <a class="btn btn-sm btn-light border" href="<?= e(url('centers/edit.php?id=' . (int) $center['id'])) ?>" title="Edit"><i class="fa-solid fa-pen"></i></a>
                            <?php endif; ?>
                            <?php if (has_role('admin')): ?>
                                <form class="d-inline" method="post" action="<?= e(url('centers/delete.php')) ?>" data-confirm="Delete this collection centre?">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= (int) $center['id'] ?>">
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

<?php include __DIR__ . '/../includes/footer.php'; ?>
