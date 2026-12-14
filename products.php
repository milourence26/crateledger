<?php
declare(strict_types=1);

$pageTitle = 'Products';
$activeNav = 'products';
$pageScripts = ['assets/js/products.js'];

require_once __DIR__ . '/includes/layout_top.php';

$categories = db()->query('SELECT id, name, code FROM categories ORDER BY name ASC')->fetchAll();
$initialStatus = strtolower(trim((string) ($_GET['status'] ?? '')));
if (!in_array($initialStatus, ['ok', 'alerts', 'low', 'out', 'archived'], true)) {
    $initialStatus = '';
}
?>

<div class="cl-page-header">
    <div class="cl-page-header-text">
        <h1>Products</h1>
    </div>
    <div class="cl-page-header-actions">
        <button type="button" class="btn cl-btn-subtle d-inline-flex align-items-center gap-2" id="exportProductsCsvBtn">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/>
            </svg>
            <span>Export CSV</span>
        </button>
        <a href="stock.php" class="btn cl-btn-subtle">Stock Ledger</a>
        <button type="button" class="btn cl-btn-accent d-inline-flex align-items-center gap-2" id="addProductBtn">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>
            </svg>
            <span>Add Product</span>
        </button>
    </div>
</div>

<!-- Clickable Product KPI Strip -->
<div class="row g-3 mb-3 cl-anim-in">
    <div class="col-6 col-xl-3">
        <button type="button" class="cl-kpi-card cl-kpi-action w-100 text-start" data-kpi-status="">
            <div class="cl-kpi-cell-head">
                <span class="cl-kpi-label">Active SKUs</span>
                <span class="cl-kpi-arrow" aria-hidden="true">&rarr;</span>
            </div>
            <div class="cl-kpi-value" id="prodKpiActive">—</div>
        </button>
    </div>
    <div class="col-6 col-xl-3">
        <a href="reports.php" class="cl-kpi-card cl-kpi-action text-decoration-none">
            <div class="cl-kpi-cell-head">
                <span class="cl-kpi-label">Stock Value</span>
                <span class="cl-kpi-arrow" aria-hidden="true">&rarr;</span>
            </div>
            <div class="cl-kpi-value" id="prodKpiValue">—</div>
        </a>
    </div>
    <div class="col-6 col-xl-3">
        <button type="button" class="cl-kpi-card cl-kpi-action w-100 text-start" data-kpi-status="low">
            <div class="cl-kpi-cell-head">
                <span class="cl-kpi-label">Low Stock</span>
                <span class="cl-kpi-arrow" aria-hidden="true">&rarr;</span>
            </div>
            <div class="cl-kpi-value text-warning-emphasis" id="prodKpiLow">—</div>
        </button>
    </div>
    <div class="col-6 col-xl-3">
        <button type="button" class="cl-kpi-card cl-kpi-action w-100 text-start" data-kpi-status="out">
            <div class="cl-kpi-cell-head">
                <span class="cl-kpi-label">Out of Stock</span>
                <span class="cl-kpi-arrow" aria-hidden="true">&rarr;</span>
            </div>
            <div class="cl-kpi-value text-danger" id="prodKpiOut">—</div>
        </button>
    </div>
</div>

<!-- Catalog Card -->
<section class="cl-card" aria-label="Product inventory list">
    <div class="cl-toolbar">
        <div class="row g-2">
            <div class="col-12 col-md-6 col-xl-4">
                <label for="productSearchInput" class="visually-hidden">Search products</label>
                <input type="search" id="productSearchInput" class="form-control" placeholder="Search SKU, product name, or supplier...">
            </div>
            <div class="col-12 col-sm-6 col-md-3 col-xl-3">
                <label for="productCategoryFilter" class="visually-hidden">Filter by category</label>
                <select id="productCategoryFilter" class="form-select">
                    <option value="">All Categories</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= (int) $cat['id'] ?>"><?= e($cat['name']) ?> (<?= e($cat['code']) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-sm-3 col-md-3 col-xl-2">
                <label for="productStatusFilter" class="visually-hidden">Filter by stock status</label>
                <select id="productStatusFilter" class="form-select">
                    <option value="" <?= $initialStatus === '' ? 'selected' : '' ?>>All Status</option>
                    <option value="ok" <?= $initialStatus === 'ok' ? 'selected' : '' ?>>In Stock</option>
                    <option value="alerts" <?= $initialStatus === 'alerts' ? 'selected' : '' ?>>Low &amp; Out</option>
                    <option value="low" <?= $initialStatus === 'low' ? 'selected' : '' ?>>Low Only</option>
                    <option value="out" <?= $initialStatus === 'out' ? 'selected' : '' ?>>Out of Stock</option>
                    <option value="archived" <?= $initialStatus === 'archived' ? 'selected' : '' ?>>Archived</option>
                </select>
            </div>
            <div class="col-6 col-sm-3 col-md-12 col-xl-3">
                <label for="productSortSelect" class="visually-hidden">Sort products</label>
                <select id="productSortSelect" class="form-select">
                    <option value="name_asc">Sort: Name (A–Z)</option>
                    <option value="name_desc">Sort: Name (Z–A)</option>
                    <option value="stock_asc">Sort: Lowest Stock First</option>
                    <option value="stock_desc">Sort: Highest Stock First</option>
                    <option value="price_desc">Sort: Highest Price</option>
                    <option value="updated_desc">Sort: Recently Updated</option>
                </select>
            </div>
        </div>
    </div>

    <div class="cl-table-wrap">
        <table class="cl-table">
            <thead>
                <tr>
                    <th scope="col">SKU</th>
                    <th scope="col">Product</th>
                    <th scope="col">Category</th>
                    <th scope="col" class="text-end">Cost / Price</th>
                    <th scope="col" class="text-end">Stock</th>
                    <th scope="col">Status</th>
                    <th scope="col" class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody id="productsTableBody">
                <tr>
                    <td colspan="7" class="cl-empty-state small">Loading products...</td>
                </tr>
            </tbody>
        </table>
    </div>

    <div class="px-3 py-3 border-top d-flex flex-wrap align-items-center justify-content-between gap-2 bg-white rounded-bottom">
        <div class="small text-secondary" id="productsPaginationInfo">Showing products...</div>
        <nav aria-label="Product list pagination">
            <ul class="pagination pagination-sm mb-0" id="productsPaginationNav"></ul>
        </nav>
    </div>
</section>

<!-- Add / Edit Product Modal -->
<div class="modal fade" id="productModal" tabindex="-1" aria-labelledby="productModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border">
            <form id="productForm" novalidate>
                <div class="modal-header border-bottom">
                    <h2 class="modal-title h5 fw-bold" id="productModalTitle">Add Product</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" id="productId" name="id" value="">

                    <div class="row g-3">
                        <div class="col-12 col-md-4">
                            <label for="productSku" class="form-label fw-medium">SKU <span class="text-danger">*</span></label>
                            <input type="text" class="form-control cl-mono text-uppercase" id="productSku" name="sku" maxlength="40" placeholder="HW-1200" required>
                            <div class="invalid-feedback"></div>
                        </div>
                        <div class="col-12 col-md-8">
                            <label for="productName" class="form-label fw-medium">Product Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="productName" name="name" maxlength="160" placeholder="e.g., Anodized Aluminum Laptop Riser" required>
                            <div class="invalid-feedback"></div>
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="productCategory" class="form-label fw-medium">Category <span class="text-danger">*</span></label>
                            <select class="form-select" id="productCategory" name="category_id" required>
                                <option value="">Select a category...</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= (int) $cat['id'] ?>"><?= e($cat['name']) ?> (<?= e($cat['code']) ?>)</option>
                                <?php endforeach; ?>
                            </select>
                            <div class="invalid-feedback"></div>
                        </div>
                        <div class="col-12 col-md-6">
                            <label for="productSupplier" class="form-label fw-medium">Supplier</label>
                            <input type="text" class="form-control" id="productSupplier" name="supplier_name" maxlength="120" placeholder="e.g., Northbeam Metals">
                            <div class="invalid-feedback"></div>
                        </div>

                        <div class="col-6 col-md-3">
                            <label for="productCost" class="form-label fw-medium">Unit Cost (<?= e($activeCurrency['symbol']) ?>) <span class="text-danger">*</span></label>
                            <input type="number" step="<?= $activeCurrency['decimals'] === 0 ? '1' : '0.01' ?>" min="0" class="form-control cl-num" id="productCost" name="unit_cost" placeholder="0.00" required>
                            <div class="invalid-feedback"></div>
                        </div>
                        <div class="col-6 col-md-3">
                            <label for="productPrice" class="form-label fw-medium">Selling Price (<?= e($activeCurrency['symbol']) ?>) <span class="text-danger">*</span></label>
                            <input type="number" step="<?= $activeCurrency['decimals'] === 0 ? '1' : '0.01' ?>" min="0" class="form-control cl-num" id="productPrice" name="unit_price" placeholder="0.00" required>
                            <div class="invalid-feedback"></div>
                        </div>
                        <div class="col-4 col-md-2">
                            <label for="productStock" class="form-label fw-medium">Stock <span class="text-danger">*</span></label>
                            <input type="number" step="1" min="0" class="form-control cl-num" id="productStock" name="stock_quantity" value="0" required>
                            <div class="invalid-feedback"></div>
                        </div>
                        <div class="col-4 col-md-2">
                            <label for="productReorder" class="form-label fw-medium">Reorder <span class="text-danger">*</span></label>
                            <input type="number" step="1" min="0" class="form-control cl-num" id="productReorder" name="reorder_level" value="5" required>
                            <div class="invalid-feedback"></div>
                        </div>
                        <div class="col-4 col-md-2">
                            <label for="productUnit" class="form-label fw-medium">Unit <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="productUnit" name="unit_label" maxlength="24" value="pcs" required>
                            <div class="invalid-feedback"></div>
                        </div>

                        <div class="col-12">
                            <div class="cl-stock-preview d-flex flex-wrap justify-content-between align-items-center gap-2" id="productMarginPreview">
                                <span class="text-secondary">Unit margin preview</span>
                                <strong class="cl-num">$0.00 (0%)</strong>
                            </div>
                        </div>

                        <div class="col-12">
                            <label for="productImage" class="form-label fw-medium">Product Photo <span class="text-secondary fw-normal small">(optional &middot; JPG, PNG, WebP &le; 2 MB)</span></label>
                            <div class="d-flex align-items-center gap-3 flex-wrap">
                                <div id="productImagePreviewWrap" class="flex-shrink-0">
                                    <span class="cl-top-badge" style="width:52px;height:52px;">IMG</span>
                                </div>
                                <div class="flex-grow-1" style="min-width: 200px;">
                                    <input type="file" class="form-control form-control-sm" id="productImage" name="image" accept="image/jpeg,image/png,image/webp">
                                    <input type="hidden" id="productRemoveImage" name="remove_image" value="0">
                                    <div class="invalid-feedback"></div>
                                </div>
                                <button type="button" class="btn btn-sm cl-btn-subtle d-none" id="removeProductImageBtn">Remove</button>
                            </div>
                        </div>

                        <div class="col-12">
                            <label for="productDescription" class="form-label fw-medium">Notes / Specifications</label>
                            <textarea class="form-control" id="productDescription" name="description" rows="2" maxlength="1000" placeholder="Optional dimensions, material specs, or handling notes..."></textarea>
                            <div class="invalid-feedback"></div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn cl-btn-subtle" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn cl-btn-accent" id="productSubmitBtn">Save Product</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Delete / Archive Product Confirmation Modal -->
<div class="modal fade" id="deleteProductModal" tabindex="-1" aria-labelledby="deleteProductTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border">
            <div class="modal-header border-bottom">
                <h2 class="modal-title h5 fw-bold" id="deleteProductTitle">Remove Product</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close modal"></button>
            </div>
            <div class="modal-body">
                <p class="mb-2">Remove <strong id="deleteProductName">this product</strong> from the active catalog?</p>
                <p class="small text-secondary mb-0" id="deleteProductNote"></p>
            </div>
            <div class="modal-footer border-top">
                <button type="button" class="btn cl-btn-subtle" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-danger" id="confirmDeleteProductBtn">Confirm Remove</button>
            </div>
        </div>
    </div>
</div>

<!-- Product Movement History Offcanvas Drawer -->
<div class="offcanvas offcanvas-end" tabindex="-1" id="productHistoryDrawer" aria-labelledby="productHistoryTitle" style="width: 420px; max-width: 100vw;">
    <div class="offcanvas-header border-bottom">
        <div style="min-width:0;">
            <h2 class="offcanvas-title h6 fw-bold mb-0 text-truncate" id="productHistoryTitle">Product History</h2>
            <div class="small text-secondary cl-mono" id="productHistorySku"></div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close product history"></button>
    </div>
    <div class="offcanvas-body p-0" id="productHistoryBody">
        <div class="cl-empty-state small">Select a product to inspect its stock history.</div>
    </div>
    <div class="border-top p-3 bg-light d-flex gap-2" id="productHistoryFooter">
        <a href="stock.php?mode=in" id="historyRestockLink" class="btn btn-sm cl-btn-accent flex-fill">Stock In</a>
        <a href="stock.php?mode=out" id="historyStockOutLink" class="btn btn-sm cl-btn-subtle flex-fill">Stock Out</a>
    </div>
</div>

<?php require_once __DIR__ . '/includes/layout_bottom.php'; ?>
