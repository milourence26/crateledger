<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/validation.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

try {
    $pdo = db();

    if ($method === 'GET') {
        $search = trim((string) ($_GET['search'] ?? ''));
        $sql = "
            SELECT
                c.id,
                c.name,
                c.code,
                c.description,
                c.created_at,
                c.updated_at,
                COUNT(CASE WHEN p.is_active = 1 THEN 1 END) AS active_products,
                COUNT(p.id) AS total_products,
                COALESCE(SUM(CASE WHEN p.is_active = 1 THEN p.stock_quantity ELSE 0 END), 0) AS total_units,
                COALESCE(SUM(CASE WHEN p.is_active = 1 THEN p.stock_quantity * p.unit_cost ELSE 0 END), 0) AS inventory_value
            FROM categories c
            LEFT JOIN products p ON p.category_id = c.id
        ";
        $params = [];
        if ($search !== '') {
            $sql .= ' WHERE c.name LIKE ? OR c.code LIKE ? OR c.description LIKE ? ';
            $like = '%' . $search . '%';
            $params = [$like, $like, $like];
        }
        $sql .= ' GROUP BY c.id ORDER BY c.name ASC';

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $categories = $stmt->fetchAll();

        json_response([
            'ok' => true,
            'categories' => $categories,
        ]);
    }

    require_csrf_or_fail();
    require_write_access($method === 'DELETE');
    $input = read_json_input();

    if ($method === 'POST') {
        $validated = validate_category_payload($input);
        if ($validated['errors'] !== []) {
            json_response([
                'ok' => false,
                'error' => 'Please fix the highlighted category fields.',
                'errors' => $validated['errors'],
            ], 422);
        }

        $clean = $validated['clean'];
        $dupStmt = $pdo->prepare('SELECT name, code FROM categories WHERE name = ? OR code = ? LIMIT 1');
        $dupStmt->execute([$clean['name'], $clean['code']]);
        $dup = $dupStmt->fetch();
        if ($dup) {
            $errors = [];
            if (strcasecmp((string) $dup['name'], (string) $clean['name']) === 0) {
                $errors['name'] = 'A category with this name already exists.';
            }
            if (strcasecmp((string) $dup['code'], (string) $clean['code']) === 0) {
                $errors['code'] = 'This category code is already in use.';
            }
            json_response([
                'ok' => false,
                'error' => 'Duplicate category name or code.',
                'errors' => $errors,
            ], 422);
        }

        $stmt = $pdo->prepare('INSERT INTO categories (name, code, description) VALUES (?, ?, ?)');
        $stmt->execute([$clean['name'], $clean['code'], $clean['description']]);
        $id = (int) $pdo->lastInsertId();

        json_response([
            'ok' => true,
            'message' => "Category \"{$clean['name']}\" created.",
            'id' => $id,
        ], 201);
    }

    if ($method === 'PUT') {
        $id = filter_var($input['id'] ?? ($_GET['id'] ?? null), FILTER_VALIDATE_INT);
        if ($id === false || $id <= 0) {
            json_response(['ok' => false, 'error' => 'Valid category ID is required.'], 400);
        }

        $exists = $pdo->prepare('SELECT id FROM categories WHERE id = ? LIMIT 1');
        $exists->execute([$id]);
        if (!$exists->fetch()) {
            json_response(['ok' => false, 'error' => 'Category not found.'], 404);
        }

        $validated = validate_category_payload($input);
        if ($validated['errors'] !== []) {
            json_response([
                'ok' => false,
                'error' => 'Please fix the highlighted category fields.',
                'errors' => $validated['errors'],
            ], 422);
        }

        $clean = $validated['clean'];
        $dupStmt = $pdo->prepare('SELECT name, code FROM categories WHERE (name = ? OR code = ?) AND id <> ? LIMIT 1');
        $dupStmt->execute([$clean['name'], $clean['code'], $id]);
        $dup = $dupStmt->fetch();
        if ($dup) {
            $errors = [];
            if (strcasecmp((string) $dup['name'], (string) $clean['name']) === 0) {
                $errors['name'] = 'Another category already uses this name.';
            }
            if (strcasecmp((string) $dup['code'], (string) $clean['code']) === 0) {
                $errors['code'] = 'Another category already uses this code.';
            }
            json_response([
                'ok' => false,
                'error' => 'Duplicate category name or code.',
                'errors' => $errors,
            ], 422);
        }

        $stmt = $pdo->prepare('UPDATE categories SET name = ?, code = ?, description = ? WHERE id = ?');
        $stmt->execute([$clean['name'], $clean['code'], $clean['description'], $id]);

        json_response([
            'ok' => true,
            'message' => "Category \"{$clean['name']}\" updated.",
        ]);
    }

    if ($method === 'DELETE') {
        $id = filter_var($input['id'] ?? ($_GET['id'] ?? null), FILTER_VALIDATE_INT);
        if ($id === false || $id <= 0) {
            json_response(['ok' => false, 'error' => 'Valid category ID is required.'], 400);
        }

        $catStmt = $pdo->prepare('SELECT id, name FROM categories WHERE id = ? LIMIT 1');
        $catStmt->execute([$id]);
        $category = $catStmt->fetch();
        if (!$category) {
            json_response(['ok' => false, 'error' => 'Category not found.'], 404);
        }

        $countStmt = $pdo->prepare(
            'SELECT COUNT(*) AS total, SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) AS active_count
             FROM products WHERE category_id = ?'
        );
        $countStmt->execute([$id]);
        $counts = $countStmt->fetch();
        $totalLinked = (int) ($counts['total'] ?? 0);
        $activeLinked = (int) ($counts['active_count'] ?? 0);

        if ($totalLinked > 0) {
            $msg = $activeLinked > 0
                ? "Cannot delete \"{$category['name']}\" while {$activeLinked} active product(s) belong to it. Reassign those products first."
                : "Cannot delete \"{$category['name']}\" because {$totalLinked} archived product(s) still reference it for historical reports.";
            json_response([
                'ok' => false,
                'error' => $msg,
            ], 409);
        }

        $delStmt = $pdo->prepare('DELETE FROM categories WHERE id = ?');
        $delStmt->execute([$id]);

        json_response([
            'ok' => true,
            'message' => "Category \"{$category['name']}\" deleted.",
        ]);
    }

    json_response(['ok' => false, 'error' => 'Method not allowed.'], 405);
} catch (Throwable $e) {
    json_response(['ok' => false, 'error' => 'Unable to process category request.'], 500);
}
