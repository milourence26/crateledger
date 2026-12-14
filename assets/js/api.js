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

    function formatCurrency(value) {
        const num = Number(value || 0);
        return new Intl.NumberFormat('en-US', {
            style: 'currency',
            currency: 'USD'
        }).format(num);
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
        formatCurrency,
        debounce
    };
})(window);
