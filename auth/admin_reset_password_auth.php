<?php
ob_start();
require_once __DIR__ . '/../utils/security.php';
secure_session_start();
header('Content-Type: application/json');

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../utils/email_templates.php';

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception("Invalid request");
    }

    csrf_verify_or_fail();

    $token = trim($_POST['token'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $confirm = trim($_POST['confirm_password'] ?? '');

    if (!$token || !$password || !$confirm) {
        throw new Exception("All fields are required");
    }

    if ($password !== $confirm) {
        throw new Exception("Passwords do not match");
    }

    if (strlen($password) < 8) {
        throw new Exception("Password must be at least 8 characters");
    }

    // Verify token and get admin info
    $stmt = $pdo->prepare("
        SELECT apr.admin_id, apr.expires_at, a.name, a.email
        FROM admin_password_resets apr
        JOIN admins a ON a.id = apr.admin_id
        WHERE apr.token = ?
        LIMIT 1
    ");
    $stmt->execute([$token]);
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$admin) {
        throw new Exception("Invalid or expired token.");
    }

    if (strtotime($admin['expires_at']) < time()) {
        throw new Exception("Token has expired.");
    }

    // Hash and update password
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
    $update = $pdo->prepare("UPDATE admins SET password = ?, updated_at = NOW() WHERE id = ?");
    $update->execute([$hashedPassword, $admin['admin_id']]);

    // Delete token after successful reset
    $pdo->prepare("DELETE FROM admin_password_resets WHERE token = ?")->execute([$token]);

    // Prepare email details
    $name = htmlspecialchars($admin['name'] ?? '', ENT_QUOTES);
    $email = $admin['email'];

    @sendTemplatedMail($pdo, 'admin_password_changed', $email, [
        'name' => $name,
    ]);

    echo json_encode([
        "success" => true,
        "message" => "Password reset successful! Redirecting..."
    ]);
    ob_end_flush();
    exit;

} catch (PDOException $e) {
    error_log("Admin reset password DB error: " . $e->getMessage());
    echo json_encode([
        "success" => false,
        "message" => "Something went wrong. Please try again later."
    ]);
    ob_end_flush();
    exit;
} catch (Throwable $e) {
    error_log("Admin reset password error: " . $e->getMessage());
    echo json_encode([
        "success" => false,
        "message" => $e->getMessage()
    ]);
    ob_end_flush();
    exit;
}
