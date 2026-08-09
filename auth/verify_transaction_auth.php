<?php
require_once __DIR__ . '/../utils/admin_guard.php';
$admin = require_admin();
header('Content-Type: application/json');
error_reporting(0);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../utils/paystack.php';
require_once __DIR__ . '/../utils/loan_helpers.php';
require_once __DIR__ . '/../utils/email_templates.php';

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        echo json_encode(["success" => false, "message" => "Invalid request method."]);
        exit;
    }

    csrf_verify_or_fail();

    if (!paystackEnabled()) {
        echo json_encode(["success" => false, "message" => "Paystack isn't configured on this app."]);
        exit;
    }

    $transactionId = (int) ($_POST['transaction_id'] ?? 0);

    if (!$transactionId) {
        echo json_encode(["success" => false, "message" => "Invalid request."]);
        exit;
    }

    $stmt = $pdo->prepare("SELECT * FROM transactions WHERE id = ? LIMIT 1");
    $stmt->execute([$transactionId]);
    $txn = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$txn) {
        echo json_encode(["success" => false, "message" => "Transaction not found."]);
        exit;
    }

    if ($txn['status'] !== 'pending') {
        echo json_encode(["success" => false, "message" => "This transaction is already marked as " . $txn['status'] . "."]);
        exit;
    }

    $verified = paystackVerifyTransaction($txn['reference_number']);

    if (!$verified) {
        echo json_encode(["success" => false, "message" => "Could not reach Paystack to verify this transaction. Try again shortly."]);
        exit;
    }

    if (($verified['status'] ?? '') !== 'success') {
        $pdo->prepare("UPDATE transactions SET status = 'failed' WHERE id = ? AND status = 'pending'")->execute([$transactionId]);
        echo json_encode(["success" => true, "message" => "Paystack reports this payment was not successful — marked as failed.", "status" => "failed"]);
        exit;
    }

    $pdo->beginTransaction();

    $lockStmt = $pdo->prepare("SELECT status FROM transactions WHERE id = ? FOR UPDATE");
    $lockStmt->execute([$transactionId]);

    if ($lockStmt->fetchColumn() === 'pending') {
        $pdo->prepare("
            UPDATE transactions
            SET status = 'successful', gateway_channel = ?, gateway_response = ?, gateway_currency = ?, gateway_paid_at = ?, gateway_data = ?
            WHERE id = ?
        ")->execute([
            $verified['channel'] ?? null,
            $verified['gateway_response'] ?? null,
            $verified['currency'] ?? null,
            !empty($verified['paid_at']) ? date('Y-m-d H:i:s', strtotime($verified['paid_at'])) : null,
            json_encode($verified),
            $transactionId,
        ]);
        applyLoanRepayment($pdo, (int) $txn['loan_application_id'], (float) $txn['amount']);
    }

    $pdo->commit();

    echo json_encode(["success" => true, "message" => "Paystack confirmed this payment — marked as paid.", "status" => "successful"]);
    exit;

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Verify Transaction Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "Server error. Please try again later."]);
    exit;
}
