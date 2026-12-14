<?php
declare(strict_types=1);

/**
 * Validation helpers returning associative field => error message maps.
 */

function normalize_str(mixed $value): string
{
    return trim((string) ($value ?? ''));
}

/**
 * @param array<string, mixed> $data
 * @return array{errors:array<string,string>,clean:array<string,mixed>}
 */
function validate_category_payload(array $data): array
{
    $errors = [];
    $name = normalize_str($data['name'] ?? '');
    $code = strtoupper(normalize_str($data['code'] ?? ''));
    $description = normalize_str($data['description'] ?? '');

    if ($name === '') {
        $errors['name'] = 'Category name is required.';
    } elseif (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
        $errors['name'] = 'Category name must be between 2 and 100 characters.';
    }

    if ($code === '') {
        $errors['code'] = 'Category code is required.';
    } elseif (!preg_match('/^[A-Z0-9-]{2,12}$/', $code)) {
        $errors['code'] = 'Use 2–12 uppercase letters, numbers, or hyphens (e.g., HW, AUDIO-01).';
    }

    if (mb_strlen($description) > 255) {
        $errors['description'] = 'Description cannot exceed 255 characters.';
    }

    return [
        'errors' => $errors,
        'clean' => [
            'name' => $name,
            'code' => $code,
            'description' => $description,
        ],
    ];
}

/**
 * @param array<string, mixed> $data
 * @return array{errors:array<string,string>,clean:array<string,mixed>}
 */
function validate_product_payload(array $data): array
{
    $errors = [];

    $sku = strtoupper(normalize_str($data['sku'] ?? ''));
    $name = normalize_str($data['name'] ?? '');
    $categoryId = filter_var($data['category_id'] ?? null, FILTER_VALIDATE_INT);
    $unitLabel = normalize_str($data['unit_label'] ?? 'pcs');
    $unitCostRaw = $data['unit_cost'] ?? '';
    $unitPriceRaw = $data['unit_price'] ?? '';
    $stockQtyRaw = $data['stock_quantity'] ?? 0;
    $reorderRaw = $data['reorder_level'] ?? 5;
    $supplierName = normalize_str($data['supplier_name'] ?? '');
    $description = normalize_str($data['description'] ?? '');

    if ($sku === '') {
        $errors['sku'] = 'SKU is required.';
    } elseif (!preg_match('/^[A-Z0-9_-]{2,40}$/', $sku)) {
        $errors['sku'] = 'SKU must be 2–40 uppercase letters, digits, hyphens, or underscores.';
    }

    if ($name === '') {
        $errors['name'] = 'Product name is required.';
    } elseif (mb_strlen($name) < 2 || mb_strlen($name) > 160) {
        $errors['name'] = 'Product name must be between 2 and 160 characters.';
    }

    if ($categoryId === false || $categoryId <= 0) {
        $errors['category_id'] = 'Please select a valid category.';
    }

    if ($unitLabel === '' || mb_strlen($unitLabel) > 24) {
        $errors['unit_label'] = 'Unit label must be 1–24 characters (e.g., pcs, box, roll).';
    }

    if ($unitCostRaw === '' || !is_numeric($unitCostRaw) || (float) $unitCostRaw < 0 || (float) $unitCostRaw > 9999999.99) {
        $errors['unit_cost'] = 'Unit cost must be a valid amount between 0.00 and 9,999,999.99.';
    }

    if ($unitPriceRaw === '' || !is_numeric($unitPriceRaw) || (float) $unitPriceRaw < 0 || (float) $unitPriceRaw > 9999999.99) {
        $errors['unit_price'] = 'Selling price must be a valid amount between 0.00 and 9,999,999.99.';
    }

    $stockQty = filter_var($stockQtyRaw, FILTER_VALIDATE_INT);
    if ($stockQty === false || $stockQty < 0 || $stockQty > 1000000) {
        $errors['stock_quantity'] = 'Stock quantity must be a whole number from 0 to 1,000,000.';
    }

    $reorderLevel = filter_var($reorderRaw, FILTER_VALIDATE_INT);
    if ($reorderLevel === false || $reorderLevel < 0 || $reorderLevel > 1000000) {
        $errors['reorder_level'] = 'Reorder threshold must be a whole number from 0 to 1,000,000.';
    }

    if (mb_strlen($supplierName) > 120) {
        $errors['supplier_name'] = 'Supplier name cannot exceed 120 characters.';
    }

    if (mb_strlen($description) > 1000) {
        $errors['description'] = 'Description cannot exceed 1,000 characters.';
    }

    return [
        'errors' => $errors,
        'clean' => [
            'sku' => $sku,
            'name' => $name,
            'category_id' => $categoryId !== false ? (int) $categoryId : 0,
            'unit_label' => $unitLabel !== '' ? $unitLabel : 'pcs',
            'unit_cost' => is_numeric($unitCostRaw) ? round((float) $unitCostRaw, 2) : 0.0,
            'unit_price' => is_numeric($unitPriceRaw) ? round((float) $unitPriceRaw, 2) : 0.0,
            'stock_quantity' => $stockQty !== false ? (int) $stockQty : 0,
            'reorder_level' => $reorderLevel !== false ? (int) $reorderLevel : 5,
            'supplier_name' => $supplierName,
            'description' => $description,
        ],
    ];
}

/**
 * @param array<string, mixed> $data
 * @return array{errors:array<string,string>,clean:array<string,mixed>}
 */
function validate_stock_movement_payload(array $data): array
{
    $errors = [];

    $productId = filter_var($data['product_id'] ?? null, FILTER_VALIDATE_INT);
    $type = strtoupper(normalize_str($data['movement_type'] ?? ''));
    $reason = strtolower(normalize_str($data['reason'] ?? ''));
    $quantity = filter_var($data['quantity'] ?? null, FILTER_VALIDATE_INT);
    $unitPriceRaw = $data['unit_price_at_time'] ?? null;
    $referenceNo = strtoupper(normalize_str($data['reference_no'] ?? ''));
    $notes = normalize_str($data['notes'] ?? '');
    $occurredAtRaw = normalize_str($data['occurred_at'] ?? '');

    if ($productId === false || $productId <= 0) {
        $errors['product_id'] = 'Please select a valid product.';
    }

    $allowedReasonsByType = [
        'IN' => ['restock', 'return', 'adjustment'],
        'OUT' => ['sale', 'damaged', 'adjustment'],
    ];

    if (!array_key_exists($type, $allowedReasonsByType)) {
        $errors['movement_type'] = 'Movement type must be Stock-In (IN) or Stock-Out (OUT).';
    } elseif (!in_array($reason, $allowedReasonsByType[$type], true)) {
        $errors['reason'] = 'Select a valid reason for this movement type.';
    }

    if ($quantity === false || $quantity < 1 || $quantity > 1000000) {
        $errors['quantity'] = 'Quantity must be a whole number of at least 1.';
    }

    $unitPriceOverride = null;
    if ($unitPriceRaw !== null && $unitPriceRaw !== '') {
        if (!is_numeric($unitPriceRaw) || (float) $unitPriceRaw < 0 || (float) $unitPriceRaw > 9999999.99) {
            $errors['unit_price_at_time'] = 'Unit price must be 0.00 or higher.';
        } else {
            $unitPriceOverride = round((float) $unitPriceRaw, 2);
        }
    }

    if (mb_strlen($referenceNo) > 48) {
        $errors['reference_no'] = 'Reference number cannot exceed 48 characters.';
    }

    if (mb_strlen($notes) > 255) {
        $errors['notes'] = 'Notes cannot exceed 255 characters.';
    }

    $occurredAt = date('Y-m-d H:i:s');
    if ($occurredAtRaw !== '') {
        $ts = strtotime($occurredAtRaw);
        if ($ts === false) {
            $errors['occurred_at'] = 'Enter a valid date and time.';
        } else {
            $occurredAt = date('Y-m-d H:i:s', $ts);
        }
    }

    return [
        'errors' => $errors,
        'clean' => [
            'product_id' => $productId !== false ? (int) $productId : 0,
            'movement_type' => $type,
            'reason' => $reason,
            'quantity' => $quantity !== false ? (int) $quantity : 0,
            'unit_price_at_time' => $unitPriceOverride,
            'reference_no' => $referenceNo,
            'notes' => $notes,
            'occurred_at' => $occurredAt,
        ],
    ];
}

/**
 * Resolve date range presets or custom ISO dates (YYYY-MM-DD).
 *
 * @return array{from:string,to:string,preset:string}
 */
function resolve_date_range(?string $preset, ?string $fromRaw, ?string $toRaw): array
{
    $today = date('Y-m-d');
    $presetClean = strtolower(trim((string) ($preset ?? '30d')));

    if ($presetClean === 'custom' && $fromRaw && $toRaw) {
        $fromTs = strtotime($fromRaw);
        $toTs = strtotime($toRaw);
        if ($fromTs !== false && $toTs !== false) {
            if ($fromTs > $toTs) {
                [$fromTs, $toTs] = [$toTs, $fromTs];
            }
            return [
                'from' => date('Y-m-d', $fromTs),
                'to' => date('Y-m-d', $toTs),
                'preset' => 'custom',
            ];
        }
    }

    $days = match ($presetClean) {
        '7d' => 6,
        '90d' => 89,
        default => 29,
    };

    return [
        'from' => date('Y-m-d', strtotime("-{$days} days")),
        'to' => $today,
        'preset' => in_array($presetClean, ['7d', '30d', '90d'], true) ? $presetClean : '30d',
    ];
}

/**
 * Validate an uploaded product image metadata array (pure check, testable in CLI).
 *
 * @param array<string, mixed> $file
 * @return array{ok:bool,error:?string,ext:?string}
 */
function validate_image_upload_meta(array $file, ?string $detectedMime = null): array
{
    $errCode = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($errCode === UPLOAD_ERR_NO_FILE) {
        return ['ok' => true, 'error' => null, 'ext' => null];
    }
    if ($errCode !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'Image upload failed. Please try a smaller file.', 'ext' => null];
    }

    $maxBytes = 2 * 1024 * 1024; // 2 MB
    $size = (int) ($file['size'] ?? 0);
    if ($size <= 0 || $size > $maxBytes) {
        return ['ok' => false, 'error' => 'Product image must be under 2 MB.', 'ext' => null];
    }

    $mimeMap = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    $mime = $detectedMime;
    if ($mime === null && !empty($file['tmp_name']) && is_file((string) $file['tmp_name'])) {
        if (function_exists('finfo_open')) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            if ($finfo !== false) {
                $mime = finfo_file($finfo, (string) $file['tmp_name']) ?: '';
                finfo_close($finfo);
            }
        }
        if (!$mime && function_exists('getimagesize')) {
            $info = @getimagesize((string) $file['tmp_name']);
            $mime = is_array($info) ? (string) ($info['mime'] ?? '') : '';
        }
    }

    if (!$mime || !array_key_exists($mime, $mimeMap)) {
        return ['ok' => false, 'error' => 'Only JPG, PNG, or WebP images are supported.', 'ext' => null];
    }

    return ['ok' => true, 'error' => null, 'ext' => $mimeMap[$mime]];
}

/**
 * Safely store a validated uploaded product image into uploads/products/.
 *
 * @param array<string, mixed> $file
 * @return array{ok:bool,path:?string,error:?string}
 */
function store_uploaded_product_image(array $file): array
{
    $check = validate_image_upload_meta($file);
    if (!$check['ok']) {
        return ['ok' => false, 'path' => null, 'error' => $check['error']];
    }
    if ($check['ext'] === null) {
        return ['ok' => true, 'path' => null, 'error' => null];
    }

    $dir = APP_ROOT . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'products';
    if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
        return ['ok' => false, 'path' => null, 'error' => 'Unable to prepare uploads directory.'];
    }

    $filename = 'prod-' . date('YmdHis') . '-' . bin2hex(random_bytes(4)) . '.' . $check['ext'];
    $dest = $dir . DIRECTORY_SEPARATOR . $filename;

    if (!move_uploaded_file((string) $file['tmp_name'], $dest)) {
        return ['ok' => false, 'path' => null, 'error' => 'Failed to save uploaded product image.'];
    }

    return ['ok' => true, 'path' => 'uploads/products/' . $filename, 'error' => null];
}

/**
 * Remove a previously uploaded user image (never removes bundled assets/img/products/*).
 */
function delete_uploaded_product_image(?string $relativePath): void
{
    if (!$relativePath || !str_starts_with($relativePath, 'uploads/products/')) {
        return;
    }
    $basename = basename($relativePath);
    $full = APP_ROOT . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'products' . DIRECTORY_SEPARATOR . $basename;
    if (is_file($full)) {
        @unlink($full);
    }
}
