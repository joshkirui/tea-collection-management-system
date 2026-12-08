<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/auth.php';

require_login();

$id = (int) get_param('id');
$stmt = $pdo->prepare(
    'SELECT c.*, f.full_name, f.farmer_code, f.phone, cc.center_name,
            rec.full_name AS recorder_name,
            q.id AS quality_id, q.quality_status, q.grade, q.moisture_percent, q.leaf_quality_notes,
            q.deduction_reason, q.inspection_date, insp.full_name AS inspector_name
     FROM tea_collections c
     JOIN farmers f ON f.id = c.farmer_id
     LEFT JOIN collection_centers cc ON cc.id = c.collection_center_id
     LEFT JOIN users rec ON rec.id = c.recorded_by
     LEFT JOIN tea_quality q ON q.collection_id = c.id
     LEFT JOIN users insp ON insp.id = q.inspected_by
     WHERE c.id = ?'
);
$stmt->execute([$id]);
$row = $stmt->fetch();

if (!$row) {
    set_flash('danger', 'Collection record not found.');
    redirect('collections/index.php');
}

$page_title = 'Collection Details';
$active_menu = 'collections';

include __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <div>
        <h2>Collection #<?= $id ?> <?= status_badge($row['status']) ?></h2>
        <p><?= e($row['full_name']) ?> &middot; <?= e(format_date($row['collection_date'])) ?> at <?= e(format_time($row['collection_time'])) ?></p>
    </div>
    <div class="d-flex flex-wrap gap-2 no-print">
        <a class="btn btn-light border btn-sm" href="<?= e(url('collections/index.php')) ?>"><i class="fa-solid fa-arrow-left me-1"></i>Back</a>
        <?php if (has_role(['admin', 'clerk'])): ?>
            <a class="btn btn-outline-success btn-sm" href="<?= e(url('collections/edit.php?id=' . $id)) ?>"><i class="fa-solid fa-pen me-1"></i>Edit</a>
            <a class="btn btn-success btn-sm" href="<?= e(url('quality/edit.php?id=' . $id)) ?>"><i class="fa-solid fa-ranking-star me-1"></i>Inspect quality</a>
        <?php endif; ?>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card mb-3">
            <div class="card-header"><i class="fa-solid fa-leaf me-2 text-success"></i>Delivery information</div>
            <div class="card-body">
                <div class="row">
                    <div class="col-sm-6">
                        <dl class="detail-list">
                            <dt>Farmer</dt><dd><a href="<?= e(url('farmers/view.php?id=' . (int) $row['farmer_id'])) ?>"><?= e($row['full_name']) ?></a> (<?= e($row['farmer_code']) ?>)</dd>
                            <dt>Phone</dt><dd><?= e($row['phone'] ?: '—') ?></dd>
                            <dt>Collection centre</dt><dd><?= e($row['center_name'] ?? '—') ?></dd>
                            <dt>Date / time</dt><dd><?= e(format_date($row['collection_date'])) ?> &middot; <?= e(format_time($row['collection_time'])) ?></dd>
                        </dl>
                    </div>
                    <div class="col-sm-6">
                        <dl class="detail-list">
                            <dt>Quantity</dt><dd><?= kg($row['quantity_kg']) ?></dd>
                            <dt>Rate per kg</dt><dd><?= money($row['rate_per_kg']) ?></dd>
                            <dt>Gross amount</dt><dd class="fw-bold"><?= money($row['gross_amount']) ?></dd>
                            <dt>Recorded by</dt><dd><?= e($row['recorder_name'] ?? 'System') ?></dd>
                        </dl>
                    </div>
                </div>
                <?php if ($row['remarks']): ?>
                    <div class="section-title">Remarks</div>
                    <p class="mb-0 text-muted"><?= nl2br(e($row['remarks'])) ?></p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="fa-solid fa-ranking-star me-2 text-success"></i>Quality inspection</span>
                <?= status_badge($row['quality_status'] ?: 'pending') ?>
            </div>
            <div class="card-body">
                <?php if (!$row['quality_id']): ?>
                    <div class="alert alert-warning mb-0">No quality record exists for this delivery yet.</div>
                <?php else: ?>
                    <dl class="detail-list">
                        <dt>Grade</dt><dd><?= e($row['grade'] ? 'Grade ' . $row['grade'] : 'Not graded') ?></dd>
                        <dt>Moisture</dt><dd><?= $row['moisture_percent'] !== null ? e($row['moisture_percent']) . '%' : '—' ?></dd>
                        <dt>Leaf quality notes</dt><dd><?= e($row['leaf_quality_notes'] ?: '—') ?></dd>
                        <dt>Deduction reason</dt><dd><?= e($row['deduction_reason'] ?: '—') ?></dd>
                        <dt>Inspected by</dt><dd><?= e($row['inspector_name'] ?? '—') ?></dd>
                        <dt class="mb-0">Inspection date</dt><dd class="mb-0"><?= e(format_date($row['inspection_date'])) ?></dd>
                    </dl>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
