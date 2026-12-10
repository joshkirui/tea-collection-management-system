<?php
/**
 * Shared helper functions.
 */

if (!defined('APP_ROOT')) {
    http_response_code(404);
    exit('Not found');
}

/* ------------------------------------------------------------------
 |  Output & input helpers
 * ------------------------------------------------------------------ */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function post(string $key, $default = '')
{
    if (!array_key_exists($key, $_POST)) {
        return $default;
    }
    $value = $_POST[$key];
    return is_string($value) ? trim($value) : $value;
}

function get_param(string $key, $default = '')
{
    if (!array_key_exists($key, $_GET)) {
        return $default;
    }
    $value = $_GET[$key];
    return is_string($value) ? trim($value) : $value;
}

function post_int(string $key, int $default = 0): int
{
    $value = post($key, $default);
    return is_numeric($value) ? (int) $value : $default;
}

function post_float(string $key, float $default = 0.0): float
{
    $value = post($key, $default);
    if (!is_numeric($value)) {
        return $default;
    }
    return (float) $value;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function require_post(): void
{
    if (!is_post()) {
        http_response_code(405);
        exit('Method not allowed.');
    }
}

function valid_date(?string $date): bool
{
    if (!$date) {
        return false;
    }
    $d = DateTime::createFromFormat('Y-m-d', $date);
    return $d !== false && $d->format('Y-m-d') === $date;
}

function valid_time(?string $time): bool
{
    if (!$time) {
        return false;
    }
    return (bool) preg_match('/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/', $time);
}

/* ------------------------------------------------------------------
 |  Flash messages
 * ------------------------------------------------------------------ */
function set_flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function get_flashes(): array
{
    $flashes = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $flashes;
}

/* ------------------------------------------------------------------
 |  CSRF protection
 * ------------------------------------------------------------------ */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        http_response_code(403);
        echo '<!doctype html><html><head><meta charset="utf-8"><title>Security check failed</title>'
            . '<style>body{font-family:system-ui,Segoe UI,Arial,sans-serif;background:#f2f7f2;display:grid;place-items:center;min-height:100vh;margin:0;color:#1f2937}'
            . '.box{background:#fff;border:1px solid #d7e5d7;border-radius:12px;padding:28px;max-width:460px;text-align:center}'
            . 'h1{color:#14532d;font-size:1.2rem}a{color:#15803d}</style></head><body><div class="box">'
            . '<h1>Security check failed</h1><p>Your session or security token expired. Please go back and try again.</p>'
            . '<p><a href="' . e(url('dashboard.php')) . '">Return to dashboard</a></p></div></body></html>';
        exit;
    }
}

/* ------------------------------------------------------------------
 |  Settings
 * ------------------------------------------------------------------ */
function get_settings(bool $refresh = false): array
{
    static $cache = null;
    if ($cache !== null && !$refresh) {
        return $cache;
    }
    global $pdo;
    $cache = [];
    try {
        $stmt = $pdo->query('SELECT setting_key, setting_value FROM system_settings');
        foreach ($stmt as $row) {
            $cache[$row['setting_key']] = $row['setting_value'];
        }
    } catch (Throwable $e) {
        error_log('[TeaCMS] Settings load failed: ' . $e->getMessage());
    }
    return $cache;
}

function setting(string $key, string $default = ''): string
{
    $settings = get_settings();
    if (array_key_exists($key, $settings) && $settings[$key] !== null) {
        return (string) $settings[$key];
    }
    return $default;
}

function save_setting(string $key, string $value): void
{
    global $pdo;
    $existing = $pdo->prepare('SELECT id FROM system_settings WHERE setting_key = ?');
    $existing->execute([$key]);
    if ($existing->fetch()) {
        $stmt = $pdo->prepare('UPDATE system_settings SET setting_value = ?, updated_at = CURRENT_TIMESTAMP WHERE setting_key = ?');
        $stmt->execute([$value, $key]);
    } else {
        $stmt = $pdo->prepare('INSERT INTO system_settings (setting_key, setting_value) VALUES (?, ?)');
        $stmt->execute([$key, $value]);
    }
    get_settings(true);
}

/* ------------------------------------------------------------------
 |  Formatting
 * ------------------------------------------------------------------ */
function money($amount, bool $withCode = true): string
{
    $formatted = number_format((float) $amount, 2);
    return $withCode ? setting('currency', 'KES') . ' ' . $formatted : $formatted;
}

function kg($value): string
{
    return number_format((float) $value, 2) . ' kg';
}

function format_date(?string $date, string $fallback = '—'): string
{
    if (!$date) {
        return $fallback;
    }
    $ts = strtotime($date);
    return $ts ? date('d M Y', $ts) : $fallback;
}

function format_datetime(?string $datetime, string $fallback = '—'): string
{
    if (!$datetime) {
        return $fallback;
    }
    $ts = strtotime($datetime);
    return $ts ? date('d M Y, H:i', $ts) : $fallback;
}

function format_time(?string $time, string $fallback = '—'): string
{
    if (!$time) {
        return $fallback;
    }
    $ts = strtotime($time);
    return $ts ? date('H:i', $ts) : $fallback;
}

function month_name(string $ym): string
{
    $ts = strtotime($ym . '-01');
    return $ts ? date('F Y', $ts) : $ym;
}

/* ------------------------------------------------------------------
 |  Badges & labels
 * ------------------------------------------------------------------ */
function status_badge(string $status): string
{
    $map = [
        'active'    => 'success',
        'inactive'  => 'secondary',
        'pending'   => 'warning',
        'accepted'  => 'success',
        'rejected'  => 'danger',
        'paid'      => 'success',
        'partial'   => 'warning',
        'unpaid'    => 'danger',
        'applied'   => 'success',
    ];
    $class = $map[strtolower($status)] ?? 'secondary';
    return '<span class="badge text-bg-' . $class . '">' . e(ucfirst($status)) . '</span>';
}

function role_badge(string $role): string
{
    $map = ['admin' => 'success', 'clerk' => 'info', 'accountant' => 'primary'];
    $class = $map[$role] ?? 'secondary';
    return '<span class="badge text-bg-' . $class . '">' . e(ucfirst($role)) . '</span>';
}

function role_label(string $role): string
{
    $map = ['admin' => 'Administrator', 'clerk' => 'Clerk / Collector', 'accountant' => 'Accountant'];
    return $map[$role] ?? ucfirst($role);
}

function deduction_types(): array
{
    return ['transport' => 'Transport', 'fertilizer' => 'Fertilizer advance', 'loan' => 'Loan repayment', 'other' => 'Other'];
}

function payment_methods(): array
{
    return ['cash' => 'Cash', 'mpesa' => 'M-Pesa', 'bank' => 'Bank', 'cheque' => 'Cheque'];
}

function quality_grades(): array
{
    return ['A' => 'Grade A', 'B' => 'Grade B', 'C' => 'Grade C'];
}

function gender_options(): array
{
    return ['male' => 'Male', 'female' => 'Female', 'other' => 'Other'];
}

/* ------------------------------------------------------------------
 |  Activity log
 * ------------------------------------------------------------------ */
function client_ip(): string
{
    $candidates = ['HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR'];
    foreach ($candidates as $key) {
        if (!empty($_SERVER[$key])) {
            $ip = trim(explode(',', $_SERVER[$key])[0]);
            if (filter_var($ip, FILTER_VALIDATE_IP)) {
                return $ip;
            }
        }
    }
    return 'unknown';
}

function log_activity(string $action, string $module, string $details = ''): void
{
    global $pdo;
    try {
        $stmt = $pdo->prepare('INSERT INTO activity_logs (user_id, action, module, details, ip_address) VALUES (?, ?, ?, ?, ?)');
        $stmt->execute([
            $_SESSION['user']['id'] ?? null,
            substr($action, 0, 50),
            substr($module, 0, 50),
            substr($details, 0, 2000),
            client_ip(),
        ]);
    } catch (Throwable $e) {
        error_log('[TeaCMS] Activity log failed: ' . $e->getMessage());
    }
}

/* ------------------------------------------------------------------
 |  Codes, balances and pagination
 * ------------------------------------------------------------------ */
/**
 * Execute an INSERT and return the generated primary key.
 *
 * MySQL/MariaDB expose it through PDO::lastInsertId(); PostgreSQL uses
 * RETURNING id, which also works through connection poolers.
 */
function insert_returning_id(PDO $pdo, string $sql, array $params): int
{
    if ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'pgsql') {
        $stmt = $pdo->prepare($sql . ' RETURNING id');
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return (int) $pdo->lastInsertId();
}

function next_code(string $table, string $column, string $prefix, int $pad = 4): string
{
    global $pdo;
    $allowed = ['farmers' => 'farmer_code', 'collection_centers' => 'center_code'];
    if (!isset($allowed[$table]) || $allowed[$table] !== $column) {
        return $prefix . '0001';
    }
    $stmt = $pdo->query("SELECT COALESCE(MAX(id), 0) + 1 AS next_id FROM {$table}");
    $next = (int) $stmt->fetchColumn();
    do {
        $code = $prefix . str_pad((string) $next, $pad, '0', STR_PAD_LEFT);
        $check = $pdo->prepare("SELECT COUNT(*) FROM {$table} WHERE {$column} = ?");
        $check->execute([$code]);
        if ((int) $check->fetchColumn() === 0) {
            return $code;
        }
        $next++;
    } while ($next < 1000000);
    return $prefix . bin2hex(random_bytes(3));
}

/**
 * Farmer financial position:
 * accepted gross - deductions - payments already made.
 */
function farmer_balance(int $farmerId): array
{
    global $pdo;
    $stmt = $pdo->prepare(
        "SELECT
            COALESCE((SELECT SUM(gross_amount) FROM tea_collections WHERE farmer_id = ? AND status = 'accepted'), 0) AS gross,
            COALESCE((SELECT SUM(quantity_kg) FROM tea_collections WHERE farmer_id = ? AND status = 'accepted'), 0) AS kgs,
            COALESCE((SELECT SUM(amount) FROM deductions WHERE farmer_id = ?), 0) AS deductions,
            COALESCE((SELECT SUM(amount_paid) FROM payments WHERE farmer_id = ?), 0) AS paid"
    );
    $stmt->execute([$farmerId, $farmerId, $farmerId, $farmerId]);
    $row = $stmt->fetch() ?: ['gross' => 0, 'kgs' => 0, 'deductions' => 0, 'paid' => 0];
    $row['outstanding'] = (float) $row['gross'] - (float) $row['deductions'] - (float) $row['paid'];
    return $row;
}

/**
 * Build the payment position for a farmer over a period.
 *
 * net payable = accepted gross - unapplied deductions - payments already
 * made within the period (preventing overpayment).
 */
function payment_preview(int $farmerId, string $start, string $end): array
{
    global $pdo;

    $stmt = $pdo->prepare(
        "SELECT COALESCE(SUM(quantity_kg), 0) AS kgs,
                COALESCE(SUM(gross_amount), 0) AS gross,
                COUNT(*) AS deliveries
         FROM tea_collections
         WHERE farmer_id = ? AND status = 'accepted' AND collection_date BETWEEN ? AND ?"
    );
    $stmt->execute([$farmerId, $start, $end]);
    $deliveries = $stmt->fetch() ?: ['kgs' => 0, 'gross' => 0, 'deliveries' => 0];

    /*
     * Include every deduction dated in the period, whether or not it was
     * already applied. Payments made earlier are subtracted separately, so
     * this keeps partial payments and repeated previews consistent.
     */
    $stmt = $pdo->prepare(
        'SELECT * FROM deductions
         WHERE farmer_id = ? AND deduction_date BETWEEN ? AND ?
         ORDER BY deduction_date ASC, id ASC'
    );
    $stmt->execute([$farmerId, $start, $end]);
    $deductions = $stmt->fetchAll();
    $deductionTotal = 0.0;
    foreach ($deductions as $deduction) {
        $deductionTotal += (float) $deduction['amount'];
    }

    $stmt = $pdo->prepare('SELECT COALESCE(SUM(amount_paid), 0) FROM payments WHERE farmer_id = ? AND period_start <= ? AND period_end >= ?');
    $stmt->execute([$farmerId, $end, $start]);
    $alreadyPaid = (float) $stmt->fetchColumn();

    $gross = (float) $deliveries['gross'];
    $net = round($gross - $deductionTotal - $alreadyPaid, 2);
    if ($net < 0) {
        $net = 0.0;
    }

    return [
        'kgs' => (float) $deliveries['kgs'],
        'gross' => $gross,
        'deliveries' => (int) $deliveries['deliveries'],
        'deductions' => $deductions,
        'deduction_total' => round($deductionTotal, 2),
        'already_paid' => round($alreadyPaid, 2),
        'net_payable' => $net,
    ];
}

function pagination(int $total, int $perPage = 20): array
{
    $pages = max(1, (int) ceil($total / $perPage));
    $page = (int) ($_GET['page'] ?? 1);
    if ($page < 1) {
        $page = 1;
    }
    if ($page > $pages) {
        $page = $pages;
    }
    return ['page' => $page, 'pages' => $pages, 'offset' => ($page - 1) * $perPage, 'per_page' => $perPage, 'total' => $total];
}

function render_pagination(array $p, array $extraQuery = []): string
{
    if (($p['pages'] ?? 1) <= 1) {
        return '';
    }
    $out = '<nav aria-label="Page navigation"><ul class="pagination pagination-sm justify-content-center mt-4">';
    for ($i = 1; $i <= $p['pages']; $i++) {
        if ($p['pages'] > 9 && $i > 2 && $i < $p['pages'] - 1 && abs($i - $p['page']) > 1) {
            if ($i === 3 || $i === $p['pages'] - 2) {
                $out .= '<li class="page-item disabled"><span class="page-link">…</span></li>';
            }
            continue;
        }
        $query = array_merge($extraQuery, ['page' => $i]);
        $out .= '<li class="page-item ' . ($i === $p['page'] ? 'active' : '') . '">'
            . '<a class="page-link" href="?' . e(http_build_query($query)) . '">' . $i . '</a></li>';
    }
    $out .= '</ul></nav>';
    return $out;
}

/* ------------------------------------------------------------------
 |  CSV export
 * ------------------------------------------------------------------ */
function csv_download(string $filename, array $headers, array $rows): void
{
    if (ob_get_level()) {
        ob_end_clean();
    }
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . preg_replace('/[^A-Za-z0-9._-]/', '_', $filename) . '"');
    header('Pragma: no-cache');
    header('Expires: 0');

    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM for Excel
    fputcsv($out, $headers);
    foreach ($rows as $row) {
        fputcsv($out, $row);
    }
    fclose($out);
    exit;
}

/**
 * Normalise a request path for the Vercel router.
 */
function safe_relative_path(string $path): ?string
{
    $path = str_replace('\\', '/', $path);
    $path = preg_replace('#/+#', '/', $path) ?? $path;
    $path = ltrim($path, '/');
    if ($path === '' || str_contains($path, '..') || str_contains($path, "\0")) {
        return null;
    }
    if (preg_match('#(^|/)\.#', $path)) {
        return null;
    }
    return $path;
}
