<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/validation.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

function count_low_stock_products(PDO $pdo): int
{
    return (int) $pdo->query(
        'SELECT COUNT(*) FROM products WHERE is_active = 1 AND stock_quantity <= reorder_level'
    )->fetchColumn();
}

try {
    $pdo = db();

    if ($method === 'GET') {
        $singleId = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
        if ($singleId !== false && $singleId > 0) {
            $stmt = $pdo->prepare(
                'SELECT p.*, c.name AS category_name, c.code AS category_code,
                        (SELECT COUNT(*) FROM stock_movements sm WHERE sm.product_id = p.id) AS movement_count
                 FROM products p
                 INNER JOIN categories c ON c.id = p.category_id
                 WHERE p.id = ? AND p.is_active = 1 LIMIT 1'
            );
            $stmt->execute([$singleId]);
            $product = $stmt->fetch();
            if (!$product) {
                json_response(['ok' => false, 'error' => 'Product not found.'], 404);
            }
            json_response(['ok' => true, 'product' => $product]);
        }

        // Lightweight full list for select dropdowns (e.g., Stock-In/Out modal)
        if (isset($_GET['all']) && $_GET['all'] === '1') {
            $stmt = $pdo->query(
                'SELECT p.id, p.sku, p.name, p.unit_label, p.unit_cost, p.unit_price,
                        p.stock_quantity, p.reorder_level, c.name AS category_name
                 FROM products p
                 INNER JOIN categories c ON c.id = p.category_id
                 WHERE p.is_active = 1
                 ORDER BY p.name ASC'
            );
            json_response([
                'ok' => true,
                'products' => $stmt->fetchAll(),
            ]);
        }

        $search = trim((string) ($_GET['search'] ?? ''));
        $categoryId = filter_var($_GET['category_id'] ?? null, FILTER_VALIDATE_INT);
        $status = strtolower(trim((string) ($_GET['status'] ?? '')));
        $sort = strtolower(trim((string) ($_GET['sort'] ?? 'name_asc')));
        $format = strtolower(trim((string) ($_GET['format'] ?? 'json')));
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = min(50, max(5, (int) ($_GET['per_page'] ?? 10)));

        $where = [$status === 'archived' ? 'p.is_active = 0' : 'p.is_active = 1'];
        $params = [];

        if ($search !== '') {
            $where[] = '(p.sku LIKE ? OR p.name LIKE ? OR p.supplier_name LIKE ?)';
            $like = '%' . $search . '%';
            array_push($params, $like, $like, $like);
        }

        if ($categoryId !== false && $categoryId > 0) {
            $where[] = 'p.category_id = ?';
            $params[] = $categoryId;
        }

        if ($status === 'out') {
            $where[] = 'p.stock_quantity = 0';
        } elseif ($status === 'low') {
            $where[] = 'p.stock_quantity > 0 AND p.stock_quantity <= p.reorder_level';
        } elseif ($status === 'alerts') {
            $where[] = 'p.stock_quantity <= p.reorder_level';
        } elseif ($status === 'ok') {
            $where[] = 'p.stock_quantity > p.reorder_level';
        }

        $whereSql = implode(' AND ', $where);

        $orderBy = match ($sort) {
            'name_desc' => 'p.name DESC',
            'stock_asc' => 'p.stock_quantity ASC, p.name ASC',
            'stock_desc' => 'p.stock_quantity DESC, p.name ASC',
            'price_desc' => 'p.unit_price DESC, p.name ASC',
            'updated_desc' => 'p.updated_at DESC',
            default => 'p.name ASC',
        };

        // Inventory Stock Sheet CSV Export (multi-currency + formula-injection safe)
        if ($format === 'csv') {
            $csvStmt = $pdo->prepare("
                SELECT
                    p.sku, p.name, c.name AS category_name, p.supplier_name,
                    p.unit_label, p.unit_cost, p.unit_price,
                    p.stock_quantity, p.reorder_level, p.is_active
                FROM products p
                INNER JOIN categories c ON c.id = p.category_id
                WHERE {$whereSql}
                ORDER BY {$orderBy}
            ");
            $csvStmt->execute($params);
            $rows = $csvStmt->fetchAll();

            $cur = current_currency();
            $dec = $cur['decimals'];
            $filename = sprintf('crateledger-inventory-%s-%s.csv', strtolower($cur['code']), date('Y-m-d'));
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            header('X-Content-Type-Options: nosniff');

            $out = fopen('php://output', 'w');
            if ($out !== false) {
                fputcsv($out, [
                    'SKU', 'Product', 'Category', 'Supplier', 'Status',
                    'Stock Qty', 'Unit', 'Reorder Level', 'Currency',
                    'Unit Cost', 'Selling Price', 'Stock Cost Value'
                ]);
                foreach ($rows as $row) {
                    $qty = (int) $row['stock_quantity'];
                    $reorder = (int) $row['reorder_level'];
                    $stLabel = ((int) $row['is_active'] === 0)
                        ? 'Archived'
                        : product_stock_status($qty, $reorder)['label'];
                    fputcsv($out, [
                        sanitize_csv_cell($row['sku']),
                        sanitize_csv_cell($row['name']),
                        sanitize_csv_cell($row['category_name']),
                        sanitize_csv_cell($row['supplier_name']),
                        $stLabel,
                        $qty,
                        sanitize_csv_cell($row['unit_label']),
                        $reorder,
                        $cur['code'],
                        number_format(convert_currency($row['unit_cost']), $dec, '.', ''),
                        number_format(convert_currency($row['unit_price']), $dec, '.', ''),
                        number_format(convert_currency((float) $row['unit_cost'] * $qty), $dec, '.', ''),
                    ]);
                }
                fclose($out);
            }
            exit;
        }

        $countStmt = $pdo->prepare("SELECT COUNT(*) FROM products p WHERE {$whereSql}");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();
        $totalPages = max(1, (int) ceil($total / $perPage));
        $page = min($page, $totalPages);
        $offset = ($page - 1) * $perPage;

        $listSql = "
            SELECT
                p.id, p.category_id, p.sku, p.name, p.unit_label,
                p.unit_cost, p.unit_price, p.stock_quantity, p.reorder_level,
                p.supplier_name, p.image_path, p.description, p.is_active, p.updated_at,
                c.name AS category_name, c.code AS category_code,
                (SELECT COUNT(*) FROM stock_movements sm WHERE sm.product_id = p.id) AS movement_count
            FROM products p
            INNER JOIN categories c ON c.id = p.category_id
            WHERE {$whereSql}
            ORDER BY {$orderBy}
            LIMIT {$perPage} OFFSET {$offset}
        ";
        $stmt = $pdo->prepare($listSql);
        $stmt->execute($params);
        $products = $stmt->fetchAll();

        $summary = $pdo->query("
            SELECT
                SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) AS total_active,
                SUM(CASE WHEN is_active = 0 THEN 1 ELSE 0 END) AS archived_count,
                SUM(CASE WHEN is_active = 1 AND stock_quantity = 0 THEN 1 ELSE 0 END) AS out_count,
                SUM(CASE WHEN is_active = 1 AND stock_quantity > 0 AND stock_quantity <= reorder_level THEN 1 ELSE 0 END) AS low_count,
                COALESCE(SUM(CASE WHEN is_active = 1 THEN stock_quantity * unit_cost ELSE 0 END), 0) AS inventory_value
            FROM products
        ")->fetch();

        json_response([
            'ok' => true,
            'products' => $products,
            'pagination' => [
                'page' => $page,
                'per_page' => $perPage,
                'total' => $total,
                'total_pages' => $totalPages,
            ],
            'summary' => $summary,
            'low_stock_count' => (int) (($summary['out_count'] ?? 0) + ($summary['low_count'] ?? 0)),
        ]);
    }

    require_csrf_or_fail();
    $input = read_json_input();
    $action = strtolower(trim((string) ($_GET['action'] ?? $input['action'] ?? '')));
    $effectiveMethod = $method;
    if ($method === 'POST' && !empty($input['_method'])) {
        $override = strtoupper(trim((string) $input['_method']));
        if (in_array($override, ['PUT', 'DELETE'], true)) {
            $effectiveMethod = $override;
        }
    }
    require_write_access($effectiveMethod === 'DELETE');

    if ($method === 'POST' && $action === 'restore') {
        $id = filter_var($input['id'] ?? ($_GET['id'] ?? null), FILTER_VALIDATE_INT);
        if ($id === false || $id <= 0) {
            json_response(['ok' => false, 'error' => 'Valid product ID is required.'], 400);
        }
        $check = $pdo->prepare('SELECT id, name FROM products WHERE id = ? AND is_active = 0 LIMIT 1');
        $check->execute([$id]);
        $archived = $check->fetch();
        if (!$archived) {
            json_response(['ok' => false, 'error' => 'Archived product not found.'], 404);
        }
        $pdo->prepare('UPDATE products SET is_active = 1 WHERE id = ?')->execute([$id]);
        json_response([
            'ok' => true,
            'message' => "\"{$archived['name']}\" restored to active catalog.",
            'low_stock_count' => count_low_stock_products($pdo),
        ]);
    }

    if ($effectiveMethod === 'POST') {
        $validated = validate_product_payload($input);
        if ($validated['errors'] !== []) {
            json_response([
                'ok' => false,
                'error' => 'Please fix the highlighted product fields.',
                'errors' => $validated['errors'],
            ], 422);
        }

        $clean = $validated['clean'];

        $catCheck = $pdo->prepare('SELECT id FROM categories WHERE id = ? LIMIT 1');
        $catCheck->execute([$clean['category_id']]);
        if (!$catCheck->fetch()) {
            json_response([
                'ok' => false,
                'error' => 'Selected category does not exist.',
                'errors' => ['category_id' => 'Selected category does not exist.'],
            ], 422);
        }

        $skuCheck = $pdo->prepare('SELECT id FROM products WHERE sku = ? LIMIT 1');
        $skuCheck->execute([$clean['sku']]);
        if ($skuCheck->fetch()) {
            json_response([
                'ok' => false,
                'error' => 'A product with this SKU already exists.',
                'errors' => ['sku' => 'This SKU is already assigned to another product.'],
            ], 422);
        }

        $imagePath = '';
        if (!empty($_FILES['image']) && is_array($_FILES['image'])) {
            $upload = store_uploaded_product_image($_FILES['image']);
            if (!$upload['ok']) {
                json_response([
                    'ok' => false,
                    'error' => $upload['error'] ?: 'Invalid product image.',
                    'errors' => ['image' => $upload['error'] ?: 'Invalid product image.'],
                ], 422);
            }
            if ($upload['path'] !== null) {
                $imagePath = $upload['path'];
            }
        }

        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO products
                 (category_id, sku, name, unit_label, unit_cost, unit_price, stock_quantity, reorder_level, supplier_name, image_path, description, is_active)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)'
            );
            $stmt->execute([
                $clean['category_id'],
                $clean['sku'],
                $clean['name'],
                $clean['unit_label'],
                $clean['unit_cost'],
                $clean['unit_price'],
                $clean['stock_quantity'],
                $clean['reorder_level'],
                $clean['supplier_name'],
                $imagePath,
                $clean['description'],
            ]);
            $productId = (int) $pdo->lastInsertId();

            // Record initial opening stock movement for ledger traceability
            if ($clean['stock_quantity'] > 0) {
                $totalAmount = round($clean['stock_quantity'] * $clean['unit_cost'], 2);
                $mvStmt = $pdo->prepare(
                    'INSERT INTO stock_movements
                     (product_id, user_id, movement_type, reason, quantity, unit_cost_at_time, unit_price_at_time, total_amount, reference_no, notes, occurred_at)
                     VALUES (?, ?, "IN", "restock", ?, ?, ?, ?, ?, ?, NOW())'
                );
                $mvStmt->execute([
                    $productId,
                    current_user_id(),
                    $clean['stock_quantity'],
                    $clean['unit_cost'],
                    $clean['unit_price'],
                    $totalAmount,
                    'INIT-' . $clean['sku'],
                    'Opening stock balance recorded on product creation',
                ]);
            }

            $pdo->commit();
        } catch (Throwable $txErr) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            delete_uploaded_product_image($imagePath);
            throw $txErr;
        }

        json_response([
            'ok' => true,
            'message' => "Product \"{$clean['name']}\" created.",
            'id' => $productId,
            'low_stock_count' => count_low_stock_products($pdo),
        ], 201);
    }

    if ($effectiveMethod === 'PUT') {
        $id = filter_var($input['id'] ?? ($_GET['id'] ?? null), FILTER_VALIDATE_INT);
        if ($id === false || $id <= 0) {
            json_response(['ok' => false, 'error' => 'Valid product ID is required.'], 400);
        }

        $existingStmt = $pdo->prepare('SELECT id, image_path FROM products WHERE id = ? AND is_active = 1 LIMIT 1');
        $existingStmt->execute([$id]);
        $existingProd = $existingStmt->fetch();
        if (!$existingProd) {
            json_response(['ok' => false, 'error' => 'Product not found.'], 404);
        }

        $validated = validate_product_payload($input);
        if ($validated['errors'] !== []) {
            json_response([
                'ok' => false,
                'error' => 'Please fix the highlighted product fields.',
                'errors' => $validated['errors'],
            ], 422);
        }

        $clean = $validated['clean'];

        $catCheck = $pdo->prepare('SELECT id FROM categories WHERE id = ? LIMIT 1');
        $catCheck->execute([$clean['category_id']]);
        if (!$catCheck->fetch()) {
            json_response([
                'ok' => false,
                'error' => 'Selected category does not exist.',
                'errors' => ['category_id' => 'Selected category does not exist.'],
            ], 422);
        }

        $skuCheck = $pdo->prepare('SELECT id FROM products WHERE sku = ? AND id <> ? LIMIT 1');
        $skuCheck->execute([$clean['sku'], $id]);
        if ($skuCheck->fetch()) {
            json_response([
                'ok' => false,
                'error' => 'Another product already uses this SKU.',
                'errors' => ['sku' => 'Another product already uses this SKU.'],
            ], 422);
        }

        $oldImagePath = (string) ($existingProd['image_path'] ?? '');
        $newImagePath = $oldImagePath;
        $removeImage = !empty($input['remove_image']) && (string) $input['remove_image'] === '1';

        if (!empty($_FILES['image']) && is_array($_FILES['image'])) {
            $upload = store_uploaded_product_image($_FILES['image']);
            if (!$upload['ok']) {
                json_response([
                    'ok' => false,
                    'error' => $upload['error'] ?: 'Invalid product image.',
                    'errors' => ['image' => $upload['error'] ?: 'Invalid product image.'],
                ], 422);
            }
            if ($upload['path'] !== null) {
                $newImagePath = $upload['path'];
            }
        } elseif ($removeImage) {
            $newImagePath = '';
        }

        $stmt = $pdo->prepare(
            'UPDATE products
             SET category_id = ?, sku = ?, name = ?, unit_label = ?, unit_cost = ?,
                 unit_price = ?, stock_quantity = ?, reorder_level = ?, supplier_name = ?, image_path = ?, description = ?
             WHERE id = ?'
        );
        $stmt->execute([
            $clean['category_id'],
            $clean['sku'],
            $clean['name'],
            $clean['unit_label'],
            $clean['unit_cost'],
            $clean['unit_price'],
            $clean['stock_quantity'],
            $clean['reorder_level'],
            $clean['supplier_name'],
            $newImagePath,
            $clean['description'],
            $id,
        ]);

        if ($oldImagePath !== '' && $oldImagePath !== $newImagePath) {
            delete_uploaded_product_image($oldImagePath);
        }

        json_response([
            'ok' => true,
            'message' => "Product \"{$clean['name']}\" updated.",
            'low_stock_count' => count_low_stock_products($pdo),
        ]);
    }

    if ($effectiveMethod === 'DELETE') {
        $id = filter_var($input['id'] ?? ($_GET['id'] ?? null), FILTER_VALIDATE_INT);
        if ($id === false || $id <= 0) {
            json_response(['ok' => false, 'error' => 'Valid product ID is required.'], 400);
        }

        $prodStmt = $pdo->prepare('SELECT id, name, image_path FROM products WHERE id = ? AND is_active = 1 LIMIT 1');
        $prodStmt->execute([$id]);
        $product = $prodStmt->fetch();
        if (!$product) {
            json_response(['ok' => false, 'error' => 'Product not found.'], 404);
        }

        $mvCountStmt = $pdo->prepare('SELECT COUNT(*) FROM stock_movements WHERE product_id = ?');
        $mvCountStmt->execute([$id]);
        $movementCount = (int) $mvCountStmt->fetchColumn();

        if ($movementCount > 0) {
            $arcStmt = $pdo->prepare('UPDATE products SET is_active = 0 WHERE id = ?');
            $arcStmt->execute([$id]);
            json_response([
                'ok' => true,
                'archived' => true,
                'message' => "\"{$product['name']}\" archived (sales & stock history preserved for reports).",
                'low_stock_count' => count_low_stock_products($pdo),
            ]);
        }

        $delStmt = $pdo->prepare('DELETE FROM products WHERE id = ?');
        $delStmt->execute([$id]);
        delete_uploaded_product_image((string) ($product['image_path'] ?? ''));
        json_response([
            'ok' => true,
            'archived' => false,
            'message' => "\"{$product['name']}\" permanently deleted.",
            'low_stock_count' => count_low_stock_products($pdo),
        ]);
    }

    json_response(['ok' => false, 'error' => 'Method not allowed.'], 405);
} catch (Throwable $e) {
    json_response(['ok' => false, 'error' => 'Unable to process product request.'], 500);
}
