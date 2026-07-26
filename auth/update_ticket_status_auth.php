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

    $ticketId = (int) ($_POST['ticket_id'] ?? 0);
    $status = $_POST['status'] ?? '';

    $allowedStatuses = ['open', 'in_progress', 'resolved', 'closed'];
    if (!$ticketId || !in_array($status, $allowedStatuses, true)) {
        echo json_encode(["success" => false, "message" => "Invalid request."]);
        exit;
    }

    $stmt = $pdo->prepare("UPDATE support_tickets SET status = ? WHERE id = ?");
    $stmt->execute([$status, $ticketId]);

    echo json_encode([
        "success" => true,
        "message" => "Ticket status updated.",
        "status" => $status,
    ]);
    exit;

} catch (Exception $e) {
    error_log("Update Ticket Status Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "Server error. Please try again later."]);
    exit;
}
