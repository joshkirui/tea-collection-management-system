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
$query = array_merge(['type' => $type], $filters);
$queryString = http_build_query($query);

$page_title = 'Reports & Analytics';
$active_menu = 'reports';
$use_charts = !empty($report['chart']['labels']);
$inline_script = '';

if ($use_charts) {
    $chartType = json_encode($report['chart']['type']);
    $chartLabel = json_encode($report['chart']['label']);
    $chartLabels = json_encode($report['chart']['labels']);
    $chartValues = json_encode($report['chart']['values']);
    $inline_script = '
const reportCtx = document.getElementById("reportChart");
if (reportCtx) {
    const chartType = ' . $chartType . ';
    const isDoughnut = chartType === "doughnut";
    const palette = ["#14532d", "#15803d", "#16a34a", "#4ade80", "#86efac", "#0f766e", "#0d9488", "#14b8a6"];
    new Chart(reportCtx, {
        type: chartType,
        data: {
            labels: ' . $chartLabels . ',
            datasets: [{
                label: ' . $chartLabel . ',
                data: ' . $chartValues . ',
                backgroundColor: isDoughnut ? palette : (chartType === "line" ? "rgba(22,163,74,.14)" : "#4ade80"),
                borderColor: chartType === "line" ? "#16a34a" : palette,
                borderWidth: chartType === "line" ? 2 : 1,
                fill: chartType === "line",
                tension: .35,
                borderRadius: chartType === "bar" ? 6 : 0,
                maxBarThickness: 42,
                pointBackgroundColor: "#14532d"
            }]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            plugins: { legend: { display: isDoughnut, position: "bottom", labels: { boxWidth: 12, font: { size: 11 } } } },
            scales: isDoughnut ? {} : {
                y: { beginAtZero: true, grid: { color: "#eef4ee" }, ticks: { font: { size: 10 } } },
                x: { grid: { display: false }, ticks: { font: { size: 10 } } }
            }
        }
    });
}
';
}

$farmers = $pdo->query('SELECT id, farmer_code, full_name FROM farmers ORDER BY full_name')->fetchAll();
$centers = $pdo->query('SELECT id, center_name FROM collection_centers ORDER BY center_name')->fetchAll();

include __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <div>
        <h2>Reports and analytics</h2>
        <p>Collection, payment, deduction and balance reports with CSV export and print view.</p>
    </div>
    <div class="d-flex gap-2 no-print">
        <a class="btn btn-light border btn-sm" href="<?= e(url('reports/export.php?' . $queryString)) ?>"><i class="fa-solid fa-file-csv me-1"></i>Export CSV</a>
        <a class="btn btn-success btn-sm" href="<?= e(url('reports/print.php?' . $queryString)) ?>" target="_blank" rel="noopener"><i class="fa-solid fa-print me-1"></i>Print</a>
    </div>
</div>

<ul class="nav nav-pills flex-wrap gap-2 mb-3 no-print">
    <?php foreach ($types as $key => $label): ?>
        <li class="nav-item">
            <a class="nav-link <?= $type === $key ? 'active bg-success' : 'text-success bg-white border' ?>" href="<?= e(url('reports/index.php?type=' . $key)) ?>"><?= e($label) ?></a>
        </li>
    <?php endforeach; ?>
</ul>

<form class="filter-bar" method="get" action="<?= e(url('reports/index.php')) ?>">
    <input type="hidden" name="type" value="<?= e($type) ?>">
    <div class="row g-2 align-items-end">
        <?php if ($type === 'daily'): ?>
            <div class="col-6 col-md-3">
                <label class="form-label" for="date">Collection date</label>
                <input type="date" class="form-control" id="date" name="date" value="<?= e($filters['date']) ?>">
            </div>
            <div class="col-6 col-md-4">
                <label class="form-label" for="center_id">Collection centre</label>
                <select class="form-select" id="center_id" name="center_id">
                    <option value="">All centres</option>
                    <?php foreach ($centers as $center): ?>
                        <option value="<?= (int) $center['id'] ?>" <?= (int) $filters['center_id'] === (int) $center['id'] ? 'selected' : '' ?>><?= e($center['center_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        <?php elseif ($type === 'monthly'): ?>
            <div class="col-6 col-md-3">
                <label class="form-label" for="month">Month</label>
                <input type="month" class="form-control" id="month" name="month" value="<?= e($filters['month']) ?>" max="<?= e(date('Y-m')) ?>">
            </div>
            <div class="col-6 col-md-4">
                <label class="form-label" for="center_id">Collection centre</label>
                <select class="form-select" id="center_id" name="center_id">
                    <option value="">All centres</option>
                    <?php foreach ($centers as $center): ?>
                        <option value="<?= (int) $center['id'] ?>" <?= (int) $filters['center_id'] === (int) $center['id'] ? 'selected' : '' ?>><?= e($center['center_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        <?php elseif ($type === 'farmer'): ?>
            <div class="col-md-5">
                <label class="form-label" for="farmer_id">Farmer</label>
                <select class="form-select" id="farmer_id" name="farmer_id" required>
                    <option value="">Select farmer…</option>
                    <?php foreach ($farmers as $farmer): ?>
                        <option value="<?= (int) $farmer['id'] ?>" <?= (int) $filters['farmer_id'] === (int) $farmer['id'] ? 'selected' : '' ?>><?= e($farmer['farmer_code'] . ' — ' . $farmer['full_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label" for="from">From</label>
                <input type="date" class="form-control" id="from" name="from" value="<?= e($filters['from']) ?>">
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label" for="to">To</label>
                <input type="date" class="form-control" id="to" name="to" value="<?= e($filters['to']) ?>">
            </div>
        <?php elseif ($type === 'center'): ?>
            <div class="col-6 col-md-3">
                <label class="form-label" for="from">From</label>
                <input type="date" class="form-control" id="from" name="from" value="<?= e($filters['from']) ?>">
            </div>
            <div class="col-6 col-md-3">
                <label class="form-label" for="to">To</label>
                <input type="date" class="form-control" id="to" name="to" value="<?= e($filters['to']) ?>">
            </div>
        <?php elseif ($type === 'deductions'): ?>
            <div class="col-6 col-md-2">
                <label class="form-label" for="from">From</label>
                <input type="date" class="form-control" id="from" name="from" value="<?= e($filters['from']) ?>">
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label" for="to">To</label>
                <input type="date" class="form-control" id="to" name="to" value="<?= e($filters['to']) ?>">
            </div>
            <div class="col-6 col-md-3">
                <label class="form-label" for="deduction_type">Deduction type</label>
                <select class="form-select" id="deduction_type" name="deduction_type">
                    <option value="">All types</option>
                    <?php foreach (deduction_types() as $value => $label): ?>
                        <option value="<?= e($value) ?>" <?= $filters['deduction_type'] === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        <?php else: ?>
            <div class="col-md-7">
                <div class="alert alert-light border mb-0 py-2">
                    <i class="fa-solid fa-circle-info me-1 text-success"></i>
                    Outstanding balances use all accepted deliveries, deductions and payments recorded in the system.
                </div>
            </div>
        <?php endif; ?>
        <div class="col-md-2">
            <button class="btn btn-success w-100" type="submit"><i class="fa-solid fa-chart-simple me-1"></i>Generate</button>
        </div>
    </div>
</form>

<div class="page-head mb-2">
    <div>
        <h2><?= e($report['title']) ?></h2>
        <p><?= e($report['subtitle']) ?></p>
    </div>
</div>

<?php if ($report['summary']): ?>
    <div class="summary-strip">
        <?php foreach ($report['summary'] as $item): ?>
            <div class="summary-item"><div class="label"><?= e($item['label']) ?></div><div class="value"><?= e($item['value']) ?></div></div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php if ($use_charts): ?>
    <div class="card mb-3 no-print">
        <div class="card-header"><i class="fa-solid fa-chart-column me-2 text-success"></i><?= e($report['chart']['label']) ?></div>
        <div class="card-body"><div class="chart-wrap sm"><canvas id="reportChart"></canvas></div></div>
    </div>
<?php endif; ?>

<div class="card table-card">
    <div class="table-responsive">
        <table class="table align-middle">
            <thead>
                <tr>
                    <?php foreach ($report['columns'] as $label): ?><th><?= e($label) ?></th><?php endforeach; ?>
                </tr>
            </thead>
            <tbody>
                <?php if (!$report['rows']): ?>
                    <tr><td colspan="<?= count($report['columns']) ?>"><div class="empty-state"><i class="fa-solid fa-chart-line"></i>No data for this report and filter combination.</div></td></tr>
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
                    <tr>
                        <?php foreach (array_keys($report['columns']) as $key): ?>
                            <td class="<?= in_array($key, ['kg', 'gross', 'rate', 'amount', 'credit', 'debit', 'balance', 'kgs', 'deductions', 'paid', 'outstanding', 'deliveries', 'farmers'], true) ? 'text-end' : '' ?>">
                                <?= e($report['totals'][$key] ?? '') ?>
                            </td>
                        <?php endforeach; ?>
                    </tr>
                </tfoot>
            <?php endif; ?>
        </table>
    </div>
</div>

<?php if ($report['notes']): ?>
    <p class="text-muted small mt-3"><i class="fa-solid fa-circle-info me-1"></i><?= e($report['notes']) ?></p>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
