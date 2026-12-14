<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Supported display currencies anchored to base accounting currency USD (1.0).
 *
 * @return array<string, array{code:string,symbol:string,name:string,rate:float,decimals:int}>
 */
function supported_currencies(): array
{
    return [
        'USD' => ['code' => 'USD', 'symbol' => '$',  'name' => 'US Dollar',       'rate' => 1.00,   'decimals' => 2],
        'PHP' => ['code' => 'PHP', 'symbol' => '₱',  'name' => 'Philippine Peso', 'rate' => 58.50,  'decimals' => 2],
        'EUR' => ['code' => 'EUR', 'symbol' => '€',  'name' => 'Euro',            'rate' => 0.92,   'decimals' => 2],
        'GBP' => ['code' => 'GBP', 'symbol' => '£',  'name' => 'British Pound',   'rate' => 0.79,   'decimals' => 2],
        'JPY' => ['code' => 'JPY', 'symbol' => '¥',  'name' => 'Japanese Yen',    'rate' => 153.00, 'decimals' => 0],
        'SGD' => ['code' => 'SGD', 'symbol' => 'S$', 'name' => 'Singapore Dollar','rate' => 1.34,   'decimals' => 2],
    ];
}

function current_currency_code(): string
{
    start_app_session();
    $supported = supported_currencies();
    $sessionCode = strtoupper(trim((string) ($_SESSION['currency_code'] ?? '')));
    if ($sessionCode !== '' && isset($supported[$sessionCode])) {
        return $sessionCode;
    }
    $envCode = strtoupper(trim((string) env_value('APP_CURRENCY', 'USD')));
    return isset($supported[$envCode]) ? $envCode : 'USD';
}

/**
 * @return array{code:string,symbol:string,name:string,rate:float,decimals:int}
 */
function current_currency(?string $code = null): array
{
    $supported = supported_currencies();
    $resolved = $code !== null ? strtoupper(trim($code)) : current_currency_code();
    return $supported[$resolved] ?? $supported['USD'];
}

function set_current_currency(string $code): bool
{
    $upper = strtoupper(trim($code));
    $supported = supported_currencies();
    if (!isset($supported[$upper])) {
        return false;
    }
    start_app_session();
    $_SESSION['currency_code'] = $upper;
    return true;
}

function convert_currency(float|int|string $usdAmount, ?string $code = null): float
{
    $cur = current_currency($code);
    return round(((float) $usdAmount) * $cur['rate'], $cur['decimals']);
}

function format_currency(float|int|string $usdAmount, ?string $code = null, ?int $decimalsOverride = null): string
{
    $cur = current_currency($code);
    $converted = ((float) $usdAmount) * $cur['rate'];
    $decimals = $decimalsOverride !== null ? $decimalsOverride : $cur['decimals'];
    $sign = $converted < 0 ? '-' : '';
    return $sign . $cur['symbol'] . number_format(abs($converted), $decimals);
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
