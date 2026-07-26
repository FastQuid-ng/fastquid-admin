<?php
require_once __DIR__ . '/../utils/admin_guard.php';
$admin = require_admin();
header('Content-Type: application/json');
error_reporting(0);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../utils/loan_helpers.php';
require_once __DIR__ . '/../utils/email_templates.php';

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        echo json_encode(["success" => false, "message" => "Invalid request method."]);
        exit;
    }

    csrf_verify_or_fail();

    $repaymentId = (int) ($_POST['repayment_id'] ?? 0);
    $status = $_POST['status'] ?? '';

    if (!$repaymentId || !in_array($status, ['pending', 'paid', 'overdue'], true)) {
        echo json_encode(["success" => false, "message" => "Invalid request."]);
        exit;
    }

    $stmt = $pdo->prepare("
        SELECT lr.*, la.user_id
        FROM loan_repayments lr
        INNER JOIN loan_applications la ON la.id = lr.loan_application_id
        WHERE lr.id = ?
        LIMIT 1
    ");
    $stmt->execute([$repaymentId]);
    $repayment = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$repayment) {
        echo json_encode(["success" => false, "message" => "Repayment installment not found."]);
        exit;
    }

    $pdo->beginTransaction();

    $paidAt = $status === 'paid' ? date('Y-m-d H:i:s') : null;
    $amountPaid = $status === 'paid' ? $repayment['amount'] : $repayment['amount_paid'];
    $update = $pdo->prepare("UPDATE loan_repayments SET status = ?, amount_paid = ?, paid_at = ? WHERE id = ?");
    $update->execute([$status, $amountPaid, $paidAt, $repaymentId]);

    if ($status === 'paid') {
        $reference = 'RPY-' . strtoupper(bin2hex(random_bytes(6)));
        $txn = $pdo->prepare("
            INSERT INTO transactions (user_id, loan_application_id, reference_number, transaction_type, amount, status)
            VALUES (?, ?, ?, 'repayment', ?, 'successful')
        ");
        $txn->execute([$repayment['user_id'], $repayment['loan_application_id'], $reference, $repayment['amount']]);

        maybeMarkLoanRepaid($pdo, (int) $repayment['loan_application_id']);
    }

    $pdo->commit();

    echo json_encode([
        "success" => true,
        "message" => "Installment marked as " . $status . ".",
        "status" => $status,
    ]);
    exit;

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Update Repayment Status Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "Server error. Please try again later."]);
    exit;
}
