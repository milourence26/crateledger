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
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="assets/css/app.css">
</head>
<body class="cl-auth-body">
    <main class="container py-5 min-vh-100 d-flex align-items-center justify-content-center">
        <div class="w-100" style="max-width: 420px;">
            <div class="mb-4 text-center">
                <a href="index.php" class="d-inline-flex align-items-center text-decoration-none">
                    <img src="assets/img/logo.svg" alt="CrateLedger" height="32">
                </a>
            </div>
            <div class="cl-card p-4">
                <div class="mb-4">
                    <h1 class="h5 fw-bold mb-1">Sign In</h1>
                    <p class="text-secondary small mb-0">Optional — or continue in Guest Preview.</p>
                </div>

                <?php if ($user): ?>
                    <div class="p-3 rounded border bg-light mb-4">
                        <div class="small text-secondary mb-1">Currently signed in as</div>
                        <div class="fw-semibold"><?= e($user['full_name']) ?> <span class="cl-status-tag cl-status-ok ms-1"><?= e(ucfirst($user['role'])) ?></span></div>
                        <div class="small text-secondary font-monospace"><?= e($user['email']) ?></div>
                    </div>
                    <div class="d-grid gap-2">
                        <a href="index.php" class="btn cl-btn-accent">Return to Dashboard</a>
                        <button type="button" class="btn btn-outline-secondary" id="loginPageLogoutBtn">Sign Out to Guest Preview</button>
                    </div>
                <?php else: ?>
                    <div class="mb-4">
                        <button type="button" class="btn cl-btn-accent w-100 d-flex align-items-center justify-content-center gap-2 py-2" id="demoLoginPageBtn">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/>
                                <polyline points="10 17 15 12 10 7"/>
                                <line x1="15" y1="12" x2="3" y2="12"/>
                            </svg>
                            <span>1-Click Demo Admin Login</span>
                        </button>
                        <div class="text-center text-secondary small mt-2">
                            Logs in instantly as <strong>Maya Chen</strong> (Admin)
                        </div>
                    </div>

                    <div class="cl-divider mb-4"><span>or sign in with credentials</span></div>

                    <form id="loginForm" novalidate>
                        <div class="mb-3">
                            <label for="loginEmail" class="form-label fw-medium">Work Email</label>
                            <input type="email" class="form-control" id="loginEmail" name="email" autocomplete="username" placeholder="maya.chen@crateledger.local" required>
                            <div class="invalid-feedback"></div>
                        </div>

                        <div class="mb-4">
                            <label for="loginPassword" class="form-label fw-medium">Password</label>
                            <div class="input-group">
                                <input type="password" class="form-control" id="loginPassword" name="password" autocomplete="current-password" placeholder="Enter your password" required>
                                <button class="btn btn-outline-secondary" type="button" id="togglePasswordBtn" aria-label="Show password">
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                        <circle cx="12" cy="12" r="3"/>
                                    </svg>
                                </button>
                                <div class="invalid-feedback"></div>
                            </div>
                        </div>

                        <button type="submit" class="btn cl-btn-primary w-100 py-2" id="loginSubmitBtn">Sign In</button>
                    </form>

                    <div class="mt-4 pt-3 border-top d-flex flex-column gap-2 text-center">
                        <a href="index.php" class="text-decoration-none fw-medium small cl-link-muted">
                            Continue in Guest Preview without signing in &rarr;
                        </a>
                        <div class="small text-secondary">
                            Demo credentials: <code>maya.chen@crateledger.local</code> / <code>DemoPass123!</code>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <div class="toast-container position-fixed bottom-0 end-0 p-3 cl-toast-container" id="clToastContainer" aria-live="polite" aria-atomic="true"></div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
    <script src="assets/js/toast.js"></script>
    <script src="assets/js/api.js"></script>
    <script src="assets/js/validation.js"></script>
    <script>
        (function () {
            const demoBtn = document.getElementById('demoLoginPageBtn');
            const logoutBtn = document.getElementById('loginPageLogoutBtn');
            const form = document.getElementById('loginForm');
            const toggleBtn = document.getElementById('togglePasswordBtn');
            const passInput = document.getElementById('loginPassword');

            if (toggleBtn && passInput) {
                toggleBtn.addEventListener('click', () => {
                    const showing = passInput.type === 'text';
                    passInput.type = showing ? 'password' : 'text';
                    toggleBtn.setAttribute('aria-label', showing ? 'Show password' : 'Hide password');
                });
            }

            if (demoBtn) {
                demoBtn.addEventListener('click', async () => {
                    window.CLApi.setButtonLoading(demoBtn, true, 'Signing in...');
                    try {
                        const res = await window.CLApi.request('api/auth.php?action=demo', { method: 'POST' });
                        window.CLToast.show(res.message || 'Signed in to Demo Admin.', 'success');
                        setTimeout(() => { window.location.href = 'index.php'; }, 350);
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
                        setTimeout(() => { window.location.href = 'index.php'; }, 350);
                    } catch (err) {
                        window.CLToast.show(err.message || 'Could not sign out.', 'danger');
                        window.CLApi.setButtonLoading(logoutBtn, false);
                    }
                });
            }

            if (form) {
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
                        return;
                    }

                    window.CLApi.setButtonLoading(submitBtn, true, 'Signing in...');
                    try {
                        const res = await window.CLApi.request('api/auth.php?action=login', {
                            method: 'POST',
                            body: { email, password }
                        });
                        window.CLToast.show(res.message || 'Signed in.', 'success');
                        setTimeout(() => { window.location.href = 'index.php'; }, 350);
                    } catch (err) {
                        if (err.errors) {
                            window.CLValidation.applyErrors(form, err.errors);
                        }
                        window.CLToast.show(err.message || 'Invalid credentials.', 'danger');
                        window.CLApi.setButtonLoading(submitBtn, false);
                    }
                });
            }
        })();
    </script>
</body>
</html>
