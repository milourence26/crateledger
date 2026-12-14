(function () {
    'use strict';

    const { request, escapeHtml, getCurrency, toDisplayAmount, toBaseUsd, formatCurrency, setButtonLoading, debounce } = window.CLApi;
    const { clearErrors, applyErrors, bindLiveClear } = window.CLValidation;

    let currentPage = 1;
    let productsCache = [];
    let pendingDeleteId = null;

    const tbody = document.getElementById('productsTableBody');
    const searchInput = document.getElementById('productSearchInput');
    const categoryFilter = document.getElementById('productCategoryFilter');
    const statusFilter = document.getElementById('productStatusFilter');
    const sortSelect = document.getElementById('productSortSelect');
    const paginationInfo = document.getElementById('productsPaginationInfo');
    const paginationNav = document.getElementById('productsPaginationNav');

    const modalEl = document.getElementById('productModal');
    const productModal = new window.bootstrap.Modal(modalEl);
    const form = document.getElementById('productForm');
    const modalTitle = document.getElementById('productModalTitle');
    const submitBtn = document.getElementById('productSubmitBtn');
    const marginPreview = document.getElementById('productMarginPreview');
    const imageInput = document.getElementById('productImage');
    const imagePreviewWrap = document.getElementById('productImagePreviewWrap');
    const removeImageInput = document.getElementById('productRemoveImage');
    const removeImageBtn = document.getElementById('removeProductImageBtn');
    let previewObjectUrl = null;

    const deleteModalEl = document.getElementById('deleteProductModal');
    const deleteModal = new window.bootstrap.Modal(deleteModalEl);
    const deleteNameEl = document.getElementById('deleteProductName');
    const deleteNoteEl = document.getElementById('deleteProductNote');
    const confirmDeleteBtn = document.getElementById('confirmDeleteProductBtn');

    const historyDrawerEl = document.getElementById('productHistoryDrawer');
    const historyDrawer = historyDrawerEl ? new window.bootstrap.Offcanvas(historyDrawerEl) : null;
    const historyTitleEl = document.getElementById('productHistoryTitle');
    const historySkuEl = document.getElementById('productHistorySku');
    const historyBodyEl = document.getElementById('productHistoryBody');
    const historyRestockLink = document.getElementById('historyRestockLink');
    const historyStockOutLink = document.getElementById('historyStockOutLink');

    bindLiveClear(form);

    function updateMarginPreview() {
        const cur = getCurrency();
        const cost = parseFloat(form.unit_cost.value || '0') || 0;
        const price = parseFloat(form.unit_price.value || '0') || 0;
        const profitDisplay = price - cost;
        const pct = price > 0 ? ((profitDisplay / price) * 100).toFixed(1) : '0.0';
        const isNegative = profitDisplay < 0;
        const formattedProfit = formatCurrency(toBaseUsd(profitDisplay));
        marginPreview.classList.toggle('is-error', isNegative);
        marginPreview.innerHTML = `
            <span class="${isNegative ? '' : 'text-secondary'}">Unit margin preview (${escapeHtml(cur.code)})</span>
            <strong class="cl-num">${formattedProfit} (${pct}%)</strong>
        `;
    }

    form.unit_cost.addEventListener('input', updateMarginPreview);
    form.unit_price.addEventListener('input', updateMarginPreview);

    function renderThumbHtml(imagePath, categoryCode, altText, large = false) {
        if (imagePath) {
            const cls = large ? 'cl-prod-thumb-lg' : 'cl-prod-thumb';
            return `<img src="${escapeHtml(imagePath)}" alt="${escapeHtml(altText)}" class="${cls}" loading="lazy">`;
        }
        const style = large ? ' style="width:52px;height:52px;"' : '';
        return `<span class="cl-top-badge"${style} aria-hidden="true">${escapeHtml(categoryCode || 'SKU')}</span>`;
    }

    function setModalImagePreview(src, fallbackLabel = 'IMG') {
        if (previewObjectUrl) {
            URL.revokeObjectURL(previewObjectUrl);
            previewObjectUrl = null;
        }
        if (src) {
            imagePreviewWrap.innerHTML = `<img src="${escapeHtml(src)}" alt="Product preview" class="cl-prod-thumb-lg">`;
            removeImageBtn.classList.remove('d-none');
        } else {
            imagePreviewWrap.innerHTML = `<span class="cl-top-badge" style="width:52px;height:52px;">${escapeHtml(fallbackLabel)}</span>`;
            removeImageBtn.classList.add('d-none');
        }
    }

    if (imageInput) {
        imageInput.addEventListener('change', () => {
            const file = imageInput.files && imageInput.files[0];
            if (!file) return;
            if (file.size > 2 * 1024 * 1024) {
                window.CLValidation.applyErrors(form, { image: 'Product image must be under 2 MB.' });
                imageInput.value = '';
                return;
            }
            window.CLValidation.clearFieldError(imageInput);
            removeImageInput.value = '0';
            if (previewObjectUrl) URL.revokeObjectURL(previewObjectUrl);
            previewObjectUrl = URL.createObjectURL(file);
            imagePreviewWrap.innerHTML = `<img src="${previewObjectUrl}" alt="Selected product photo" class="cl-prod-thumb-lg">`;
            removeImageBtn.classList.remove('d-none');
        });
    }

    if (removeImageBtn) {
        removeImageBtn.addEventListener('click', () => {
            imageInput.value = '';
            removeImageInput.value = '1';
            setModalImagePreview('', 'IMG');
        });
    }

    function getStatusTag(qty, reorder) {
        const q = Number(qty);
        const r = Number(reorder);
        if (q <= 0) {
            return '<span class="cl-status-tag cl-status-danger">Out of Stock</span>';
        }
        if (q <= r) {
            return '<span class="cl-status-tag cl-status-warn">Low Stock</span>';
        }
        return '<span class="cl-status-tag cl-status-ok">In Stock</span>';
    }

    async function loadProducts(page = 1) {
        currentPage = page;
        const params = new URLSearchParams({
            page: String(page),
            per_page: '10',
            sort: sortSelect.value
        });
        if (searchInput.value.trim()) params.set('search', searchInput.value.trim());
        if (categoryFilter.value) params.set('category_id', categoryFilter.value);
        if (statusFilter.value) params.set('status', statusFilter.value);

        try {
            const res = await request(`api/products.php?${params.toString()}`);
            productsCache = res.products || [];
            renderSummary(res.summary || {});
            renderTable(productsCache);
            renderPagination(res.pagination || { page: 1, total: 0, total_pages: 1, per_page: 10 });
            if (window.CLLayout && typeof res.low_stock_count !== 'undefined') {
                window.CLLayout.updateAlertBadge(res.low_stock_count);
            }
        } catch (err) {
            tbody.innerHTML = `<tr><td colspan="7" class="cl-empty-state text-danger small">${escapeHtml(err.message)}</td></tr>`;
            window.CLToast.show(err.message || 'Failed to load products.', 'danger');
        }
    }

    function renderSummary(s) {
        document.getElementById('prodKpiActive').textContent = String(Number(s.total_active || 0));
        document.getElementById('prodKpiValue').textContent = formatCurrency(s.inventory_value || 0);
        document.getElementById('prodKpiLow').textContent = String(Number(s.low_count || 0));
        document.getElementById('prodKpiOut').textContent = String(Number(s.out_count || 0));
    }

    function renderTable(rows) {
        if (rows.length === 0) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="7" class="cl-empty-state">
                        <div class="fw-semibold text-dark mb-1">No matching products</div>
                        <p class="small mb-0">Clear your filters or add a new SKU to the catalog.</p>
                    </td>
                </tr>
            `;
            return;
        }

        tbody.innerHTML = rows.map((p) => {
            const isArchived = Number(p.is_active ?? 1) === 0;
            const suggested = Math.max(Number(p.reorder_level) * 2 - Number(p.stock_quantity), 5);
            const statusHtml = isArchived
                ? '<span class="cl-status-tag cl-status-neutral">Archived</span>'
                : getStatusTag(p.stock_quantity, p.reorder_level);
            const actionsHtml = isArchived
                ? `
                    <div class="d-inline-flex gap-1">
                        <button type="button" class="btn btn-sm cl-btn-subtle" data-history-prod="${Number(p.id)}">History</button>
                        <button type="button" class="btn btn-sm cl-btn-accent" data-restore-prod="${Number(p.id)}">Restore</button>
                    </div>
                `
                : `
                    <div class="d-inline-flex gap-1">
                        <button type="button" class="btn btn-sm cl-btn-subtle" data-history-prod="${Number(p.id)}" title="View stock history">History</button>
                        <a href="stock.php?restock=${Number(p.id)}&qty=${suggested}" class="btn btn-sm cl-btn-subtle" title="Record stock-in">Restock</a>
                        <button type="button" class="btn btn-sm cl-btn-subtle" data-edit-prod="${Number(p.id)}">Edit</button>
                        <button type="button" class="btn btn-sm btn-outline-danger" data-delete-prod="${Number(p.id)}">Delete</button>
                    </div>
                `;
            return `
                <tr>
                    <td><span class="cl-code-tag">${escapeHtml(p.sku)}</span></td>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            ${renderThumbHtml(p.image_path, p.category_code, p.name, false)}
                            <div style="min-width:0;">
                                <button type="button" class="btn btn-link p-0 text-start text-decoration-none cl-cell-title" data-history-prod="${Number(p.id)}">${escapeHtml(p.name)}</button>
                                <div class="cl-cell-sub">${p.supplier_name ? escapeHtml(p.supplier_name) : 'No supplier listed'}</div>
                            </div>
                        </div>
                    </td>
                    <td>
                        <span class="small fw-medium">${escapeHtml(p.category_name)}</span>
                    </td>
                    <td class="text-end cl-num">
                        <div class="fw-semibold">${formatCurrency(p.unit_price)}</div>
                        <div class="cl-cell-sub">Cost ${formatCurrency(p.unit_cost)}</div>
                    </td>
                    <td class="text-end cl-num">
                        <div class="fw-semibold">${Number(p.stock_quantity).toLocaleString()} <span class="text-secondary fw-normal small">${escapeHtml(p.unit_label)}</span></div>
                        <div class="cl-cell-sub">Reorder &le; ${Number(p.reorder_level)}</div>
                    </td>
                    <td>${statusHtml}</td>
                    <td class="text-end text-nowrap">${actionsHtml}</td>
                </tr>
            `;
        }).join('');
    }

    function renderPagination(pg) {
        const total = Number(pg.total || 0);
        const start = total === 0 ? 0 : (pg.page - 1) * pg.per_page + 1;
        const end = Math.min(total, pg.page * pg.per_page);
        paginationInfo.textContent = `Showing ${start}–${end} of ${total} products`;

        if (pg.total_pages <= 1) {
            paginationNav.innerHTML = '';
            return;
        }

        let html = `
            <li class="page-item ${pg.page <= 1 ? 'disabled' : ''}">
                <button class="page-link" type="button" data-page="${pg.page - 1}" aria-label="Previous page">&laquo;</button>
            </li>
        `;
        for (let i = 1; i <= pg.total_pages; i++) {
            html += `
                <li class="page-item ${i === pg.page ? 'active' : ''}">
                    <button class="page-link" type="button" data-page="${i}">${i}</button>
                </li>
            `;
        }
        html += `
            <li class="page-item ${pg.page >= pg.total_pages ? 'disabled' : ''}">
                <button class="page-link" type="button" data-page="${pg.page + 1}" aria-label="Next page">&raquo;</button>
            </li>
        `;
        paginationNav.innerHTML = html;
    }

    function openCreateModal() {
        clearErrors(form);
        form.reset();
        form.id.value = '';
        form.unit_label.value = 'pcs';
        form.stock_quantity.value = '0';
        form.reorder_level.value = '5';
        removeImageInput.value = '0';
        setModalImagePreview('', 'IMG');
        modalTitle.textContent = 'Add Product';
        submitBtn.textContent = 'Create Product';
        updateMarginPreview();
        productModal.show();
    }

    function openEditModal(id) {
        const p = productsCache.find((item) => Number(item.id) === Number(id));
        if (!p) return;
        clearErrors(form);
        form.id.value = String(p.id);
        form.sku.value = p.sku || '';
        form.name.value = p.name || '';
        form.category_id.value = String(p.category_id || '');
        form.supplier_name.value = p.supplier_name || '';
        const cur = getCurrency();
        form.unit_cost.value = toDisplayAmount(p.unit_cost).toFixed(Number(cur.decimals ?? 2));
        form.unit_price.value = toDisplayAmount(p.unit_price).toFixed(Number(cur.decimals ?? 2));
        form.stock_quantity.value = String(p.stock_quantity);
        form.reorder_level.value = String(p.reorder_level);
        form.unit_label.value = p.unit_label || 'pcs';
        form.description.value = p.description || '';
        imageInput.value = '';
        removeImageInput.value = '0';
        setModalImagePreview(p.image_path || '', p.category_code || 'IMG');
        modalTitle.textContent = 'Edit Product';
        submitBtn.textContent = 'Save Changes';
        updateMarginPreview();
        productModal.show();
    }

    function openDeleteModal(id) {
        const p = productsCache.find((item) => Number(item.id) === Number(id));
        if (!p) return;
        pendingDeleteId = Number(p.id);
        deleteNameEl.textContent = `${p.name} (${p.sku})`;
        const mvCount = Number(p.movement_count || 0);
        if (mvCount > 0) {
            deleteNoteEl.textContent = `This product has ${mvCount} stock/sales movement record(s). Removing it will safely archive it from the catalog while keeping historical sales reports accurate.`;
            confirmDeleteBtn.textContent = 'Archive Product';
        } else {
            deleteNoteEl.textContent = 'This product has no recorded stock movements and will be permanently deleted.';
            confirmDeleteBtn.textContent = 'Delete Product';
        }
        deleteModal.show();
    }

    function validateClient(payload) {
        const errors = {};
        if (!payload.sku || !/^[A-Z0-9_-]{2,40}$/.test(payload.sku)) {
            errors.sku = 'Use 2–40 uppercase letters, digits, hyphens, or underscores.';
        }
        if (!payload.name || payload.name.length < 2) {
            errors.name = 'Product name must be at least 2 characters.';
        }
        if (!payload.category_id || Number(payload.category_id) <= 0) {
            errors.category_id = 'Select a category.';
        }
        if (payload.unit_cost === '' || isNaN(Number(payload.unit_cost)) || Number(payload.unit_cost) < 0) {
            errors.unit_cost = 'Enter a valid non-negative cost.';
        }
        if (payload.unit_price === '' || isNaN(Number(payload.unit_price)) || Number(payload.unit_price) < 0) {
            errors.unit_price = 'Enter a valid non-negative price.';
        }
        if (payload.stock_quantity === '' || !Number.isInteger(Number(payload.stock_quantity)) || Number(payload.stock_quantity) < 0) {
            errors.stock_quantity = 'Enter a whole number (0 or higher).';
        }
        if (payload.reorder_level === '' || !Number.isInteger(Number(payload.reorder_level)) || Number(payload.reorder_level) < 0) {
            errors.reorder_level = 'Enter a whole number (0 or higher).';
        }
        if (!payload.unit_label) {
            errors.unit_label = 'Unit label is required.';
        }
        return errors;
    }

    document.getElementById('addProductBtn').addEventListener('click', openCreateModal);
    const exportCsvBtn = document.getElementById('exportProductsCsvBtn');
    if (exportCsvBtn) {
        exportCsvBtn.addEventListener('click', () => {
            const params = new URLSearchParams({ format: 'csv', sort: sortSelect.value });
            if (searchInput.value.trim()) params.set('search', searchInput.value.trim());
            if (categoryFilter.value) params.set('category_id', categoryFilter.value);
            if (statusFilter.value) params.set('status', statusFilter.value);
            window.location.href = `api/products.php?${params.toString()}`;
            window.CLToast.show('Downloading inventory stock sheet CSV...', 'info');
        });
    }
    searchInput.addEventListener('input', debounce(() => loadProducts(1), 220));
    categoryFilter.addEventListener('change', () => loadProducts(1));
    statusFilter.addEventListener('change', () => loadProducts(1));
    sortSelect.addEventListener('change', () => loadProducts(1));

    // Clickable KPI tiles filter the catalog live
    document.querySelectorAll('[data-kpi-status]').forEach((btn) => {
        btn.addEventListener('click', () => {
            statusFilter.value = btn.getAttribute('data-kpi-status') || '';
            loadProducts(1);
        });
    });

    paginationNav.addEventListener('click', (ev) => {
        const btn = ev.target.closest('[data-page]');
        if (!btn) return;
        const page = Number(btn.getAttribute('data-page'));
        if (page > 0) loadProducts(page);
    });

    async function openHistoryDrawer(id) {
        const p = productsCache.find((item) => Number(item.id) === Number(id));
        if (!p || !historyDrawer) return;
        const suggested = Math.max(Number(p.reorder_level) * 2 - Number(p.stock_quantity), 5);
        historyTitleEl.textContent = p.name;
        historySkuEl.textContent = `${p.sku} · ${p.category_name}`;
        historyRestockLink.href = `stock.php?restock=${Number(p.id)}&qty=${suggested}`;
        historyStockOutLink.href = `stock.php?mode=out&product_id=${Number(p.id)}`;
        historyBodyEl.innerHTML = '<div class="cl-empty-state small">Loading movement history...</div>';
        historyDrawer.show();

        try {
            const res = await request(`api/stock.php?action=movements&product_id=${Number(p.id)}&per_page=25`);
            const rows = res.movements || [];
            const margin = Number(p.unit_price) - Number(p.unit_cost);
            const summaryHtml = `
                <div class="p-3 border-bottom" style="background: var(--cl-sidebar-bg);">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        ${renderThumbHtml(p.image_path, p.category_code, p.name, true)}
                        <div style="min-width:0;">
                            <div class="fw-semibold small text-truncate">${escapeHtml(p.name)}</div>
                            <div class="cl-cell-sub">${p.supplier_name ? escapeHtml(p.supplier_name) : escapeHtml(p.category_name)}</div>
                        </div>
                    </div>
                    <div class="row g-2 small">
                        <div class="col-6">
                            <div class="text-secondary">On Hand</div>
                            <div class="fw-bold cl-num">${Number(p.stock_quantity)} ${escapeHtml(p.unit_label)}</div>
                        </div>
                        <div class="col-6">
                            <div class="text-secondary">Reorder At</div>
                            <div class="fw-bold cl-num">${Number(p.reorder_level)} ${escapeHtml(p.unit_label)}</div>
                        </div>
                        <div class="col-6">
                            <div class="text-secondary">Price / Cost</div>
                            <div class="fw-semibold cl-num">${formatCurrency(p.unit_price)} / ${formatCurrency(p.unit_cost)}</div>
                        </div>
                        <div class="col-6">
                            <div class="text-secondary">Unit Margin</div>
                            <div class="fw-semibold cl-num text-success">${formatCurrency(margin)}</div>
                        </div>
                    </div>
                </div>
            `;

            if (rows.length === 0) {
                historyBodyEl.innerHTML = summaryHtml + '<div class="cl-empty-state small">No stock movements recorded yet for this product.</div>';
                return;
            }

            const listHtml = rows.map((m) => {
                const isIn = m.movement_type === 'IN';
                const sign = isIn ? '+' : '-';
                const tagClass = isIn ? 'cl-status-ok' : 'cl-status-danger';
                return `
                    <div class="cl-alert-item">
                        <div style="min-width:0;flex:1 1 auto;">
                            <div class="d-flex align-items-center gap-2 mb-1">
                                <span class="cl-status-tag ${tagClass}">${escapeHtml(m.movement_type)}</span>
                                <span class="small fw-semibold text-capitalize">${escapeHtml(m.reason)}</span>
                                ${m.reference_no ? `<span class="cl-code-tag">${escapeHtml(m.reference_no)}</span>` : ''}
                            </div>
                            <div class="small text-secondary">${escapeHtml(m.notes || '—')}</div>
                            <div class="cl-cell-sub cl-num mt-1">${escapeHtml(m.occurred_at)} &middot; ${escapeHtml(m.recorded_by)}</div>
                        </div>
                        <div class="text-end flex-shrink-0 cl-num">
                            <div class="fw-bold ${isIn ? 'text-success' : 'text-danger'}">${sign}${Number(m.quantity)}</div>
                            <div class="small text-secondary">${formatCurrency(m.total_amount)}</div>
                        </div>
                    </div>
                `;
            }).join('');

            historyBodyEl.innerHTML = summaryHtml + listHtml;
        } catch (err) {
            historyBodyEl.innerHTML = `<div class="cl-empty-state text-danger small">${escapeHtml(err.message)}</div>`;
        }
    }

    tbody.addEventListener('click', async (ev) => {
        const restoreBtn = ev.target.closest('[data-restore-prod]');
        if (restoreBtn) {
            const id = Number(restoreBtn.getAttribute('data-restore-prod'));
            setButtonLoading(restoreBtn, true, 'Restoring...');
            try {
                const res = await request('api/products.php?action=restore', {
                    method: 'POST',
                    body: { id, action: 'restore' }
                });
                window.CLToast.show(res.message || 'Product restored.', 'success');
                await loadProducts(currentPage);
            } catch (err) {
                window.CLToast.show(err.message || 'Could not restore product.', 'danger');
                setButtonLoading(restoreBtn, false);
            }
            return;
        }
        const histBtn = ev.target.closest('[data-history-prod]');
        if (histBtn) {
            openHistoryDrawer(histBtn.getAttribute('data-history-prod'));
            return;
        }
        const editBtn = ev.target.closest('[data-edit-prod]');
        if (editBtn) {
            openEditModal(editBtn.getAttribute('data-edit-prod'));
            return;
        }
        const delBtn = ev.target.closest('[data-delete-prod]');
        if (delBtn) {
            openDeleteModal(delBtn.getAttribute('data-delete-prod'));
        }
    });

    form.addEventListener('submit', async (ev) => {
        ev.preventDefault();
        clearErrors(form);

        const id = form.id.value.trim();
        const payload = {
            sku: form.sku.value.trim().toUpperCase(),
            name: form.name.value.trim(),
            category_id: form.category_id.value,
            supplier_name: form.supplier_name.value.trim(),
            unit_cost: form.unit_cost.value,
            unit_price: form.unit_price.value,
            stock_quantity: form.stock_quantity.value,
            reorder_level: form.reorder_level.value,
            unit_label: form.unit_label.value.trim(),
            description: form.description.value.trim()
        };

        const clientErrors = validateClient(payload);
        if (Object.keys(clientErrors).length > 0) {
            applyErrors(form, clientErrors);
            return;
        }

        const formData = new FormData();
        const basePayload = Object.assign({}, payload, {
            unit_cost: toBaseUsd(payload.unit_cost).toFixed(2),
            unit_price: toBaseUsd(payload.unit_price).toFixed(2)
        });
        Object.entries(basePayload).forEach(([k, v]) => formData.append(k, String(v)));
        formData.append('remove_image', removeImageInput.value || '0');
        if (id) {
            formData.append('id', id);
            formData.append('_method', 'PUT');
        }
        if (imageInput && imageInput.files && imageInput.files[0]) {
            formData.append('image', imageInput.files[0]);
        }

        setButtonLoading(submitBtn, true, id ? 'Saving...' : 'Creating...');
        try {
            const res = await request('api/products.php', {
                method: 'POST',
                body: formData
            });
            productModal.hide();
            window.CLToast.show(res.message || 'Product saved.', 'success');
            await loadProducts(id ? currentPage : 1);
        } catch (err) {
            if (err.errors) applyErrors(form, err.errors);
            window.CLToast.show(err.message || 'Could not save product.', 'danger');
        } finally {
            setButtonLoading(submitBtn, false);
        }
    });

    confirmDeleteBtn.addEventListener('click', async () => {
        if (!pendingDeleteId) return;
        setButtonLoading(confirmDeleteBtn, true, 'Removing...');
        try {
            const res = await request(`api/products.php?id=${pendingDeleteId}`, {
                method: 'DELETE',
                body: { id: pendingDeleteId }
            });
            deleteModal.hide();
            window.CLToast.show(res.message || 'Product removed.', 'success');
            await loadProducts(currentPage);
        } catch (err) {
            deleteModal.hide();
            window.CLToast.show(err.message || 'Could not remove product.', 'danger');
        } finally {
            pendingDeleteId = null;
            setButtonLoading(confirmDeleteBtn, false);
        }
    });

    // Support direct ?new=1, ?search=..., or ?category_id=... shortcuts
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.get('search')) {
        searchInput.value = urlParams.get('search');
    }
    if (urlParams.get('category_id')) {
        categoryFilter.value = urlParams.get('category_id');
    }
    if (urlParams.get('new') === '1') {
        openCreateModal();
    }

    loadProducts(1);
})();
