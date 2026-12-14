<?php
declare(strict_types=1);

require_once __DIR__ . '/helpers.php';

function user_initials(string $fullName): string
{
    $parts = preg_split('/\s+/', trim($fullName)) ?: [];
    $initials = '';
    foreach (array_slice($parts, 0, 2) as $part) {
        if ($part !== '') {
            $initials .= strtoupper(mb_substr($part, 0, 1));
        }
    }
    return $initials !== '' ? $initials : 'CL';
}

/**
 * Return the currently signed-in user or null if browsing in Guest Preview mode.
 *
 * @return array{id:int,full_name:string,email:string,role:string,initials:string}|null
 */
function current_user(): ?array
{
    start_app_session();
    if (empty($_SESSION['auth_user']) || !is_array($_SESSION['auth_user'])) {
        return null;
    }
    return $_SESSION['auth_user'];
}

function current_user_id(): ?int
{
    $user = current_user();
    return $user ? (int) $user['id'] : null;
}

/**
 * Evaluate whether the current session may perform a write action.
 * - When APP_REQUIRE_AUTH=true: requires authenticated session (401) and role check (403).
 * - When APP_REQUIRE_AUTH=false (default Demo Mode): Guest Preview can write,
 *   while signed-in 'staff' users are still restricted on admin-only actions so RBAC is testable.
 *
 * @return array{allowed:bool,status:int,error:string}
 */
function evaluate_write_access(?array $user, bool $requireAuth, bool $adminOnly = false): array
{
    if ($requireAuth && $user === null) {
        return [
            'allowed' => false,
            'status' => 401,
            'error' => 'Sign in required to make changes. Click Demo Login or sign in at login.php.',
        ];
    }

    if ($adminOnly && $user !== null && ($user['role'] ?? '') !== 'admin') {
        return [
            'allowed' => false,
            'status' => 403,
            'error' => 'Admin privileges are required for this action.',
        ];
    }

    return ['allowed' => true, 'status' => 200, 'error' => ''];
}

function require_write_access(bool $adminOnly = false): void
{
    $check = evaluate_write_access(current_user(), app_require_auth(), $adminOnly);
    if (!$check['allowed']) {
        json_response(['ok' => false, 'error' => $check['error']], $check['status']);
    }
}

/**
 * Sliding-window session login rate limiter (default: 5 failed attempts / 300s).
 *
 * @return array{limited:bool,retry_after:int}
 */
function check_login_rate_limit(int $maxAttempts = 5, int $windowSeconds = 300): array
{
    start_app_session();
    $now = time();
    $attempts = isset($_SESSION['login_failures']) && is_array($_SESSION['login_failures'])
        ? $_SESSION['login_failures']
        : [];
    $recent = array_values(array_filter($attempts, static fn ($ts): bool => is_int($ts) && ($now - $ts) < $windowSeconds));
    $_SESSION['login_failures'] = $recent;

    if (count($recent) >= $maxAttempts) {
        $oldest = (int) $recent[0];
        return [
            'limited' => true,
            'retry_after' => max(1, $windowSeconds - ($now - $oldest)),
        ];
    }

    return ['limited' => false, 'retry_after' => 0];
}

function record_login_failure(): void
{
    start_app_session();
    $attempts = isset($_SESSION['login_failures']) && is_array($_SESSION['login_failures'])
        ? $_SESSION['login_failures']
        : [];
    $attempts[] = time();
    $_SESSION['login_failures'] = $attempts;
}

function clear_login_failures(): void
{
    start_app_session();
    unset($_SESSION['login_failures']);
}

/**
 * @param array<string, mixed> $user
 */
function login_user_session(array $user): void
{
    start_app_session();
    if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_ACTIVE) {
        session_regenerate_id(true);
    }
    clear_login_failures();
    $_SESSION['auth_user'] = [
        'id' => (int) $user['id'],
        'full_name' => (string) $user['full_name'],
        'email' => (string) $user['email'],
        'role' => (string) $user['role'],
        'initials' => user_initials((string) $user['full_name']),
    ];
}

function logout_user_session(): void
{
    start_app_session();
    unset($_SESSION['auth_user']);
    if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_ACTIVE) {
        session_regenerate_id(true);
    }
}

/**
 * @return array<string, mixed>|null
 */
function attempt_login(PDO $pdo, string $email, string $password): ?array
{
    $emailClean = strtolower(trim($email));
    if ($emailClean === '' || $password === '') {
        return null;
    }

    $stmt = $pdo->prepare('SELECT id, full_name, email, password_hash, role FROM users WHERE email = ? LIMIT 1');
    $stmt->execute([$emailClean]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, (string) $user['password_hash'])) {
        return null;
    }

    unset($user['password_hash']);
    return $user;
}

/**
 * @return array<string, mixed>|null
 */
function attempt_demo_login(PDO $pdo): ?array
{
    $stmt = $pdo->prepare(
        "SELECT id, full_name, email, role FROM users
         WHERE email = 'maya.chen@crateledger.local' OR role = 'admin'
         ORDER BY id ASC LIMIT 1"
    );
    $stmt->execute();
    $user = $stmt->fetch();
    return $user ?: null;
}
