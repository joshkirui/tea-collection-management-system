<?php
/**
 * Report data builder shared by the report page, CSV export and print view.
 */

if (!defined('APP_ROOT')) {
    http_response_code(404);
    exit('Not found');
}

function report_types(): array
{
    return [
        'daily'       => 'Daily collection',
        'monthly'     => 'Monthly collection',
        'farmer'      => 'Farmer statement',
        'center'      => 'Collection centre',
        'outstanding' => 'Outstanding balances',
        'deductions'  => 'Deductions',
    ];
}

function report_filters(string $type): array
{
    $filters = [
        'date' => (string) get_param('date', date('Y-m-d')),
        'month' => (string) get_param('month', date('Y-m')),
        'from' => (string) get_param('from', date('Y-m-01')),
        'to' => (string) get_param('to', date('Y-m-d')),
        'farmer_id' => (int) get_param('farmer_id'),
        'center_id' => (int) get_param('center_id'),
        'deduction_type' => (string) get_param('deduction_type'),
    ];

    if (!valid_date($filters['date'])) {
        $filters['date'] = date('Y-m-d');
    }
    if (!preg_match('/^\d{4}-\d{2}$/', $filters['month'])) {
        $filters['month'] = date('Y-m');
    }
    if (!valid_date($filters['from'])) {
        $filters['from'] = date('Y-m-01');
    }
    if (!valid_date($filters['to'])) {
        $filters['to'] = date('Y-m-d');
    }
    if ($filters['from'] > $filters['to']) {
        $swap = $filters['from'];
        $filters['from'] = $filters['to'];
        $filters['to'] = $swap;
    }
    return $filters;
}

function build_report(string $type, array $filters): array
{
    global $pdo;

    $report = [
        'type' => $type,
        'title' => report_types()[$type] ?? 'Report',
        'subtitle' => '',
        'columns' => [],
        'rows' => [],
        'totals' => [],
        'summary' => [],
        'chart' => null,
        'notes' => '',
    ];

    if ($type === 'daily') {
        $date = $filters['date'];
        $centerId = (int) $filters['center_id'];

        $sql = "SELECT c.id, c.collection_time, c.collection_date, c.quantity_kg, c.rate_per_kg, c.gross_amount, c.status,
                       f.full_name, f.farmer_code, cc.center_name,
                       COALESCE(q.grade, c.quality_grade) AS grade
                FROM tea_collections c
                JOIN farmers f ON f.id = c.farmer_id
                LEFT JOIN collection_centers cc ON cc.id = c.collection_center_id
                LEFT JOIN tea_quality q ON q.collection_id = c.id
                WHERE c.collection_date = ?";
        $params = [$date];
        if ($centerId > 0) {
            $sql .= ' AND c.collection_center_id = ?';
            $params[] = $centerId;
        }
        $sql .= ' ORDER BY c.collection_time ASC, c.id ASC';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $raw = $stmt->fetchAll();

        $totalKg = 0.0;
        $totalGross = 0.0;
        foreach ($raw as $row) {
            $totalKg += (float) $row['quantity_kg'];
            $totalGross += (float) $row['gross_amount'];
            $report['rows'][] = [
                'time' => format_time($row['collection_time']),
                'farmer' => $row['full_name'],
                'code' => $row['farmer_code'],
                'center' => $row['center_name'] ?? '—',
                'kg' => number_format((float) $row['quantity_kg'], 2),
                'rate' => number_format((float) $row['rate_per_kg'], 2),
                'gross' => number_format((float) $row['gross_amount'], 2),
                'grade' => $row['grade'] ?: '—',
                'status' => ucfirst($row['status']),
            ];
        }
        $report['columns'] = [
            'time' => 'Time', 'farmer' => 'Farmer', 'code' => 'Code', 'center' => 'Centre',
            'kg' => 'Qty (kg)', 'rate' => 'Rate', 'gross' => 'Gross value', 'grade' => 'Grade', 'status' => 'Status',
        ];
        $report['totals'] = ['farmer' => 'TOTALS', 'kg' => number_format($totalKg, 2), 'gross' => number_format($totalGross, 2)];
        $report['summary'] = [
            ['label' => 'Deliveries', 'value' => number_format(count($raw))],
            ['label' => 'Total quantity', 'value' => kg($totalKg)],
            ['label' => 'Total gross value', 'value' => money($totalGross)],
            ['label' => 'Average price / kg', 'value' => $totalKg > 0 ? money($totalGross / $totalKg) : money(0)],
        ];
        $report['subtitle'] = 'Deliveries recorded on ' . format_date($date) . ($centerId > 0 ? ' for the selected centre' : ' across all centres');
        $report['notes'] = 'All delivery statuses are included. Only accepted deliveries count towards payments.';

        // 14-day trend ending on the report date.
        $start = date('Y-m-d', strtotime($date . ' -13 days'));
        $sql = 'SELECT collection_date, COALESCE(SUM(quantity_kg),0) AS kgs FROM tea_collections WHERE collection_date BETWEEN ? AND ?';
        $params = [$start, $date];
        if ($centerId > 0) {
            $sql .= ' AND collection_center_id = ?';
            $params[] = $centerId;
        }
        $sql .= ' GROUP BY collection_date';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $map = [];
        foreach ($stmt->fetchAll() as $row) {
            $map[$row['collection_date']] = (float) $row['kgs'];
        }
        $labels = [];
        $values = [];
        for ($i = 13; $i >= 0; $i--) {
            $day = date('Y-m-d', strtotime($date . " -{$i} days"));
            $labels[] = date('d M', strtotime($day));
            $values[] = round($map[$day] ?? 0, 2);
        }
        $report['chart'] = ['labels' => $labels, 'values' => $values, 'label' => 'Green leaf (kg)', 'type' => 'line'];
    }

    if ($type === 'monthly') {
        $month = $filters['month'];
        $start = $month . '-01';
        $end = date('Y-m-t', strtotime($start));
        $centerId = (int) $filters['center_id'];

        $sql = 'SELECT collection_date, quantity_kg, gross_amount FROM tea_collections WHERE collection_date BETWEEN ? AND ?';
        $params = [$start, $end];
        if ($centerId > 0) {
            $sql .= ' AND collection_center_id = ?';
            $params[] = $centerId;
        }
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $raw = $stmt->fetchAll();

        $map = [];
        foreach ($raw as $row) {
            $key = $row['collection_date'];
            if (!isset($map[$key])) {
                $map[$key] = ['deliveries' => 0, 'kg' => 0.0, 'gross' => 0.0];
            }
            $map[$key]['deliveries']++;
            $map[$key]['kg'] += (float) $row['quantity_kg'];
            $map[$key]['gross'] += (float) $row['gross_amount'];
        }
        ksort($map);

        $totalKg = 0.0;
        $totalGross = 0.0;
        $totalDeliveries = 0;
        $chartLabels = [];
        $chartValues = [];
        foreach ($map as $day => $values) {
            $totalKg += $values['kg'];
            $totalGross += $values['gross'];
            $totalDeliveries += $values['deliveries'];
            $report['rows'][] = [
                'date' => format_date($day),
                'deliveries' => number_format($values['deliveries']),
                'kg' => number_format($values['kg'], 2),
                'gross' => number_format($values['gross'], 2),
            ];
            $chartLabels[] = date('d', strtotime($day));
            $chartValues[] = round($values['kg'], 2);
        }
        $report['columns'] = ['date' => 'Date', 'deliveries' => 'Deliveries', 'kg' => 'Quantity (kg)', 'gross' => 'Gross value'];
        $report['totals'] = ['date' => 'TOTALS', 'deliveries' => number_format($totalDeliveries), 'kg' => number_format($totalKg, 2), 'gross' => number_format($totalGross, 2)];
        $report['summary'] = [
            ['label' => 'Delivery days', 'value' => number_format(count($map))],
            ['label' => 'Deliveries', 'value' => number_format($totalDeliveries)],
            ['label' => 'Total quantity', 'value' => kg($totalKg)],
            ['label' => 'Total gross value', 'value' => money($totalGross)],
        ];
        $report['subtitle'] = month_name($month) . ($centerId > 0 ? ' · selected centre' : ' · all centres');
        $report['notes'] = 'Monthly aggregation of daily green-leaf deliveries.';
        $report['chart'] = ['labels' => $chartLabels, 'values' => $chartValues, 'label' => 'Green leaf (kg)', 'type' => 'bar'];
    }

    if ($type === 'farmer') {
        $farmerId = (int) $filters['farmer_id'];
        $from = $filters['from'];
        $to = $filters['to'];

        $stmt = $pdo->prepare('SELECT * FROM farmers WHERE id = ?');
        $stmt->execute([$farmerId]);
        $farmer = $stmt->fetch();

        if ($farmer) {
            // Opening balance before the period.
            $stmt = $pdo->prepare(
                "SELECT
                    COALESCE((SELECT SUM(gross_amount) FROM tea_collections WHERE farmer_id = ? AND status = 'accepted' AND collection_date < ?), 0) AS gross,
                    COALESCE((SELECT SUM(amount) FROM deductions WHERE farmer_id = ? AND deduction_date < ?), 0) AS deductions,
                    COALESCE((SELECT SUM(amount_paid) FROM payments WHERE farmer_id = ? AND payment_date < ?), 0) AS paid"
            );
            $stmt->execute([$farmerId, $from, $farmerId, $from, $farmerId, $from]);
            $openingRow = $stmt->fetch();
            $opening = (float) $openingRow['gross'] - (float) $openingRow['deductions'] - (float) $openingRow['paid'];

            $events = [];
            $stmt = $pdo->prepare(
                "SELECT id, collection_date AS event_date, quantity_kg, gross_amount FROM tea_collections
                 WHERE farmer_id = ? AND status = 'accepted' AND collection_date BETWEEN ? AND ?"
            );
            $stmt->execute([$farmerId, $from, $to]);
            foreach ($stmt->fetchAll() as $row) {
                $events[] = [
                    'date' => $row['event_date'],
                    'order' => 1,
                    'description' => 'Tea delivery #' . $row['id'],
                    'kg' => number_format((float) $row['quantity_kg'], 2),
                    'credit' => (float) $row['gross_amount'],
                    'debit' => 0.0,
                ];
            }

            $stmt = $pdo->prepare('SELECT * FROM deductions WHERE farmer_id = ? AND deduction_date BETWEEN ? AND ?');
            $stmt->execute([$farmerId, $from, $to]);
            foreach ($stmt->fetchAll() as $row) {
                $events[] = [
                    'date' => $row['deduction_date'],
                    'order' => 2,
                    'description' => 'Deduction — ' . (deduction_types()[$row['deduction_type']] ?? ucfirst($row['deduction_type'])) . ($row['description'] ? ' (' . $row['description'] . ')' : ''),
                    'kg' => '',
                    'credit' => 0.0,
                    'debit' => (float) $row['amount'],
                ];
            }

            $stmt = $pdo->prepare('SELECT * FROM payments WHERE farmer_id = ? AND payment_date BETWEEN ? AND ?');
            $stmt->execute([$farmerId, $from, $to]);
            foreach ($stmt->fetchAll() as $row) {
                $events[] = [
                    'date' => $row['payment_date'],
                    'order' => 3,
                    'description' => 'Payment #' . $row['id'] . ' (' . (payment_methods()[$row['method']] ?? ucfirst($row['method'])) . ')',
                    'kg' => '',
                    'credit' => 0.0,
                    'debit' => (float) $row['amount_paid'],
                ];
            }

            usort($events, function ($a, $b) {
                if ($a['date'] === $b['date']) {
                    return $a['order'] <=> $b['order'];
                }
                return strcmp($a['date'], $b['date']);
            });

            $running = $opening;
            $report['rows'][] = [
                'date' => '—',
                'description' => 'Opening balance',
                'kg' => '',
                'credit' => '',
                'debit' => '',
                'balance' => number_format($opening, 2),
            ];

            $creditTotal = 0.0;
            $debitTotal = 0.0;
            $kgTotal = 0.0;
            foreach ($events as $event) {
                $running += $event['credit'] - $event['debit'];
                $creditTotal += $event['credit'];
                $debitTotal += $event['debit'];
                if ($event['kg'] !== '') {
                    $kgTotal += (float) $event['kg'];
                }
                $report['rows'][] = [
                    'date' => format_date($event['date']),
                    'description' => $event['description'],
                    'kg' => $event['kg'],
                    'credit' => $event['credit'] > 0 ? number_format($event['credit'], 2) : '',
                    'debit' => $event['debit'] > 0 ? number_format($event['debit'], 2) : '',
                    'balance' => number_format($running, 2),
                ];
            }

            $report['columns'] = [
                'date' => 'Date', 'description' => 'Description', 'kg' => 'Qty (kg)',
                'credit' => 'Credit', 'debit' => 'Debit', 'balance' => 'Balance',
            ];
            $report['totals'] = ['description' => 'PERIOD TOTALS', 'kg' => number_format($kgTotal, 2), 'credit' => number_format($creditTotal, 2), 'debit' => number_format($debitTotal, 2), 'balance' => number_format($running, 2)];
            $report['summary'] = [
                ['label' => 'Opening balance', 'value' => money($opening)],
                ['label' => 'Accepted leaf value', 'value' => money($creditTotal)],
                ['label' => 'Deductions + payments', 'value' => money($debitTotal)],
                ['label' => 'Closing balance', 'value' => money($running)],
            ];
            $report['subtitle'] = $farmer['full_name'] . ' (' . $farmer['farmer_code'] . ') · ' . format_date($from) . ' – ' . format_date($to);
            $report['notes'] = 'Credit = accepted tea value. Debit = deductions and payments. Closing balance is the amount still owed to the farmer.';
        } else {
            $report['subtitle'] = 'Select a farmer to generate a statement.';
            $report['notes'] = 'No farmer selected.';
        }
    }

    if ($type === 'center') {
        $from = $filters['from'];
        $to = $filters['to'];
        $stmt = $pdo->prepare(
            'SELECT cc.center_code, cc.center_name, cc.location,
                    COUNT(DISTINCT c.farmer_id) AS farmers,
                    COUNT(c.id) AS deliveries,
                    COALESCE(SUM(c.quantity_kg), 0) AS kgs,
                    COALESCE(SUM(c.gross_amount), 0) AS gross
             FROM tea_collections c
             JOIN collection_centers cc ON cc.id = c.collection_center_id
             WHERE c.collection_date BETWEEN ? AND ?
             GROUP BY cc.id, cc.center_code, cc.center_name, cc.location
             ORDER BY kgs DESC'
        );
        $stmt->execute([$from, $to]);
        $raw = $stmt->fetchAll();

        $totalKg = 0.0;
        $totalGross = 0.0;
        $totalDeliveries = 0;
        $chartLabels = [];
        $chartValues = [];
        foreach ($raw as $row) {
            $totalKg += (float) $row['kgs'];
            $totalGross += (float) $row['gross'];
            $totalDeliveries += (int) $row['deliveries'];
            $report['rows'][] = [
                'code' => $row['center_code'],
                'center' => $row['center_name'],
                'location' => $row['location'] ?: '—',
                'farmers' => number_format((int) $row['farmers']),
                'deliveries' => number_format((int) $row['deliveries']),
                'kg' => number_format((float) $row['kgs'], 2),
                'gross' => number_format((float) $row['gross'], 2),
            ];
            $chartLabels[] = $row['center_name'];
            $chartValues[] = round((float) $row['kgs'], 2);
        }
        $report['columns'] = ['code' => 'Code', 'center' => 'Collection centre', 'location' => 'Location', 'farmers' => 'Farmers', 'deliveries' => 'Deliveries', 'kg' => 'Quantity (kg)', 'gross' => 'Gross value'];
        $report['totals'] = ['center' => 'TOTALS', 'farmers' => '', 'deliveries' => number_format($totalDeliveries), 'kg' => number_format($totalKg, 2), 'gross' => number_format($totalGross, 2)];
        $report['summary'] = [
            ['label' => 'Centres with activity', 'value' => number_format(count($raw))],
            ['label' => 'Deliveries', 'value' => number_format($totalDeliveries)],
            ['label' => 'Total quantity', 'value' => kg($totalKg)],
            ['label' => 'Total gross value', 'value' => money($totalGross)],
        ];
        $report['subtitle'] = format_date($from) . ' – ' . format_date($to) . ' · all collection centres';
        $report['notes'] = 'Centre performance based on recorded green-leaf deliveries.';
        $report['chart'] = ['labels' => $chartLabels, 'values' => $chartValues, 'label' => 'Green leaf (kg)', 'type' => 'bar'];
    }

    if ($type === 'outstanding') {
        $stmt = $pdo->query(
            "SELECT f.id, f.farmer_code, f.full_name, f.status,
                COALESCE((SELECT SUM(tc.quantity_kg) FROM tea_collections tc WHERE tc.farmer_id = f.id AND tc.status = 'accepted'), 0) AS kgs,
                COALESCE((SELECT SUM(tc.gross_amount) FROM tea_collections tc WHERE tc.farmer_id = f.id AND tc.status = 'accepted'), 0) AS gross,
                COALESCE((SELECT SUM(d.amount) FROM deductions d WHERE d.farmer_id = f.id), 0) AS deductions,
                COALESCE((SELECT SUM(p.amount_paid) FROM payments p WHERE p.farmer_id = f.id), 0) AS paid
             FROM farmers f
             ORDER BY f.full_name"
        );
        $raw = $stmt->fetchAll();

        $balances = [];
        foreach ($raw as $row) {
            $outstanding = (float) $row['gross'] - (float) $row['deductions'] - (float) $row['paid'];
            if ($outstanding > 0.004) {
                $balances[] = [
                    'farmer' => $row['full_name'],
                    'code' => $row['farmer_code'],
                    'status' => $row['status'],
                    'kgs' => (float) $row['kgs'],
                    'gross' => (float) $row['gross'],
                    'deductions' => (float) $row['deductions'],
                    'paid' => (float) $row['paid'],
                    'outstanding' => $outstanding,
                ];
            }
        }
        usort($balances, fn($a, $b) => $b['outstanding'] <=> $a['outstanding']);

        $totalOutstanding = 0.0;
        $totalGross = 0.0;
        foreach ($balances as $row) {
            $totalOutstanding += $row['outstanding'];
            $totalGross += $row['gross'];
            $report['rows'][] = [
                'code' => $row['code'],
                'farmer' => $row['farmer'],
                'kgs' => number_format($row['kgs'], 2),
                'gross' => number_format($row['gross'], 2),
                'deductions' => number_format($row['deductions'], 2),
                'paid' => number_format($row['paid'], 2),
                'outstanding' => number_format($row['outstanding'], 2),
            ];
        }
        $report['columns'] = ['code' => 'Code', 'farmer' => 'Farmer', 'kgs' => 'Accepted kg', 'gross' => 'Gross value', 'deductions' => 'Deductions', 'paid' => 'Paid', 'outstanding' => 'Outstanding'];
        $report['totals'] = ['farmer' => 'TOTALS', 'kgs' => '', 'gross' => number_format($totalGross, 2), 'deductions' => '', 'paid' => '', 'outstanding' => number_format($totalOutstanding, 2)];
        $report['summary'] = [
            ['label' => 'Farmers with balances', 'value' => number_format(count($balances))],
            ['label' => 'Total outstanding', 'value' => money($totalOutstanding)],
            ['label' => 'Accepted leaf value', 'value' => money($totalGross)],
        ];
        $report['subtitle'] = 'All-time farmer balances as at ' . format_date(date('Y-m-d'));
        $report['notes'] = 'Outstanding = accepted tea value − all deductions − all payments. Fully settled farmers are excluded.';
        $top = array_slice($balances, 0, 8);
        $report['chart'] = [
            'labels' => array_map(fn($r) => $r['code'], $top),
            'values' => array_map(fn($r) => round($r['outstanding'], 2), $top),
            'label' => 'Outstanding balance',
            'type' => 'bar',
        ];
    }

    if ($type === 'deductions') {
        $from = $filters['from'];
        $to = $filters['to'];
        $deductionType = $filters['deduction_type'];

        $sql = 'SELECT d.*, f.full_name, f.farmer_code, p.id AS applied_payment
                FROM deductions d
                JOIN farmers f ON f.id = d.farmer_id
                LEFT JOIN payments p ON p.id = d.payment_id
                WHERE d.deduction_date BETWEEN ? AND ?';
        $params = [$from, $to];
        if ($deductionType !== '' && isset(deduction_types()[$deductionType])) {
            $sql .= ' AND d.deduction_type = ?';
            $params[] = $deductionType;
        }
        $sql .= ' ORDER BY d.deduction_date DESC, d.id DESC';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $raw = $stmt->fetchAll();

        $total = 0.0;
        $byType = [];
        foreach ($raw as $row) {
            $amount = (float) $row['amount'];
            $total += $amount;
            $typeLabel = deduction_types()[$row['deduction_type']] ?? ucfirst($row['deduction_type']);
            $byType[$typeLabel] = ($byType[$typeLabel] ?? 0) + $amount;
            $report['rows'][] = [
                'date' => format_date($row['deduction_date']),
                'farmer' => $row['full_name'],
                'code' => $row['farmer_code'],
                'type' => $typeLabel,
                'description' => $row['description'] ?: '—',
                'amount' => number_format($amount, 2),
                'applied' => $row['applied_payment'] ? 'Yes (payment #' . $row['applied_payment'] . ')' : 'No',
            ];
        }
        $report['columns'] = ['date' => 'Date', 'farmer' => 'Farmer', 'code' => 'Code', 'type' => 'Type', 'description' => 'Description', 'amount' => 'Amount', 'applied' => 'Applied'];
        $report['totals'] = ['farmer' => 'TOTALS', 'description' => number_format(count($raw)) . ' deductions', 'amount' => number_format($total, 2)];
        $report['summary'] = [
            ['label' => 'Deductions', 'value' => number_format(count($raw))],
            ['label' => 'Total value', 'value' => money($total)],
            ['label' => 'Period', 'value' => format_date($from) . ' – ' . format_date($to)],
        ];
        $report['subtitle'] = format_date($from) . ' – ' . format_date($to);
        $report['notes'] = 'Includes deductions that are already applied to payments and those still pending.';
        arsort($byType);
        $report['chart'] = [
            'labels' => array_keys($byType),
            'values' => array_map(fn($v) => round($v, 2), array_values($byType)),
            'label' => 'Deductions',
            'type' => 'doughnut',
        ];
    }

    return $report;
}
