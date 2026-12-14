<?php
declare(strict_types=1);

$pageTitle = 'Stock Inventory';
$activeNav = 'dashboard';
$pageScripts = ['assets/js/dashboard.js'];

require_once __DIR__ . '/includes/layout_top.php';

$pdo = db();

$inventoryStats = $pdo->query("
    SELECT
        COUNT(*) AS active_skus,
        COALESCE(SUM(stock_quantity), 0) AS total_units,
        COALESCE(SUM(stock_quantity * unit_cost), 0) AS cost_value,
        SUM(CASE WHEN stock_quantity = 0 THEN 1 ELSE 0 END) AS out_count,
        SUM(CASE WHEN stock_quantity > 0 AND stock_quantity <= reorder_level THEN 1 ELSE 0 END) AS low_count
    FROM products
    WHERE is_active = 1
")->fetch() ?: [];

$categories = $pdo->query("
    SELECT c.id, c.code, c.name,
           COUNT(CASE WHEN p.is_active = 1 THEN 1 END) AS sku_count,
           COALESCE(SUM(CASE WHEN p.is_active = 1 THEN p.stock_quantity ELSE 0 END), 0) AS units_on_hand,
           COALESCE(SUM(CASE WHEN p.is_active = 1 THEN p.stock_quantity * p.unit_cost ELSE 0 END), 0) AS cost_value
    FROM categories c
    LEFT JOIN products p ON p.category_id = c.id
    GROUP BY c.id
    ORDER BY c.id ASC
")->fetchAll();

$allProducts = $pdo->query("
    SELECT p.id, p.category_id, p.sku, p.name, p.stock_quantity, p.reorder_level, p.unit_label
    FROM products p
    WHERE p.is_active = 1
    ORDER BY p.category_id ASC, p.sku ASC
")->fetchAll();

$productsByCat = [];
foreach ($allProducts as $prod) {
    $productsByCat[(int) $prod['category_id']][] = $prod;
}

$alertItems = $pdo->query("
    SELECT p.id, p.sku, p.name, p.stock_quantity, p.reorder_level, p.unit_label
    FROM products p
    WHERE p.is_active = 1 AND p.stock_quantity <= p.reorder_level
    ORDER BY (p.stock_quantity = 0) DESC, p.stock_quantity ASC, p.name ASC
")->fetchAll();

// 14-day Stock-In vs Stock-Out series for interactive SVG dual-bar + trend chart
$mvSeriesRaw = $pdo->query("
    SELECT
        DATE(occurred_at) AS d,
        COALESCE(SUM(CASE WHEN movement_type = 'IN' THEN quantity ELSE 0 END), 0) AS in_qty,
        COALESCE(SUM(CASE WHEN movement_type = 'OUT' THEN quantity ELSE 0 END), 0) AS out_qty
    FROM stock_movements
    WHERE occurred_at >= CURDATE() - INTERVAL 13 DAY
    GROUP BY DATE(occurred_at)
    ORDER BY d ASC
")->fetchAll();

$mvMap = [];
foreach ($mvSeriesRaw as $row) {
    $mvMap[(string) $row['d']] = ['in' => (int) $row['in_qty'], 'out' => (int) $row['out_qty']];
}

$movementSeries14 = [];
$runningNet = (int) ($inventoryStats['total_units'] ?? 0);
$daysBack = [];
for ($i = 0; $i < 14; $i++) {
    $day = date('Y-m-d', strtotime("-{$i} days"));
    $inQty = $mvMap[$day]['in'] ?? 0;
    $outQty = $mvMap[$day]['out'] ?? 0;
    $daysBack[] = [
        'date' => date('M j, Y', strtotime($day)),
        'label' => date('M j', strtotime($day)),
        'in' => $inQty,
        'out' => $outQty,
        'net' => $runningNet,
    ];
    $runningNet = max(0, $runningNet - $inQty + $outQty);
}
$movementSeries14 = array_reverse($daysBack);

$topMoving = $pdo->query("
    SELECT p.id, p.sku, p.name, p.unit_label, p.image_path, c.code AS cat_code,
           COALESCE(SUM(sm.quantity), 0) AS units_moved,
           COALESCE(SUM(CASE WHEN sm.reason = 'sale' THEN sm.total_amount ELSE 0 END), 0) AS sales_rev
    FROM stock_movements sm
    INNER JOIN products p ON p.id = sm.product_id
    INNER JOIN categories c ON c.id = p.category_id
    WHERE sm.movement_type = 'OUT' AND sm.occurred_at >= NOW() - INTERVAL 30 DAY
    GROUP BY p.id
    ORDER BY units_moved DESC, sales_rev DESC
    LIMIT 5
")->fetchAll();

$activeSkus = (int) ($inventoryStats['active_skus'] ?? 0);
$totalUnits = (int) ($inventoryStats['total_units'] ?? 0);
$costValue = (float) ($inventoryStats['cost_value'] ?? 0);
$lowCount = (int) ($inventoryStats['low_count'] ?? 0);
$outCount = (int) ($inventoryStats['out_count'] ?? 0);
$alertCount = $lowCount + $outCount;

$hour = (int) date('G');
$timeGreeting = $hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening');
$displayName = $currentUser ? explode(' ', $currentUser['full_name'])[0] : 'there';
?>

<!-- Greeting & Primary Actions -->
<div class="cl-page-header">
    <div class="cl-page-header-text">
        <h1><?= e($timeGreeting) ?>, <?= e($displayName) ?></h1>
        <p class="text-secondary small mb-0">Stock overview across <?= count($categories) ?> categories</p>
    </div>
    <div class="cl-page-header-actions">
        <a href="api/reports.php?preset=30d&amp;format=csv" class="btn cl-btn-subtle d-inline-flex align-items-center gap-2">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/>
            </svg>
            <span>Export</span>
        </a>
        <a href="stock.php?mode=in" class="btn cl-btn-accent d-inline-flex align-items-center gap-2">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>
            </svg>
            <span>Add Stock</span>
        </a>
    </div>
</div>

<!-- Unified 5-Metric Clickable KPI Bar -->
<section class="cl-kpi-strip mb-4 cl-anim-in" aria-label="Key inventory metrics">
    <a href="products.php" class="cl-kpi-cell cl-kpi-link" title="View all active products">
        <div class="cl-kpi-cell-head">
            <span class="cl-kpi-cell-label">Total Products</span>
            <span class="cl-kpi-arrow" aria-hidden="true">&rarr;</span>
        </div>
        <div class="cl-kpi-cell-main">
            <span class="cl-kpi-cell-value" data-count-int="<?= $activeSkus ?>"><?= number_format($activeSkus) ?></span>
            <span class="cl-kpi-delta cl-kpi-delta-ok"><?= count($categories) ?> groups</span>
        </div>
        <div class="cl-kpi-cell-sub">Active SKUs</div>
    </a>

    <a href="stock.php" class="cl-kpi-cell cl-kpi-link" title="Open stock ledger">
        <div class="cl-kpi-cell-head">
            <span class="cl-kpi-cell-label">Total Stock</span>
            <span class="cl-kpi-arrow" aria-hidden="true">&rarr;</span>
        </div>
        <div class="cl-kpi-cell-main">
            <span class="cl-kpi-cell-value" data-count-int="<?= $totalUnits ?>"><?= number_format($totalUnits) ?></span>
        </div>
        <div class="cl-kpi-cell-sub">Units on hand</div>
    </a>

    <a href="reports.php" class="cl-kpi-cell cl-kpi-link" title="Open sales &amp; valuation reports">
        <div class="cl-kpi-cell-head">
            <span class="cl-kpi-cell-label">Stock Value</span>
            <span class="cl-kpi-arrow" aria-hidden="true">&rarr;</span>
        </div>
        <div class="cl-kpi-cell-main">
            <span class="cl-kpi-cell-value"><?= e(format_currency($costValue, null, 0)) ?></span>
        </div>
        <div class="cl-kpi-cell-sub">At cost price (<?= e($activeCurrency['code']) ?>)</div>
    </a>

    <a href="products.php?status=low" class="cl-kpi-cell cl-kpi-link" title="Filter low-stock products">
        <div class="cl-kpi-cell-head">
            <span class="cl-kpi-cell-label">Low Stock</span>
            <span class="cl-kpi-arrow" aria-hidden="true">&rarr;</span>
        </div>
        <div class="cl-kpi-cell-main">
            <span class="cl-kpi-cell-value" data-count-int="<?= $lowCount ?>"><?= $lowCount ?></span>
            <?php if ($lowCount > 0): ?>
                <span class="cl-kpi-delta cl-kpi-delta-warn">Watch</span>
            <?php endif; ?>
        </div>
        <div class="cl-kpi-cell-sub">Below reorder level</div>
    </a>

    <a href="products.php?status=out" class="cl-kpi-cell cl-kpi-link" title="Filter out-of-stock products">
        <div class="cl-kpi-cell-head">
            <span class="cl-kpi-cell-label">Out of Stock</span>
            <span class="cl-kpi-arrow" aria-hidden="true">&rarr;</span>
        </div>
        <div class="cl-kpi-cell-main">
            <span class="cl-kpi-cell-value" data-count-int="<?= $outCount ?>"><?= $outCount ?></span>
            <?php if ($outCount > 0): ?>
                <span class="cl-kpi-delta cl-kpi-delta-danger">Restock</span>
            <?php endif; ?>
        </div>
        <div class="cl-kpi-cell-sub">Need restock</div>
    </a>
</section>

<!-- Bento Row 1: Stock Overview Heatmap + Stock Alerts -->
<div class="row g-3 mb-3">
    <div class="col-12 col-xl-8">
        <section class="cl-card h-100 d-flex flex-column" aria-label="Stock overview">
            <div class="cl-card-header">
                <div>
                    <h2 class="h6 fw-semibold mb-0">Stock Overview</h2>
                    <div class="small text-secondary">Live stock levels by category</div>
                </div>
                <div class="cl-segmented" role="tablist" aria-label="Overview display mode">
                    <button type="button" class="cl-seg-btn active" data-overview-view="heatmap" role="tab" aria-selected="true">Heatmap</button>
                    <button type="button" class="cl-seg-btn" data-overview-view="list" role="tab" aria-selected="false">List</button>
                </div>
            </div>

            <!-- Heatmap Grid View -->
            <div class="cl-card-body flex-grow-1 d-flex flex-column justify-content-between gap-3" id="overviewHeatmapView">
                <div class="cl-heatmap-grid">
                    <?php foreach ($categories as $cat): ?>
                        <?php
                        $catProds = $productsByCat[(int) $cat['id']] ?? [];
                        $shortName = explode(' ', (string) $cat['name'])[0];
                        ?>
                        <div class="cl-heatmap-row">
                            <a href="products.php?category_id=<?= (int) $cat['id'] ?>" class="cl-heatmap-cat text-decoration-none" title="Filter <?= e($cat['name']) ?> products"><?= e($shortName) ?></a>
                            <div class="cl-heatmap-cells">
                                <?php foreach ($catProds as $p): ?>
                                    <?php
                                    $qty = (int) $p['stock_quantity'];
                                    $reorder = (int) $p['reorder_level'];
                                    if ($qty <= 0) {
                                        $tileClass = 'cl-heat-tile-out';
                                    } elseif ($qty <= $reorder) {
                                        $tileClass = 'cl-heat-tile-low';
                                    } elseif ($qty > max($reorder * 2, 1)) {
                                        $tileClass = 'cl-heat-tile-high';
                                    } else {
                                        $tileClass = 'cl-heat-tile-normal';
                                    }
                                    $suggested = max(($reorder * 2) - $qty, 5);
                                    $href = $qty <= $reorder
                                        ? 'stock.php?restock=' . (int) $p['id'] . '&qty=' . $suggested
                                        : 'products.php?search=' . urlencode((string) $p['sku']);
                                    ?>
                                    <a href="<?= e($href) ?>"
                                       class="cl-heat-tile <?= $tileClass ?>"
                                       data-heat-name="<?= e($p['name']) ?>"
                                       data-heat-sku="<?= e($p['sku']) ?>"
                                       data-heat-stock="<?= $qty ?> <?= e($p['unit_label']) ?>"
                                       data-heat-reorder="<?= $reorder ?>"
                                       aria-label="<?= e($p['name'] . ' (' . $p['sku'] . ') — ' . $qty . ' ' . $p['unit_label'] . ' on hand') ?>">
                                        <span class="cl-heat-tile-sku"><?= e($p['sku']) ?></span>
                                        <span class="cl-heat-tile-qty"><?= $qty ?></span>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="cl-legend-row pt-2 border-top">
                    <span><i class="cl-legend-dot" style="background: var(--cl-heat-high);"></i>Well stocked</span>
                    <span><i class="cl-legend-dot" style="background: var(--cl-heat-normal);"></i>Normal</span>
                    <span><i class="cl-legend-dot" style="background: var(--cl-heat-low);"></i>Low stock</span>
                    <span><i class="cl-legend-dot" style="background: var(--cl-heat-out);"></i>Out of stock</span>
                </div>
            </div>

            <!-- List View -->
            <div class="cl-table-wrap d-none" id="overviewListView">
                <table class="cl-table">
                    <thead>
                        <tr>
                            <th scope="col">Category</th>
                            <th scope="col" class="text-end">SKUs</th>
                            <th scope="col" class="text-end">Units</th>
                            <th scope="col" class="text-end">Stock Value</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($categories as $cat): ?>
                            <tr>
                                <td>
                                    <span class="cl-code-tag me-2"><?= e($cat['code']) ?></span>
                                    <a href="products.php?category_id=<?= (int) $cat['id'] ?>" class="fw-medium text-decoration-none"><?= e($cat['name']) ?></a>
                                </td>
                                <td class="text-end cl-num"><?= (int) $cat['sku_count'] ?></td>
                                <td class="text-end cl-num"><?= number_format((int) $cat['units_on_hand']) ?></td>
                                <td class="text-end cl-num fw-semibold"><?= e(format_currency($cat['cost_value'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    <!-- Stock Alerts Card -->
    <div class="col-12 col-xl-4">
        <section class="cl-card h-100 d-flex flex-column" aria-label="Stock alerts">
            <div class="cl-card-header border-bottom-0 pb-2">
                <div>
                    <h2 class="h6 fw-semibold mb-0">Stock Alerts</h2>
                    <div class="small text-secondary">Items needing attention</div>
                </div>
                <?php if ($alertCount > 0): ?>
                    <span class="cl-kpi-delta cl-kpi-delta-danger"><?= $alertCount ?> active</span>
                <?php endif; ?>
            </div>

            <div class="px-3 pb-3 border-bottom">
                <div class="cl-segmented" role="tablist" aria-label="Filter stock alerts">
                    <button type="button" class="cl-seg-btn active" data-alert-filter="all">All &middot; <?= $alertCount ?></button>
                    <button type="button" class="cl-seg-btn" data-alert-filter="low">Low &middot; <?= $lowCount ?></button>
                    <button type="button" class="cl-seg-btn" data-alert-filter="out">Out &middot; <?= $outCount ?></button>
                </div>
            </div>

            <div class="flex-grow-1" id="dashboardAlertsList">
                <?php if (empty($alertItems)): ?>
                    <div class="cl-empty-state small">No low-stock alerts right now.</div>
                <?php else: ?>
                    <?php foreach ($alertItems as $item): ?>
                        <?php
                        $qty = (int) $item['stock_quantity'];
                        $isOut = $qty <= 0;
                        $suggested = max(((int) $item['reorder_level'] * 2) - $qty, 5);
                        ?>
                        <div class="cl-alert-item" data-alert-kind="<?= $isOut ? 'out' : 'low' ?>">
                            <div class="d-flex align-items-center gap-2" style="min-width:0;flex:1 1 auto;">
                                <span class="cl-alert-icon-box <?= $isOut ? 'cl-alert-icon-danger' : 'cl-alert-icon-warn' ?>" aria-hidden="true">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/>
                                        <line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/>
                                    </svg>
                                </span>
                                <div style="min-width:0;">
                                    <div class="cl-cell-title small text-truncate"><?= e($item['name']) ?></div>
                                    <div class="cl-cell-sub cl-num">
                                        <?= $isOut ? 'Out of stock' : "Only {$qty} left" ?> &middot; Reorder <?= (int) $item['reorder_level'] ?>
                                    </div>
                                </div>
                            </div>
                            <a href="stock.php?restock=<?= (int) $item['id'] ?>&amp;qty=<?= $suggested ?>" class="btn btn-sm cl-btn-subtle flex-shrink-0">Restock</a>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <div class="px-3 py-2 border-top text-end">
                <a href="products.php?status=alerts" class="small fw-semibold text-decoration-none">View all alerts &rarr;</a>
            </div>
        </section>
    </div>
</div>

<!-- Bento Row 2: Inventory Movement Chart + Top Moving Products -->
<div class="row g-3">
    <div class="col-12 col-xl-8">
        <section class="cl-card h-100 d-flex flex-column" aria-label="Inventory movement chart">
            <div class="cl-card-header">
                <div>
                    <h2 class="h6 fw-semibold mb-0">Inventory Movement</h2>
                    <div class="small text-secondary">Stock in, stock out, and net stock</div>
                </div>
                <select id="movementWindowSelect" class="form-select form-select-sm" style="width: auto;" aria-label="Movement date range">
                    <option value="7" selected>Last 7 days</option>
                    <option value="14">Last 14 days</option>
                </select>
            </div>
            <div class="cl-card-body flex-grow-1">
                <div class="d-flex justify-content-center flex-wrap gap-3 small text-secondary mb-2">
                    <span><i class="cl-legend-dot" style="background: var(--cl-chart-in);"></i>Stock In</span>
                    <span><i class="cl-legend-dot" style="background: var(--cl-chart-out);"></i>Stock Out</span>
                    <span><i class="cl-legend-dot" style="background: var(--cl-chart-line); height: 2px; vertical-align: middle;"></i>Net Stock</span>
                </div>
                <div class="cl-chart-box" id="movementChartBox" data-series="<?= e(json_encode($movementSeries14)) ?>"></div>
            </div>
        </section>
    </div>

    <div class="col-12 col-xl-4">
        <section class="cl-card h-100 d-flex flex-column" aria-label="Top moving products">
            <div class="cl-card-header">
                <div>
                    <h2 class="h6 fw-semibold mb-0">Top Moving Products</h2>
                    <div class="small text-secondary">Highest outbound volume</div>
                </div>
                <a href="reports.php" class="small fw-semibold text-decoration-none">Reports</a>
            </div>
            <div class="flex-grow-1">
                <?php if (empty($topMoving)): ?>
                    <div class="cl-empty-state small">No outbound movements in the last 30 days.</div>
                <?php else: ?>
                    <?php foreach ($topMoving as $tm): ?>
                        <a href="products.php?search=<?= urlencode((string) $tm['sku']) ?>" class="cl-top-item cl-top-item-link text-decoration-none">
                            <div class="d-flex align-items-center gap-2" style="min-width:0;flex:1 1 auto;">
                                <?php if (!empty($tm['image_path'])): ?>
                                    <img src="<?= e($tm['image_path']) ?>" alt="<?= e($tm['name']) ?>" class="cl-prod-thumb" loading="lazy">
                                <?php else: ?>
                                    <span class="cl-top-badge"><?= e($tm['cat_code']) ?></span>
                                <?php endif; ?>
                                <div style="min-width:0;">
                                    <div class="cl-cell-title small text-truncate"><?= e($tm['name']) ?></div>
                                    <div class="cl-cell-sub cl-num">
                                        <span class="cl-mono"><?= e($tm['sku']) ?></span> &middot; <?= number_format((int) $tm['units_moved']) ?> <?= e($tm['unit_label']) ?>
                                    </div>
                                </div>
                            </div>
                            <span class="cl-kpi-delta cl-kpi-delta-ok"><?= e(format_currency($tm['sales_rev'], null, 0)) ?></span>
                        </a>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </section>
    </div>
</div>

<?php require_once __DIR__ . '/includes/layout_bottom.php'; ?>
