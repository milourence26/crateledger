<?php
declare(strict_types=1);

$initialType = strtoupper(trim((string) ($_GET['type'] ?? '')));
$pageTitle = $initialType === 'OUT' ? 'Stock Out' : ($initialType === 'IN' ? 'Stock In' : 'Stock Ledger');
$activeNav = $initialType === 'OUT' ? 'stock_out' : 'stock';
$pageScripts = ['assets/js/stock.js'];

require_once __DIR__ . '/includes/layout_top.php';
?>

<div class="cl-page-header">
    <div class="cl-page-header-text">
        <h1><?= e($pageTitle) ?></h1>
    </div>
    <div class="cl-page-header-actions">
        <button type="button" class="btn cl-btn-accent d-inline-flex align-items-center gap-2" id="openStockInBtn">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <line x1="12" y1="5" x2="12" y2="19"/><polyline points="19 12 12 19 5 12"/>
            </svg>
            <span>Stock In</span>
        </button>
        <button type="button" class="btn cl-btn-primary d-inline-flex align-items-center gap-2" id="openStockOutBtn">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <line x1="12" y1="19" x2="12" y2="5"/><polyline points="5 12 12 5 19 12"/>
            </svg>
            <span>Stock Out</span>
        </button>
    </div>
</div>

<!-- Clickable Stock KPI Strip -->
<div class="row g-3 mb-3 cl-anim-in">
    <div class="col-6 col-xl-3">
        <button type="button" class="cl-kpi-card cl-kpi-action w-100 text-start" data-kpi-type="IN" data-kpi-reason="">
            <div class="cl-kpi-cell-head">
                <span class="cl-kpi-label">Units In</span>
                <span class="cl-kpi-arrow" aria-hidden="true">&rarr;</span>
            </div>
            <div class="cl-kpi-value" id="stockKpiIn">—</div>
        </button>
    </div>
    <div class="col-6 col-xl-3">
        <button type="button" class="cl-kpi-card cl-kpi-action w-100 text-start" data-kpi-type="OUT" data-kpi-reason="">
            <div class="cl-kpi-cell-head">
                <span class="cl-kpi-label">Units Out</span>
                <span class="cl-kpi-arrow" aria-hidden="true">&rarr;</span>
            </div>
            <div class="cl-kpi-value" id="stockKpiOut">—</div>
        </button>
    </div>
    <div class="col-6 col-xl-3">
        <button type="button" class="cl-kpi-card cl-kpi-action w-100 text-start" data-kpi-type="OUT" data-kpi-reason="sale">
            <div class="cl-kpi-cell-head">
                <span class="cl-kpi-label">Sales Value</span>
                <span class="cl-kpi-arrow" aria-hidden="true">&rarr;</span>
            </div>
            <div class="cl-kpi-value" id="stockKpiSales">—</div>
        </button>
    </div>
    <div class="col-6 col-xl-3">
        <button type="button" class="cl-kpi-card cl-kpi-action w-100 text-start" data-kpi-type="IN" data-kpi-reason="restock">
            <div class="cl-kpi-cell-head">
                <span class="cl-kpi-label">Restock Spend</span>
                <span class="cl-kpi-arrow" aria-hidden="true">&rarr;</span>
            </div>
            <div class="cl-kpi-value" id="stockKpiRestock">—</div>
        </button>
    </div>
</div>

<!-- Movements Ledger Card -->
<section class="cl-card" aria-label="Stock movement history">
    <div class="cl-toolbar">
        <div class="row g-2">
            <div class="col-12 col-md-4 col-xl-4">
                <label for="stockSearchInput" class="visually-hidden">Search movements</label>
                <input type="search" id="stockSearchInput" class="form-control" placeholder="Search SKU, product, reference, or note...">
            </div>
            <div class="col-6 col-md-2 col-xl-2">
                <label for="stockTypeFilter" class="visually-hidden">Filter by movement type</label>
                <select id="stockTypeFilter" class="form-select">
                    <option value="">All Types</option>
                    <option value="IN" <?= $initialType === 'IN' ? 'selected' : '' ?>>Stock-In (IN)</option>
                    <option value="OUT" <?= $initialType === 'OUT' ? 'selected' : '' ?>>Stock-Out (OUT)</option>
                </select>
            </div>
            <div class="col-6 col-md-2 col-xl-2">
                <label for="stockReasonFilter" class="visually-hidden">Filter by reason</label>
                <select id="stockReasonFilter" class="form-select">
                    <option value="">All Reasons</option>
                    <option value="restock">Restock</option>
                    <option value="sale">Sale</option>
                    <option value="return">Customer Return</option>
                    <option value="damaged">Damaged</option>
                    <option value="adjustment">Adjustment</option>
                </select>
            </div>
            <div class="col-6 col-md-2 col-xl-2">
                <label for="stockFromFilter" class="visually-hidden">From date</label>
                <input type="date" id="stockFromFilter" class="form-control" aria-label="From date">
            </div>
            <div class="col-6 col-md-2 col-xl-2">
                <label for="stockToFilter" class="visually-hidden">To date</label>
                <input type="date" id="stockToFilter" class="form-control" aria-label="To date">
            </div>
        </div>
    </div>

    <div class="cl-table-wrap">
        <table class="cl-table">
            <thead>
                <tr>
                    <th scope="col">Date &amp; Time</th>
                    <th scope="col">Type</th>
                    <th scope="col">Product</th>
                    <th scope="col" class="text-end">Qty</th>
                    <th scope="col" class="text-end">Total Value</th>
                    <th scope="col">Reference &amp; Notes</th>
                    <th scope="col">Recorded By</th>
                    <th scope="col" class="text-end">Action</th>
                </tr>
            </thead>
            <tbody id="stockTableBody">
                <tr>
                    <td colspan="8" class="cl-empty-state small">Loading stock movements...</td>
                </tr>
            </tbody>
        </table>
    </div>

    <div class="px-3 py-3 border-top d-flex flex-wrap align-items-center justify-content-between gap-2 bg-white rounded-bottom">
        <div class="small text-secondary" id="stockPaginationInfo">Loading...</div>
        <nav aria-label="Stock ledger pagination">
            <ul class="pagination pagination-sm mb-0" id="stockPaginationNav"></ul>
        </nav>
    </div>
</section>

<!-- Record Stock-In / Stock-Out Modal -->
<div class="modal fade" id="stockModal" tabindex="-1" aria-labelledby="stockModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border">
            <form id="stockForm" novalidate>
                <div class="modal-header border-bottom">
                    <h2 class="modal-title h5 fw-bold" id="stockModalTitle">Record Stock Movement</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12 col-md-6">
                            <label for="mvType" class="form-label fw-medium">Movement Type <span class="text-danger">*</span></label>
                            <select id="mvType" name="movement_type" class="form-select" required>
                                <option value="IN">Stock-In (Add to inventory)</option>
                                <option value="OUT">Stock-Out (Deduct from inventory)</option>
                            </select>
                            <div class="invalid-feedback"></div>
                        </div>
                        <div class="col-12 col-md-6">
                            <label for="mvReason" class="form-label fw-medium">Reason <span class="text-danger">*</span></label>
                            <select id="mvReason" name="reason" class="form-select" required></select>
                            <div class="invalid-feedback"></div>
                        </div>

                        <div class="col-12">
                            <label for="mvProduct" class="form-label fw-medium">Product <span class="text-danger">*</span></label>
                            <select id="mvProduct" name="product_id" class="form-select" required>
                                <option value="">Select a product...</option>
                            </select>
                            <div class="invalid-feedback"></div>
                        </div>

                        <div class="col-12">
                            <div class="cl-stock-preview" id="stockBalancePreview">
                                Select a product to preview available inventory and projected balance.
                            </div>
                        </div>

                        <div class="col-6 col-md-4">
                            <label for="mvQuantity" class="form-label fw-medium">Quantity <span class="text-danger">*</span></label>
                            <input type="number" step="1" min="1" class="form-control cl-num" id="mvQuantity" name="quantity" value="1" required>
                            <div class="invalid-feedback"></div>
                        </div>
                        <div class="col-6 col-md-4">
                            <label for="mvUnitPrice" class="form-label fw-medium">Unit Price (<?= e($activeCurrency['symbol']) ?>)</label>
                            <input type="number" step="<?= $activeCurrency['decimals'] === 0 ? '1' : '0.01' ?>" min="0" class="form-control cl-num" id="mvUnitPrice" name="unit_price_at_time" placeholder="Auto">
                            <div class="invalid-feedback"></div>
                        </div>
                        <div class="col-12 col-md-4">
                            <label for="mvRef" class="form-label fw-medium">Reference #</label>
                            <input type="text" class="form-control cl-mono text-uppercase" id="mvRef" name="reference_no" maxlength="48" placeholder="Auto-generated">
                            <div class="invalid-feedback"></div>
                        </div>

                        <div class="col-12">
                            <label for="mvNotes" class="form-label fw-medium">Notes</label>
                            <input type="text" class="form-control" id="mvNotes" name="notes" maxlength="255" placeholder="Supplier invoice, customer order details, or count note...">
                            <div class="invalid-feedback"></div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn cl-btn-subtle" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn cl-btn-accent" id="stockSubmitBtn">Record Movement</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Reverse Movement Confirmation Modal -->
<div class="modal fade" id="reverseMovementModal" tabindex="-1" aria-labelledby="reverseMovementTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border">
            <div class="modal-header border-bottom">
                <h2 class="modal-title h5 fw-bold" id="reverseMovementTitle">Reverse Stock Movement</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close modal"></button>
            </div>
            <div class="modal-body">
                <p class="mb-2">Post an offsetting adjustment entry to reverse <strong id="reverseMovementLabel">this movement</strong>?</p>
                <p class="small text-secondary mb-0">The original record stays in the ledger for audit traceability while stock balance is restored atomically.</p>
            </div>
            <div class="modal-footer border-top">
                <button type="button" class="btn cl-btn-subtle" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn cl-btn-primary" id="confirmReverseBtn">Confirm Reversal</button>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/layout_bottom.php'; ?>
