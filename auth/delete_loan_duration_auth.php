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

    $durationId = (int) ($_POST['duration_id'] ?? 0);
    if (!$durationId) {
        echo json_encode(["success" => false, "message" => "Invalid duration."]);
        exit;
    }

    try {
        $stmt = $pdo->prepare("DELETE FROM loan_type_durations WHERE id = ?");
        $stmt->execute([$durationId]);
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {
            echo json_encode(["success" => false, "message" => "This duration is used by existing loan applications and can't be removed."]);
            exit;
        }
        throw $e;
    }

    echo json_encode(["success" => true, "message" => "Duration removed."]);
    exit;

} catch (Exception $e) {
    error_log("Delete Loan Duration Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "Server error. Please try again later."]);
    exit;
}
