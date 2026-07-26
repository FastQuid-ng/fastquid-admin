<?php
require_once __DIR__ . '/../utils/admin_guard.php';
$admin = require_admin();
header('Content-Type: application/json');
error_reporting(0);

require_once __DIR__ . '/../config/db.php';

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        echo json_encode(["success" => false, "message" => "Invalid request method."]);
        exit;
    }

    csrf_verify_or_fail();

    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';

    if (strlen($newPassword) < 8) {
        echo json_encode(["success" => false, "message" => "New password must be at least 8 characters."]);
        exit;
    }

    $stmt = $pdo->prepare("SELECT password FROM admins WHERE id = ? LIMIT 1");
    $stmt->execute([$admin['id']]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$row || !password_verify($currentPassword, $row['password'])) {
        echo json_encode(["success" => false, "message" => "Current password is incorrect."]);
        exit;
    }

    $update = $pdo->prepare("UPDATE admins SET password = ? WHERE id = ?");
    $update->execute([password_hash($newPassword, PASSWORD_DEFAULT), $admin['id']]);

    echo json_encode(["success" => true, "message" => "Password updated successfully."]);
    exit;

} catch (Exception $e) {
    error_log("Admin Change Password Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "Server error. Please try again later."]);
    exit;
}
