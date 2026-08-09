<?php
ob_start();
ini_set('display_errors', 0);
ini_set('log_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/../utils/security.php';
secure_session_start();
header('Content-Type: application/json; charset=UTF-8');

require_once __DIR__ . '/../config/db.php';    // $pdo
require_once __DIR__ . '/../utils/email_templates.php'; // sendTemplatedMail()

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception("Invalid request method.");
    }

    csrf_verify_or_fail();

    $email = filter_var($_POST['email'] ?? '', FILTER_SANITIZE_EMAIL);

    if (!$email) {
        echo json_encode(["success" => false, "message" => "Email is required."]);
        ob_end_flush();
        exit;
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(["success" => false, "message" => "Invalid email address."]);
        ob_end_flush();
        exit;
    }

    if (!rate_limit_session('admin_forgot_password:' . $email, 3, 15 * 60)) {
        echo json_encode(["success" => false, "message" => "Too many requests. Please try again later."]);
        ob_end_flush();
        exit;
    }

    $genericMessage = "If an admin account with that email exists, we've sent a password reset link.";

    // Check if admin exists
    $stmt = $pdo->prepare("SELECT id, name FROM admins WHERE email = ? LIMIT 1");
    $stmt->execute([$email]);
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$admin) {
        // Don't reveal whether the account exists
        echo json_encode(["success" => true, "message" => $genericMessage]);
        ob_end_flush();
        exit;
    }

    // Generate reset token
    $token = bin2hex(random_bytes(32));
    $expiresAt = date("Y-m-d H:i:s", strtotime("+1 hour"));

    // Store or update token in database
    $insert = $pdo->prepare("
        INSERT INTO admin_password_resets (admin_id, token, expires_at)
        VALUES (?, ?, ?)
        ON DUPLICATE KEY UPDATE token = VALUES(token), expires_at = VALUES(expires_at)
    ");
    $insert->execute([$admin['id'], $token, $expiresAt]);

    // Detect environment
    $env = (strpos($_SERVER['HTTP_HOST'], 'localhost') !== false) ? 'development' : 'production';
    $resetLink = $env === 'development'
        ? "http://localhost/fastquid-admin/reset-password?token=$token"
        : "https://backoffice.fastquid.ng/reset-password?token=$token";

    // Prepare email
    $name = htmlspecialchars($admin['name'] ?? '', ENT_QUOTES);

    if (!sendTemplatedMail($pdo, 'admin_password_reset_request', $email, [
        'name' => $name,
        'reset_link' => $resetLink,
    ])) {
        throw new Exception("Failed to send email. Please try again later.");
    }

    $response = [
        "success" => true,
        "message" => $genericMessage
    ];

    if ($env === 'development') {
        $response["debug_link"] = $resetLink; // visible only in dev
    }

    echo json_encode($response);
    ob_end_flush();
    exit;

} catch (Throwable $e) {
    error_log("FastQuid Admin Forgot Password Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "Something went wrong. Please try again later."]);
    ob_end_flush();
    exit;
}
