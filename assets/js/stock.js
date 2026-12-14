(function () {
    'use strict';

    const { request, escapeHtml, getCurrency, toDisplayAmount, toBaseUsd, formatCurrency, setButtonLoading, debounce } = window.CLApi;
    const { clearErrors, applyErrors, bindLiveClear } = window.CLValidation;

    const REASON_OPTIONS = {
        IN: [
            { value: 'restock', label: 'Supplier Restock' },
            { value: 'return', label: 'Customer Return' },
            { value: 'adjustment', label: 'Inventory Adjustment (+)' }
        ],
        OUT: [
            { value: 'sale', label: 'Sales Dispatch' },
            { value: 'damaged', label: 'Damaged / Write-Off' },
            { value: 'adjustment', label: 'Inventory Adjustment (-)' }
        ]
    };

    const REASON_LABELS = {
        restock: 'Restock',
        sale: 'Sale',
        return: 'Return',
        damaged: 'Damaged',
        adjustment: 'Adjustment'
    };

    let productsList = [];
    let movementsCache = [];
    let pendingReverseId = null;
    let currentPage = 1;

    const tbody = document.getElementById('stockTableBody');
    const searchInput = document.getElementById('stockSearchInput');
    const typeFilter = document.getElementById('stockTypeFilter');
    const reasonFilter = document.getElementById('stockReasonFilter');
    const fromFilter = document.getElementById('stockFromFilter');
    const toFilter = document.getElementById('stockToFilter');
    const paginationInfo = document.getElementById('stockPaginationInfo');
    const paginationNav = document.getElementById('stockPaginationNav');

    const modalEl = document.getElementById('stockModal');
    const stockModal = new window.bootstrap.Modal(modalEl);
    const form = document.getElementById('stockForm');
    const modalTitle = document.getElementById('stockModalTitle');
    const submitBtn = document.getElementById('stockSubmitBtn');
    const mvType = document.getElementById('mvType');
    const mvReason = document.getElementById('mvReason');
    const mvProduct = document.getElementById('mvProduct');
    const mvQuantity = document.getElementById('mvQuantity');
    const mvUnitPrice = document.getElementById('mvUnitPrice');
    const previewBox = document.getElementById('stockBalancePreview');
    const reverseModalEl = document.getElementById('reverseMovementModal');
    const reverseModal = reverseModalEl ? new window.bootstrap.Modal(reverseModalEl) : null;
    const reverseLabelEl = document.getElementById('reverseMovementLabel');
    const confirmReverseBtn = document.getElementById('confirmReverseBtn');

    bindLiveClear(form);

    function syncReasonOptions(type) {
        const list = REASON_OPTIONS[type] || REASON_OPTIONS.IN;
        mvReason.innerHTML = list.map((opt) => `<option value="${opt.value}">${opt.label}</option>`).join('');
        modalTitle.textContent = type === 'IN' ? 'Record Stock-In' : 'Record Stock-Out';
        submitBtn.className = type === 'IN' ? 'btn cl-btn-accent' : 'btn cl-btn-primary';
        submitBtn.textContent = type === 'IN' ? 'Record Stock-In' : 'Record Stock-Out';
    }

    function selectedProduct() {
        const id = Number(mvProduct.value);
        return productsList.find((p) => Number(p.id) === id) || null;
    }

    function updateBalancePreview() {
        const product = selectedProduct();
        if (!product) {
            previewBox.classList.remove('is-error');
            previewBox.textContent = 'Select a product to preview available inventory and projected balance.';
            return;
        }

        const current = Number(product.stock_quantity);
        const qty = parseInt(mvQuantity.value || '0', 10) || 0;
        const type = mvType.value;
        const reason = mvReason.value;
        const projected = type === 'IN' ? current + qty : current - qty;
        const unit = product.unit_label || 'pcs';
        const priceUsd = mvUnitPrice.value !== '' ? toBaseUsd(parseFloat(mvUnitPrice.value)) : Number(product.unit_price);
        const isSaleOrReturn = reason === 'sale' || reason === 'return';
        const estValueUsd = qty * (isSaleOrReturn ? (isNaN(priceUsd) ? 0 : priceUsd) : Number(product.unit_cost));

        if (projected < 0) {
            previewBox.classList.add('is-error');
            previewBox.innerHTML = `
                <strong>Insufficient stock:</strong> Only <span class="cl-num">${current} ${escapeHtml(unit)}</span> available on hand.
                Cannot dispatch <span class="cl-num">${qty} ${escapeHtml(unit)}</span>.
            `;
            return;
        }

        previewBox.classList.remove('is-error');
        const lowNote = projected <= Number(product.reorder_level)
            ? ' <span class="cl-status-tag cl-status-warn ms-2">Below Reorder</span>'
            : '';

        previewBox.innerHTML = `
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    Balance: <strong class="cl-num">${current}</strong>
                    &rarr; <strong class="cl-num">${projected} ${escapeHtml(unit)}</strong>${lowNote}
                </div>
                <div class="text-secondary small">
                    Est. ${isSaleOrReturn ? 'value' : 'cost'}: <strong class="text-dark cl-num">${formatCurrency(estValueUsd)}</strong>
                </div>
            </div>
        `;
    }

    async function loadProductsDropdown() {
        try {
            const res = await request('api/products.php?all=1');
            productsList = res.products || [];
            const prevVal = mvProduct.value;
            mvProduct.innerHTML = '<option value="">Select a product...</option>' + productsList.map((p) => (
                `<option value="${Number(p.id)}">[${escapeHtml(p.sku)}] ${escapeHtml(p.name)} — ${Number(p.stock_quantity)} ${escapeHtml(p.unit_label)} on hand</option>`
            )).join('');
            if (prevVal) mvProduct.value = prevVal;
        } catch (err) {
            window.CLToast.show('Could not load products for stock form.', 'danger');
        }
    }

    async function loadMovements(page = 1) {
        currentPage = page;
        const params = new URLSearchParams({
            action: 'movements',
            page: String(page),
            per_page: '12'
        });
        if (searchInput.value.trim()) params.set('search', searchInput.value.trim());
        if (typeFilter.value) params.set('type', typeFilter.value);
        if (reasonFilter.value) params.set('reason', reasonFilter.value);
        if (fromFilter.value) params.set('from', fromFilter.value);
        if (toFilter.value) params.set('to', toFilter.value);

        try {
            const res = await request(`api/stock.php?${params.toString()}`);
            movementsCache = res.movements || [];
            renderSummary(res.summary || {});
            renderTable(movementsCache);
            renderPagination(res.pagination || { page: 1, total: 0, total_pages: 1, per_page: 12 });
            if (window.CLLayout && typeof res.low_stock_count !== 'undefined') {
                window.CLLayout.updateAlertBadge(res.low_stock_count);
            }
        } catch (err) {
            tbody.innerHTML = `<tr><td colspan="7" class="cl-empty-state text-danger small">${escapeHtml(err.message)}</td></tr>`;
            window.CLToast.show(err.message || 'Failed to load stock movements.', 'danger');
        }
    }

    function renderSummary(s) {
        document.getElementById('stockKpiIn').textContent = Number(s.total_in_units || 0).toLocaleString();
        document.getElementById('stockKpiOut').textContent = Number(s.total_out_units || 0).toLocaleString();
        document.getElementById('stockKpiSales').textContent = formatCurrency(s.sales_value || 0);
        document.getElementById('stockKpiRestock').textContent = formatCurrency(s.restock_cost || 0);
    }

    function formatOccurred(dt) {
        if (!dt) return '—';
        const d = new Date(dt.replace(' ', 'T'));
        if (isNaN(d.getTime())) return dt;
        return d.toLocaleString('en-US', {
            month: 'short',
            day: 'numeric',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit'
        });
    }

    function renderTable(rows) {
        if (rows.length === 0) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="8" class="cl-empty-state">
                        <div class="fw-semibold text-dark mb-1">No stock movements found</div>
                        <p class="small mb-0">Adjust your date or type filters, or record a new stock entry.</p>
                    </td>
                </tr>
            `;
            return;
        }

        const reversedRefs = new Set(rows.map((r) => r.reference_no || '').filter((ref) => ref.startsWith('REV-')));

        tbody.innerHTML = rows.map((m) => {
            const isIn = m.movement_type === 'IN';
            const tagClass = isIn ? 'cl-status-ok' : 'cl-status-danger';
            const sign = isIn ? '+' : '-';
            const isReversal = (m.reference_no || '').startsWith('REV-');
            const alreadyReversed = reversedRefs.has(`REV-${m.id}`);
            const actionCell = isReversal
                ? '<span class="small text-secondary">Reversal</span>'
                : (alreadyReversed
                    ? '<span class="small text-secondary">Reversed</span>'
                    : `<button type="button" class="btn btn-sm cl-btn-subtle" data-reverse-mv="${Number(m.id)}">Reverse</button>`);
            return `
                <tr>
                    <td class="text-nowrap small text-secondary cl-num">${escapeHtml(formatOccurred(m.occurred_at))}</td>
                    <td>
                        <div class="d-flex flex-column align-items-start gap-1">
                            <span class="cl-status-tag ${tagClass}">Stock-${escapeHtml(m.movement_type)}</span>
                            <span class="small text-secondary">${escapeHtml(REASON_LABELS[m.reason] || m.reason)}</span>
                        </div>
                    </td>
                    <td>
                        <div class="cl-cell-title">${escapeHtml(m.product_name)}</div>
                        <div class="cl-cell-sub"><span class="cl-mono">${escapeHtml(m.sku)}</span> &middot; ${escapeHtml(m.category_name)}</div>
                    </td>
                    <td class="text-end cl-num fw-semibold ${isIn ? 'text-success' : 'text-danger'}">
                        ${sign}${Number(m.quantity).toLocaleString()} <span class="text-secondary fw-normal small">${escapeHtml(m.unit_label)}</span>
                    </td>
                    <td class="text-end cl-num fw-medium">${formatCurrency(m.total_amount)}</td>
                    <td>
                        ${m.reference_no ? `<span class="cl-code-tag mb-1">${escapeHtml(m.reference_no)}</span>` : ''}
                        ${m.notes ? `<div class="cl-cell-sub">${escapeHtml(m.notes)}</div>` : '<div class="cl-cell-sub">—</div>'}
                    </td>
                    <td class="small text-secondary">${escapeHtml(m.recorded_by)}</td>
                    <td class="text-end text-nowrap">${actionCell}</td>
                </tr>
            `;
        }).join('');
    }

    function renderPagination(pg) {
        const total = Number(pg.total || 0);
        const start = total === 0 ? 0 : (pg.page - 1) * pg.per_page + 1;
        const end = Math.min(total, pg.page * pg.per_page);
        paginationInfo.textContent = `Showing ${start}–${end} of ${total} movements`;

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

    function openMovementModal(type = 'IN', preselectProductId = null, prefillQty = null) {
        clearErrors(form);
        form.reset();
        mvType.value = type;
        syncReasonOptions(type);
        if (preselectProductId) {
            mvProduct.value = String(preselectProductId);
            const p = selectedProduct();
            const cur = getCurrency();
            if (p) mvUnitPrice.value = toDisplayAmount(p.unit_price).toFixed(Number(cur.decimals ?? 2));
        }
        mvQuantity.value = prefillQty && Number(prefillQty) > 0 ? String(prefillQty) : '1';
        updateBalancePreview();
        stockModal.show();
    }

    mvType.addEventListener('change', () => {
        syncReasonOptions(mvType.value);
        updateBalancePreview();
    });
    mvReason.addEventListener('change', updateBalancePreview);
    mvProduct.addEventListener('change', () => {
        const p = selectedProduct();
        const cur = getCurrency();
        if (p) mvUnitPrice.value = toDisplayAmount(p.unit_price).toFixed(Number(cur.decimals ?? 2));
        updateBalancePreview();
    });
    mvQuantity.addEventListener('input', updateBalancePreview);
    mvUnitPrice.addEventListener('input', updateBalancePreview);

    document.getElementById('openStockInBtn').addEventListener('click', () => openMovementModal('IN'));
    document.getElementById('openStockOutBtn').addEventListener('click', () => openMovementModal('OUT'));

    searchInput.addEventListener('input', debounce(() => loadMovements(1), 220));
    typeFilter.addEventListener('change', () => loadMovements(1));
    reasonFilter.addEventListener('change', () => loadMovements(1));
    fromFilter.addEventListener('change', () => loadMovements(1));
    toFilter.addEventListener('change', () => loadMovements(1));

    // Clickable KPI cards filter the stock ledger live
    document.querySelectorAll('[data-kpi-type]').forEach((btn) => {
        btn.addEventListener('click', () => {
            typeFilter.value = btn.getAttribute('data-kpi-type') || '';
            reasonFilter.value = btn.getAttribute('data-kpi-reason') || '';
            loadMovements(1);
        });
    });

    paginationNav.addEventListener('click', (ev) => {
        const btn = ev.target.closest('[data-page]');
        if (!btn) return;
        const page = Number(btn.getAttribute('data-page'));
        if (page > 0) loadMovements(page);
    });

    tbody.addEventListener('click', (ev) => {
        const revBtn = ev.target.closest('[data-reverse-mv]');
        if (!revBtn || !reverseModal) return;
        const id = Number(revBtn.getAttribute('data-reverse-mv'));
        const mv = movementsCache.find((x) => Number(x.id) === id);
        if (!mv) return;
        pendingReverseId = id;
        const opp = mv.movement_type === 'IN' ? `deduct ${mv.quantity}` : `restore ${mv.quantity}`;
        reverseLabelEl.textContent = `${mv.reference_no || '#' + id} (${mv.sku} — will ${opp} ${mv.unit_label})`;
        reverseModal.show();
    });

    if (confirmReverseBtn) {
        confirmReverseBtn.addEventListener('click', async () => {
            if (!pendingReverseId) return;
            setButtonLoading(confirmReverseBtn, true, 'Reversing...');
            try {
                const res = await request('api/stock.php?action=reverse', {
                    method: 'POST',
                    body: { id: pendingReverseId, action: 'reverse' }
                });
                reverseModal.hide();
                window.CLToast.show(res.message || 'Movement reversed.', 'success');
                await Promise.all([loadProductsDropdown(), loadMovements(currentPage)]);
            } catch (err) {
                reverseModal.hide();
                window.CLToast.show(err.message || 'Unable to reverse movement.', 'warning');
            } finally {
                pendingReverseId = null;
                setButtonLoading(confirmReverseBtn, false);
            }
        });
    }

    form.addEventListener('submit', async (ev) => {
        ev.preventDefault();
        clearErrors(form);

        const payload = {
            movement_type: mvType.value,
            reason: mvReason.value,
            product_id: mvProduct.value,
            quantity: mvQuantity.value,
            unit_price_at_time: mvUnitPrice.value !== '' ? toBaseUsd(parseFloat(mvUnitPrice.value)).toFixed(2) : '',
            reference_no: form.reference_no.value.trim(),
            notes: form.notes.value.trim()
        };

        const clientErrors = {};
        if (!payload.product_id) clientErrors.product_id = 'Select a product.';
        const qtyInt = Number(payload.quantity);
        if (!Number.isInteger(qtyInt) || qtyInt < 1) {
            clientErrors.quantity = 'Enter a whole quantity of at least 1.';
        } else {
            const p = selectedProduct();
            if (p && payload.movement_type === 'OUT' && qtyInt > Number(p.stock_quantity)) {
                clientErrors.quantity = `Cannot dispatch ${qtyInt} ${p.unit_label}; only ${p.stock_quantity} available.`;
            }
        }
        if (Object.keys(clientErrors).length > 0) {
            applyErrors(form, clientErrors);
            return;
        }

        setButtonLoading(submitBtn, true, 'Recording...');
        try {
            const res = await request('api/stock.php', {
                method: 'POST',
                body: payload
            });
            stockModal.hide();
            window.CLToast.show(res.message || 'Stock movement recorded.', 'success');
            if (res.low_stock_triggered) {
                setTimeout(() => {
                    window.CLToast.show('Low-stock alert triggered for this product.', 'warning', 4500);
                }, 400);
            }
            await Promise.all([loadProductsDropdown(), loadMovements(1)]);
        } catch (err) {
            if (err.errors) applyErrors(form, err.errors);
            window.CLToast.show(err.message || 'Could not record stock movement.', 'danger');
        } finally {
            setButtonLoading(submitBtn, false);
        }
    });

    async function init() {
        await Promise.all([loadProductsDropdown(), loadMovements(1)]);
        const params = new URLSearchParams(window.location.search);
        const restockId = params.get('restock');
        const qty = params.get('qty');
        const mode = (params.get('mode') || '').toLowerCase();
        const prodId = params.get('product_id');
        if (restockId) {
            openMovementModal('IN', restockId, qty || 10);
        } else if (mode === 'in') {
            openMovementModal('IN', prodId || null);
        } else if (mode === 'out') {
            openMovementModal('OUT', prodId || null);
        }
    }

    init();
})();
