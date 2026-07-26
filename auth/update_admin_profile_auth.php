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

    $name = trim($_POST['name'] ?? '');
    $email = filter_var($_POST['email'] ?? '', FILTER_SANITIZE_EMAIL);

    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(["success" => false, "message" => "Please provide a valid name and email."]);
        exit;
    }

    $stmt = $pdo->prepare("UPDATE admins SET name = ?, email = ? WHERE id = ?");
    $stmt->execute([$name, $email, $admin['id']]);

    $_SESSION['admin_name'] = $name;
    $_SESSION['admin_email'] = $email;

    echo json_encode(["success" => true, "message" => "Profile updated."]);
    exit;

} catch (PDOException $e) {
    if ($e->getCode() === '23000') {
        echo json_encode(["success" => false, "message" => "That email is already in use."]);
        exit;
    }
    error_log("Update Admin Profile Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "Server error. Please try again later."]);
    exit;
}
