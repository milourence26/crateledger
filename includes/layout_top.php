<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';
redirect_to_setup_if_needed();

$pageTitle = $pageTitle ?? 'Stock Inventory';
$activeNav = $activeNav ?? 'dashboard';
$currentUser = current_user();
$csrfToken = csrf_token();
$flashToast = consume_flash();
$activeCurrency = current_currency();
$allCurrencies = supported_currencies();

$navCounts = ['alerts' => 0, 'products' => 0, 'categories' => 0, 'in' => 0, 'out' => 0];
try {
    $pdoNav = db();
    $navCounts['alerts'] = (int) $pdoNav->query('SELECT COUNT(*) FROM products WHERE is_active = 1 AND stock_quantity <= reorder_level')->fetchColumn();
    $navCounts['products'] = (int) $pdoNav->query('SELECT COUNT(*) FROM products WHERE is_active = 1')->fetchColumn();
    $navCounts['categories'] = (int) $pdoNav->query('SELECT COUNT(*) FROM categories')->fetchColumn();
    $mvCounts = $pdoNav->query("SELECT movement_type, COUNT(*) AS c FROM stock_movements GROUP BY movement_type")->fetchAll();
    foreach ($mvCounts as $mc) {
        if ($mc['movement_type'] === 'IN') {
            $navCounts['in'] = (int) $mc['c'];
        } elseif ($mc['movement_type'] === 'OUT') {
            $navCounts['out'] = (int) $mc['c'];
        }
    }
} catch (Throwable $e) {
    // Keep zero fallbacks
}
$lowStockCount = $navCounts['alerts'];

$navItems = [
    [
        'key' => 'dashboard',
        'label' => 'Dashboard',
        'href' => 'index.php',
        'count' => null,
        'icon' => '<rect x="3" y="3" width="7.5" height="7.5" rx="2" fill="currentColor" fill-opacity="0.12"/><rect x="13.5" y="3" width="7.5" height="7.5" rx="2"/><rect x="13.5" y="13.5" width="7.5" height="7.5" rx="2" fill="currentColor" fill-opacity="0.12"/><rect x="3" y="13.5" width="7.5" height="7.5" rx="2"/>',
    ],
    [
        'key' => 'products',
        'label' => 'Products',
        'href' => 'products.php',
        'count' => $navCounts['products'],
        'icon' => '<path d="M20.5 7.75L12 3L3.5 7.75V16.25L12 21L20.5 16.25V7.75Z" fill="currentColor" fill-opacity="0.10"/><path d="M3.5 7.75L12 12.5L20.5 7.75"/><path d="M12 12.5V21"/>',
    ],
    [
        'key' => 'categories',
        'label' => 'Categories',
        'href' => 'categories.php',
        'count' => $navCounts['categories'],
        'icon' => '<path d="M4 6.5C4 5.12 5.12 4 6.5 4H10.3C10.96 4 11.6 4.26 12.07 4.73L19.27 11.93C20.24 12.9 20.24 14.49 19.27 15.46L15.46 19.27C14.49 20.24 12.9 20.24 11.93 19.27L4.73 12.07C4.26 11.6 4 10.96 4 10.3V6.5Z" fill="currentColor" fill-opacity="0.10"/><circle cx="8.5" cy="8.5" r="1.25" fill="currentColor"/>',
    ],
    [
        'key' => 'stock',
        'label' => 'Stock In',
        'href' => 'stock.php?type=IN',
        'count' => $navCounts['in'],
        'icon' => '<rect x="3" y="3" width="18" height="18" rx="5" fill="currentColor" fill-opacity="0.08"/><path d="M12 8V16"/><path d="M8.5 12.5L12 16L15.5 12.5"/>',
    ],
    [
        'key' => 'stock_out',
        'label' => 'Stock Out',
        'href' => 'stock.php?type=OUT',
        'count' => $navCounts['out'],
        'icon' => '<rect x="3" y="3" width="18" height="18" rx="5" fill="currentColor" fill-opacity="0.08"/><path d="M12 16V8"/><path d="M8.5 11.5L12 8L15.5 11.5"/>',
    ],
    [
        'key' => 'reports',
        'label' => 'Reports',
        'href' => 'reports.php',
        'count' => null,
        'icon' => '<rect x="4" y="13" width="3.5" height="7" rx="1.2" fill="currentColor" fill-opacity="0.14"/><rect x="10.25" y="8.5" width="3.5" height="11.5" rx="1.2" fill="currentColor" fill-opacity="0.14"/><rect x="16.5" y="4" width="3.5" height="16" rx="1.2" fill="currentColor" fill-opacity="0.14"/>',
    ],
];

$renderNavLinks = static function () use ($navItems, $activeNav): void {
    foreach ($navItems as $item) {
        $isActive = ($activeNav === $item['key']);
        echo '<a href="' . e($item['href']) . '" class="cl-nav-link ' . ($isActive ? 'active' : '') . '"' . ($isActive ? ' aria-current="page"' : '') . '>';
        echo '<span class="cl-nav-link-inner">';
        echo '<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $item['icon'] . '</svg>';
        echo '<span>' . e($item['label']) . '</span>';
        echo '</span>';
        if ($item['count'] !== null) {
            echo '<span class="cl-nav-count">' . (int) $item['count'] . '</span>';
        }
        echo '</a>';
    }
};
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> — <?= e(APP_NAME) ?></title>
    <link rel="icon" type="image/svg+xml" href="assets/img/favicon.svg">
    <meta name="csrf-token" content="<?= e($csrfToken) ?>">
    <meta name="cl-currency" content="<?= e(json_encode($activeCurrency)) ?>">
    <script>
        (function () {
            try {
                var saved = localStorage.getItem('cl_theme');
                if (saved === 'dark') document.documentElement.setAttribute('data-theme', 'dark');
            } catch (e) {}
        })();
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500;600&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="assets/css/app.css">
</head>
<body>
<a href="#mainContent" class="cl-skip-link">Skip to main content</a>

<div class="cl-shell">
    <!-- Desktop Light Sidebar -->
    <aside class="cl-sidebar d-none d-lg-flex" aria-label="Primary navigation">
        <div class="cl-sidebar-brand">
            <a href="index.php" class="d-inline-flex align-items-center text-decoration-none" aria-label="CrateLedger Home">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 186 36" height="30" fill="none" role="img" aria-label="CrateLedger">
                    <rect x="1" y="2" width="32" height="32" rx="9" fill="#18181B"/>
                    <rect x="1.75" y="2.75" width="30.5" height="30.5" rx="8.25" stroke="#3F3F46" stroke-width="1"/>
                    <rect x="7.5" y="10.5" width="13.5" height="6.5" rx="2.2" fill="#FFFFFF"/>
                    <rect x="7.5" y="19.25" width="19" height="6.25" rx="2.2" fill="#E4E4E7"/>
                    <path d="M22.5 10.5H25.2C26.05 10.5 26.5 11.15 26.5 12V15.7C26.5 16.45 25.9 17 25.15 17H22.5V10.5Z" fill="#C2410C"/>
                    <circle cx="24.5" cy="13.75" r="1.05" fill="#18181B"/>
                    <rect x="14" y="21.6" width="6" height="1.6" rx="0.8" fill="#18181B"/>
                    <text x="42" y="24.2" font-family="Manrope, system-ui, -apple-system, sans-serif" font-size="18.5" font-weight="800" letter-spacing="-0.03em" class="cl-brand-wordmark" fill="#18181B">Crate<tspan class="cl-brand-wordmark-sub" fill="#52525B" font-weight="600">Ledger</tspan><tspan fill="#C2410C" font-weight="800">.</tspan></text>
                </svg>
            </a>
        </div>

        <div class="cl-sidebar-alerts-wrap">
            <button type="button" class="cl-nav-link w-100 text-start" data-bs-toggle="offcanvas" data-bs-target="#lowStockDrawer" aria-controls="lowStockDrawer">
                <span class="cl-nav-link-inner">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/>
                        <line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/>
                    </svg>
                    <span>Alerts</span>
                </span>
                <span class="cl-nav-count" id="sidebarAlertCount"><?= $lowStockCount ?></span>
            </button>
        </div>

        <nav class="cl-nav-list">
            <div class="cl-nav-section-label">Menu</div>
            <?php $renderNavLinks(); ?>
        </nav>

        <div class="cl-sidebar-footer">
            <div class="cl-sidebar-footer-card" id="sidebarSessionCard">
                <?php if ($currentUser): ?>
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <span class="cl-avatar"><?= e($currentUser['initials']) ?></span>
                        <div style="min-width:0;">
                            <div class="small fw-semibold text-truncate"><?= e($currentUser['full_name']) ?></div>
                            <div class="text-secondary" style="font-size:0.74rem;"><?= e(ucfirst($currentUser['role'])) ?></div>
                        </div>
                    </div>
                    <button type="button" class="btn btn-sm cl-btn-subtle w-100" data-cl-action="logout">Sign out</button>
                <?php else: ?>
                    <div class="small fw-semibold mb-1">Guest Preview</div>
                    <div class="text-secondary mb-2" style="font-size:0.76rem;">1-click admin or standard sign in.</div>
                    <div class="d-grid gap-1">
                        <button type="button" class="btn btn-sm cl-btn-accent w-100" data-cl-action="demo-login">Demo Login</button>
                        <a href="login.php" class="btn btn-sm cl-btn-subtle w-100">Sign In Page</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </aside>

    <!-- Mobile Offcanvas Light Sidebar -->
    <div class="offcanvas offcanvas-start" tabindex="-1" id="mobileNavDrawer" aria-labelledby="mobileNavLabel" style="width: 268px; background: var(--cl-sidebar-bg);">
        <div class="offcanvas-header border-bottom" style="height: var(--cl-topbar-h);">
            <a href="index.php" id="mobileNavLabel" class="d-inline-flex align-items-center text-decoration-none" aria-label="CrateLedger Home">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 186 36" height="28" fill="none" role="img" aria-label="CrateLedger">
                    <rect x="1" y="2" width="32" height="32" rx="9" fill="#18181B"/>
                    <rect x="1.75" y="2.75" width="30.5" height="30.5" rx="8.25" stroke="#3F3F46" stroke-width="1"/>
                    <rect x="7.5" y="10.5" width="13.5" height="6.5" rx="2.2" fill="#FFFFFF"/>
                    <rect x="7.5" y="19.25" width="19" height="6.25" rx="2.2" fill="#E4E4E7"/>
                    <path d="M22.5 10.5H25.2C26.05 10.5 26.5 11.15 26.5 12V15.7C26.5 16.45 25.9 17 25.15 17H22.5V10.5Z" fill="#C2410C"/>
                    <circle cx="24.5" cy="13.75" r="1.05" fill="#18181B"/>
                    <rect x="14" y="21.6" width="6" height="1.6" rx="0.8" fill="#18181B"/>
                    <text x="42" y="24.2" font-family="Manrope, system-ui, -apple-system, sans-serif" font-size="18.5" font-weight="800" letter-spacing="-0.03em" class="cl-brand-wordmark" fill="#18181B">Crate<tspan class="cl-brand-wordmark-sub" fill="#52525B" font-weight="600">Ledger</tspan><tspan fill="#C2410C" font-weight="800">.</tspan></text>
                </svg>
            </a>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close navigation"></button>
        </div>
        <div class="offcanvas-body d-flex flex-column p-0">
            <nav class="cl-nav-list" aria-label="Mobile navigation">
                <div class="cl-nav-section-label">Menu</div>
                <?php $renderNavLinks(); ?>
            </nav>
            <div class="cl-sidebar-footer">
                <a href="login.php" class="btn btn-sm cl-btn-subtle w-100">
                    <?= $currentUser ? e($currentUser['full_name']) : 'Sign in' ?>
                </a>
            </div>
        </div>
    </div>

    <!-- Main Column -->
    <div class="cl-main-wrap">
        <header class="cl-topbar">
            <div class="cl-topbar-left">
                <button type="button" class="cl-icon-btn d-lg-none" data-bs-toggle="offcanvas" data-bs-target="#mobileNavDrawer" aria-controls="mobileNavDrawer" aria-label="Open menu">
                    <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/>
                    </svg>
                </button>
                <span class="cl-topbar-title"><?= e($pageTitle) ?></span>
            </div>

            <form action="products.php" method="get" class="cl-global-search d-none d-md-block" role="search">
                <svg class="cl-global-search-icon" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
                </svg>
                <label for="clGlobalSearch" class="visually-hidden">Search products or SKUs</label>
                <input type="search" id="clGlobalSearch" name="search" placeholder="Search products, SKUs...">
                <span class="cl-global-search-kbd" aria-hidden="true">⌘K</span>
            </form>

            <div class="cl-topbar-actions">
                <label for="currencySwitcher" class="visually-hidden">Display currency</label>
                <select id="currencySwitcher" class="form-select form-select-sm cl-currency-select" aria-label="Select display currency" title="Display currency">
                    <?php foreach ($allCurrencies as $cur): ?>
                        <option value="<?= e($cur['code']) ?>" <?= $cur['code'] === $activeCurrency['code'] ? 'selected' : '' ?>>
                            <?= e($cur['code'] . ' ' . $cur['symbol']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <button type="button" class="cl-icon-btn" data-bs-toggle="modal" data-bs-target="#operationsFlowModal" aria-label="Inventory operations flow" title="Operations Flow">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="5" cy="12" r="2.5"/><circle cx="19" cy="6" r="2.5"/><circle cx="19" cy="18" r="2.5"/>
                        <path d="M7.5 11.2L16.5 7"/><path d="M7.5 12.8L16.5 17"/>
                    </svg>
                </button>

                <button type="button" class="cl-icon-btn" id="themeToggleBtn" aria-label="Toggle dark mode" title="Toggle theme">
                    <svg id="themeIconSun" class="d-none" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"/>
                    </svg>
                    <svg id="themeIconMoon" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/>
                    </svg>
                </button>

                <button type="button" class="cl-icon-btn" id="lowStockDrawerBtn" data-bs-toggle="offcanvas" data-bs-target="#lowStockDrawer" aria-controls="lowStockDrawer" aria-label="Stock alerts">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/>
                        <path d="M13.73 21a2 2 0 0 1-3.46 0"/>
                    </svg>
                    <span class="cl-alert-count <?= $lowStockCount === 0 ? 'd-none' : '' ?>" id="topbarAlertCount" aria-live="polite"><?= $lowStockCount ?></span>
                </button>

                <div id="topbarAuthSlot">
                    <?php if ($currentUser): ?>
                        <div class="dropdown">
                            <button class="cl-user-chip dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                <span class="cl-avatar" aria-hidden="true"><?= e($currentUser['initials']) ?></span>
                                <span class="d-none d-sm-flex flex-column text-start lh-1">
                                    <span class="fw-semibold" style="font-size:0.82rem;"><?= e($currentUser['full_name']) ?></span>
                                    <span class="text-secondary" style="font-size:0.7rem;"><?= e(ucfirst($currentUser['role'])) ?></span>
                                </span>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end shadow-sm border">
                                <li><a class="dropdown-item small py-2" href="login.php">Account</a></li>
                                <li><button type="button" class="dropdown-item small py-2 text-danger" data-cl-action="logout">Sign out</button></li>
                            </ul>
                        </div>
                    <?php else: ?>
                        <div class="d-inline-flex align-items-center gap-2">
                            <a href="login.php" class="btn btn-sm cl-btn-subtle">Sign In</a>
                            <button type="button" class="btn btn-sm cl-btn-accent d-none d-sm-inline-flex align-items-center" data-cl-action="demo-login">
                                <span>Demo Login</span>
                            </button>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </header>

        <main id="mainContent" class="cl-content">
