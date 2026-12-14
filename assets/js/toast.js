(function (window) {
    'use strict';

    const ICONS = {
        success: '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#15803D" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>',
        danger: '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#B91C1C" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>',
        warning: '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#B45309" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>',
        info: '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#18181B" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>'
    };

    function escapeHtml(str) {
        const div = document.createElement('div');
        div.textContent = String(str ?? '');
        return div.innerHTML;
    }

    function show(message, type = 'info', duration = 3800) {
        const container = document.getElementById('clToastContainer');
        if (!container) return;

        const safeType = ICONS[type] ? type : 'info';
        const el = document.createElement('div');
        el.className = `toast cl-toast cl-toast-${safeType}`;
        el.setAttribute('role', safeType === 'danger' ? 'alert' : 'status');
        el.setAttribute('aria-live', safeType === 'danger' ? 'assertive' : 'polite');
        el.setAttribute('aria-atomic', 'true');

        el.innerHTML = `
            <div class="d-flex align-items-start gap-2 p-3">
                <div class="flex-shrink-0 mt-1">${ICONS[safeType]}</div>
                <div class="flex-grow-1 small fw-medium" style="min-width:0;overflow-wrap:anywhere;">${escapeHtml(message)}</div>
                <button type="button" class="btn-close btn-sm ms-2 flex-shrink-0" data-bs-dismiss="toast" aria-label="Dismiss notification"></button>
            </div>
            <div class="cl-toast-progress" style="animation-duration: ${duration}ms;"></div>
        `;

        container.appendChild(el);

        if (window.bootstrap && window.bootstrap.Toast) {
            const instance = new window.bootstrap.Toast(el, {
                autohide: true,
                delay: duration
            });
            el.addEventListener('hidden.bs.toast', () => el.remove());
            instance.show();
        } else {
            el.classList.add('show');
            setTimeout(() => el.remove(), duration);
        }
    }

    window.CLToast = { show };
})(window);
