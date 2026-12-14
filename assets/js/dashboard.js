(function () {
    'use strict';

    const { escapeHtml } = window.CLApi;

    // 1. Stock Overview Heatmap / List toggle
    const overviewBtns = document.querySelectorAll('[data-overview-view]');
    const heatmapView = document.getElementById('overviewHeatmapView');
    const listView = document.getElementById('overviewListView');

    overviewBtns.forEach((btn) => {
        btn.addEventListener('click', () => {
            const view = btn.getAttribute('data-overview-view');
            overviewBtns.forEach((b) => {
                const active = b === btn;
                b.classList.toggle('active', active);
                b.setAttribute('aria-selected', active ? 'true' : 'false');
            });
            if (heatmapView && listView) {
                heatmapView.classList.toggle('d-none', view !== 'heatmap');
                listView.classList.toggle('d-none', view !== 'list');
            }
        });
    });

    // 2. Stock Alerts filter tabs (All / Low / Out) with clean 4-row cap per tab
    const alertFilterBtns = document.querySelectorAll('[data-alert-filter]');
    const alertRows = Array.from(document.querySelectorAll('#dashboardAlertsList [data-alert-kind]'));

    function applyAlertFilter(filter) {
        let shown = 0;
        alertRows.forEach((row) => {
            const kind = row.getAttribute('data-alert-kind');
            const matches = filter === 'all' || kind === filter;
            const visible = matches && shown < 4;
            row.classList.toggle('d-none', !visible);
            if (visible) shown++;
        });
    }

    alertFilterBtns.forEach((btn) => {
        btn.addEventListener('click', () => {
            const filter = btn.getAttribute('data-alert-filter');
            alertFilterBtns.forEach((b) => b.classList.toggle('active', b === btn));
            applyAlertFilter(filter);
        });
    });
    applyAlertFilter('all');

    // 3. Inventory Movement Dual-Bar + Net Line SVG Chart
    const chartBox = document.getElementById('movementChartBox');
    const windowSelect = document.getElementById('movementWindowSelect');
    let fullSeries = [];

    if (chartBox && chartBox.dataset.series) {
        try {
            fullSeries = JSON.parse(chartBox.dataset.series) || [];
        } catch (e) {
            fullSeries = [];
        }
    }

    function renderMovementChart(daysCount) {
        if (!chartBox) return;
        const data = fullSeries.slice(-daysCount);
        if (data.length === 0) {
            chartBox.innerHTML = '<div class="cl-empty-state small">No recent movements.</div>';
            return;
        }

        const W = 680;
        const H = 235;
        const padL = 42;
        const padR = 16;
        const padT = 18;
        const padB = 30;
        const plotW = W - padL - padR;
        const plotH = H - padT - padB;

        const maxBar = Math.max(...data.map((d) => Math.max(Number(d.in || 0), Number(d.out || 0))), 10);
        const yBarMax = Math.ceil(maxBar / 10) * 10;

        const netValues = data.map((d) => Number(d.net || 0));
        const minNet = Math.min(...netValues);
        const maxNet = Math.max(...netValues, minNet + 10);

        const ticks = [0, 0.25, 0.5, 0.75, 1];
        const gridSvg = ticks.map((t) => {
            const y = padT + plotH - (plotH * t);
            const val = Math.round(yBarMax * t);
            return `
                <line x1="${padL}" y1="${y.toFixed(1)}" x2="${W - padR}" y2="${y.toFixed(1)}" stroke="var(--cl-chart-grid)" stroke-width="1"/>
                <text x="${padL - 8}" y="${(y + 4).toFixed(1)}" text-anchor="end" font-size="10.5" fill="var(--cl-chart-axis)" font-family="IBM Plex Mono, monospace">${val}</text>
            `;
        }).join('');

        const step = plotW / data.length;
        const barW = Math.max(7, Math.min(20, step * 0.28));
        const barGap = 4;
        const labelEvery = data.length > 9 ? 2 : 1;

        const linePoints = [];
        const groupsSvg = data.map((item, idx) => {
            const cx = padL + idx * step + step / 2;
            const inQty = Number(item.in || 0);
            const outQty = Number(item.out || 0);
            const netQty = Number(item.net || 0);

            const inH = inQty > 0 ? Math.max(4, (inQty / yBarMax) * plotH) : 2;
            const outH = outQty > 0 ? Math.max(4, (outQty / yBarMax) * plotH) : 2;

            const inX = cx - barW - (barGap / 2);
            const outX = cx + (barGap / 2);
            const inY = padT + plotH - inH;
            const outY = padT + plotH - outH;

            // Place net-stock trend line in upper 65% of chart for clear visual separation
            const normNet = (netQty - minNet) / Math.max(1, maxNet - minNet);
            const netY = padT + (plotH * 0.42) - (normNet * plotH * 0.30);
            linePoints.push({ x: cx, y: netY, item });

            const showLabel = (idx % labelEvery === 0) || (idx === data.length - 1);

            return `
                <g class="cl-mv-col" tabindex="0"
                   role="img"
                   aria-label="${escapeHtml(item.date)}: Stock In ${inQty}, Stock Out ${outQty}, Net Stock ${netQty}"
                   data-date="${escapeHtml(item.date)}"
                   data-in="${inQty}"
                   data-out="${outQty}"
                   data-net="${netQty}">
                    <rect class="cl-chart-bar" x="${inX.toFixed(1)}" y="${inY.toFixed(1)}" width="${barW.toFixed(1)}" height="${inH.toFixed(1)}" rx="3" fill="${inQty > 0 ? 'var(--cl-chart-in)' : 'var(--cl-chart-empty)'}"/>
                    <rect class="cl-chart-bar" x="${outX.toFixed(1)}" y="${outY.toFixed(1)}" width="${barW.toFixed(1)}" height="${outH.toFixed(1)}" rx="3" fill="${outQty > 0 ? 'var(--cl-chart-out)' : 'var(--cl-chart-empty)'}"/>
                    ${showLabel ? `<text x="${cx.toFixed(1)}" y="${H - 8}" text-anchor="middle" font-size="10.5" fill="var(--cl-chart-axis)">${escapeHtml(item.label)}</text>` : ''}
                </g>
            `;
        }).join('');

        const polylinePts = linePoints.map((p) => `${p.x.toFixed(1)},${p.y.toFixed(1)}`).join(' ');
        const dotsSvg = linePoints.map((p) => `
            <circle cx="${p.x.toFixed(1)}" cy="${p.y.toFixed(1)}" r="3.5" fill="var(--cl-surface)" stroke="var(--cl-chart-line)" stroke-width="2" pointer-events="none"/>
        `).join('');

        chartBox.innerHTML = `
            <div class="cl-chart-tooltip" id="clMvTooltip" aria-hidden="true"></div>
            <svg class="cl-chart-svg" viewBox="0 0 ${W} ${H}" role="img" aria-label="Inventory stock in, stock out, and net stock chart">
                ${gridSvg}
                ${groupsSvg}
                <polyline fill="none" stroke="var(--cl-chart-line)" stroke-width="1.8" points="${polylinePts}" pointer-events="none"/>
                ${dotsSvg}
            </svg>
        `;

        const tooltip = document.getElementById('clMvTooltip');
        const showTip = (col) => {
            const boxRect = chartBox.getBoundingClientRect();
            const colRect = col.getBoundingClientRect();
            tooltip.innerHTML = `
                <div class="fw-semibold mb-1">${escapeHtml(col.getAttribute('data-date'))}</div>
                <div class="d-flex justify-content-between gap-3 cl-num"><span><i class="cl-legend-dot" style="background:var(--cl-chart-in);"></i>Stock In</span><strong>${Number(col.getAttribute('data-in')).toLocaleString()}</strong></div>
                <div class="d-flex justify-content-between gap-3 cl-num"><span><i class="cl-legend-dot" style="background:var(--cl-chart-out);"></i>Stock Out</span><strong>${Number(col.getAttribute('data-out')).toLocaleString()}</strong></div>
                <div class="d-flex justify-content-between gap-3 cl-num border-top mt-1 pt-1"><span>Net Stock</span><strong>${Number(col.getAttribute('data-net')).toLocaleString()}</strong></div>
            `;
            const left = Math.min(Math.max(85, (colRect.left - boxRect.left) + (colRect.width / 2)), boxRect.width - 85);
            tooltip.style.left = `${left}px`;
            tooltip.style.top = `${Math.max(8, colRect.top - boxRect.top + 16)}px`;
            tooltip.classList.add('is-visible');
        };
        const hideTip = () => tooltip.classList.remove('is-visible');

        chartBox.querySelectorAll('.cl-mv-col').forEach((col) => {
            col.addEventListener('mouseenter', () => showTip(col));
            col.addEventListener('focus', () => showTip(col));
            col.addEventListener('mouseleave', hideTip);
            col.addEventListener('blur', hideTip);
        });
    }

    if (windowSelect) {
        windowSelect.addEventListener('change', () => renderMovementChart(Number(windowSelect.value) || 7));
    }
    renderMovementChart(7);

    // 4. Instant floating tooltip for Stock Overview Heatmap tiles
    const heatTiles = document.querySelectorAll('.cl-heat-tile[data-heat-name]');
    if (heatTiles.length > 0) {
        const heatTip = document.createElement('div');
        heatTip.className = 'cl-heat-tooltip';
        heatTip.setAttribute('aria-hidden', 'true');
        document.body.appendChild(heatTip);

        const showHeatTip = (tile) => {
            const rect = tile.getBoundingClientRect();
            const name = tile.getAttribute('data-heat-name') || '';
            const sku = tile.getAttribute('data-heat-sku') || '';
            const stock = tile.getAttribute('data-heat-stock') || '';
            const reorder = tile.getAttribute('data-heat-reorder') || '';
            heatTip.innerHTML = `
                <div class="fw-semibold">${escapeHtml(name)}</div>
                <div class="cl-mono text-secondary" style="font-size:0.72rem;">${escapeHtml(sku)} &middot; ${escapeHtml(stock)} (min ${escapeHtml(reorder)})</div>
            `;
            const left = Math.min(Math.max(120, rect.left + rect.width / 2), window.innerWidth - 120);
            heatTip.style.left = `${left}px`;
            heatTip.style.top = `${Math.max(56, rect.top)}px`;
            heatTip.classList.add('is-visible');
        };
        const hideHeatTip = () => heatTip.classList.remove('is-visible');

        heatTiles.forEach((tile) => {
            tile.addEventListener('mouseenter', () => showHeatTip(tile));
            tile.addEventListener('focus', () => showHeatTip(tile));
            tile.addEventListener('mouseleave', hideHeatTip);
            tile.addEventListener('blur', hideHeatTip);
        });
    }
})();
