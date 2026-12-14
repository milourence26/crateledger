<?php
declare(strict_types=1);

$pageTitle = 'Categories';
$activeNav = 'categories';
$pageScripts = ['assets/js/categories.js'];

require_once __DIR__ . '/includes/layout_top.php';
?>

<div class="cl-page-header">
    <div class="cl-page-header-text">
        <h1>Categories</h1>
    </div>
    <div class="cl-page-header-actions">
        <button type="button" class="btn cl-btn-accent d-inline-flex align-items-center gap-2" id="addCategoryBtn">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>
            </svg>
            <span>New Category</span>
        </button>
    </div>
</div>

<!-- Category Summary Strip -->
<div class="row g-3 mb-3">
    <div class="col-12 col-sm-4">
        <div class="cl-kpi-card">
            <div class="cl-kpi-label">Categories</div>
            <div class="cl-kpi-value" id="catKpiTotal">—</div>
        </div>
    </div>
    <div class="col-12 col-sm-4">
        <div class="cl-kpi-card">
            <div class="cl-kpi-label">Active SKUs</div>
            <div class="cl-kpi-value" id="catKpiSkus">—</div>
        </div>
    </div>
    <div class="col-12 col-sm-4">
        <div class="cl-kpi-card">
            <div class="cl-kpi-label">Stock Value</div>
            <div class="cl-kpi-value" id="catKpiValue">—</div>
        </div>
    </div>
</div>

<!-- Categories Table Card -->
<section class="cl-card" aria-label="Category directory">
    <div class="cl-toolbar">
        <div class="row g-2 align-items-center">
            <div class="col-12 col-md-6 col-lg-5">
                <label for="categorySearchInput" class="visually-hidden">Search categories</label>
                <input type="search" id="categorySearchInput" class="form-control" placeholder="Search by name, code, or description...">
            </div>
            <div class="col-12 col-md-6 col-lg-7 text-md-end small text-secondary" id="categoryResultMeta">
                Loading categories...
            </div>
        </div>
    </div>

    <div class="cl-table-wrap">
        <table class="cl-table">
            <thead>
                <tr>
                    <th scope="col">Code</th>
                    <th scope="col">Category</th>
                    <th scope="col" class="text-end">Active SKUs</th>
                    <th scope="col" class="text-end">Units On Hand</th>
                    <th scope="col" class="text-end">Valuation (Cost)</th>
                    <th scope="col" class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody id="categoriesTableBody">
                <tr>
                    <td colspan="6" class="cl-empty-state small">Loading categories...</td>
                </tr>
            </tbody>
        </table>
    </div>
</section>

<!-- Create / Edit Category Modal -->
<div class="modal fade" id="categoryModal" tabindex="-1" aria-labelledby="categoryModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border">
            <form id="categoryForm" novalidate>
                <div class="modal-header border-bottom">
                    <h2 class="modal-title h5 fw-bold" id="categoryModalTitle">New Category</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" id="categoryId" name="id" value="">

                    <div class="row g-3">
                        <div class="col-12 col-sm-8">
                            <label for="categoryName" class="form-label fw-medium">Category Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="categoryName" name="name" maxlength="100" placeholder="e.g., Workspace Hardware" required>
                            <div class="invalid-feedback"></div>
                        </div>
                        <div class="col-12 col-sm-4">
                            <label for="categoryCode" class="form-label fw-medium">Code <span class="text-danger">*</span></label>
                            <input type="text" class="form-control cl-mono text-uppercase" id="categoryCode" name="code" maxlength="12" placeholder="HW" required>
                            <div class="invalid-feedback"></div>
                        </div>
                        <div class="col-12">
                            <label for="categoryDescription" class="form-label fw-medium">Description</label>
                            <textarea class="form-control" id="categoryDescription" name="description" rows="3" maxlength="255" placeholder="Brief summary of products stored in this category..."></textarea>
                            <div class="invalid-feedback"></div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn cl-btn-subtle" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn cl-btn-accent" id="categorySubmitBtn">Save Category</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Delete Category Modal -->
<div class="modal fade" id="deleteCategoryModal" tabindex="-1" aria-labelledby="deleteCategoryTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border">
            <div class="modal-header border-bottom">
                <h2 class="modal-title h5 fw-bold" id="deleteCategoryTitle">Delete Category</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close modal"></button>
            </div>
            <div class="modal-body">
                <p class="mb-2">Are you sure you want to delete <strong id="deleteCategoryName">this category</strong>?</p>
                <p class="small text-secondary mb-0" id="deleteCategoryWarning">Categories with assigned products cannot be deleted until products are reassigned.</p>
            </div>
            <div class="modal-footer border-top">
                <button type="button" class="btn cl-btn-subtle" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-danger" id="confirmDeleteCategoryBtn">Delete Category</button>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/layout_bottom.php'; ?>
