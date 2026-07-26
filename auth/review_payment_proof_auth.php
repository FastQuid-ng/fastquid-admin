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

    $proofId = (int) ($_POST['proof_id'] ?? 0);
    $decision = $_POST['decision'] ?? '';
    $remarks = trim($_POST['remarks'] ?? '') ?: null;

    if (!$proofId || !in_array($decision, ['Approved', 'Rejected'], true)) {
        echo json_encode(["success" => false, "message" => "Invalid request."]);
        exit;
    }

    $stmt = $pdo->prepare("SELECT * FROM payment_proofs WHERE id = ? LIMIT 1");
    $stmt->execute([$proofId]);
    $proof = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$proof) {
        echo json_encode(["success" => false, "message" => "Payment proof not found."]);
        exit;
    }

    if ($proof['status'] !== 'Pending') {
        echo json_encode(["success" => false, "message" => "This proof has already been reviewed."]);
        exit;
    }

    // Admin can override which loan a proof is linked to; otherwise fall back
    // to whatever the user selected when they uploaded it.
    $loanApplicationId = (int) ($_POST['loan_application_id'] ?? 0) ?: ($proof['loan_application_id'] ?: null);

    if ($decision === 'Approved' && !$loanApplicationId) {
        echo json_encode(["success" => false, "message" => "Link this proof to a loan before approving."]);
        exit;
    }

    $pdo->beginTransaction();

    $update = $pdo->prepare("
        UPDATE payment_proofs
        SET status = ?, loan_application_id = ?, reviewed_by = ?, reviewed_at = NOW(), remarks = ?
        WHERE id = ?
    ");
    $update->execute([$decision, $loanApplicationId, $admin['id'], $remarks, $proofId]);

    if ($decision === 'Approved') {
        $reference = 'RPY-' . strtoupper(bin2hex(random_bytes(6)));
        $txn = $pdo->prepare("
            INSERT INTO transactions (user_id, loan_application_id, reference_number, transaction_type, amount, status, remarks)
            VALUES (?, ?, ?, 'repayment', ?, 'successful', ?)
        ");
        $txn->execute([$proof['user_id'], $loanApplicationId, $reference, $proof['amount'], "Bank transfer proof #{$proofId}"]);

        applyLoanRepayment($pdo, $loanApplicationId, (float) $proof['amount']);
    }

    $pdo->commit();

    echo json_encode(["success" => true, "message" => "Payment proof marked as " . $decision . "."]);
    exit;

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Review Payment Proof Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "Server error. Please try again later."]);
    exit;
}
