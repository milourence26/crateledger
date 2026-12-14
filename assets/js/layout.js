(function (window) {
    'use strict';

    const { request, escapeHtml } = window.CLApi;

    function updateAlertBadge(count) {
        const n = Number(count || 0);
        const badge = document.getElementById('topbarAlertCount');
        if (badge) {
            badge.textContent = String(n);
            badge.classList.toggle('d-none', n <= 0);
        }
        const sidebarCount = document.getElementById('sidebarAlertCount');
        if (sidebarCount) {
            sidebarCount.textContent = String(n);
        }
    }

    async function loadLowStockDrawer() {
        const body = document.getElementById('lowStockDrawerBody');
        if (!body) return;

        try {
            const res = await request('api/stock.php?action=alerts');
            const items = res.alerts || [];
            updateAlertBadge(items.length);

            if (items.length === 0) {
                body.innerHTML = `
                    <div class="cl-empty-state">
                        <div class="fw-semibold text-dark mb-1">All stocked up</div>
                        <p class="small mb-0">No items below reorder level.</p>
                    </div>
                `;
                return;
            }

            body.innerHTML = items.map((item) => {
                const isOut = Number(item.stock_quantity) <= 0;
                const iconClass = isOut ? 'cl-alert-icon-danger' : 'cl-alert-icon-warn';
                const suggested = Math.max(Number(item.reorder_level) * 2 - Number(item.stock_quantity), 5);
                const stockText = isOut
                    ? 'Out of stock'
                    : `Only ${Number(item.stock_quantity)} ${escapeHtml(item.unit_label)} left`;
                return `
                    <div class="cl-alert-item">
                        <div class="d-flex align-items-center gap-2" style="min-width:0;flex:1 1 auto;">
                            <span class="cl-alert-icon-box ${iconClass}" aria-hidden="true">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/>
                                    <line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/>
                                </svg>
                            </span>
                            <div style="min-width:0;">
                                <div class="fw-semibold small text-dark text-truncate">${escapeHtml(item.name)}</div>
                                <div class="text-secondary cl-num" style="font-size:0.76rem;">
                                    ${stockText} &middot; Reorder ${Number(item.reorder_level)}
                                </div>
                            </div>
                        </div>
                        <a href="stock.php?restock=${Number(item.id)}&qty=${suggested}" class="btn btn-sm cl-btn-subtle flex-shrink-0">Restock</a>
                    </div>
                `;
            }).join('');
        } catch (err) {
            body.innerHTML = '<div class="cl-empty-state text-danger small">Could not load alerts.</div>';
        }
    }

    function renderAuthSlot(user) {
        const slot = document.getElementById('topbarAuthSlot');
        const sidebarCard = document.getElementById('sidebarSessionCard');

        if (sidebarCard) {
            if (user) {
                sidebarCard.innerHTML = `
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <span class="cl-avatar">${escapeHtml(user.initials)}</span>
                        <div style="min-width:0;">
                            <div class="small fw-semibold text-truncate">${escapeHtml(user.full_name)}</div>
                            <div class="text-secondary" style="font-size:0.74rem;">${escapeHtml(user.role.charAt(0).toUpperCase() + user.role.slice(1))}</div>
                        </div>
                    </div>
                    <button type="button" class="btn btn-sm cl-btn-subtle w-100" data-cl-action="logout">Sign out</button>
                `;
            } else {
                sidebarCard.innerHTML = `
                    <div class="small fw-semibold mb-1">Guest Preview</div>
                    <div class="text-secondary mb-2" style="font-size:0.76rem;">1-click admin or standard sign in.</div>
                    <div class="d-grid gap-1">
                        <button type="button" class="btn btn-sm cl-btn-accent w-100" data-cl-action="demo-login">Demo Login</button>
                        <a href="login.php" class="btn btn-sm cl-btn-subtle w-100">Sign In Page</a>
                    </div>
                `;
            }
        }

        if (!slot) return;
        if (user) {
            slot.innerHTML = `
                <div class="dropdown">
                    <button class="cl-user-chip dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <span class="cl-avatar" aria-hidden="true">${escapeHtml(user.initials)}</span>
                        <span class="d-none d-sm-flex flex-column text-start lh-1">
                            <span class="fw-semibold" style="font-size:0.82rem;">${escapeHtml(user.full_name)}</span>
                            <span class="text-secondary" style="font-size:0.7rem;">${escapeHtml(user.role.charAt(0).toUpperCase() + user.role.slice(1))}</span>
                        </span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm border">
                        <li><a class="dropdown-item small py-2" href="login.php">Account</a></li>
                        <li><button type="button" class="dropdown-item small py-2 text-danger" data-cl-action="logout">Sign out</button></li>
                    </ul>
                </div>
            `;
        } else {
            slot.innerHTML = `
                <div class="d-inline-flex align-items-center gap-2">
                    <a href="login.php" class="btn btn-sm cl-btn-subtle">Sign In</a>
                    <button type="button" class="btn btn-sm cl-btn-accent d-none d-sm-inline-flex align-items-center" data-cl-action="demo-login">
                        <span>Demo Login</span>
                    </button>
                </div>
            `;
        }
    }

    document.addEventListener('click', async (ev) => {
        const trigger = ev.target.closest('[data-cl-action]');
        if (!trigger) return;
        const action = trigger.getAttribute('data-cl-action');

        if (action === 'demo-login') {
            window.CLApi.setButtonLoading(trigger, true, 'Signing in...');
            try {
                const res = await request('api/auth.php?action=demo', { method: 'POST' });
                renderAuthSlot(res.user);
                window.CLToast.show(res.message || 'Signed in as Demo Admin.', 'success');
            } catch (err) {
                window.CLToast.show(err.message || 'Demo login failed.', 'danger');
                window.CLApi.setButtonLoading(trigger, false);
            }
        } else if (action === 'logout') {
            try {
                const res = await request('api/auth.php?action=logout', { method: 'POST' });
                renderAuthSlot(null);
                window.CLToast.show(res.message || 'Signed out.', 'info');
            } catch (err) {
                window.CLToast.show(err.message || 'Logout failed.', 'danger');
            }
        }
    });

    // Global Cmd/Ctrl+K shortcut focuses topbar search
    document.addEventListener('keydown', (ev) => {
        if ((ev.metaKey || ev.ctrlKey) && ev.key.toLowerCase() === 'k') {
            const searchEl = document.getElementById('clGlobalSearch');
            if (searchEl) {
                ev.preventDefault();
                searchEl.focus();
                searchEl.select();
            }
        }
    });

    const drawerEl = document.getElementById('lowStockDrawer');
    if (drawerEl) {
        drawerEl.addEventListener('show.bs.offcanvas', loadLowStockDrawer);
    }

    // Light / Dark Theme Toggle
    const themeBtn = document.getElementById('themeToggleBtn');
    const sunIcon = document.getElementById('themeIconSun');
    const moonIcon = document.getElementById('themeIconMoon');

    function syncThemeIcons() {
        const isDark = document.documentElement.getAttribute('data-theme') === 'dark';
        if (sunIcon) sunIcon.classList.toggle('d-none', !isDark);
        if (moonIcon) moonIcon.classList.toggle('d-none', isDark);
        if (themeBtn) themeBtn.setAttribute('aria-pressed', isDark ? 'true' : 'false');
    }

    if (themeBtn) {
        themeBtn.addEventListener('click', () => {
            const nextDark = document.documentElement.getAttribute('data-theme') !== 'dark';
            if (nextDark) {
                document.documentElement.setAttribute('data-theme', 'dark');
            } else {
                document.documentElement.removeAttribute('data-theme');
            }
            try {
                localStorage.setItem('cl_theme', nextDark ? 'dark' : 'light');
            } catch (e) {}
            syncThemeIcons();
        });
    }
    syncThemeIcons();

    // Live Currency Switcher
    const currencySelect = document.getElementById('currencySwitcher');
    if (currencySelect) {
        currencySelect.addEventListener('change', async () => {
            const code = currencySelect.value;
            currencySelect.disabled = true;
            try {
                await request('api/currency.php', {
                    method: 'POST',
                    body: { code }
                });
                window.location.reload();
            } catch (err) {
                currencySelect.disabled = false;
                window.CLToast.show(err.message || 'Could not switch currency.', 'danger');
            }
        });
    }

    // Smooth KPI integer count-up animation (skips automatically under reduced-motion)
    const prefersReduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (!prefersReduced) {
        document.querySelectorAll('[data-count-int]').forEach((el) => {
            const target = parseInt(el.getAttribute('data-count-int') || '0', 10);
            if (!Number.isFinite(target) || target <= 0) return;
            const duration = 420;
            const start = performance.now();
            const tick = (now) => {
                const progress = Math.min(1, (now - start) / duration);
                const eased = 1 - Math.pow(1 - progress, 4);
                el.textContent = Math.round(target * eased).toLocaleString();
                if (progress < 1) {
                    requestAnimationFrame(tick);
                } else {
                    el.textContent = target.toLocaleString();
                }
            };
            requestAnimationFrame(tick);
        });
    }

    window.CLLayout = {
        refreshAlerts: loadLowStockDrawer,
        updateAlertBadge
    };
})(window);
