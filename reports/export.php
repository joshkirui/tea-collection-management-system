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

$headers = array_values($report['columns']);
$rows = [];
foreach ($report['rows'] as $row) {
    $line = [];
    foreach (array_keys($report['columns']) as $key) {
        $line[] = $row[$key] ?? '';
    }
    $rows[] = $line;
}
if ($report['totals'] && $report['rows']) {
    $line = [];
    foreach (array_keys($report['columns']) as $key) {
        $line[] = $report['totals'][$key] ?? '';
    }
    $rows[] = $line;
}

$rows[] = [];
$rows[] = ['Report', $report['title']];
$rows[] = ['Generated', date('d M Y H:i')];
foreach ($report['summary'] as $item) {
    $rows[] = [$item['label'], $item['value']];
}

$filename = 'tea-report-' . $type . '-' . date('Ymd-His') . '.csv';
log_activity('export', 'reports', 'Exported ' . $report['title'] . ' CSV');
csv_download($filename, $headers, $rows);
