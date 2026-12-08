<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/report_data.php';

require_login();

$types = report_types();
$type = (string) get_param('type', 'daily');
if (!isset($types[$type])) {
    $type = 'daily';
}

$filters = report_filters($type);
$report = build_report($type, $filters);
$coopName = setting('cooperative_name', 'Green Leaf Tea Cooperative');
$logoPath = setting('logo', '');
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($report['title']) ?> &middot; <?= e($coopName) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <link href="<?= e(url('assets/css/style.css')) ?>" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container-fluid py-3">
    <div class="d-flex justify-content-end gap-2 mb-2 no-print">
        <button class="btn btn-light border btn-sm" type="button" onclick="window.close()"><i class="fa-solid fa-xmark me-1"></i>Close</button>
        <button class="btn btn-success btn-sm" type="button" data-print><i class="fa-solid fa-print me-1"></i>Print</button>
    </div>

    <div class="card">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-start border-bottom pb-3 mb-3">
                <div class="d-flex gap-3 align-items-center">
                    <?php if ($logoPath !== '' && is_file(APP_ROOT . '/' . ltrim($logoPath, '/'))): ?>
                        <img src="<?= e(url($logoPath)) ?>" alt="Logo" style="width:52px;height:52px;object-fit:cover;border-radius:10px">
                    <?php else: ?>
                        <div style="width:52px;height:52px;border-radius:10px;background:#e8f6ec;display:grid;place-items:center;color:#15803d;font-size:1.4rem"><i class="fa-solid fa-leaf"></i></div>
                    <?php endif; ?>
                    <div>
                        <div class="fw-bold" style="font-size:1.05rem;color:#14532d"><?= e($coopName) ?></div>
                        <div class="text-muted" style="font-size:.75rem"><?= e(setting('system_name', 'Tea Collection Management System')) ?></div>
                        <div class="text-muted" style="font-size:.72rem"><?= e(setting('address', '')) ?></div>
                    </div>
                </div>
                <div class="text-end">
                    <div class="fw-bold" style="font-size:1.1rem;color:#14532d"><?= e($report['title']) ?></div>
                    <div class="text-muted" style="font-size:.76rem"><?= e($report['subtitle']) ?></div>
                    <div class="text-muted" style="font-size:.7rem">Generated: <?= e(format_datetime(date('Y-m-d H:i:s'))) ?> by <?= e(current_user()['full_name']) ?></div>
                </div>
            </div>

            <?php if ($report['summary']): ?>
                <div class="summary-strip">
                    <?php foreach ($report['summary'] as $item): ?>
                        <div class="summary-item"><div class="label"><?= e($item['label']) ?></div><div class="value"><?= e($item['value']) ?></div></div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <table class="table table-sm table-bordered align-middle" style="font-size:.78rem">
                <thead>
                    <tr class="table-light">
                        <?php foreach ($report['columns'] as $label): ?><th><?= e($label) ?></th><?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!$report['rows']): ?>
                        <tr><td colspan="<?= count($report['columns']) ?>" class="text-center text-muted py-4">No data for this report.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($report['rows'] as $row): ?>
                        <tr>
                            <?php foreach (array_keys($report['columns']) as $key): ?>
                                <td class="<?= in_array($key, ['kg', 'gross', 'rate', 'amount', 'credit', 'debit', 'balance', 'kgs', 'deductions', 'paid', 'outstanding', 'deliveries', 'farmers'], true) ? 'text-end' : '' ?>">
                                    <?= e($row[$key] ?? '') ?>
                                </td>
                            <?php endforeach; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <?php if ($report['totals'] && $report['rows']): ?>
                    <tfoot>
                        <tr class="table-light fw-bold">
                            <?php foreach (array_keys($report['columns']) as $key): ?>
                                <td class="<?= in_array($key, ['kg', 'gross', 'rate', 'amount', 'credit', 'debit', 'balance', 'kgs', 'deductions', 'paid', 'outstanding', 'deliveries', 'farmers'], true) ? 'text-end' : '' ?>">
                                    <?= e($report['totals'][$key] ?? '') ?>
                                </td>
                            <?php endforeach; ?>
                        </tr>
                    </tfoot>
                <?php endif; ?>
            </table>

            <?php if ($report['notes']): ?>
                <p class="text-muted" style="font-size:.72rem"><i class="fa-solid fa-circle-info me-1"></i><?= e($report['notes']) ?></p>
            <?php endif; ?>

            <div class="d-flex justify-content-between mt-5 text-muted" style="font-size:.72rem">
                <div>Prepared by: ______________________________</div>
                <div>Signature / stamp: ______________________________</div>
            </div>
        </div>
    </div>
</div>

<script src="<?= e(url('assets/js/app.js')) ?>"></script>
<script>
window.addEventListener('load', function () {
    setTimeout(function () { window.print(); }, 500);
});
</script>
</body>
</html>
