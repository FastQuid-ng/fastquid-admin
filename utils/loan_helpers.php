<?php

function loanStatusBadgeClass(string $status): string {
    switch (strtolower($status)) {
        case 'approved':
        case 'disbursed':
            return 'success';
        case 'pending':
        case 'reviewing':
            return 'warning';
        case 'declined':
        case 'defaulted':
            return 'danger';
        case 'repaid':
        default:
            return 'secondary';
    }
}

// The amount to display for a loan application: prefer the amount the user
// actually selected/was offered, falling back to what they originally requested
// (an application only gets an offer/selected amount once it's past review).
function loanDisplayAmount(array $loan): float {
    return (float)($loan['selected_amount'] ?? $loan['offer_amount'] ?? $loan['loan_amount_requested']);
}

// Debt-service ratio cap: the maximum share of an applicant's monthly salary
// that their monthly loan installment (principal + interest) is allowed to
// consume. FastQuid's eligibility rule caps this at 33%.
const LOAN_DSR_CAP_PERCENT = 0.33;

// Maximum loan amount whose monthly installment — under calculateLoanBreakdown()'s
// flat-rate model (principal amortized evenly, interest charged monthly on the
// full principal) — doesn't exceed LOAN_DSR_CAP_PERCENT of the applicant's
// monthly salary, for the given interest rate and duration.
//
// Derived by solving calculateLoanBreakdown()'s monthly_installment for the
// amount at which it equals the DSR cap:
//   monthly_installment = amount * (1/durationMonths + interestRatePercent/100)
//   ⇒ amount = (LOAN_DSR_CAP_PERCENT * salary) / (1/durationMonths + interestRatePercent/100)
function getLoanOfferAmount(float $salaryAmount, int $durationMonths, float $interestRatePercent): float {
    $installmentRateFactor = (1 / $durationMonths) + ($interestRatePercent / 100);

    if ($installmentRateFactor <= 0) {
        return 0.0;
    }

    return round((LOAN_DSR_CAP_PERCENT * $salaryAmount) / $installmentRateFactor, 2);
}

// Simple/flat-rate repayment breakdown: principal amortized evenly across the
// term, interest charged monthly on the full original principal (not a
// reducing balance).
function calculateLoanBreakdown(float $amount, int $durationMonths, float $interestRatePercent): array {
    $monthlyPrincipal = $amount / $durationMonths;
    $monthlyInterest = ($interestRatePercent / 100) * $amount;
    $monthlyInstallment = $monthlyPrincipal + $monthlyInterest;

    return [
        'monthly_principal' => $monthlyPrincipal,
        'monthly_interest' => $monthlyInterest,
        'monthly_installment' => $monthlyInstallment,
        'total_interest' => $monthlyInterest * $durationMonths,
        'total_repayment' => $monthlyInstallment * $durationMonths,
    ];
}

// Emails the borrower a loan-approval notice with their full repayment schedule.
// Expects $loan to include email, first_name, last_name, loan_type_name,
// duration_months, total_repayment_amount, and the amount fields used by
// loanDisplayAmount(); $repayments is the ordered list of loan_repayments rows
// (installment_number, due_date, amount). Requires sendTemplatedMail()
// (utils/email_templates.php).
function sendLoanApprovalEmail(PDO $pdo, array $loan, array $repayments): bool {
    $name = htmlspecialchars(trim($loan['first_name'] . ' ' . $loan['last_name']), ENT_QUOTES);
    $loanType = htmlspecialchars($loan['loan_type_name'] ?? 'Loan', ENT_QUOTES);
    $amount = loanDisplayAmount($loan);
    $duration = (int) ($loan['duration_months'] ?? count($repayments));
    $totalRepayment = (float) ($loan['total_repayment_amount'] ?? array_sum(array_column($repayments, 'amount')));

    $rows = '';
    foreach ($repayments as $r) {
        $month = (int) $r['installment_number'];
        $dueDate = date('M j, Y', strtotime($r['due_date']));
        $rowAmount = number_format((float) $r['amount'], 2);
        $rows .= "
            <tr>
                <td style='padding:10px 12px;border-bottom:1px solid #eee;font-size:13px;color:#333;'>{$month}</td>
                <td style='padding:10px 12px;border-bottom:1px solid #eee;font-size:13px;color:#333;'>{$dueDate}</td>
                <td style='padding:10px 12px;border-bottom:1px solid #eee;font-size:13px;color:#333;text-align:right;'>&#8358;{$rowAmount}</td>
            </tr>";
    }

    return sendTemplatedMail($pdo, 'loan_approved', $loan['email'], [
        'name' => $name,
        'loan_type' => $loanType,
        'amount' => number_format($amount, 2),
        'duration' => $duration . ' month' . ($duration === 1 ? '' : 's'),
        'total_repayment' => number_format($totalRepayment, 2),
        'repayment_table' => $rows,
    ]);
}

// Maps a loan status to its email_templates key. Statuses with a richer,
// dedicated email (e.g. 'approved' via sendLoanApprovalEmail) aren't listed
// here; unrecognized statuses fall back to the generic template.
function loanStatusTemplateKey(string $status): string {
    $known = ['reviewing', 'declined', 'disbursed', 'repaid', 'defaulted'];
    return in_array($status, $known, true) ? "loan_status_{$status}" : 'loan_status_pending';
}

// Emails the borrower a plain notice that their loan status changed. Expects
// $loan to include email, first_name, last_name, loan_type_name, and the
// amount fields used by loanDisplayAmount(); when $status is 'disbursed', also
// include bank_name, account_number, and account_name to show where the funds
// were sent. Requires sendTemplatedMail() (utils/email_templates.php).
function sendLoanStatusUpdateEmail(PDO $pdo, array $loan, string $status): bool {
    $name = htmlspecialchars(trim($loan['first_name'] . ' ' . $loan['last_name']), ENT_QUOTES);
    $loanType = htmlspecialchars($loan['loan_type_name'] ?? 'Loan', ENT_QUOTES);
    $amount = loanDisplayAmount($loan);

    $bankDetailsBlock = '';
    if ($status === 'disbursed' && !empty($loan['account_number'])) {
        $bankName = htmlspecialchars($loan['bank_name'] ?? '', ENT_QUOTES);
        $accountNumber = htmlspecialchars($loan['account_number'], ENT_QUOTES);
        $accountName = htmlspecialchars($loan['account_name'] ?? '', ENT_QUOTES);
        $bankDetailsBlock = "
                                        <tr><td style='padding:4px 0;color:#666;'>Bank Name</td><td style='padding:4px 0;text-align:right;font-weight:bold;'>{$bankName}</td></tr>
                                        <tr><td style='padding:4px 0;color:#666;'>Account Number</td><td style='padding:4px 0;text-align:right;font-weight:bold;'>{$accountNumber}</td></tr>
                                        <tr><td style='padding:4px 0;color:#666;'>Account Name</td><td style='padding:4px 0;text-align:right;font-weight:bold;'>{$accountName}</td></tr>";
    }

    return sendTemplatedMail($pdo, loanStatusTemplateKey($status), $loan['email'], [
        'name' => $name,
        'loan_type' => $loanType,
        'amount' => number_format($amount, 2),
        'status' => $status,
        'bank_details_block' => $bankDetailsBlock,
    ]);
}

// Applies a repayment amount to a loan's outstanding installments, oldest
// first (waterfall): each installment is topped up via amount_paid until
// fully covered ('paid'); a top-up that doesn't fully cover an installment
// leaves it 'partial'. When this clears every installment, the loan itself
// is marked 'repaid' and the borrower is emailed. Must run inside a
// transaction the caller owns (uses SELECT ... FOR UPDATE). Requires
// sendTemplatedMail() (utils/email_templates.php) already loaded by the caller.
function applyLoanRepayment(PDO $pdo, int $loanApplicationId, float $amount): void {
    $stmt = $pdo->prepare("
        SELECT id, amount, amount_paid FROM loan_repayments
        WHERE loan_application_id = ? AND status != 'paid'
        ORDER BY installment_number ASC
        FOR UPDATE
    ");
    $stmt->execute([$loanApplicationId]);
    $installments = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $remaining = $amount;
    foreach ($installments as $inst) {
        if ($remaining <= 0) {
            break;
        }

        $due = (float) $inst['amount'] - (float) $inst['amount_paid'];
        if ($due <= 0) {
            continue;
        }

        $apply = min($due, $remaining);
        $newPaid = round((float) $inst['amount_paid'] + $apply, 2);
        $newStatus = $newPaid >= (float) $inst['amount'] ? 'paid' : 'partial';
        $paidAt = $newStatus === 'paid' ? date('Y-m-d H:i:s') : null;

        $pdo->prepare("UPDATE loan_repayments SET amount_paid = ?, status = ?, paid_at = ? WHERE id = ?")
            ->execute([$newPaid, $newStatus, $paidAt, $inst['id']]);

        $remaining = round($remaining - $apply, 2);
    }

    maybeMarkLoanRepaid($pdo, $loanApplicationId);
}

// If every installment on this loan is now 'paid', transitions the loan
// itself to 'repaid' and emails the borrower. No-op otherwise, or if the
// loan is already marked 'repaid'. Requires sendTemplatedMail()
// (utils/email_templates.php) already loaded by the caller.
function maybeMarkLoanRepaid(PDO $pdo, int $loanApplicationId): void {
    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM loan_repayments WHERE loan_application_id = ? AND status != 'paid'");
    $countStmt->execute([$loanApplicationId]);
    if ((int) $countStmt->fetchColumn() > 0) {
        return;
    }

    $loanStmt = $pdo->prepare("
        SELECT u.email, u.first_name, u.last_name, la.status,
               lt.name AS loan_type_name, la.selected_amount, la.offer_amount, la.loan_amount_requested
        FROM loan_applications la
        INNER JOIN users u ON u.id = la.user_id
        LEFT JOIN loan_types lt ON lt.id = la.loan_type_id
        WHERE la.id = ?
        LIMIT 1
    ");
    $loanStmt->execute([$loanApplicationId]);
    $loan = $loanStmt->fetch(PDO::FETCH_ASSOC);

    if (!$loan || $loan['status'] === 'repaid') {
        return;
    }

    $pdo->prepare("UPDATE loan_applications SET status = 'repaid' WHERE id = ?")->execute([$loanApplicationId]);

    if (!empty($loan['email'])) {
        sendLoanStatusUpdateEmail($pdo, $loan, 'repaid');
    }
}
