<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/config/auth.php';

require_login();

$page_title = 'Dashboard';
$active_menu = 'dashboard';
$use_charts = true;

$today = date('Y-m-d');
$monthStart = date('Y-m-01');
$nextMonth = date('Y-m-d', strtotime($monthStart . ' +1 month'));

/* ---------------- KPI queries ---------------- */
$activeFarmers = (int) $pdo->query("SELECT COUNT(*) FROM farmers WHERE status = 'active'")->fetchColumn();

$stmt = $pdo->prepare('SELECT COALESCE(SUM(quantity_kg), 0) AS kgs, COUNT(*) AS deliveries FROM tea_collections WHERE collection_date = ?');
$stmt->execute([$today]);
$todayRow = $stmt->fetch() ?: ['kgs' => 0, 'deliveries' => 0];

$stmt = $pdo->prepare('SELECT COALESCE(SUM(quantity_kg), 0) AS kgs, COUNT(*) AS deliveries FROM tea_collections WHERE collection_date >= ? AND collection_date < ?');
$stmt->execute([$monthStart, $nextMonth]);
$monthRow = $stmt->fetch() ?: ['kgs' => 0, 'deliveries' => 0];

$totalPayments = (float) $pdo->query('SELECT COALESCE(SUM(amount_paid), 0) FROM payments')->fetchColumn();

$stmt = $pdo->query(
    "SELECT
        COALESCE((SELECT SUM(gross_amount) FROM tea_collections WHERE status = 'accepted'), 0) AS gross,
        COALESCE((SELECT SUM(amount) FROM deductions), 0) AS deductions,
        COALESCE((SELECT SUM(amount_paid) FROM payments), 0) AS paid"
);
$finance = $stmt->fetch();
$outstanding = (float) $finance['gross'] - (float) $finance['deductions'] - (float) $finance['paid'];

/* ---------------- Chart data ---------------- */
$rangeStart = date('Y-m-d', strtotime($today . ' -13 days'));
$stmt = $pdo->prepare('SELECT collection_date, quantity_kg FROM tea_collections WHERE collection_date >= ? AND collection_date <= ?');
$stmt->execute([$rangeStart, $today]);
$dailyRows = $stmt->fetchAll();

$dailyMap = [];
foreach ($dailyRows as $row) {
    $key = $row['collection_date'];
    $dailyMap[$key] = ($dailyMap[$key] ?? 0) + (float) $row['quantity_kg'];
}
$dailyLabels = [];
$dailyValues = [];
for ($i = 13; $i >= 0; $i--) {
    $day = date('Y-m-d', strtotime($today . " -{$i} days"));
    $dailyLabels[] = date('d M', strtotime($day));
    $dailyValues[] = round($dailyMap[$day] ?? 0, 2);
}

$sixMonthsStart = date('Y-m-01', strtotime($monthStart . ' -5 months'));
$stmt = $pdo->prepare('SELECT collection_date, quantity_kg FROM tea_collections WHERE collection_date >= ? AND collection_date <= ?');
$stmt->execute([$sixMonthsStart, $today]);
$monthRows = $stmt->fetchAll();

$monthlyMap = [];
foreach ($monthRows as $row) {
    $key = substr($row['collection_date'], 0, 7);
    $monthlyMap[$key] = ($monthlyMap[$key] ?? 0) + (float) $row['quantity_kg'];
}
$monthlyLabels = [];
$monthlyValues = [];
for ($i = 5; $i >= 0; $i--) {
    $key = date('Y-m', strtotime($monthStart . " -{$i} months"));
    $monthlyLabels[] = date('M', strtotime($key . '-01'));
    $monthlyValues[] = round($monthlyMap[$key] ?? 0, 2);
}

/* ---------------- Recent activity ---------------- */
$recent = $pdo->query(
    'SELECT c.id, c.farmer_id, c.collection_date, c.collection_time, c.quantity_kg, c.gross_amount, c.status,
            f.full_name, f.farmer_code, cc.center_name
     FROM tea_collections c
     JOIN farmers f ON f.id = c.farmer_id
     LEFT JOIN collection_centers cc ON cc.id = c.collection_center_id
     ORDER BY c.collection_date DESC, c.id DESC
     LIMIT 8'
)->fetchAll();

$stmt = $pdo->prepare(
    'SELECT cc.center_name, COALESCE(SUM(c.quantity_kg), 0) AS kgs, COUNT(*) AS deliveries
     FROM tea_collections c
     JOIN collection_centers cc ON cc.id = c.collection_center_id
     WHERE c.collection_date >= ? AND c.collection_date < ?
     GROUP BY cc.id, cc.center_name
     ORDER BY kgs DESC
     LIMIT 5'
);
$stmt->execute([$monthStart, $nextMonth]);
$topCenters = $stmt->fetchAll();

$inline_script = '
const dailyCtx = document.getElementById("dailyChart");
if (dailyCtx) {
    new Chart(dailyCtx, {
        type: "line",
        data: {
            labels: ' . json_encode($dailyLabels) . ',
            datasets: [{
                label: "Green leaf (kg)",
                data: ' . json_encode($dailyValues) . ',
                borderColor: "#16a34a",
                backgroundColor: "rgba(22, 163, 74, .12)",
                fill: true,
                tension: .38,
                borderWidth: 2,
                pointRadius: 3,
                pointBackgroundColor: "#14532d"
            }]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true, grid: { color: "#eef4ee" }, ticks: { font: { size: 10 } } },
                x: { grid: { display: false }, ticks: { font: { size: 10 } } }
            }
        }
    });
}
const monthlyCtx = document.getElementById("monthlyChart");
if (monthlyCtx) {
    new Chart(monthlyCtx, {
        type: "bar",
        data: {
            labels: ' . json_encode($monthlyLabels) . ',
            datasets: [{
                label: "Green leaf (kg)",
                data: ' . json_encode($monthlyValues) . ',
                backgroundColor: "#4ade80",
                hoverBackgroundColor: "#16a34a",
                borderRadius: 6,
                maxBarThickness: 34
            }]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true, grid: { color: "#eef4ee" }, ticks: { font: { size: 10 } } },
                x: { grid: { display: false }, ticks: { font: { size: 10 } } }
            }
        }
    });
}
';

include __DIR__ . '/includes/header.php';
?>

<div class="page-head">
    <div>
        <h2>Welcome back, <?= e(explode(' ', $currentUser['full_name'])[0]) ?></h2>
        <p>Here is today’s collection and payment position.</p>
    </div>
    <div class="d-flex gap-2 no-print">
        <?php if (has_role(['admin', 'clerk'])): ?>
            <a class="btn btn-success btn-sm" href="<?= e(url('collections/create.php')) ?>"><i class="fa-solid fa-plus me-1"></i> New collection</a>
        <?php endif; ?>
        <?php if (has_role(['admin', 'accountant'])): ?>
            <a class="btn btn-outline-success btn-sm" href="<?= e(url('payments/create.php')) ?>"><i class="fa-solid fa-money-bill-transfer me-1"></i> Record payment</a>
        <?php endif; ?>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-xl-4 col-md-6">
        <div class="card stat-card accent">
            <div class="stat-icon"><i class="fa-solid fa-users"></i></div>
            <div class="stat-label">Active farmers</div>
            <div class="stat-value"><?= number_format($activeFarmers) ?></div>
            <div class="stat-foot">Registered and active in the cooperative</div>
            <i class="fa-solid fa-users stat-watermark"></i>
        </div>
    </div>
    <div class="col-xl-4 col-md-6">
        <div class="card stat-card">
            <div class="stat-icon"><i class="fa-solid fa-leaf"></i></div>
            <div class="stat-label">Today’s green leaf</div>
            <div class="stat-value"><?= kg($todayRow['kgs']) ?></div>
            <div class="stat-foot"><?= (int) $todayRow['deliveries'] ?> deliveries recorded today</div>
            <i class="fa-solid fa-leaf stat-watermark"></i>
        </div>
    </div>
    <div class="col-xl-4 col-md-6">
        <div class="card stat-card">
            <div class="stat-icon"><i class="fa-solid fa-calendar-days"></i></div>
            <div class="stat-label">This month’s green leaf</div>
            <div class="stat-value"><?= kg($monthRow['kgs']) ?></div>
            <div class="stat-foot"><?= (int) $monthRow['deliveries'] ?> deliveries in <?= e(date('F Y')) ?></div>
            <i class="fa-solid fa-calendar-days stat-watermark"></i>
        </div>
    </div>
    <div class="col-xl-4 col-md-6">
        <div class="card stat-card">
            <div class="stat-icon"><i class="fa-solid fa-money-bill-wave"></i></div>
            <div class="stat-label">Total payments made</div>
            <div class="stat-value" style="font-size:1.28rem"><?= money($totalPayments) ?></div>
            <div class="stat-foot">All payments recorded in the system</div>
            <i class="fa-solid fa-money-bill-wave stat-watermark"></i>
        </div>
    </div>
    <div class="col-xl-4 col-md-6">
        <div class="card stat-card">
            <div class="stat-icon"><i class="fa-solid fa-scale-balanced"></i></div>
            <div class="stat-label">Outstanding balances</div>
            <div class="stat-value" style="font-size:1.28rem"><?= money(max(0, $outstanding)) ?></div>
            <div class="stat-foot">Accepted leaf value less deductions and payments</div>
            <i class="fa-solid fa-scale-balanced stat-watermark"></i>
        </div>
    </div>
    <div class="col-xl-4 col-md-6">
        <div class="card stat-card">
            <div class="stat-icon"><i class="fa-solid fa-truck-fast"></i></div>
            <div class="stat-label">Today’s deliveries</div>
            <div class="stat-value"><?= number_format((int) $todayRow['deliveries']) ?></div>
            <div class="stat-foot">Collection records created today</div>
            <i class="fa-solid fa-truck-fast stat-watermark"></i>
        </div>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-8">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="fa-solid fa-chart-line me-2 text-success"></i>Daily collection trend (14 days)</span>
                <a class="btn btn-sm btn-outline-success no-print" href="<?= e(url('reports/index.php?type=daily')) ?>">View report</a>
            </div>
            <div class="card-body">
                <div class="chart-wrap"><canvas id="dailyChart"></canvas></div>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header"><i class="fa-solid fa-chart-column me-2 text-success"></i>Monthly trend (6 months)</div>
            <div class="card-body">
                <div class="chart-wrap"><canvas id="monthlyChart"></canvas></div>
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-8">
        <div class="card table-card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="fa-solid fa-clock-rotate-left me-2 text-success"></i>Recent deliveries</span>
                <a class="btn btn-sm btn-outline-success no-print" href="<?= e(url('collections/index.php')) ?>">All collections</a>
            </div>
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Farmer</th>
                            <th>Centre</th>
                            <th class="text-end">Kg</th>
                            <th class="text-end">Gross</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!$recent): ?>
                            <tr><td colspan="6"><div class="empty-state"><i class="fa-solid fa-leaf"></i>No deliveries recorded yet.</div></td></tr>
                        <?php endif; ?>
                        <?php foreach ($recent as $row): ?>
                            <tr>
                                <td><?= e(format_date($row['collection_date'])) ?></td>
                                <td>
                                    <a class="fw-semibold" href="<?= e(url('farmers/view.php?id=' . (int) $row['farmer_id'])) ?>"><?= e($row['full_name']) ?></a>
                                    <div class="text-muted" style="font-size:.7rem"><?= e($row['farmer_code']) ?></div>
                                </td>
                                <td><?= e($row['center_name'] ?? '—') ?></td>
                                <td class="text-end"><?= number_format((float) $row['quantity_kg'], 2) ?></td>
                                <td class="text-end"><?= money($row['gross_amount']) ?></td>
                                <td><?= status_badge($row['status']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header"><i class="fa-solid fa-house-chimney me-2 text-success"></i>Top centres this month</div>
            <div class="card-body">
                <?php if (!$topCenters): ?>
                    <div class="empty-state"><i class="fa-solid fa-house-chimney"></i>No centre activity this month.</div>
                <?php endif; ?>
                <?php foreach ($topCenters as $center): ?>
                    <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                        <div>
                            <div class="fw-semibold" style="font-size:.83rem"><?= e($center['center_name']) ?></div>
                            <div class="text-muted" style="font-size:.7rem"><?= (int) $center['deliveries'] ?> deliveries</div>
                        </div>
                        <span class="badge text-bg-success"><?= kg($center['kgs']) ?></span>
                    </div>
                <?php endforeach; ?>

                <div class="section-title">Quick links</div>
                <div class="d-grid gap-2">
                    <a class="btn btn-light border btn-sm text-start" href="<?= e(url('farmers/create.php')) ?>"><i class="fa-solid fa-user-plus me-2 text-success"></i>Register a farmer</a>
                    <a class="btn btn-light border btn-sm text-start" href="<?= e(url('quality/index.php')) ?>"><i class="fa-solid fa-ranking-star me-2 text-success"></i>Inspect quality</a>
                    <a class="btn btn-light border btn-sm text-start" href="<?= e(url('reports/index.php?type=outstanding')) ?>"><i class="fa-solid fa-file-invoice-dollar me-2 text-success"></i>Outstanding balances</a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
