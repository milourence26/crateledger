<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/validation.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

function fetch_low_stock_alerts(PDO $pdo): array
{
    $stmt = $pdo->query("
        SELECT
            p.id, p.sku, p.name, p.unit_label, p.stock_quantity, p.reorder_level,
            p.unit_cost, p.unit_price, p.supplier_name,
            c.name AS category_name, c.code AS category_code
        FROM products p
        INNER JOIN categories c ON c.id = p.category_id
        WHERE p.is_active = 1 AND p.stock_quantity <= p.reorder_level
        ORDER BY (p.stock_quantity = 0) DESC,
                 (p.stock_quantity / GREATEST(p.reorder_level, 1)) ASC,
                 p.name ASC
    ");
    return $stmt->fetchAll();
}

try {
    $pdo = db();

    if ($method === 'GET') {
        $action = strtolower(trim((string) ($_GET['action'] ?? 'movements')));

        if ($action === 'alerts') {
            $alerts = fetch_low_stock_alerts($pdo);
            json_response([
                'ok' => true,
                'alerts' => $alerts,
                'count' => count($alerts),
            ]);
        }

        $type = strtoupper(trim((string) ($_GET['type'] ?? '')));
        $reason = strtolower(trim((string) ($_GET['reason'] ?? '')));
        $productIdFilter = filter_var($_GET['product_id'] ?? null, FILTER_VALIDATE_INT);
        $search = trim((string) ($_GET['search'] ?? ''));
        $from = trim((string) ($_GET['from'] ?? ''));
        $to = trim((string) ($_GET['to'] ?? ''));
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = min(50, max(5, (int) ($_GET['per_page'] ?? 15)));

        $where = ['1=1'];
        $params = [];

        if ($productIdFilter !== false && $productIdFilter > 0) {
            $where[] = 'sm.product_id = ?';
            $params[] = $productIdFilter;
        }

        if (in_array($type, ['IN', 'OUT'], true)) {
            $where[] = 'sm.movement_type = ?';
            $params[] = $type;
        }
        if (in_array($reason, ['restock', 'sale', 'return', 'damaged', 'adjustment'], true)) {
            $where[] = 'sm.reason = ?';
            $params[] = $reason;
        }
        if ($search !== '') {
            $where[] = '(p.sku LIKE ? OR p.name LIKE ? OR sm.reference_no LIKE ? OR sm.notes LIKE ?)';
            $like = '%' . $search . '%';
            array_push($params, $like, $like, $like, $like);
        }
        if ($from !== '' && strtotime($from) !== false) {
            $where[] = 'sm.occurred_at >= ?';
            $params[] = date('Y-m-d 00:00:00', strtotime($from));
        }
        if ($to !== '' && strtotime($to) !== false) {
            $where[] = 'sm.occurred_at <= ?';
            $params[] = date('Y-m-d 23:59:59', strtotime($to));
        }

        $whereSql = implode(' AND ', $where);

        $summaryStmt = $pdo->prepare("
            SELECT
                COUNT(*) AS total_records,
                COALESCE(SUM(CASE WHEN sm.movement_type = 'IN' THEN sm.quantity ELSE 0 END), 0) AS total_in_units,
                COALESCE(SUM(CASE WHEN sm.movement_type = 'OUT' THEN sm.quantity ELSE 0 END), 0) AS total_out_units,
                COALESCE(SUM(CASE WHEN sm.movement_type = 'OUT' AND sm.reason = 'sale' THEN sm.total_amount ELSE 0 END), 0) AS sales_value,
                COALESCE(SUM(CASE WHEN sm.movement_type = 'IN' AND sm.reason = 'restock' THEN sm.total_amount ELSE 0 END), 0) AS restock_cost
            FROM stock_movements sm
            INNER JOIN products p ON p.id = sm.product_id
            WHERE {$whereSql}
        ");
        $summaryStmt->execute($params);
        $summary = $summaryStmt->fetch() ?: [];

        $total = (int) ($summary['total_records'] ?? 0);
        $totalPages = max(1, (int) ceil($total / $perPage));
        $page = min($page, $totalPages);
        $offset = ($page - 1) * $perPage;

        $listSql = "
            SELECT
                sm.id, sm.product_id, sm.movement_type, sm.reason, sm.quantity,
                sm.unit_cost_at_time, sm.unit_price_at_time, sm.total_amount,
                sm.reference_no, sm.notes, sm.occurred_at,
                p.sku, p.name AS product_name, p.unit_label, p.is_active AS product_active,
                c.name AS category_name,
                COALESCE(u.full_name, 'Guest Reviewer') AS recorded_by
            FROM stock_movements sm
            INNER JOIN products p ON p.id = sm.product_id
            INNER JOIN categories c ON c.id = p.category_id
            LEFT JOIN users u ON u.id = sm.user_id
            WHERE {$whereSql}
            ORDER BY sm.occurred_at DESC, sm.id DESC
            LIMIT {$perPage} OFFSET {$offset}
        ";
        $stmt = $pdo->prepare($listSql);
        $stmt->execute($params);
        $movements = $stmt->fetchAll();

        $lowStockCount = (int) $pdo->query(
            'SELECT COUNT(*) FROM products WHERE is_active = 1 AND stock_quantity <= reorder_level'
        )->fetchColumn();

        json_response([
            'ok' => true,
            'movements' => $movements,
            'pagination' => [
                'page' => $page,
                'per_page' => $perPage,
                'total' => $total,
                'total_pages' => $totalPages,
            ],
            'summary' => $summary,
            'low_stock_count' => $lowStockCount,
        ]);
    }

    if ($method === 'POST') {
        require_csrf_or_fail();
        require_write_access(false);
        $input = read_json_input();
        $action = strtolower(trim((string) ($_GET['action'] ?? $input['action'] ?? '')));

        // 1-Click Accounting Reversal (posts an offsetting adjustment entry atomically)
        if ($action === 'reverse') {
            $mvId = filter_var($input['id'] ?? ($_GET['id'] ?? null), FILTER_VALIDATE_INT);
            if ($mvId === false || $mvId <= 0) {
                json_response(['ok' => false, 'error' => 'Valid movement ID is required.'], 400);
            }

            $pdo->beginTransaction();
            try {
                $origStmt = $pdo->prepare('SELECT * FROM stock_movements WHERE id = ? LIMIT 1');
                $origStmt->execute([$mvId]);
                $orig = $origStmt->fetch();
                if (!$orig) {
                    $pdo->rollBack();
                    json_response(['ok' => false, 'error' => 'Stock movement not found.'], 404);
                }

                $origRef = (string) ($orig['reference_no'] ?? '');
                if (str_starts_with($origRef, 'REV-')) {
                    $pdo->rollBack();
                    json_response(['ok' => false, 'error' => 'Reversal entries cannot be reversed again.'], 409);
                }

                $revRef = 'REV-' . $mvId;
                $alreadyStmt = $pdo->prepare('SELECT id FROM stock_movements WHERE reference_no = ? LIMIT 1');
                $alreadyStmt->execute([$revRef]);
                if ($alreadyStmt->fetch()) {
                    $pdo->rollBack();
                    json_response(['ok' => false, 'error' => "Movement #{$mvId} has already been reversed."], 409);
                }

                $lockStmt = $pdo->prepare(
                    'SELECT id, sku, name, unit_label, stock_quantity, reorder_level FROM products WHERE id = ? FOR UPDATE'
                );
                $lockStmt->execute([(int) $orig['product_id']]);
                $product = $lockStmt->fetch();
                if (!$product) {
                    $pdo->rollBack();
                    json_response(['ok' => false, 'error' => 'Linked product no longer exists.'], 404);
                }

                $revType = $orig['movement_type'] === 'IN' ? 'OUT' : 'IN';
                $qty = (int) $orig['quantity'];
                $currentQty = (int) $product['stock_quantity'];
                $newQty = $revType === 'IN' ? $currentQty + $qty : $currentQty - $qty;

                if ($newQty < 0) {
                    $pdo->rollBack();
                    json_response([
                        'ok' => false,
                        'error' => "Cannot reverse Stock-In #{$mvId}: only {$currentQty} {$product['unit_label']} remain on hand.",
                    ], 422);
                }

                $note = $origRef !== ''
                    ? "Reversal of #{$mvId} ({$origRef})"
                    : "Reversal of movement #{$mvId}";

                $insStmt = $pdo->prepare(
                    'INSERT INTO stock_movements
                     (product_id, user_id, movement_type, reason, quantity, unit_cost_at_time, unit_price_at_time, total_amount, reference_no, notes, occurred_at)
                     VALUES (?, ?, ?, "adjustment", ?, ?, ?, ?, ?, ?, NOW())'
                );
                $insStmt->execute([
                    (int) $orig['product_id'],
                    current_user_id(),
                    $revType,
                    $qty,
                    (float) $orig['unit_cost_at_time'],
                    (float) $orig['unit_price_at_time'],
                    (float) $orig['total_amount'],
                    $revRef,
                    $note,
                ]);
                $revId = (int) $pdo->lastInsertId();

                $pdo->prepare('UPDATE products SET stock_quantity = ? WHERE id = ?')
                    ->execute([$newQty, (int) $orig['product_id']]);
                $pdo->commit();

                $lowStockCount = (int) $pdo->query(
                    'SELECT COUNT(*) FROM products WHERE is_active = 1 AND stock_quantity <= reorder_level'
                )->fetchColumn();

                json_response([
                    'ok' => true,
                    'id' => $revId,
                    'reference_no' => $revRef,
                    'new_stock' => $newQty,
                    'low_stock_count' => $lowStockCount,
                    'message' => "Reversed movement #{$mvId} ({$revRef}). New {$product['sku']} balance: {$newQty} {$product['unit_label']}.",
                ], 201);
            } catch (Throwable $txErr) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $txErr;
            }
        }

        $validated = validate_stock_movement_payload($input);
        if ($validated['errors'] !== []) {
            json_response([
                'ok' => false,
                'error' => 'Please fix the highlighted stock movement fields.',
                'errors' => $validated['errors'],
            ], 422);
        }

        $clean = $validated['clean'];

        $pdo->beginTransaction();
        try {
            $lockStmt = $pdo->prepare(
                'SELECT id, sku, name, unit_label, unit_cost, unit_price, stock_quantity, reorder_level
                 FROM products WHERE id = ? AND is_active = 1 FOR UPDATE'
            );
            $lockStmt->execute([$clean['product_id']]);
            $product = $lockStmt->fetch();

            if (!$product) {
                $pdo->rollBack();
                json_response([
                    'ok' => false,
                    'error' => 'Selected product was not found or has been archived.',
                    'errors' => ['product_id' => 'Product is unavailable.'],
                ], 404);
            }

            $currentQty = (int) $product['stock_quantity'];
            $delta = (int) $clean['quantity'];
            $newQty = $clean['movement_type'] === 'IN' ? $currentQty + $delta : $currentQty - $delta;

            if ($newQty < 0) {
                $pdo->rollBack();
                $unit = (string) $product['unit_label'];
                json_response([
                    'ok' => false,
                    'error' => "Insufficient stock for {$product['sku']}. Only {$currentQty} {$unit} available.",
                    'errors' => [
                        'quantity' => "Cannot dispatch {$delta} {$unit}; only {$currentQty} {$unit} currently on hand.",
                    ],
                ], 422);
            }

            $unitCost = (float) $product['unit_cost'];
            $unitPrice = $clean['unit_price_at_time'] !== null
                ? (float) $clean['unit_price_at_time']
                : (float) $product['unit_price'];

            $isSaleOrReturn = in_array($clean['reason'], ['sale', 'return'], true);
            $totalAmount = round($delta * ($isSaleOrReturn ? $unitPrice : $unitCost), 2);

            $ref = $clean['reference_no'];
            if ($ref === '') {
                $prefix = match (true) {
                    $clean['movement_type'] === 'IN' && $clean['reason'] === 'restock' => 'PO',
                    $clean['reason'] === 'sale' => 'SO',
                    $clean['reason'] === 'return' => 'RT',
                    default => 'ADJ',
                };
                $ref = $prefix . '-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));
            }

            $insertStmt = $pdo->prepare(
                'INSERT INTO stock_movements
                 (product_id, user_id, movement_type, reason, quantity, unit_cost_at_time, unit_price_at_time, total_amount, reference_no, notes, occurred_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $insertStmt->execute([
                $clean['product_id'],
                current_user_id(),
                $clean['movement_type'],
                $clean['reason'],
                $delta,
                $unitCost,
                $unitPrice,
                $totalAmount,
                $ref,
                $clean['notes'],
                $clean['occurred_at'],
            ]);
            $movementId = (int) $pdo->lastInsertId();

            $updateStmt = $pdo->prepare('UPDATE products SET stock_quantity = ? WHERE id = ?');
            $updateStmt->execute([$newQty, $clean['product_id']]);

            $pdo->commit();

            $lowStockCount = (int) $pdo->query(
                'SELECT COUNT(*) FROM products WHERE is_active = 1 AND stock_quantity <= reorder_level'
            )->fetchColumn();

            $reorder = (int) $product['reorder_level'];
            $lowWarning = ($clean['movement_type'] === 'OUT' && $newQty <= $reorder);

            json_response([
                'ok' => true,
                'id' => $movementId,
                'reference_no' => $ref,
                'previous_stock' => $currentQty,
                'new_stock' => $newQty,
                'low_stock_triggered' => $lowWarning,
                'low_stock_count' => $lowStockCount,
                'message' => sprintf(
                    'Stock-%s recorded (%d %s of %s). New balance: %d %s.',
                    $clean['movement_type'],
                    $delta,
                    $product['unit_label'],
                    $product['sku'],
                    $newQty,
                    $product['unit_label']
                ),
            ], 201);
        } catch (Throwable $txErr) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $txErr;
        }
    }

    json_response(['ok' => false, 'error' => 'Method not allowed.'], 405);
} catch (Throwable $e) {
    json_response(['ok' => false, 'error' => 'Unable to process stock movement request.'], 500);
}
