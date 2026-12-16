<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';

/**
 * Split a SQL file into executable statements safely (ignoring comments & empty lines).
 *
 * @return list<string>
 */
function parse_sql_statements(string $sql): array
{
    $lines = preg_split('/\R/', $sql) ?: [];
    $clean = [];
    foreach ($lines as $line) {
        $trimmed = trim($line);
        if ($trimmed === '' || str_starts_with($trimmed, '--')) {
            continue;
        }
        $clean[] = $line;
    }

    $joined = implode("\n", $clean);
    $parts = preg_split('/;\s*(?:\R|$)/', $joined) ?: [];
    $statements = [];
    foreach ($parts as $part) {
        $stmt = trim($part);
        if ($stmt !== '') {
            $statements[] = $stmt;
        }
    }
    return $statements;
}

/**
 * Run database creation, schema migration, and sample seed loading.
 *
 * @return array{ok:bool,database:string,seeded:bool,reset:bool,message:string}
 */
function run_database_setup(bool $reset = false): array
{
    $cfg = db_config();
    $dbName = preg_replace('/[^a-zA-Z0-9_]/', '', $cfg['name']) ?: 'crateledger';

    // Connect directly first (required on shared hosts like InfinityFree/cPanel where DB is pre-created).
    // Fall back to CREATE DATABASE only when the database does not exist yet (e.g., local XAMPP/Docker).
    try {
        $pdo = db_connect(true);
    } catch (PDOException $e) {
        if ((int) ($e->errorInfo[1] ?? 0) !== 1049) {
            throw $e;
        }
        $serverPdo = db_connect(false);
        $serverPdo->exec(
            "CREATE DATABASE IF NOT EXISTS `{$dbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
        );
        $pdo = db_connect(true);
    }

    if ($reset) {
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
        $pdo->exec('DROP TABLE IF EXISTS stock_movements');
        $pdo->exec('DROP TABLE IF EXISTS products');
        $pdo->exec('DROP TABLE IF EXISTS categories');
        $pdo->exec('DROP TABLE IF EXISTS users');
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
    }

    $schemaPath = APP_ROOT . '/database/schema.sql';
    $schemaSql = file_get_contents($schemaPath);
    if ($schemaSql === false) {
        throw new RuntimeException('Unable to read database/schema.sql');
    }

    foreach (parse_sql_statements($schemaSql) as $statement) {
        $pdo->exec($statement);
    }

    $existingCategories = (int) $pdo->query('SELECT COUNT(*) FROM categories')->fetchColumn();
    $seeded = false;

    if ($reset || $existingCategories === 0) {
        $seedPath = APP_ROOT . '/database/seed.sql';
        $seedSql = file_get_contents($seedPath);
        if ($seedSql === false) {
            throw new RuntimeException('Unable to read database/seed.sql');
        }

        $pdo->beginTransaction();
        try {
            foreach (parse_sql_statements($seedSql) as $statement) {
                $pdo->exec($statement);
            }
            $pdo->commit();
            $seeded = true;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    db(true);

    return [
        'ok' => true,
        'database' => $dbName,
        'seeded' => $seeded,
        'reset' => $reset,
        'message' => $seeded
            ? "Database '{$dbName}' initialized and seeded with sample CrateLedger data."
            : "Database '{$dbName}' is already initialized (existing data preserved). Pass --reset to re-seed.",
    ];
}

// CLI execution mode
if (PHP_SAPI === 'cli') {
    $isDirectRun = isset($_SERVER['SCRIPT_FILENAME'])
        && realpath($_SERVER['SCRIPT_FILENAME']) === realpath(__FILE__);

    if ($isDirectRun) {
        $args = $argv ?? [];
        $reset = in_array('--reset', $args, true);
        try {
            $result = run_database_setup($reset);
            fwrite(STDOUT, "[OK] " . $result['message'] . PHP_EOL);
            exit(0);
        } catch (Throwable $e) {
            fwrite(STDERR, "[ERROR] Database setup failed: " . $e->getMessage() . PHP_EOL);
            exit(1);
        }
    }
    return;
}

// Web first-run initializer (safe: refuses destructive reset when already initialized)
$initialized = db_is_initialized();
$statusMessage = null;
$errorMessage = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$initialized) {
    if (!verify_csrf(request_csrf_token())) {
        $errorMessage = 'Invalid security token. Please refresh and try again.';
    } else {
        try {
            $result = run_database_setup(false);
            $statusMessage = $result['message'];
            $initialized = true;
        } catch (Throwable $e) {
            $errorMessage = 'Could not initialize MySQL database: ' . $e->getMessage();
        }
    }
}

$cfg = db_config();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Setup — <?= htmlspecialchars(APP_NAME, ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="icon" type="image/svg+xml" href="assets/img/favicon.svg">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500;600&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="assets/css/app.css">
</head>
<body class="cl-auth-body">
    <main class="container py-5">
        <div class="row justify-content-center">
            <div class="col-12 col-md-8 col-lg-6">
                <div class="cl-card p-4 p-md-5">
                    <div class="d-flex align-items-center gap-3 mb-4">
                        <img src="assets/img/favicon.svg" alt="CrateLedger mark" width="40" height="40">
                        <div>
                            <h1 class="h4 mb-0 fw-bold">CrateLedger Setup</h1>
                            <p class="text-secondary small mb-0">MySQL Schema &amp; Demo Seed Initializer</p>
                        </div>
                    </div>

                    <?php if ($statusMessage): ?>
                        <div class="alert alert-success border-0 mb-4" role="status">
                            <?= htmlspecialchars($statusMessage, ENT_QUOTES, 'UTF-8') ?>
                        </div>
                    <?php endif; ?>

                    <?php if ($errorMessage): ?>
                        <div class="alert alert-danger border-0 mb-4" role="alert">
                            <?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8') ?>
                        </div>
                    <?php endif; ?>

                    <dl class="row small mb-4 bg-light rounded p-3 mx-0 border">
                        <dt class="col-sm-4 text-secondary">Host / Port</dt>
                        <dd class="col-sm-8 font-monospace mb-2"><?= htmlspecialchars($cfg['host'] . ':' . $cfg['port'], ENT_QUOTES, 'UTF-8') ?></dd>
                        <dt class="col-sm-4 text-secondary">Database</dt>
                        <dd class="col-sm-8 font-monospace mb-2"><?= htmlspecialchars($cfg['name'], ENT_QUOTES, 'UTF-8') ?></dd>
                        <dt class="col-sm-4 text-secondary">Status</dt>
                        <dd class="col-sm-8 mb-0">
                            <?php if ($initialized): ?>
                                <span class="cl-status-tag cl-status-ok">Initialized &amp; Ready</span>
                            <?php else: ?>
                                <span class="cl-status-tag cl-status-warn">Awaiting Initialization</span>
                            <?php endif; ?>
                        </dd>
                    </dl>

                    <?php if ($initialized): ?>
                        <p class="text-secondary small mb-4">
                            CrateLedger is initialized. To wipe and re-seed demo data later, run <code>php setup.php --reset</code> from your terminal.
                        </p>
                        <a href="index.php" class="btn cl-btn-accent w-100">Open CrateLedger Dashboard</a>
                    <?php else: ?>
                        <p class="text-secondary small mb-4">
                            Click below to create the <code><?= htmlspecialchars($cfg['name'], ENT_QUOTES, 'UTF-8') ?></code> database, apply <code>database/schema.sql</code>, and load sample inventory records.
                        </p>
                        <form method="post">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                            <button type="submit" class="btn cl-btn-accent w-100">Initialize Database &amp; Seed Data</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>
</body>
</html>
