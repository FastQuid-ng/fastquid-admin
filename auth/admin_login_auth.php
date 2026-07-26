<?php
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

} catch (Exception $e) {
    error_log("Admin Login Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "Server error. Please try again later."]);
    exit;
}
