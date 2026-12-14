<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    json_response([
        'ok' => true,
        'user' => current_user(),
        'csrf_token' => csrf_token(),
    ]);
}

if ($method !== 'POST') {
    json_response(['ok' => false, 'error' => 'Method not allowed.'], 405);
}

require_csrf_or_fail();

$input = read_json_input();
$action = strtolower(trim((string) ($_GET['action'] ?? $input['action'] ?? '')));

try {
    $pdo = db();

    if ($action === 'demo') {
        $demoUser = attempt_demo_login($pdo);
        if (!$demoUser) {
            json_response(['ok' => false, 'error' => 'Demo account not found. Please run setup.php first.'], 404);
        }
        login_user_session($demoUser);
        json_response([
            'ok' => true,
            'message' => 'Signed in as ' . $demoUser['full_name'] . ' (Demo Admin).',
            'user' => current_user(),
            'csrf_token' => csrf_token(),
        ]);
    }

    if ($action === 'login') {
        $rate = check_login_rate_limit(5, 300);
        if ($rate['limited']) {
            json_response([
                'ok' => false,
                'error' => "Too many failed login attempts. Try again in {$rate['retry_after']} seconds.",
            ], 429);
        }

        $email = trim((string) ($input['email'] ?? ''));
        $password = (string) ($input['password'] ?? '');
        $errors = [];

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Enter a valid work email address.';
        }
        if ($password === '') {
            $errors['password'] = 'Password is required.';
        }

        if ($errors !== []) {
            json_response(['ok' => false, 'error' => 'Please check your credentials.', 'errors' => $errors], 422);
        }

        $user = attempt_login($pdo, $email, $password);
        if (!$user) {
            record_login_failure();
            json_response([
                'ok' => false,
                'error' => 'Invalid email or password.',
                'errors' => ['password' => 'Email or password does not match our records.'],
            ], 401);
        }

        login_user_session($user);
        json_response([
            'ok' => true,
            'message' => 'Welcome back, ' . $user['full_name'] . '.',
            'user' => current_user(),
            'csrf_token' => csrf_token(),
        ]);
    }

    if ($action === 'logout') {
        logout_user_session();
        json_response([
            'ok' => true,
            'message' => 'Signed out. Switched to Guest Preview mode.',
            'user' => null,
            'csrf_token' => csrf_token(),
        ]);
    }

    json_response(['ok' => false, 'error' => 'Unsupported auth action.'], 400);
} catch (Throwable $e) {
    json_response(['ok' => false, 'error' => 'Authentication request failed.'], 500);
}
