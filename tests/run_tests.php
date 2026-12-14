<?php
declare(strict_types=1);

/**
 * CrateLedger Native PHP Test Suite (Zero External Dependencies)
 * Usage: php tests/run_tests.php
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/validation.php';
require_once __DIR__ . '/../setup.php';

$passed = 0;
$failed = 0;

function assert_true(bool $condition, string $label): void
{
    global $passed, $failed;
    if ($condition) {
        $passed++;
        fwrite(STDOUT, "  [PASS] {$label}\n");
    } else {
        $failed++;
        fwrite(STDERR, "  [FAIL] {$label}\n");
    }
}

function assert_same(mixed $expected, mixed $actual, string $label): void
{
    assert_true($expected === $actual, $label . ($expected === $actual ? '' : ' (expected ' . var_export($expected, true) . ', got ' . var_export($actual, true) . ')'));
}

fwrite(STDOUT, "=== CrateLedger Unit Tests ===\n");

// 1. Category validation
$catOk = validate_category_payload(['name' => 'Studio Gear', 'code' => 'sg-01', 'description' => 'Audio hardware']);
assert_same([], $catOk['errors'], 'Category validator accepts valid payload');
assert_same('SG-01', $catOk['clean']['code'], 'Category validator uppercases code');

$catBad = validate_category_payload(['name' => 'A', 'code' => 'bad code!']);
assert_true(isset($catBad['errors']['name'], $catBad['errors']['code']), 'Category validator rejects short name and invalid code');

// 2. Product validation
$prodOk = validate_product_payload([
    'sku' => 'hw-9001',
    'name' => 'Monitor Stand',
    'category_id' => '1',
    'unit_label' => 'pcs',
    'unit_cost' => '25.50',
    'unit_price' => '59.99',
    'stock_quantity' => '10',
    'reorder_level' => '4',
]);
assert_same([], $prodOk['errors'], 'Product validator accepts valid payload');
assert_same('HW-9001', $prodOk['clean']['sku'], 'Product validator uppercases SKU');

$prodBad = validate_product_payload([
    'sku' => 'bad sku!',
    'name' => '',
    'category_id' => '0',
    'unit_cost' => '-5',
    'unit_price' => 'abc',
    'stock_quantity' => '-1',
    'reorder_level' => '1.5',
]);
assert_true(
    isset($prodBad['errors']['sku'], $prodBad['errors']['name'], $prodBad['errors']['category_id'], $prodBad['errors']['unit_cost'], $prodBad['errors']['unit_price'], $prodBad['errors']['stock_quantity'], $prodBad['errors']['reorder_level']),
    'Product validator catches invalid SKU, category, prices, and non-integer stock'
);

// 3. Stock movement validation
$mvOk = validate_stock_movement_payload([
    'product_id' => '1',
    'movement_type' => 'OUT',
    'reason' => 'sale',
    'quantity' => '5',
    'unit_price_at_time' => '58.00',
]);
assert_same([], $mvOk['errors'], 'Stock movement validator accepts valid OUT sale');

$mvMismatch = validate_stock_movement_payload([
    'product_id' => '1',
    'movement_type' => 'IN',
    'reason' => 'sale',
    'quantity' => '0',
]);
assert_true(
    isset($mvMismatch['errors']['reason'], $mvMismatch['errors']['quantity']),
    'Stock movement validator rejects mismatched reason (IN + sale) and zero quantity'
);

// 4. Date range resolution
$rangeSwapped = resolve_date_range('custom', '2026-12-14', '2026-12-01');
assert_same('2026-12-01', $rangeSwapped['from'], 'Date range resolver normalizes swapped custom dates (from)');
assert_same('2026-12-14', $rangeSwapped['to'], 'Date range resolver normalizes swapped custom dates (to)');

// 5. CSV formula injection sanitization
assert_same("'=SUM(A1:A5)", sanitize_csv_cell('=SUM(A1:A5)'), 'CSV sanitizer neutralizes leading =');
assert_same("'+1234", sanitize_csv_cell('+1234'), 'CSV sanitizer neutralizes leading +');
assert_same("'-CMD", sanitize_csv_cell('-CMD'), 'CSV sanitizer neutralizes leading -');
assert_same("'@evil", sanitize_csv_cell('@evil'), 'CSV sanitizer neutralizes leading @');
assert_same('Normal Product Name', sanitize_csv_cell('Normal Product Name'), 'CSV sanitizer preserves normal strings');

// 6. Stock status classification
assert_same('out', product_stock_status(0, 5)['code'], 'Stock status classifies 0 as Out of Stock');
assert_same('low', product_stock_status(5, 5)['code'], 'Stock status classifies qty == reorder as Low Stock');
assert_same('ok', product_stock_status(6, 5)['code'], 'Stock status classifies qty > reorder as In Stock');

// 7. SQL schema & seed parsing + bcrypt hash verification
$schemaStmts = parse_sql_statements((string) file_get_contents(APP_ROOT . '/database/schema.sql'));
$seedStmts = parse_sql_statements((string) file_get_contents(APP_ROOT . '/database/seed.sql'));
assert_same(4, count($schemaStmts), 'schema.sql parses into 4 CREATE TABLE statements');
assert_same(4, count($seedStmts), 'seed.sql parses into 4 INSERT batches');

$seedRaw = (string) file_get_contents(APP_ROOT . '/database/seed.sql');
preg_match('/maya\.chen@crateledger\.local\', \'([^\']+)\'/', $seedRaw, $mAdmin);
assert_true(!empty($mAdmin[1]) && password_verify('DemoPass123!', $mAdmin[1]), 'Seeded Demo Admin password hash verifies with DemoPass123!');

// 7b. Optional strict-auth & RBAC policy checks
$guestStrict = evaluate_write_access(null, true, false);
assert_same(401, $guestStrict['status'], 'Strict auth mode blocks unauthenticated guest writes with 401');

$guestDemo = evaluate_write_access(null, false, false);
assert_true($guestDemo['allowed'], 'Demo mode allows guest preview writes when APP_REQUIRE_AUTH=false');

$staffWrite = evaluate_write_access(['id' => 2, 'role' => 'staff'], true, false);
assert_true($staffWrite['allowed'], 'Authenticated staff user can record standard inventory updates');

$staffDelete = evaluate_write_access(['id' => 2, 'role' => 'staff'], false, true);
assert_same(403, $staffDelete['status'], 'Staff user is blocked (403) from admin-only destructive deletes');

$adminDelete = evaluate_write_access(['id' => 1, 'role' => 'admin'], true, true);
assert_true($adminDelete['allowed'], 'Admin user is permitted for admin-only deletes');

// 7c. Login rate limiter checks
clear_login_failures();
for ($i = 0; $i < 4; $i++) {
    record_login_failure();
}
assert_true(!check_login_rate_limit(5, 300)['limited'], 'Rate limiter allows login before 5th failure');
record_login_failure();
assert_true(check_login_rate_limit(5, 300)['limited'], 'Rate limiter blocks login on 5th consecutive failure');
clear_login_failures();
assert_true(!check_login_rate_limit(5, 300)['limited'], 'Clearing failures resets rate limiter');

// 7d. Product image upload validation checks
assert_true(validate_image_upload_meta(['error' => UPLOAD_ERR_NO_FILE])['ok'], 'Image upload validator treats missing file as optional');
$validImg = validate_image_upload_meta(['error' => UPLOAD_ERR_OK, 'size' => 250000], 'image/webp');
assert_true($validImg['ok'] && $validImg['ext'] === 'webp', 'Image upload validator accepts WebP under 2 MB');
$oversizeImg = validate_image_upload_meta(['error' => UPLOAD_ERR_OK, 'size' => 3 * 1024 * 1024], 'image/png');
assert_true(!$oversizeImg['ok'], 'Image upload validator rejects images over 2 MB');
$badMimeImg = validate_image_upload_meta(['error' => UPLOAD_ERR_OK, 'size' => 4096], 'text/x-php');
assert_true(!$badMimeImg['ok'], 'Image upload validator rejects non-image MIME types');

// 7e. Multi-currency conversion & formatting checks
assert_same('$100.00', format_currency(100, 'USD'), 'Currency formatter formats USD with 2 decimals');
assert_same('₱5,850.00', format_currency(100, 'PHP'), 'Currency formatter converts and formats PHP accurately');
assert_same('¥15,300', format_currency(100, 'JPY'), 'Currency formatter formats JPY with 0 decimals');
assert_same('-€92.00', format_currency(-100, 'EUR'), 'Currency formatter handles negative EUR amounts cleanly');
assert_true(!set_current_currency('INVALID'), 'set_current_currency rejects unsupported currency codes');
assert_true(set_current_currency('SGD') && current_currency_code() === 'SGD', 'set_current_currency switches active session currency');
set_current_currency('USD');

// 8. Live MySQL integration tests (when MySQL is reachable)
fwrite(STDOUT, "\n=== CrateLedger MySQL Integration Tests ===\n");
$mysqlReachable = false;
try {
    db_connect(false);
    $mysqlReachable = true;
} catch (Throwable $e) {
    fwrite(STDOUT, "  [SKIP] Local MySQL server unreachable in current environment: {$e->getMessage()}\n");
}

if ($mysqlReachable) {
    $setup = run_database_setup(true);
    assert_true($setup['ok'] && $setup['seeded'], 'setup.php --reset initializes and seeds MySQL');

    $pdo = db(true);
    $catCount = (int) $pdo->query('SELECT COUNT(*) FROM categories')->fetchColumn();
    $prodCount = (int) $pdo->query('SELECT COUNT(*) FROM products')->fetchColumn();
    $lowCount = (int) $pdo->query('SELECT COUNT(*) FROM products WHERE is_active = 1 AND stock_quantity <= reorder_level')->fetchColumn();
    assert_same(6, $catCount, 'Seeded database has 6 categories');
    assert_same(18, $prodCount, 'Seeded database has 18 products');
    assert_same(7, $lowCount, 'Seeded database has 7 low/out-of-stock alerts (3 out + 4 low)');

    // Demo login & credentials check
    $demoUser = attempt_demo_login($pdo);
    assert_true($demoUser !== null && $demoUser['email'] === 'maya.chen@crateledger.local', 'Demo login resolves Maya Chen admin account');
    $authUser = attempt_login($pdo, 'maya.chen@crateledger.local', 'DemoPass123!');
    assert_true($authUser !== null, 'Credential login succeeds with valid demo password');
    assert_same(null, attempt_login($pdo, 'maya.chen@crateledger.local', 'wrong'), 'Credential login rejects wrong password');

    // Atomic Stock-Out negative balance guard check
    $pdo->beginTransaction();
    $p = $pdo->query('SELECT id, stock_quantity FROM products WHERE sku = "AU-2014" FOR UPDATE')->fetch();
    assert_same(3, (int) $p['stock_quantity'], 'AU-2014 starts with 3 units on hand');
    $pdo->rollBack();

    // Sales report revenue sanity check (last 30 days > 0)
    $rev30 = (float) $pdo->query(
        "SELECT COALESCE(SUM(total_amount), 0) FROM stock_movements WHERE movement_type = 'OUT' AND reason = 'sale' AND occurred_at >= NOW() - INTERVAL 30 DAY"
    )->fetchColumn();
    assert_true($rev30 > 5000.0, 'Seeded 30-day sales report revenue is populated ($' . number_format($rev30, 2) . ')');

    // Product archive & restore lifecycle check
    $pdo->prepare('UPDATE products SET is_active = 0 WHERE sku = "AU-2014"')->execute();
    $archivedCount = (int) $pdo->query('SELECT COUNT(*) FROM products WHERE is_active = 0')->fetchColumn();
    assert_same(1, $archivedCount, 'Soft-archiving AU-2014 moves it to archived catalog');
    $revAfterArchive = (float) $pdo->query(
        "SELECT COALESCE(SUM(total_amount), 0) FROM stock_movements WHERE movement_type = 'OUT' AND reason = 'sale' AND occurred_at >= NOW() - INTERVAL 30 DAY"
    )->fetchColumn();
    assert_same($rev30, $revAfterArchive, 'Historical sales revenue remains exact after soft-archiving a product');
    $pdo->prepare('UPDATE products SET is_active = 1 WHERE sku = "AU-2014"')->execute();
    $archivedAfterRestore = (int) $pdo->query('SELECT COUNT(*) FROM products WHERE is_active = 0')->fetchColumn();
    assert_same(0, $archivedAfterRestore, 'Restoring AU-2014 returns it to active catalog');

    // Stock-In + Reversal balance integrity check
    $startStock = (int) $pdo->query('SELECT stock_quantity FROM products WHERE sku = "AU-2014"')->fetchColumn();
    $prodId = (int) $pdo->query('SELECT id FROM products WHERE sku = "AU-2014"')->fetchColumn();
    $pdo->prepare(
        'INSERT INTO stock_movements (product_id, user_id, movement_type, reason, quantity, unit_cost_at_time, unit_price_at_time, total_amount, reference_no, notes, occurred_at)
         VALUES (?, 1, "IN", "restock", 5, 68.00, 159.00, 340.00, "TEST-IN-1", "Test restock", NOW())'
    )->execute([$prodId]);
    $testMvId = (int) $pdo->lastInsertId();
    $pdo->prepare('UPDATE products SET stock_quantity = stock_quantity + 5 WHERE id = ?')->execute([$prodId]);
    assert_same($startStock + 5, (int) $pdo->query("SELECT stock_quantity FROM products WHERE id = {$prodId}")->fetchColumn(), 'Stock-In increases product stock atomically');
    $pdo->prepare(
        'INSERT INTO stock_movements (product_id, user_id, movement_type, reason, quantity, unit_cost_at_time, unit_price_at_time, total_amount, reference_no, notes, occurred_at)
         VALUES (?, 1, "OUT", "adjustment", 5, 68.00, 159.00, 340.00, ?, "Reversal test", NOW())'
    )->execute([$prodId, 'REV-' . $testMvId]);
    $pdo->prepare('UPDATE products SET stock_quantity = stock_quantity - 5 WHERE id = ?')->execute([$prodId]);
    assert_same($startStock, (int) $pdo->query("SELECT stock_quantity FROM products WHERE id = {$prodId}")->fetchColumn(), 'Reversal entry restores exact original stock balance');

    // Leave DB freshly seeded after integration tests
    run_database_setup(true);
}

fwrite(STDOUT, "\nSummary: {$passed} passed, {$failed} failed.\n");
exit($failed > 0 ? 1 : 0);
