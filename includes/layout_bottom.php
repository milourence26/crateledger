        </main>
    </div>
</div>

<!-- Low-Stock Notifications Offcanvas Drawer -->
<div class="offcanvas offcanvas-end" tabindex="-1" id="lowStockDrawer" aria-labelledby="lowStockDrawerTitle" style="width: 380px; max-width: 100vw;">
    <div class="offcanvas-header border-bottom">
        <h2 class="offcanvas-title h6 fw-semibold mb-0" id="lowStockDrawerTitle">Stock Alerts</h2>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close alerts"></button>
    </div>
    <div class="offcanvas-body p-0" id="lowStockDrawerBody">
        <div class="cl-empty-state small">Loading live stock alerts...</div>
    </div>
    <div class="border-top p-3 bg-light d-flex justify-content-between align-items-center gap-2">
        <a href="products.php?status=alerts" class="btn btn-sm cl-btn-subtle">View All Alerts</a>
        <a href="stock.php" class="btn btn-sm cl-btn-accent">Open Stock Ledger</a>
    </div>
</div>

<!-- Interactive Operations Flow Modal -->
<div class="modal fade" id="operationsFlowModal" tabindex="-1" aria-labelledby="operationsFlowTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border">
            <div class="modal-header border-bottom">
                <div>
                    <h2 class="modal-title h6 fw-bold mb-0" id="operationsFlowTitle">Inventory Operations Flow</h2>
                    <div class="small text-secondary">End-to-end lifecycle &mdash; click any stage to jump straight in</div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close flow"></button>
            </div>
            <div class="modal-body">
                <div class="cl-flow-pipeline">
                    <a href="categories.php" class="cl-flow-step">
                        <span class="cl-flow-num">01</span>
                        <div class="cl-flow-title">Organize Categories</div>
                        <div class="cl-flow-meta"><?= (int) ($navCounts['categories'] ?? 0) ?> groups</div>
                    </a>
                    <span class="cl-flow-arrow" aria-hidden="true">&rarr;</span>
                    <a href="products.php" class="cl-flow-step">
                        <span class="cl-flow-num">02</span>
                        <div class="cl-flow-title">Manage Products</div>
                        <div class="cl-flow-meta"><?= (int) ($navCounts['products'] ?? 0) ?> active SKUs</div>
                    </a>
                    <span class="cl-flow-arrow" aria-hidden="true">&rarr;</span>
                    <a href="stock.php?mode=in" class="cl-flow-step">
                        <span class="cl-flow-num">03</span>
                        <div class="cl-flow-title">Stock In &amp; Out</div>
                        <div class="cl-flow-meta"><?= (int) ($navCounts['in'] ?? 0) ?> IN &middot; <?= (int) ($navCounts['out'] ?? 0) ?> OUT</div>
                    </a>
                    <span class="cl-flow-arrow" aria-hidden="true">&rarr;</span>
                    <a href="products.php?status=low" class="cl-flow-step">
                        <span class="cl-flow-num">04</span>
                        <div class="cl-flow-title">Low-Stock Alerts</div>
                        <div class="cl-flow-meta"><?= (int) ($navCounts['alerts'] ?? 0) ?> need restock</div>
                    </a>
                    <span class="cl-flow-arrow" aria-hidden="true">&rarr;</span>
                    <a href="reports.php" class="cl-flow-step">
                        <span class="cl-flow-num">05</span>
                        <div class="cl-flow-title">Sales &amp; CSV Export</div>
                        <div class="cl-flow-meta">Live analytics</div>
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Accessible Toast Container -->
<div class="toast-container position-fixed bottom-0 end-0 p-3 cl-toast-container" id="clToastContainer" aria-live="polite" aria-atomic="true"></div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
<script src="assets/js/toast.js"></script>
<script src="assets/js/api.js"></script>
<script src="assets/js/validation.js"></script>
<script src="assets/js/layout.js"></script>
<?php if (!empty($flashToast)): ?>
<script>
    window.addEventListener('DOMContentLoaded', function () {
        window.CLToast.show(<?= json_encode($flashToast['message']) ?>, <?= json_encode($flashToast['type']) ?>);
    });
</script>
<?php endif; ?>
<?php if (!empty($pageScripts) && is_array($pageScripts)): ?>
    <?php foreach ($pageScripts as $scriptPath): ?>
        <script src="<?= e($scriptPath) ?>"></script>
    <?php endforeach; ?>
<?php endif; ?>
</body>
</html>
