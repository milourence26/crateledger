<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function format_currency(float|int|string $amount): string
{
    return '$' . number_format((float) $amount, 2);
}

function format_datetime(?string $datetime): string
{
    if (!$datetime) {
        return '—';
    }
    $ts = strtotime($datetime);
    if ($ts === false) {
        return $datetime;
    }
    return date('M j, Y · H:i', $ts);
}

function format_date_short(?string $date): string
{
    if (!$date) {
        return '—';
    }
    $ts = strtotime($date);
    if ($ts === false) {
        return $date;
    }
    return date('M j', $ts);
}

function json_response(array $payload, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/**
 * Parse JSON request body or fall back to POST form fields.
 *
 * @return array<string, mixed>
 */
function read_json_input(): array
{
    $raw = file_get_contents('php://input');
    if (is_string($raw) && trim($raw) !== '') {
        $decoded = json_decode($raw, true);
        if (is_array($decoded)) {
            return $decoded;
        }
    }
    return is_array($_POST) ? $_POST : [];
}

function require_csrf_or_fail(): void
{
    if (!verify_csrf(request_csrf_token())) {
        json_response([
            'ok' => false,
            'error' => 'Security token expired or invalid. Please refresh the page and try again.',
        ], 403);
    }
}

/**
 * Neutralize spreadsheet formula injection when exporting CSV cells.
 */
function sanitize_csv_cell(mixed $value): string
{
    $str = (string) ($value ?? '');
    if ($str !== '' && preg_match('/^[\=\+\-\@\t\r]/', $str) === 1) {
        return "'" . $str;
    }
    return $str;
}

function set_flash(string $type, string $message): void
{
    start_app_session();
    $_SESSION['flash_toast'] = [
        'type' => $type,
        'message' => $message,
    ];
}

/**
 * @return array{type:string,message:string}|null
 */
function consume_flash(): ?array
{
    start_app_session();
    if (!isset($_SESSION['flash_toast']) || !is_array($_SESSION['flash_toast'])) {
        return null;
    }
    $flash = $_SESSION['flash_toast'];
    unset($_SESSION['flash_toast']);
    return [
        'type' => (string) ($flash['type'] ?? 'info'),
        'message' => (string) ($flash['message'] ?? ''),
    ];
}

function redirect_to_setup_if_needed(): void
{
    if (!db_is_initialized()) {
        header('Location: setup.php');
        exit;
    }
}

/**
 * @return array{code:string,label:string,class:string}
 */
function product_stock_status(int $quantity, int $reorderLevel): array
{
    if ($quantity <= 0) {
        return [
            'code' => 'out',
            'label' => 'Out of Stock',
            'class' => 'cl-status-danger',
        ];
    }
    if ($quantity <= $reorderLevel) {
        return [
            'code' => 'low',
            'label' => 'Low Stock',
            'class' => 'cl-status-warn',
        ];
    }
    return [
        'code' => 'ok',
        'label' => 'In Stock',
        'class' => 'cl-status-ok',
    ];
}
