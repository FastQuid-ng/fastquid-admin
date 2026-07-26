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

    $loanTypeId = (int) ($_POST['loan_type_id'] ?? 0);
    $months = (int) ($_POST['duration_months'] ?? 0);

    if (!$loanTypeId || $months < 1 || $months > 60) {
        echo json_encode(["success" => false, "message" => "Please provide a valid duration (1-60 months)."]);
        exit;
    }

    $checkStmt = $pdo->prepare("SELECT id FROM loan_type_durations WHERE loan_type_id = ? AND duration_months = ?");
    $checkStmt->execute([$loanTypeId, $months]);
    if ($checkStmt->fetch()) {
        echo json_encode(["success" => false, "message" => "This duration already exists for the loan type."]);
        exit;
    }

    $stmt = $pdo->prepare("INSERT INTO loan_type_durations (loan_type_id, duration_months) VALUES (?, ?)");
    $stmt->execute([$loanTypeId, $months]);

    echo json_encode(["success" => true, "message" => "Duration added."]);
    exit;

} catch (Exception $e) {
    error_log("Create Loan Duration Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "Server error. Please try again later."]);
    exit;
}
