<?php
// Guarantee a JSON response even if a fatal PHP error (missing file, parse
// error, etc.) happens below — those aren't catchable by try/catch(Exception)
// and would otherwise produce an empty 500 body that breaks response.json().
ob_start();
register_shutdown_function(function () {
    $error = error_get_last();
    $fatalTypes = [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR];
    if (!$error || !in_array($error['type'], $fatalTypes, true)) {
        return;
    }

    $message = "Admin Login Fatal: {$error['message']} in {$error['file']}:{$error['line']}";
    error_log($message);

    $logDir = __DIR__ . '/../logs';
    if (!is_dir($logDir)) {
        @mkdir($logDir, 0755, true);
    }
    if (is_dir($logDir) && is_writable($logDir)) {
        error_log('[' . date('Y-m-d H:i:s') . '] ' . $message . PHP_EOL, 3, $logDir . '/admin-login-fatal.log');
    }

    if (ob_get_length() !== false) {
        ob_end_clean();
    }
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: application/json');
    }
    echo json_encode(["success" => false, "message" => "Server error. Please try again later."]);
});

require_once __DIR__ . '/../utils/security.php';
secure_session_start();
header('Content-Type: application/json');
error_reporting(0);

require_once __DIR__ . '/../config/db.php';

const MAX_LOGIN_ATTEMPTS = 5;
const LOGIN_LOCKOUT_WINDOW_SECONDS = 900;

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        echo json_encode(["success" => false, "message" => "Invalid request method."]);
        exit;
    }

    csrf_verify_or_fail();

    $email = filter_var($_POST['email'] ?? '', FILTER_SANITIZE_EMAIL);
    $password = $_POST['password'] ?? '';

    if (!$email || !$password) {
        echo json_encode(["success" => false, "message" => "Email and password are required."]);
        exit;
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(["success" => false, "message" => "Invalid email address."]);
        exit;
    }

    if (!rate_limit_session('admin_login:' . $email, MAX_LOGIN_ATTEMPTS, LOGIN_LOCKOUT_WINDOW_SECONDS)) {
        echo json_encode([
            "success" => false,
            "message" => "Too many failed login attempts. Please try again in 15 minutes."
        ]);
        exit;
    }

    $stmt = $pdo->prepare("SELECT * FROM admins WHERE email = ? LIMIT 1");
    $stmt->execute([$email]);
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$admin || !password_verify($password, $admin['password'])) {
        echo json_encode(["success" => false, "message" => "Invalid email or password."]);
        exit;
    }

    if ($admin['status'] !== 'active') {
        echo json_encode(["success" => false, "message" => "Your admin account has been deactivated."]);
        exit;
    }

    session_regenerate_id(true);

    $_SESSION['admin_id']    = $admin['id'];
    $_SESSION['admin_name']  = $admin['name'];
    $_SESSION['admin_email'] = $admin['email'];
    $_SESSION['admin_role']  = $admin['role'];

    echo json_encode([
        "success" => true,
        "redirect" => "dashboard",
        "message" => "Login successful! Redirecting..."
    ]);
    exit;

} catch (Throwable $e) {
    error_log("Admin Login Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "Server error. Please try again later."]);
    exit;
}
