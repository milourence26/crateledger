(function () {
    'use strict';

    const { request, escapeHtml, formatCurrency, formatCompactCurrency } = window.CLApi;

    let currentPreset = '30d';

    const fromInput = document.getElementById('reportFromDate');
    const toInput = document.getElementById('reportToDate');
    const categoryFilter = document.getElementById('reportCategoryFilter');
    const applyBtn = document.getElementById('applyReportFilterBtn');
    const exportCsvBtn = document.getElementById('exportCsvBtn');
    const printBtn = document.getElementById('printReportBtn');
    const subtitleEl = document.getElementById('reportRangeSubtitle');
    const chartBox = document.getElementById('revenueChartBox');
    const catBody = document.getElementById('categoryBreakdownBody');
    const topBody = document.getElementById('topProductsBody');
    const presetButtons = Array.from(document.querySelectorAll('[data-preset]'));

    function updatePresetUi(activePreset) {
        presetButtons.forEach((btn) => {
            const isActive = btn.getAttribute('data-preset') === activePreset;
            btn.classList.toggle('cl-btn-primary', isActive);
            btn.classList.toggle('cl-btn-subtle', !isActive);
        });
    }

    function buildQueryParams() {
        const params = new URLSearchParams({ preset: currentPreset });
        if (currentPreset === 'custom') {
            if (fromInput.value) params.set('from', fromInput.value);
            if (toInput.value) params.set('to', toInput.value);
        }
        if (categoryFilter.value) {
            params.set('category_id', categoryFilter.value);
        }
        return params;
    }

    async function loadReport() {
        const params = buildQueryParams();
        try {
            const res = await request(`api/reports.php?${params.toString()}`);
            if (res.range) {
                fromInput.value = res.range.from;
                toInput.value = res.range.to;
                subtitleEl.textContent = `Showing sales dispatches from ${res.range.from} to ${res.range.to}.`;
            }
            renderKpis(res.kpis || {}, res.movement_summary || {});
            renderRevenueChart(res.timeline || []);
            renderCategoryBreakdown(res.category_sales || []);
            renderTopProducts(res.top_products || []);
        } catch (err) {
            window.CLToast.show(err.message || 'Failed to load sales report.', 'danger');
        }
    }

    function renderKpis(kpis, mv) {
        document.getElementById('repKpiRevenue').textContent = formatCurrency(kpis.gross_revenue || 0);
        document.getElementById('repKpiDispatches').textContent = `${Number(kpis.dispatch_count || 0)} sales dispatches`;
        document.getElementById('repKpiProfit').textContent = formatCurrency(kpis.gross_profit || 0);
        document.getElementById('repKpiMargin').textContent = `${Number(kpis.margin_pct || 0).toFixed(1)}% gross margin`;
        document.getElementById('repKpiUnits').textContent = Number(kpis.units_sold || 0).toLocaleString();
        document.getElementById('repKpiInOut').textContent = `Period IN: ${Number(mv.units_in || 0).toLocaleString()} · OUT: ${Number(mv.units_out || 0).toLocaleString()}`;
        document.getElementById('repKpiAvg').textContent = formatCurrency(kpis.avg_dispatch || 0);
        document.getElementById('repKpiRestock').textContent = `Restock spend ${formatCurrency(mv.restock_spend || 0)}`;
    }

    function renderRevenueChart(series) {
        if (!series || series.length === 0) {
            chartBox.innerHTML = '<div class="cl-empty-state small">No sales activity recorded in this period.</div>';
            return;
        }

        const maxRev = Math.max(...series.map((d) => Number(d.revenue || 0)), 100);
        const yMax = Math.ceil(maxRev / 100) * 100;

        const W = 720;
        const H = 260;
        const padL = 58;
        const padR = 14;
        const padT = 18;
        const padB = 34;
        const plotW = W - padL - padR;
        const plotH = H - padT - padB;

        const step = plotW / series.length;
        const barW = Math.max(6, Math.min(34, step * 0.64));
        const labelEvery = series.length > 14 ? Math.ceil(series.length / 7) : (series.length > 8 ? 2 : 1);

        const yTicks = [0, 0.25, 0.5, 0.75, 1];
        const gridSvg = yTicks.map((t) => {
            const val = Math.round(yMax * t);
            const y = padT + plotH - (plotH * t);
            return `
                <line x1="${padL}" y1="${y.toFixed(1)}" x2="${W - padR}" y2="${y.toFixed(1)}" stroke="var(--cl-chart-grid)" stroke-width="1" ${t > 0 ? 'stroke-dasharray="4 4"' : ''}/>
                <text x="${padL - 8}" y="${(y + 4).toFixed(1)}" text-anchor="end" font-size="11" fill="var(--cl-chart-axis)" font-family="IBM Plex Mono, monospace">${escapeHtml(formatCompactCurrency(val))}</text>
            `;
        }).join('');

        const barsSvg = series.map((item, idx) => {
            const rev = Number(item.revenue || 0);
            const h = Math.max(rev > 0 ? 4 : 0, (rev / yMax) * plotH);
            const x = padL + idx * step + (step - barW) / 2;
            const y = padT + plotH - h;
            const showLabel = (idx % labelEvery === 0) || (idx === series.length - 1);
            const cx = x + barW / 2;

            return `
                <g>
                    <rect class="cl-chart-bar"
                          tabindex="0"
                          role="img"
                          aria-label="${escapeHtml(item.label)}: ${formatCurrency(rev)}, ${Number(item.units)} units"
                          x="${x.toFixed(1)}"
                          y="${y.toFixed(1)}"
                          width="${barW.toFixed(1)}"
                          height="${h.toFixed(1)}"
                          rx="4"
                          fill="url(#clRepBarGrad)"
                          data-label="${escapeHtml(item.label)}"
                          data-rev="${rev}"
                          data-units="${Number(item.units)}"
                          data-dispatches="${Number(item.dispatches)}"/>
                    ${showLabel ? `<text x="${cx.toFixed(1)}" y="${H - 10}" text-anchor="middle" font-size="11" fill="var(--cl-chart-axis)">${escapeHtml(item.label)}</text>` : ''}
                </g>
            `;
        }).join('');

        chartBox.innerHTML = `
            <div class="cl-chart-tooltip" id="clChartTooltip" aria-hidden="true"></div>
            <svg class="cl-chart-svg" viewBox="0 0 ${W} ${H}" role="img" aria-label="Sales revenue bar chart">
                <defs>
                    <linearGradient id="clRepBarGrad" x1="0" y1="0" x2="0" y2="1">
                        <stop offset="0%" stop-color="var(--cl-chart-bar-top)"/>
                        <stop offset="100%" stop-color="var(--cl-chart-bar-bot)"/>
                    </linearGradient>
                </defs>
                ${gridSvg}
                ${barsSvg}
            </svg>
        `;

        const tooltip = document.getElementById('clChartTooltip');
        const showTip = (target) => {
            const boxRect = chartBox.getBoundingClientRect();
            const barRect = target.getBoundingClientRect();
            const label = target.getAttribute('data-label') || '';
            const rev = Number(target.getAttribute('data-rev') || 0);
            const units = Number(target.getAttribute('data-units') || 0);
            const dispatches = Number(target.getAttribute('data-dispatches') || 0);

            tooltip.innerHTML = `
                <div class="fw-semibold">${escapeHtml(label)}</div>
                <div class="cl-num">${formatCurrency(rev)} &middot; ${units} units (${dispatches})</div>
            `;
            tooltip.style.left = `${(barRect.left - boxRect.left) + (barRect.width / 2)}px`;
            tooltip.style.top = `${Math.max(12, barRect.top - boxRect.top)}px`;
            tooltip.classList.add('is-visible');
        };
        const hideTip = () => tooltip.classList.remove('is-visible');

        chartBox.querySelectorAll('.cl-chart-bar').forEach((bar) => {
            bar.addEventListener('mouseenter', () => showTip(bar));
            bar.addEventListener('focus', () => showTip(bar));
            bar.addEventListener('mouseleave', hideTip);
            bar.addEventListener('blur', hideTip);
        });
    }

    function renderCategoryBreakdown(rows) {
        if (!rows || rows.length === 0) {
            catBody.innerHTML = '<div class="cl-empty-state small">No category sales in this date range.</div>';
            return;
        }

        catBody.innerHTML = rows.map((c) => `
            <div class="mb-3">
                <div class="d-flex justify-content-between align-items-baseline gap-2 mb-1">
                    <div class="small fw-semibold text-dark" style="min-width:0;overflow-wrap:anywhere;">
                        <span class="cl-code-tag me-1">${escapeHtml(c.code)}</span> ${escapeHtml(c.name)}
                    </div>
                    <div class="small cl-num fw-semibold text-nowrap">${formatCurrency(c.revenue)}</div>
                </div>
                <div class="cl-cat-bar-track mb-1">
                    <div class="cl-cat-bar-fill" style="width: ${Math.max(3, Number(c.share_pct || 0))}%"></div>
                </div>
                <div class="d-flex justify-content-between small text-secondary cl-num">
                    <span>${Number(c.units_sold).toLocaleString()} units</span>
                    <span>${Number(c.share_pct || 0).toFixed(1)}% share</span>
                </div>
            </div>
        `).join('');
    }

    function renderTopProducts(rows) {
        if (!rows || rows.length === 0) {
            topBody.innerHTML = '<tr><td colspan="6" class="cl-empty-state small">No product sales found in this period.</td></tr>';
            return;
        }

        topBody.innerHTML = rows.map((p) => `
            <tr>
                <td><span class="cl-code-tag">${escapeHtml(p.sku)}</span></td>
                <td>
                    <div class="cl-cell-title">
                        ${escapeHtml(p.name)}
                        ${Number(p.is_active) === 0 ? '<span class="cl-status-tag cl-status-neutral ms-1">Archived</span>' : ''}
                    </div>
                </td>
                <td class="small text-secondary">${escapeHtml(p.category_name)}</td>
                <td class="text-end cl-num fw-medium">${Number(p.units_sold).toLocaleString()} <span class="text-secondary small">${escapeHtml(p.unit_label)}</span></td>
                <td class="text-end cl-num fw-semibold">${formatCurrency(p.revenue)}</td>
                <td class="text-end cl-num text-success fw-medium">${formatCurrency(p.profit)}</td>
            </tr>
        `).join('');
    }

    presetButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            currentPreset = btn.getAttribute('data-preset') || '30d';
            updatePresetUi(currentPreset);
            loadReport();
        });
    });

    fromInput.addEventListener('change', () => {
        currentPreset = 'custom';
        updatePresetUi('');
    });
    toInput.addEventListener('change', () => {
        currentPreset = 'custom';
        updatePresetUi('');
    });

    applyBtn.addEventListener('click', loadReport);
    categoryFilter.addEventListener('change', loadReport);

    exportCsvBtn.addEventListener('click', () => {
        const params = buildQueryParams();
        params.set('format', 'csv');
        window.location.href = `api/reports.php?${params.toString()}`;
        window.CLToast.show('Downloading sales CSV export...', 'info');
    });

    printBtn.addEventListener('click', () => window.print());

    loadReport();
})();
