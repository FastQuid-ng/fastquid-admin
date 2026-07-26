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
    $rate = $_POST['interest_rate'] ?? '';
    $status = $_POST['status'] ?? 'active';
    $description = trim($_POST['description'] ?? '') ?: null;

    if ($name === '' || !is_numeric($rate)) {
        echo json_encode(["success" => false, "message" => "Name and a valid interest rate are required."]);
        exit;
    }

    if (!in_array($status, ['active', 'inactive'], true)) {
        $status = 'active';
    }

    $stmt = $pdo->prepare("INSERT INTO loan_types (name, interest_rate, description, status) VALUES (?, ?, ?, ?)");
    $stmt->execute([$name, $rate, $description, $status]);

    echo json_encode(["success" => true, "message" => "Loan type created."]);
    exit;

} catch (PDOException $e) {
    if ($e->getCode() === '23000') {
        echo json_encode(["success" => false, "message" => "A loan type with that name already exists."]);
        exit;
    }
    error_log("Create Loan Type Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "Server error. Please try again later."]);
    exit;
}
