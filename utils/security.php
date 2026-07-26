<?php

function secure_session_start(): void {
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['SERVER_PORT'] ?? '') == 443)
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'domain'   => '',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_start();
}

function csrf_token(): string {
    secure_session_start();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_verify_or_fail(): void {
    secure_session_start();
    $token = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (empty($_SESSION['csrf_token']) || !is_string($token) || !hash_equals($_SESSION['csrf_token'], $token)) {
        http_response_code(403);
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false,
            'status'  => false,
            'message' => 'Invalid or expired security token. Please refresh the page and try again.',
        ]);
        exit;
    }
}

// Simple session-scoped rate limiter. Returns true if the action is allowed
// (and records the attempt), false if the caller has exceeded the limit.
function rate_limit_session(string $key, int $maxAttempts, int $windowSeconds): bool {
    secure_session_start();

    if (!isset($_SESSION['rl']) || !is_array($_SESSION['rl'])) {
        $_SESSION['rl'] = [];
    }

    $attempts = $_SESSION['rl'][$key] ?? [];
    $attempts = array_values(array_filter($attempts, fn($ts) => ($ts + $windowSeconds) >= time()));

    if (count($attempts) >= $maxAttempts) {
        $_SESSION['rl'][$key] = $attempts;
        return false;
    }

    $attempts[] = time();
    $_SESSION['rl'][$key] = $attempts;
    return true;
}
