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

    $userId = (int) ($_POST['user_id'] ?? 0);
    if (!$userId) {
        echo json_encode(["success" => false, "message" => "Invalid user."]);
        exit;
    }

    $firstName = trim($_POST['first_name'] ?? '');
    $lastName = trim($_POST['last_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $dateOfBirth = trim($_POST['date_of_birth'] ?? '') ?: null;
    $gender = trim($_POST['gender'] ?? '') ?: null;
    $maritalStatus = trim($_POST['marital_status'] ?? '') ?: null;
    $state = trim($_POST['state'] ?? '') ?: null;
    $lga = trim($_POST['lga'] ?? '') ?: null;
    $address = trim($_POST['residential_address'] ?? '') ?: null;

    if ($firstName === '' || $lastName === '') {
        echo json_encode(["success" => false, "message" => "First and last name are required."]);
        exit;
    }

    $stmt = $pdo->prepare("
        UPDATE users SET
            first_name = ?, last_name = ?, phone = ?, date_of_birth = ?, gender = ?,
            marital_status = ?, state = ?, lga = ?, residential_address = ?
        WHERE id = ?
    ");
    $stmt->execute([$firstName, $lastName, $phone, $dateOfBirth, $gender, $maritalStatus, $state, $lga, $address, $userId]);

    echo json_encode(["success" => true, "message" => "User profile updated."]);
    exit;

} catch (Exception $e) {
    error_log("Update User Profile Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "Server error. Please try again later."]);
    exit;
}
