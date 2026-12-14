<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
redirect_to_setup_if_needed();

$user = current_user();
$csrf = csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In — <?= e(APP_NAME) ?></title>
    <link rel="icon" type="image/svg+xml" href="assets/img/favicon.svg">
    <meta name="csrf-token" content="<?= e($csrf) ?>">
    <script>
        (function () {
            try {
                if (localStorage.getItem('cl_theme') === 'dark') document.documentElement.setAttribute('data-theme', 'dark');
            } catch (e) {}
        })();
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500;600&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="assets/css/app.css">
</head>
<body class="cl-auth-body">
    <main class="cl-login-shell">
        <!-- Left Editorial Studio Image Panel -->
        <section class="cl-login-media-col" aria-label="CrateLedger overview">
            <div class="cl-login-media-frame">
                <img src="assets/img/login-hero.jpg" alt="Organized modern warehouse shelves with matte storage crates" class="cl-login-hero-img">
                <div class="cl-login-scrim" aria-hidden="true"></div>

                <div class="cl-login-media-top">
                    <a href="index.php" class="d-inline-flex align-items-center text-decoration-none" aria-label="CrateLedger Home">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 186 36" height="32" fill="none" role="img" aria-label="CrateLedger">
                            <rect x="1" y="2" width="32" height="32" rx="9" fill="#18181B"/>
                            <rect x="1.75" y="2.75" width="30.5" height="30.5" rx="8.25" stroke="#52525B" stroke-width="1"/>
                            <rect x="7.5" y="10.5" width="13.5" height="6.5" rx="2.2" fill="#FFFFFF"/>
                            <rect x="7.5" y="19.25" width="19" height="6.25" rx="2.2" fill="#E4E4E7"/>
                            <path d="M22.5 10.5H25.2C26.05 10.5 26.5 11.15 26.5 12V15.7C26.5 16.45 25.9 17 25.15 17H22.5V10.5Z" fill="#C2410C"/>
                            <circle cx="24.5" cy="13.75" r="1.05" fill="#18181B"/>
                            <rect x="14" y="21.6" width="6" height="1.6" rx="0.8" fill="#18181B"/>
                            <text x="42" y="24.2" font-family="Manrope, system-ui, -apple-system, sans-serif" font-size="18.5" font-weight="800" letter-spacing="-0.03em" fill="#FFFFFF">Crate<tspan fill="#D4D4D8" font-weight="600">Ledger</tspan><tspan fill="#FB923C" font-weight="800">.</tspan></text>
                        </svg>
                    </a>
                </div>

                <div class="cl-login-media-bottom">
                    <h2 class="cl-login-media-headline">Stock clarity, built for real teams.</h2>
                    <div class="cl-login-media-specs d-none d-sm-flex">
                        <span>Atomic Ledger</span>
                        <span>&middot;</span>
                        <span>Live Reorder Alerts</span>
                        <span>&middot;</span>
                        <span>Multi-Currency</span>
                    </div>
                </div>
            </div>
        </section>

        <!-- Right Sign-In Form Panel -->
        <section class="cl-login-form-col" aria-label="Sign in form">
            <div class="cl-login-form-top">
                <a href="index.php" class="small fw-semibold text-decoration-none cl-link-muted d-inline-flex align-items-center gap-1">
                    <span>&larr; Dashboard</span>
                </a>
                <button type="button" class="cl-icon-btn" id="loginThemeToggle" aria-label="Toggle dark mode" title="Toggle theme">
                    <svg id="loginSunIcon" class="d-none" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"/>
                    </svg>
                    <svg id="loginMoonIcon" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/>
                    </svg>
                </button>
            </div>

            <div class="cl-login-form-inner" id="loginFormWrapper">
                <?php if ($user): ?>
                    <div class="mb-4 cl-stagger-item cl-stagger-1">
                        <h1 class="h4 fw-bold mb-1">Active Session</h1>
                        <p class="text-secondary small mb-0">Stock movements are currently attributed to your account.</p>
                    </div>

                    <div class="p-3 rounded-3 border mb-4 cl-stagger-item cl-stagger-2" style="background: var(--cl-sidebar-bg);">
                        <div class="d-flex align-items-center gap-3">
                            <span class="cl-avatar" style="width:42px;height:42px;font-size:0.85rem;"><?= e($user['initials']) ?></span>
                            <div style="min-width:0;">
                                <div class="fw-bold d-flex align-items-center gap-2 flex-wrap">
                                    <span><?= e($user['full_name']) ?></span>
                                    <span class="cl-status-tag cl-status-ok"><?= e(ucfirst($user['role'])) ?></span>
                                </div>
                                <div class="small text-secondary cl-mono text-truncate"><?= e($user['email']) ?></div>
                            </div>
                        </div>
                    </div>

                    <div class="d-grid gap-2 cl-stagger-item cl-stagger-3">
                        <a href="index.php" class="btn cl-btn-accent py-2 d-flex align-items-center justify-content-center gap-2">
                            <span>Open Dashboard</span>
                            <span class="cl-login-btn-arrow" aria-hidden="true">&rarr;</span>
                        </a>
                        <button type="button" class="btn cl-btn-subtle py-2" id="loginPageLogoutBtn">Sign Out to Guest Preview</button>
                    </div>
                <?php else: ?>
                    <div class="mb-4 cl-stagger-item cl-stagger-1">
                        <h1 class="h3 fw-bold mb-1">Welcome back</h1>
                        <p class="text-secondary small mb-0">Sign in to your workspace, or jump right in with Demo Admin.</p>
                    </div>

                    <div class="mb-4 cl-stagger-item cl-stagger-2">
                        <button type="button" class="btn cl-btn-accent w-100 d-flex align-items-center justify-content-center gap-2 py-2" id="demoLoginPageBtn">
                            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/>
                                <polyline points="10 17 15 12 10 7"/>
                                <line x1="15" y1="12" x2="3" y2="12"/>
                            </svg>
                            <span>1-Click Demo Admin Login</span>
                        </button>
                    </div>

                    <div class="cl-divider mb-4 cl-stagger-item cl-stagger-3"><span>or sign in with email</span></div>

                    <form id="loginForm" class="cl-stagger-item cl-stagger-4" novalidate>
                        <div class="mb-3">
                            <label for="loginEmail" class="form-label small fw-semibold">Work Email</label>
                            <input type="email" class="form-control" id="loginEmail" name="email" autocomplete="username" placeholder="maya.chen@crateledger.local" required>
                            <div class="invalid-feedback"></div>
                        </div>

                        <div class="mb-3">
                            <label for="loginPassword" class="form-label small fw-semibold">Password</label>
                            <div class="input-group">
                                <input type="password" class="form-control" id="loginPassword" name="password" autocomplete="current-password" placeholder="Enter your password" required>
                                <button class="btn cl-btn-subtle" type="button" id="togglePasswordBtn" aria-label="Show password">
                                    <svg id="eyeShowIcon" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                        <circle cx="12" cy="12" r="3"/>
                                    </svg>
                                    <svg id="eyeHideIcon" class="d-none" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"/>
                                        <path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"/>
                                        <line x1="1" y1="1" x2="23" y2="23"/>
                                    </svg>
                                </button>
                                <div class="invalid-feedback"></div>
                            </div>
                        </div>

                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
                            <span class="small text-secondary">Quick fill:</span>
                            <div class="d-flex gap-2">
                                <button type="button" class="cl-cred-btn" data-role-label="Admin" data-fill-email="maya.chen@crateledger.local" data-fill-pass="DemoPass123!">Admin</button>
                                <button type="button" class="cl-cred-btn" data-role-label="Staff" data-fill-email="devon.brooks@crateledger.local" data-fill-pass="StaffPass123!">Staff</button>
                            </div>
                        </div>

                        <button type="submit" class="btn cl-btn-primary w-100 py-2 d-flex align-items-center justify-content-center gap-2" id="loginSubmitBtn">
                            <span>Sign In</span>
                            <span class="cl-login-btn-arrow" aria-hidden="true">&rarr;</span>
                        </button>
                    </form>

                    <div class="mt-4 pt-3 border-top text-center cl-stagger-item cl-stagger-5">
                        <a href="index.php" class="text-decoration-none fw-semibold small cl-link-muted">
                            Continue in Guest Preview &rarr;
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </section>
    </main>

    <div class="toast-container position-fixed bottom-0 end-0 p-3 cl-toast-container" id="clToastContainer" aria-live="polite" aria-atomic="true"></div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
    <script src="assets/js/toast.js"></script>
    <script src="assets/js/api.js"></script>
    <script src="assets/js/validation.js"></script>
    <script>
        (function () {
            const wrapper = document.getElementById('loginFormWrapper');
            const demoBtn = document.getElementById('demoLoginPageBtn');
            const logoutBtn = document.getElementById('loginPageLogoutBtn');
            const form = document.getElementById('loginForm');
            const toggleBtn = document.getElementById('togglePasswordBtn');
            const passInput = document.getElementById('loginPassword');
            const eyeShow = document.getElementById('eyeShowIcon');
            const eyeHide = document.getElementById('eyeHideIcon');
            const themeBtn = document.getElementById('loginThemeToggle');
            const sunIcon = document.getElementById('loginSunIcon');
            const moonIcon = document.getElementById('loginMoonIcon');
            const credBtns = Array.from(document.querySelectorAll('[data-fill-email]'));

            function triggerShake(el) {
                if (!el) return;
                el.classList.remove('cl-shake');
                void el.offsetWidth;
                el.classList.add('cl-shake');
            }

            function pulseField(input) {
                if (!input) return;
                input.classList.remove('cl-field-filled');
                void input.offsetWidth;
                input.classList.add('cl-field-filled');
            }

            function smoothRedirect(url) {
                if (wrapper) wrapper.classList.add('is-leaving');
                setTimeout(() => { window.location.href = url; }, 260);
            }

            function syncTheme() {
                const isDark = document.documentElement.getAttribute('data-theme') === 'dark';
                if (sunIcon) sunIcon.classList.toggle('d-none', !isDark);
                if (moonIcon) moonIcon.classList.toggle('d-none', isDark);
                if (themeBtn) themeBtn.setAttribute('aria-pressed', isDark ? 'true' : 'false');
            }
            if (themeBtn) {
                themeBtn.addEventListener('click', () => {
                    const nextDark = document.documentElement.getAttribute('data-theme') !== 'dark';
                    if (nextDark) document.documentElement.setAttribute('data-theme', 'dark');
                    else document.documentElement.removeAttribute('data-theme');
                    try { localStorage.setItem('cl_theme', nextDark ? 'dark' : 'light'); } catch (e) {}
                    syncTheme();
                });
            }
            syncTheme();

            credBtns.forEach((btn) => {
                btn.addEventListener('click', () => {
                    if (!form) return;
                    window.CLValidation.clearErrors(form);
                    credBtns.forEach((b) => b.classList.toggle('is-active', b === btn));
                    form.email.value = btn.getAttribute('data-fill-email') || '';
                    form.password.value = btn.getAttribute('data-fill-pass') || '';
                    pulseField(form.email);
                    pulseField(form.password);
                    const role = btn.getAttribute('data-role-label') || 'Demo';
                    window.CLToast.show(`${role} credentials filled — click Sign In to continue.`, 'info', 2600);
                    document.getElementById('loginSubmitBtn')?.focus();
                });
            });

            if (toggleBtn && passInput) {
                toggleBtn.addEventListener('click', () => {
                    const showing = passInput.type === 'text';
                    passInput.type = showing ? 'password' : 'text';
                    toggleBtn.setAttribute('aria-label', showing ? 'Show password' : 'Hide password');
                    if (eyeShow) eyeShow.classList.toggle('d-none', !showing);
                    if (eyeHide) eyeHide.classList.toggle('d-none', showing);
                });
            }

            if (demoBtn) {
                demoBtn.addEventListener('click', async () => {
                    window.CLApi.setButtonLoading(demoBtn, true, 'Signing in...');
                    try {
                        const res = await window.CLApi.request('api/auth.php?action=demo', { method: 'POST' });
                        demoBtn.innerHTML = '<span>Signed in &#10003;</span>';
                        window.CLToast.show(res.message || 'Signed in as Demo Admin.', 'success');
                        smoothRedirect('index.php');
                    } catch (err) {
                        window.CLToast.show(err.message || 'Demo login failed.', 'danger');
                        window.CLApi.setButtonLoading(demoBtn, false);
                    }
                });
            }

            if (logoutBtn) {
                logoutBtn.addEventListener('click', async () => {
                    window.CLApi.setButtonLoading(logoutBtn, true, 'Signing out...');
                    try {
                        const res = await window.CLApi.request('api/auth.php?action=logout', { method: 'POST' });
                        window.CLToast.show(res.message || 'Signed out.', 'info');
                        if (wrapper) wrapper.classList.add('is-leaving');
                        setTimeout(() => { window.location.reload(); }, 240);
                    } catch (err) {
                        window.CLToast.show(err.message || 'Could not sign out.', 'danger');
                        window.CLApi.setButtonLoading(logoutBtn, false);
                    }
                });
            }

            if (form) {
                window.CLValidation.bindLiveClear(form);
                form.addEventListener('submit', async (ev) => {
                    ev.preventDefault();
                    window.CLValidation.clearErrors(form);
                    const submitBtn = document.getElementById('loginSubmitBtn');
                    const email = form.email.value.trim();
                    const password = form.password.value;

                    const clientErrors = {};
                    if (!email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
                        clientErrors.email = 'Enter a valid work email address.';
                    }
                    if (!password) {
                        clientErrors.password = 'Password is required.';
                    }
                    if (Object.keys(clientErrors).length > 0) {
                        window.CLValidation.applyErrors(form, clientErrors);
                        triggerShake(form);
                        return;
                    }

                    window.CLApi.setButtonLoading(submitBtn, true, 'Signing in...');
                    try {
                        const res = await window.CLApi.request('api/auth.php?action=login', {
                            method: 'POST',
                            body: { email, password }
                        });
                        submitBtn.innerHTML = '<span>Signed in &#10003;</span>';
                        window.CLToast.show(res.message || 'Signed in.', 'success');
                        smoothRedirect('index.php');
                    } catch (err) {
                        if (err.errors) window.CLValidation.applyErrors(form, err.errors);
                        triggerShake(form);
                        window.CLToast.show(err.message || 'Invalid credentials.', 'danger');
                        window.CLApi.setButtonLoading(submitBtn, false);
                    }
                });
            }
        })();
    </script>
</body>
</html>
