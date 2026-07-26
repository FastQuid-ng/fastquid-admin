<?php
require_once __DIR__ . '/../utils/admin_guard.php';
$admin = require_admin();
header('Content-Type: application/json');
error_reporting(0);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../utils/loan_helpers.php';
require_once __DIR__ . '/../utils/email_templates.php';

const ALLOWED_STATUSES = ['pending', 'reviewing', 'approved', 'declined', 'disbursed', 'repaid', 'defaulted'];

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        echo json_encode(["success" => false, "message" => "Invalid request method."]);
        exit;
    }

    csrf_verify_or_fail();

    $loanId = (int) ($_POST['loan_id'] ?? 0);
    $status = $_POST['status'] ?? '';

    if (!$loanId || !in_array($status, ALLOWED_STATUSES, true)) {
        echo json_encode(["success" => false, "message" => "Invalid request."]);
        exit;
    }

    $stmt = $pdo->prepare("
        SELECT la.id, la.user_id, la.status, la.selected_amount, la.offer_amount, la.loan_amount_requested,
               la.total_repayment_amount, la.interest_rate,
               lt.name AS loan_type_name, ltd.duration_months,
               u.email, u.first_name, u.last_name,
               ba.bank_name, ba.account_number, ba.account_name
        FROM loan_applications la
        LEFT JOIN loan_types lt ON lt.id = la.loan_type_id
        LEFT JOIN loan_type_durations ltd ON ltd.id = la.loan_duration_id
        LEFT JOIN user_bank_accounts ba ON ba.id = la.bank_account_id
        INNER JOIN users u ON u.id = la.user_id
        WHERE la.id = ?
        LIMIT 1
    ");
    $stmt->execute([$loanId]);
    $loan = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$loan) {
        echo json_encode(["success" => false, "message" => "Loan application not found."]);
        exit;
    }

    $previousStatus = $loan['status'];

    $pdo->beginTransaction();

    $update = $pdo->prepare("UPDATE loan_applications SET status = ? WHERE id = ?");
    $update->execute([$status, $loanId]);

    // Record a disbursement transaction the first time a loan moves to 'disbursed'.
    if ($status === 'disbursed' && $previousStatus !== 'disbursed') {
        $amount = $loan['selected_amount'] ?? $loan['offer_amount'] ?? $loan['loan_amount_requested'];
        $reference = 'DSB-' . strtoupper(bin2hex(random_bytes(6)));
        $txn = $pdo->prepare("
            INSERT INTO transactions (user_id, loan_application_id, reference_number, transaction_type, amount, status)
            VALUES (?, ?, ?, 'disbursement', ?, 'successful')
        ");
        $txn->execute([$loan['user_id'], $loanId, $reference, $amount]);
    }

    $pdo->commit();

    // Email the borrower whenever their loan status actually changes.
    if ($status !== $previousStatus && !empty($loan['email'])) {
        try {
            if ($status === 'approved') {
                // Approval gets a richer email with the full repayment schedule.
                $repaymentsStmt = $pdo->prepare("SELECT installment_number, due_date, amount FROM loan_repayments WHERE loan_application_id = ? ORDER BY installment_number ASC");
                $repaymentsStmt->execute([$loanId]);
                $repayments = $repaymentsStmt->fetchAll(PDO::FETCH_ASSOC);

                sendLoanApprovalEmail($pdo, $loan, $repayments);
            } else {
                sendLoanStatusUpdateEmail($pdo, $loan, $status);
            }
        } catch (\Throwable $e) {
            error_log("Loan Status Email Error (loan #{$loanId}, status {$status}): " . $e->getMessage());
        }
    }

    echo json_encode([
        "success" => true,
        "message" => "Loan status updated to " . $status . ".",
        "status" => $status,
    ]);
    exit;

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Update Loan Status Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "Server error. Please try again later."]);
    exit;
}
