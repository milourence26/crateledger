<?php
declare(strict_types=1);

$pageTitle = 'Sales Reports';
$activeNav = 'reports';
$pageScripts = ['assets/js/reports.js'];

require_once __DIR__ . '/includes/layout_top.php';

$categories = db()->query('SELECT id, name, code FROM categories ORDER BY name ASC')->fetchAll();
?>

<div class="cl-page-header">
    <div class="cl-page-header-text">
        <h1>Sales Reports</h1>
        <p class="text-secondary small mb-0" id="reportRangeSubtitle">Last 30 days</p>
    </div>
    <div class="cl-page-header-actions cl-no-print">
        <button type="button" class="btn cl-btn-subtle d-inline-flex align-items-center gap-2" id="printReportBtn">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/>
            </svg>
            <span>Print</span>
        </button>
        <button type="button" class="btn cl-btn-accent d-inline-flex align-items-center gap-2" id="exportCsvBtn">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/>
            </svg>
            <span>Export CSV</span>
        </button>
    </div>
</div>

<!-- Report Filter Bar -->
<section class="cl-card mb-4 cl-no-print" aria-label="Report filters">
    <div class="cl-card-body py-3">
        <div class="row g-2 align-items-end">
            <div class="col-12 col-md-auto">
                <div class="form-label small fw-semibold text-secondary mb-1">Period</div>
                <div class="btn-group w-100" role="group" aria-label="Date range presets">
                    <button type="button" class="btn btn-sm cl-btn-subtle" data-preset="7d">7 Days</button>
                    <button type="button" class="btn btn-sm cl-btn-primary" data-preset="30d">30 Days</button>
                    <button type="button" class="btn btn-sm cl-btn-subtle" data-preset="90d">90 Days</button>
                </div>
            </div>
            <div class="col-6 col-md-3 col-lg-2">
                <label for="reportFromDate" class="form-label small fw-semibold text-secondary mb-1">From</label>
                <input type="date" id="reportFromDate" class="form-control form-control-sm">
            </div>
            <div class="col-6 col-md-3 col-lg-2">
                <label for="reportToDate" class="form-label small fw-semibold text-secondary mb-1">To</label>
                <input type="date" id="reportToDate" class="form-control form-control-sm">
            </div>
            <div class="col-12 col-sm-8 col-md-4 col-lg-3">
                <label for="reportCategoryFilter" class="form-label small fw-semibold text-secondary mb-1">Category</label>
                <select id="reportCategoryFilter" class="form-select form-select-sm">
                    <option value="">All Categories</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= (int) $cat['id'] ?>"><?= e($cat['name']) ?> (<?= e($cat['code']) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-12 col-sm-4 col-md-auto">
                <button type="button" class="btn btn-sm cl-btn-accent w-100" id="applyReportFilterBtn">Apply</button>
            </div>
        </div>
    </div>
</section>

<!-- Sales KPI Strip -->
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="cl-kpi-card">
            <div class="cl-kpi-label">Gross Sales Revenue</div>
            <div class="cl-kpi-value" id="repKpiRevenue">—</div>
            <div class="cl-kpi-meta cl-num" id="repKpiDispatches">— dispatches</div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="cl-kpi-card">
            <div class="cl-kpi-label">Est. Gross Profit</div>
            <div class="cl-kpi-value text-success" id="repKpiProfit">—</div>
            <div class="cl-kpi-meta cl-num" id="repKpiMargin">—% gross margin</div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="cl-kpi-card">
            <div class="cl-kpi-label">Units Sold</div>
            <div class="cl-kpi-value" id="repKpiUnits">—</div>
            <div class="cl-kpi-meta cl-num" id="repKpiInOut">IN / OUT comparison</div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="cl-kpi-card">
            <div class="cl-kpi-label">Avg Dispatch Value</div>
            <div class="cl-kpi-value" id="repKpiAvg">—</div>
            <div class="cl-kpi-meta cl-num" id="repKpiRestock">Restock spend —</div>
        </div>
    </div>
</div>

<!-- Charts Row -->
<div class="row g-4 mb-4">
    <div class="col-12 col-xl-8">
        <section class="cl-card h-100" aria-label="Sales revenue over time">
            <div class="cl-card-header">
                <h2 class="h6 fw-semibold mb-0">Sales Revenue</h2>
            </div>
            <div class="cl-card-body">
                <div class="cl-chart-box" id="revenueChartBox">
                    <div class="cl-empty-state small">Loading revenue chart...</div>
                </div>
            </div>
        </section>
    </div>

    <div class="col-12 col-xl-4">
        <section class="cl-card h-100" aria-label="Sales by category">
            <div class="cl-card-header">
                <h2 class="h6 fw-semibold mb-0">By Category</h2>
            </div>
            <div class="cl-card-body" id="categoryBreakdownBody">
                <div class="cl-empty-state small">Loading category breakdown...</div>
            </div>
        </section>
    </div>
</div>

<!-- Top Selling Products Table -->
<section class="cl-card" aria-label="Top selling products">
    <div class="cl-card-header">
        <h2 class="h6 fw-semibold mb-0">Top Selling Products</h2>
    </div>
    <div class="cl-table-wrap">
        <table class="cl-table">
            <thead>
                <tr>
                    <th scope="col">SKU</th>
                    <th scope="col">Product</th>
                    <th scope="col">Category</th>
                    <th scope="col" class="text-end">Units Sold</th>
                    <th scope="col" class="text-end">Gross Revenue</th>
                    <th scope="col" class="text-end">Est. Profit</th>
                </tr>
            </thead>
            <tbody id="topProductsBody">
                <tr>
                    <td colspan="6" class="cl-empty-state small">Loading top products...</td>
                </tr>
            </tbody>
        </table>
    </div>
</section>

<?php require_once __DIR__ . '/includes/layout_bottom.php'; ?>
