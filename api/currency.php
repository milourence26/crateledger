<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/helpers.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    json_response([
        'ok' => true,
        'currency' => current_currency(),
        'currencies' => array_values(supported_currencies()),
    ]);
}

if ($method !== 'POST') {
    json_response(['ok' => false, 'error' => 'Method not allowed.'], 405);
}

require_csrf_or_fail();
$input = read_json_input();
$code = strtoupper(trim((string) ($input['code'] ?? '')));

if (!set_current_currency($code)) {
    json_response([
        'ok' => false,
        'error' => 'Unsupported currency code.',
    ], 422);
}

$cur = current_currency();
set_flash('info', "Currency switched to {$cur['code']} ({$cur['symbol']}).");

json_response([
    'ok' => true,
    'currency' => $cur,
    'message' => "Currency switched to {$cur['code']} ({$cur['symbol']}).",
]);
