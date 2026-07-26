<?php
require_once __DIR__ . '/../utils/admin_guard.php';
$admin = require_admin();
header('Content-Type: application/json');
error_reporting(0);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../utils/loan_helpers.php';

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        echo json_encode(["success" => false, "message" => "Invalid request method."]);
        exit;
    }

    csrf_verify_or_fail();

    $loanId = (int) ($_POST['loan_id'] ?? 0);
    $offerAmount = $_POST['offer_amount'] ?? '';

    if (!$loanId || !is_numeric($offerAmount) || (float)$offerAmount <= 0) {
        echo json_encode(["success" => false, "message" => "Please provide a valid offer amount."]);
        exit;
    }

    $stmt = $pdo->prepare("
        SELECT la.id, lt.interest_rate AS type_interest_rate, ltd.duration_months
        FROM loan_applications la
        LEFT JOIN loan_types lt ON lt.id = la.loan_type_id
        LEFT JOIN loan_type_durations ltd ON ltd.id = la.loan_duration_id
        WHERE la.id = ?
        LIMIT 1
    ");
    $stmt->execute([$loanId]);
    $loan = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$loan || !$loan['duration_months'] || !$loan['type_interest_rate']) {
        echo json_encode(["success" => false, "message" => "Unable to recalculate offer for this application."]);
        exit;
    }

    $breakdown = calculateLoanBreakdown((float)$offerAmount, (int)$loan['duration_months'], (float)$loan['type_interest_rate']);

    $update = $pdo->prepare("
        UPDATE loan_applications
        SET offer_amount = ?, interest_rate = ?, interest_amount = ?, total_repayment_amount = ?
        WHERE id = ?
    ");
    $update->execute([
        $offerAmount,
        $loan['type_interest_rate'],
        $breakdown['total_interest'],
        $breakdown['total_repayment'],
        $loanId,
    ]);

    echo json_encode(["success" => true, "message" => "Offer recalculated and saved."]);
    exit;

} catch (Exception $e) {
    error_log("Update Loan Offer Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "Server error. Please try again later."]);
    exit;
}
