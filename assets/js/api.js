(function (window) {
    'use strict';

    function getCsrfToken() {
        const meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.getAttribute('content') || '' : '';
    }

    function setCsrfToken(token) {
        if (!token) return;
        const meta = document.querySelector('meta[name="csrf-token"]');
        if (meta) {
            meta.setAttribute('content', token);
        }
    }

    async function request(url, options = {}) {
        const method = (options.method || 'GET').toUpperCase();
        const headers = Object.assign({ Accept: 'application/json' }, options.headers || {});

        if (method !== 'GET' && method !== 'HEAD') {
            headers['X-CSRF-Token'] = getCsrfToken();
        }

        let body = options.body;
        if (body && typeof body === 'object' && !(body instanceof FormData)) {
            headers['Content-Type'] = 'application/json';
            body = JSON.stringify(body);
        }

        const response = await fetch(url, {
            method,
            headers,
            body,
            credentials: 'same-origin'
        });

        let data = null;
        try {
            data = await response.json();
        } catch (e) {
            data = { ok: false, error: 'Unexpected server response.' };
        }

        if (data && data.csrf_token) {
            setCsrfToken(data.csrf_token);
        }

        if (!response.ok || (data && data.ok === false)) {
            const err = new Error((data && data.error) || `Request failed (${response.status}).`);
            err.status = response.status;
            err.errors = (data && data.errors) || null;
            err.data = data;
            throw err;
        }

        return data;
    }

    function setButtonLoading(button, isLoading, loadingText = 'Saving...') {
        if (!button) return;
        if (isLoading) {
            if (!button.dataset.clOriginalHtml) {
                button.dataset.clOriginalHtml = button.innerHTML;
            }
            button.disabled = true;
            button.innerHTML = `<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>${loadingText}`;
        } else {
            button.disabled = false;
            if (button.dataset.clOriginalHtml) {
                button.innerHTML = button.dataset.clOriginalHtml;
                delete button.dataset.clOriginalHtml;
            }
        }
    }

    function escapeHtml(value) {
        const div = document.createElement('div');
        div.textContent = String(value ?? '');
        return div.innerHTML;
    }

    function getCurrency() {
        const meta = document.querySelector('meta[name="cl-currency"]');
        if (meta) {
            try {
                const parsed = JSON.parse(meta.getAttribute('content') || '');
                if (parsed && parsed.code && parsed.rate) return parsed;
            } catch (e) {}
        }
        return { code: 'USD', symbol: '$', rate: 1, decimals: 2 };
    }

    function toDisplayAmount(usdValue) {
        const cur = getCurrency();
        return Number(usdValue || 0) * Number(cur.rate || 1);
    }

    function toBaseUsd(displayValue) {
        const cur = getCurrency();
        const rate = Number(cur.rate || 1);
        return rate > 0 ? Number(displayValue || 0) / rate : Number(displayValue || 0);
    }

    function formatCurrency(usdValue, decimalsOverride = null) {
        const cur = getCurrency();
        const converted = toDisplayAmount(usdValue);
        const decimals = decimalsOverride !== null ? decimalsOverride : Number(cur.decimals ?? 2);
        const sign = converted < 0 ? '-' : '';
        const formatted = new Intl.NumberFormat('en-US', {
            minimumFractionDigits: decimals,
            maximumFractionDigits: decimals
        }).format(Math.abs(converted));
        return `${sign}${cur.symbol}${formatted}`;
    }

    function formatCompactCurrency(usdValue) {
        const cur = getCurrency();
        const val = toDisplayAmount(usdValue);
        const abs = Math.abs(val);
        const sign = val < 0 ? '-' : '';
        if (abs >= 1000000) {
            return `${sign}${cur.symbol}${(abs / 1000000).toFixed(1)}M`;
        }
        if (abs >= 1000) {
            return `${sign}${cur.symbol}${(abs / 1000).toFixed(1)}k`;
        }
        return `${sign}${cur.symbol}${Math.round(abs)}`;
    }

    function debounce(fn, wait = 240) {
        let timer = null;
        return function (...args) {
            clearTimeout(timer);
            timer = setTimeout(() => fn.apply(this, args), wait);
        };
    }

    window.CLApi = {
        request,
        getCsrfToken,
        setCsrfToken,
        setButtonLoading,
        escapeHtml,
        getCurrency,
        toDisplayAmount,
        toBaseUsd,
        formatCurrency,
        formatCompactCurrency,
        debounce
    };
})(window);
