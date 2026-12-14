<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/validation.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    json_response(['ok' => false, 'error' => 'Method not allowed.'], 405);
}

try {
    $pdo = db();

    $range = resolve_date_range(
        $_GET['preset'] ?? '30d',
        $_GET['from'] ?? null,
        $_GET['to'] ?? null
    );
    $fromDt = $range['from'] . ' 00:00:00';
    $toDt = $range['to'] . ' 23:59:59';

    $categoryId = filter_var($_GET['category_id'] ?? null, FILTER_VALIDATE_INT);
    $format = strtolower(trim((string) ($_GET['format'] ?? 'json')));

    $baseWhere = ['sm.occurred_at BETWEEN ? AND ?'];
    $baseParams = [$fromDt, $toDt];

    if ($categoryId !== false && $categoryId > 0) {
        $baseWhere[] = 'p.category_id = ?';
        $baseParams[] = $categoryId;
    }

    $whereSql = implode(' AND ', $baseWhere);

    // CSV Export Mode (sanitized against spreadsheet formula injection)
    if ($format === 'csv') {
        $csvStmt = $pdo->prepare("
            SELECT
                sm.occurred_at,
                sm.reference_no,
                p.sku,
                p.name AS product_name,
                c.name AS category_name,
                sm.quantity,
                p.unit_label,
                sm.unit_cost_at_time,
                sm.unit_price_at_time,
                sm.total_amount,
                ROUND((sm.unit_price_at_time - sm.unit_cost_at_time) * sm.quantity, 2) AS estimated_profit,
                COALESCE(u.full_name, 'Guest Reviewer') AS recorded_by,
                sm.notes
            FROM stock_movements sm
            INNER JOIN products p ON p.id = sm.product_id
            INNER JOIN categories c ON c.id = p.category_id
            LEFT JOIN users u ON u.id = sm.user_id
            WHERE {$whereSql} AND sm.movement_type = 'OUT' AND sm.reason = 'sale'
            ORDER BY sm.occurred_at DESC, sm.id DESC
        ");
        $csvStmt->execute($baseParams);
        $rows = $csvStmt->fetchAll();

        $cur = current_currency();
        $dec = $cur['decimals'];
        $filename = sprintf('crateledger-sales-%s-%s-to-%s.csv', strtolower($cur['code']), $range['from'], $range['to']);
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('X-Content-Type-Options: nosniff');

        $out = fopen('php://output', 'w');
        if ($out !== false) {
            fputcsv($out, [
                'Occurred At', 'Reference', 'SKU', 'Product', 'Category',
                'Quantity', 'Unit', 'Currency', 'Unit Cost', 'Unit Price', 'Gross Revenue',
                'Est. Profit', 'Recorded By', 'Notes'
            ]);
            foreach ($rows as $row) {
                fputcsv($out, [
                    sanitize_csv_cell($row['occurred_at']),
                    sanitize_csv_cell($row['reference_no']),
                    sanitize_csv_cell($row['sku']),
                    sanitize_csv_cell($row['product_name']),
                    sanitize_csv_cell($row['category_name']),
                    (int) $row['quantity'],
                    sanitize_csv_cell($row['unit_label']),
                    $cur['code'],
                    number_format(convert_currency($row['unit_cost_at_time']), $dec, '.', ''),
                    number_format(convert_currency($row['unit_price_at_time']), $dec, '.', ''),
                    number_format(convert_currency($row['total_amount']), $dec, '.', ''),
                    number_format(convert_currency($row['estimated_profit']), $dec, '.', ''),
                    sanitize_csv_cell($row['recorded_by']),
                    sanitize_csv_cell($row['notes']),
                ]);
            }
            fclose($out);
        }
        exit;
    }

    // 1. Sales KPIs
    $kpiStmt = $pdo->prepare("
        SELECT
            COALESCE(SUM(sm.total_amount), 0) AS gross_revenue,
            COALESCE(SUM((sm.unit_price_at_time - sm.unit_cost_at_time) * sm.quantity), 0) AS gross_profit,
            COALESCE(SUM(sm.quantity), 0) AS units_sold,
            COUNT(*) AS dispatch_count
        FROM stock_movements sm
        INNER JOIN products p ON p.id = sm.product_id
        WHERE {$whereSql} AND sm.movement_type = 'OUT' AND sm.reason = 'sale'
    ");
    $kpiStmt->execute($baseParams);
    $kpiRow = $kpiStmt->fetch() ?: [];

    $grossRevenue = round((float) ($kpiRow['gross_revenue'] ?? 0), 2);
    $grossProfit = round((float) ($kpiRow['gross_profit'] ?? 0), 2);
    $unitsSold = (int) ($kpiRow['units_sold'] ?? 0);
    $dispatchCount = (int) ($kpiRow['dispatch_count'] ?? 0);
    $avgDispatch = $dispatchCount > 0 ? round($grossRevenue / $dispatchCount, 2) : 0.0;
    $marginPct = $grossRevenue > 0 ? round(($grossProfit / $grossRevenue) * 100, 1) : 0.0;

    // 2. Daily Sales Series
    $seriesStmt = $pdo->prepare("
        SELECT
            DATE(sm.occurred_at) AS sale_date,
            COALESCE(SUM(sm.total_amount), 0) AS revenue,
            COALESCE(SUM(sm.quantity), 0) AS units,
            COUNT(*) AS dispatches
        FROM stock_movements sm
        INNER JOIN products p ON p.id = sm.product_id
        WHERE {$whereSql} AND sm.movement_type = 'OUT' AND sm.reason = 'sale'
        GROUP BY DATE(sm.occurred_at)
        ORDER BY sale_date ASC
    ");
    $seriesStmt->execute($baseParams);
    $seriesByDate = [];
    foreach ($seriesStmt->fetchAll() as $row) {
        $seriesByDate[(string) $row['sale_date']] = [
            'revenue' => round((float) $row['revenue'], 2),
            'units' => (int) $row['units'],
            'dispatches' => (int) $row['dispatches'],
        ];
    }

    // Build contiguous series (daily up to 31 days; weekly buckets for longer ranges)
    $startObj = new DateTimeImmutable($range['from']);
    $endObj = new DateTimeImmutable($range['to']);
    $daySpan = (int) $startObj->diff($endObj)->days + 1;
    $timeline = [];

    if ($daySpan <= 31) {
        for ($i = 0; $i < $daySpan; $i++) {
            $d = $startObj->modify("+{$i} days");
            $key = $d->format('Y-m-d');
            $entry = $seriesByDate[$key] ?? ['revenue' => 0.0, 'units' => 0, 'dispatches' => 0];
            $timeline[] = [
                'key' => $key,
                'label' => $d->format('M j'),
                'revenue' => $entry['revenue'],
                'units' => $entry['units'],
                'dispatches' => $entry['dispatches'],
            ];
        }
    } else {
        $buckets = [];
        for ($i = 0; $i < $daySpan; $i++) {
            $d = $startObj->modify("+{$i} days");
            $key = $d->format('Y-m-d');
            $weekStart = $d->modify('monday this week');
            $bucketKey = $weekStart->format('Y-m-d');
            if (!isset($buckets[$bucketKey])) {
                $buckets[$bucketKey] = [
                    'key' => $bucketKey,
                    'label' => 'Wk ' . $weekStart->format('M j'),
                    'revenue' => 0.0,
                    'units' => 0,
                    'dispatches' => 0,
                ];
            }
            if (isset($seriesByDate[$key])) {
                $buckets[$bucketKey]['revenue'] = round($buckets[$bucketKey]['revenue'] + $seriesByDate[$key]['revenue'], 2);
                $buckets[$bucketKey]['units'] += $seriesByDate[$key]['units'];
                $buckets[$bucketKey]['dispatches'] += $seriesByDate[$key]['dispatches'];
            }
        }
        $timeline = array_values($buckets);
    }

    // 3. Category Sales Breakdown
    $catStmt = $pdo->prepare("
        SELECT
            c.id, c.code, c.name,
            COALESCE(SUM(sm.quantity), 0) AS units_sold,
            COALESCE(SUM(sm.total_amount), 0) AS revenue,
            COALESCE(SUM((sm.unit_price_at_time - sm.unit_cost_at_time) * sm.quantity), 0) AS profit
        FROM stock_movements sm
        INNER JOIN products p ON p.id = sm.product_id
        INNER JOIN categories c ON c.id = p.category_id
        WHERE {$whereSql} AND sm.movement_type = 'OUT' AND sm.reason = 'sale'
        GROUP BY c.id
        ORDER BY revenue DESC
    ");
    $catStmt->execute($baseParams);
    $categorySales = [];
    foreach ($catStmt->fetchAll() as $row) {
        $rev = round((float) $row['revenue'], 2);
        $categorySales[] = [
            'id' => (int) $row['id'],
            'code' => (string) $row['code'],
            'name' => (string) $row['name'],
            'units_sold' => (int) $row['units_sold'],
            'revenue' => $rev,
            'profit' => round((float) $row['profit'], 2),
            'share_pct' => $grossRevenue > 0 ? round(($rev / $grossRevenue) * 100, 1) : 0.0,
        ];
    }

    // 4. Top Selling Products
    $topStmt = $pdo->prepare("
        SELECT
            p.id, p.sku, p.name, p.unit_label, p.is_active,
            c.name AS category_name,
            COALESCE(SUM(sm.quantity), 0) AS units_sold,
            COALESCE(SUM(sm.total_amount), 0) AS revenue,
            COALESCE(SUM((sm.unit_price_at_time - sm.unit_cost_at_time) * sm.quantity), 0) AS profit
        FROM stock_movements sm
        INNER JOIN products p ON p.id = sm.product_id
        INNER JOIN categories c ON c.id = p.category_id
        WHERE {$whereSql} AND sm.movement_type = 'OUT' AND sm.reason = 'sale'
        GROUP BY p.id
        ORDER BY revenue DESC, units_sold DESC
        LIMIT 10
    ");
    $topStmt->execute($baseParams);
    $topProducts = $topStmt->fetchAll();

    // 5. Stock Movement Activity Summary (IN vs OUT over same period)
    $mvSummaryStmt = $pdo->prepare("
        SELECT
            COALESCE(SUM(CASE WHEN sm.movement_type = 'IN' THEN sm.quantity ELSE 0 END), 0) AS units_in,
            COALESCE(SUM(CASE WHEN sm.movement_type = 'OUT' THEN sm.quantity ELSE 0 END), 0) AS units_out,
            COALESCE(SUM(CASE WHEN sm.movement_type = 'IN' AND sm.reason = 'restock' THEN sm.total_amount ELSE 0 END), 0) AS restock_spend,
            COALESCE(SUM(CASE WHEN sm.movement_type = 'OUT' AND sm.reason = 'damaged' THEN sm.total_amount ELSE 0 END), 0) AS damaged_loss
        FROM stock_movements sm
        INNER JOIN products p ON p.id = sm.product_id
        WHERE {$whereSql}
    ");
    $mvSummaryStmt->execute($baseParams);
    $movementSummary = $mvSummaryStmt->fetch() ?: [];

    json_response([
        'ok' => true,
        'range' => $range,
        'kpis' => [
            'gross_revenue' => $grossRevenue,
            'gross_profit' => $grossProfit,
            'margin_pct' => $marginPct,
            'units_sold' => $unitsSold,
            'dispatch_count' => $dispatchCount,
            'avg_dispatch' => $avgDispatch,
        ],
        'timeline' => $timeline,
        'category_sales' => $categorySales,
        'top_products' => $topProducts,
        'movement_summary' => $movementSummary,
    ]);
} catch (Throwable $e) {
    json_response(['ok' => false, 'error' => 'Unable to generate sales report.'], 500);
}
