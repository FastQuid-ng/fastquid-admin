<?php
$pageTitle = 'loan-detail';
include "./components/header.php";
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/utils/loan_helpers.php';
require_once __DIR__ . '/utils/admin_helpers.php';

$loanId = (int) ($_GET['id'] ?? 0);

$stmt = $pdo->prepare("
    SELECT la.*, lt.name AS loan_type_name, lt.interest_rate AS type_interest_rate,
           ltd.duration_months,
           u.id AS user_id, u.first_name, u.last_name, u.email, u.phone,
           ba.bank_name, ba.account_number, ba.account_name
    FROM loan_applications la
    LEFT JOIN loan_types lt ON lt.id = la.loan_type_id
    LEFT JOIN loan_type_durations ltd ON ltd.id = la.loan_duration_id
    INNER JOIN users u ON u.id = la.user_id
    LEFT JOIN user_bank_accounts ba ON ba.id = la.bank_account_id
    WHERE la.id = ?
    LIMIT 1
");
$stmt->execute([$loanId]);
$loan = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$loan) {
    header('Location: ./loans');
    exit;
}

$repaymentsStmt = $pdo->prepare("SELECT * FROM loan_repayments WHERE loan_application_id = ? ORDER BY installment_number ASC");
$repaymentsStmt->execute([$loanId]);
$repayments = $repaymentsStmt->fetchAll(PDO::FETCH_ASSOC);

$transactionsStmt = $pdo->prepare("SELECT * FROM transactions WHERE loan_application_id = ? ORDER BY created_at DESC");
$transactionsStmt->execute([$loanId]);
$transactions = $transactionsStmt->fetchAll(PDO::FETCH_ASSOC);

$proofsStmt = $pdo->prepare("SELECT * FROM payment_proofs WHERE loan_application_id = ? ORDER BY uploaded_at DESC");
$proofsStmt->execute([$loanId]);
$proofs = $proofsStmt->fetchAll(PDO::FETCH_ASSOC);

$statusOptions = ['pending', 'reviewing', 'approved', 'declined', 'disbursed', 'repaid', 'defaulted'];
$applicantName = trim($loan['first_name'] . ' ' . $loan['last_name']);
?>
    <div class="d-flex flex-column flex-lg-row h-lg-100 gap-1">
        <?php include "./components/side-nav.php"; ?>

        <div class="flex-lg-fill overflow-x-auto ps-lg-1 vstack vh-lg-100 position-relative">
            <?php include "./components/top-nav.php"; ?>
            <div class="flex-fill overflow-y-lg-auto scrollbar bg-body rounded-top-4 rounded-top-start-lg-4 rounded-top-end-lg-0 border-top border-lg shadow-2">
                <main class="container-fluid px-3 py-5 p-lg-6 p-xxl-8">
                    <a href="./loans" class="d-inline-flex align-items-center gap-1 text-muted text-sm mb-4">
                        <i class="bi bi-arrow-left"></i> Back to Loans
                    </a>

                    <header class="border-bottom mb-8">
                        <div class="row align-items-center">
                            <div class="col">
                                <h1 class="ls-tight mb-1">Loan #<?= htmlspecialchars($loan['reference'] ?? $loan['id']) ?> &middot; <a href="./user-detail?id=<?= (int) $loan['user_id'] ?>"><?= htmlspecialchars($applicantName) ?></a></h1>
                                <p class="text-muted mb-4">
                                    <?= htmlspecialchars($loan['loan_type_name'] ?? 'Loan') ?>
                                    <span class="badge bg-<?= loanStatusBadgeClass($loan['status']) ?> bg-opacity-25 text-<?= loanStatusBadgeClass($loan['status']) ?> text-capitalize ms-2"><?= htmlspecialchars($loan['status']) ?></span>
                                </p>
                            </div>
                        </div>
                    </header>

                    <div class="row g-6">
                        <div class="col-xxl-8">
                            <div class="vstack gap-6">
                                <div class="card">
                                    <div class="card-body">
                                        <h5 class="mb-4">Application Details</h5>
                                        <div class="row g-4">
                                            <div class="col-6 col-md-4">
                                                <span class="surtitle text-dark text-opacity-60">Application Type</span>
                                                <span class="d-block"><?= htmlspecialchars($loan['application_type']) ?></span>
                                            </div>
                                            <div class="col-6 col-md-4">
                                                <span class="surtitle text-dark text-opacity-60">Requested Amount</span>
                                                <span class="d-block"><?= formatMoney($loan['loan_amount_requested']) ?></span>
                                            </div>
                                            <div class="col-6 col-md-4">
                                                <span class="surtitle text-dark text-opacity-60">Duration</span>
                                                <span class="d-block"><?= $loan['duration_months'] ? (int) $loan['duration_months'] . ' month(s)' : '—' ?></span>
                                            </div>
                                            <div class="col-6 col-md-4">
                                                <span class="surtitle text-dark text-opacity-60">Loan Reason</span>
                                                <span class="d-block"><?= htmlspecialchars($loan['loan_reason'] ?: '—') ?></span>
                                            </div>
                                            <div class="col-6 col-md-4">
                                                <span class="surtitle text-dark text-opacity-60">Employment Status</span>
                                                <span class="d-block"><?= htmlspecialchars($loan['employment_status'] ?: '—') ?></span>
                                            </div>
                                            <div class="col-6 col-md-4">
                                                <span class="surtitle text-dark text-opacity-60">Company</span>
                                                <span class="d-block"><?= htmlspecialchars($loan['company_name'] ?: '—') ?></span>
                                            </div>
                                            <div class="col-6 col-md-4">
                                                <span class="surtitle text-dark text-opacity-60">Job Title</span>
                                                <span class="d-block"><?= htmlspecialchars($loan['job_title'] ?: '—') ?></span>
                                            </div>
                                            <div class="col-6 col-md-4">
                                                <span class="surtitle text-dark text-opacity-60">Work Email</span>
                                                <span class="d-block">
                                                    <?= htmlspecialchars($loan['work_email'] ?: '—') ?>
                                                    <?php if ($loan['work_email']): ?>
                                                        <?= (int)$loan['work_email_verified'] === 1 ? '<i class="bi bi-patch-check-fill text-success"></i>' : '<i class="bi bi-exclamation-circle text-warning"></i>' ?>
                                                    <?php endif; ?>
                                                </span>
                                            </div>
                                            <div class="col-6 col-md-4">
                                                <span class="surtitle text-dark text-opacity-60">Salary</span>
                                                <span class="d-block"><?= $loan['salary_amount'] ? formatMoney($loan['salary_amount']) : '—' ?></span>
                                            </div>
                                            <div class="col-6 col-md-4">
                                                <span class="surtitle text-dark text-opacity-60">Pay Day</span>
                                                <span class="d-block"><?= $loan['pay_day'] ? (int)$loan['pay_day'] . 'th of the month' : '—' ?></span>
                                            </div>
                                            <div class="col-6 col-md-4">
                                                <span class="surtitle text-dark text-opacity-60">Applied</span>
                                                <span class="d-block"><?= date('M j, Y', strtotime($loan['created_at'])) ?></span>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="card">
                                    <div class="card-body">
                                        <h5 class="mb-4">Offer &amp; Repayment Summary</h5>
                                        <div class="row g-4">
                                            <div class="col-6 col-md-3">
                                                <span class="surtitle text-dark text-opacity-60">Offer Amount</span>
                                                <span class="d-block"><?= $loan['offer_amount'] ? formatMoney($loan['offer_amount']) : '—' ?></span>
                                            </div>
                                            <div class="col-6 col-md-3">
                                                <span class="surtitle text-dark text-opacity-60">Selected Amount</span>
                                                <span class="d-block"><?= $loan['selected_amount'] ? formatMoney($loan['selected_amount']) : '—' ?></span>
                                            </div>
                                            <div class="col-6 col-md-3">
                                                <span class="surtitle text-dark text-opacity-60">Interest Rate</span>
                                                <span class="d-block"><?= $loan['interest_rate'] ? htmlspecialchars($loan['interest_rate']) . '%' : '—' ?></span>
                                            </div>
                                            <div class="col-6 col-md-3">
                                                <span class="surtitle text-dark text-opacity-60">Offer Status</span>
                                                <span class="d-block text-capitalize"><?= htmlspecialchars($loan['offer_status']) ?></span>
                                            </div>
                                            <div class="col-6 col-md-3">
                                                <span class="surtitle text-dark text-opacity-60">Interest Amount</span>
                                                <span class="d-block"><?= $loan['interest_amount'] ? formatMoney($loan['interest_amount']) : '—' ?></span>
                                            </div>
                                            <div class="col-6 col-md-3">
                                                <span class="surtitle text-dark text-opacity-60">Total Repayment</span>
                                                <span class="d-block"><?= $loan['total_repayment_amount'] ? formatMoney($loan['total_repayment_amount']) : '—' ?></span>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="card">
                                    <div class="card-body">
                                        <h5 class="mb-4">Repayment Schedule</h5>
                                        <?php if (empty($repayments)): ?>
                                            <div class="text-center py-6 text-muted text-sm">No repayment schedule generated yet.</div>
                                        <?php else: ?>
                                            <div class="table-responsive">
                                                <table class="table table-sm card-table">
                                                    <thead>
                                                        <tr><th>#</th><th>Due Date</th><th>Amount</th><th>Paid</th><th>Status</th><th>Paid At</th><th></th></tr>
                                                    </thead>
                                                    <tbody>
                                                        <?php foreach ($repayments as $rp): ?>
                                                            <tr>
                                                                <td><?= (int) $rp['installment_number'] ?></td>
                                                                <td><?= date('M j, Y', strtotime($rp['due_date'])) ?></td>
                                                                <td><?= formatMoney($rp['amount']) ?></td>
                                                                <td><?= (float) $rp['amount_paid'] > 0 ? formatMoney($rp['amount_paid']) : '—' ?></td>
                                                                <td><span class="badge bg-<?= repaymentStatusBadgeClass($rp['status']) ?> bg-opacity-25 text-<?= repaymentStatusBadgeClass($rp['status']) ?> text-capitalize"><?= htmlspecialchars($rp['status']) ?></span></td>
                                                                <td><?= $rp['paid_at'] ? formatDate($rp['paid_at']) : '—' ?></td>
                                                                <td class="text-end">
                                                                    <?php if ($rp['status'] !== 'paid'): ?>
                                                                        <button type="button" class="btn btn-sm btn-icon btn-outline-success btn-mark-repayment me-1" data-id="<?= (int) $rp['id'] ?>" data-status="paid" title="Mark Paid" data-bs-toggle="tooltip">
                                                                            <i class="bi bi-check-lg"></i>
                                                                        </button>
                                                                        <?php if ($rp['status'] !== 'overdue'): ?>
                                                                            <button type="button" class="btn btn-sm btn-icon btn-outline-danger btn-mark-repayment" data-id="<?= (int) $rp['id'] ?>" data-status="overdue" title="Mark Overdue" data-bs-toggle="tooltip">
                                                                                <i class="bi bi-exclamation-triangle"></i>
                                                                            </button>
                                                                        <?php endif; ?>
                                                                    <?php endif; ?>
                                                                </td>
                                                            </tr>
                                                        <?php endforeach; ?>
                                                    </tbody>
                                                </table>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <?php if (!empty($transactions)): ?>
                                <div class="card">
                                    <div class="card-body">
                                        <h5 class="mb-4">Transactions</h5>
                                        <div class="table-responsive">
                                            <table class="table table-sm card-table">
                                                <thead><tr><th>Reference</th><th>Type</th><th>Amount</th><th>Status</th><th>Date</th><th></th></tr></thead>
                                                <tbody>
                                                    <?php foreach ($transactions as $txn): ?>
                                                        <tr>
                                                            <td><?= htmlspecialchars($txn['reference_number']) ?></td>
                                                            <td class="text-capitalize"><?= htmlspecialchars($txn['transaction_type']) ?></td>
                                                            <td><?= formatMoney($txn['amount']) ?></td>
                                                            <td class="text-capitalize"><?= htmlspecialchars($txn['status']) ?></td>
                                                            <td><?= formatDate($txn['created_at']) ?></td>
                                                            <td class="text-end">
                                                                <?php if ($txn['status'] === 'pending'): ?>
                                                                    <button type="button" class="btn btn-sm btn-outline-success btn-verify-transaction" data-id="<?= (int) $txn['id'] ?>">Verify with Paystack</button>
                                                                <?php endif; ?>
                                                            </td>
                                                        </tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                                <?php endif; ?>

                                <?php if (!empty($proofs)): ?>
                                <div class="card">
                                    <div class="card-body">
                                        <h5 class="mb-4">Payment Proofs</h5>
                                        <div class="table-responsive">
                                            <table class="table table-sm card-table">
                                                <thead><tr><th>File</th><th>Status</th><th>Uploaded</th><th></th></tr></thead>
                                                <tbody>
                                                    <?php foreach ($proofs as $proof): ?>
                                                        <tr>
                                                            <td><?= htmlspecialchars(basename($proof['file_path'])) ?></td>
                                                            <td><span class="badge bg-<?= proofStatusBadgeClass($proof['status']) ?> bg-opacity-25 text-<?= proofStatusBadgeClass($proof['status']) ?>"><?= htmlspecialchars($proof['status']) ?></span></td>
                                                            <td><?= formatDate($proof['uploaded_at']) ?></td>
                                                            <td class="text-end"><a href="./payment-proofs" class="btn btn-sm btn-outline-secondary">Review</a></td>
                                                        </tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="col-xxl-4">
                            <div class="vstack gap-6">
                                <div class="card">
                                    <div class="card-body">
                                        <h5 class="mb-4">Update Status</h5>
                                        <form id="loanStatusForm">
                                            <input type="hidden" name="loan_id" value="<?= (int) $loan['id'] ?>">
                                            <div class="mb-4">
                                                <label class="form-label text-sm">Status</label>
                                                <select class="form-select" name="status" id="loanStatusSelect">
                                                    <?php foreach ($statusOptions as $status): ?>
                                                        <option value="<?= $status ?>" <?= $loan['status'] === $status ? 'selected' : '' ?>><?= ucfirst($status) ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                            <button type="submit" class="btn btn-primary w-100" id="btnUpdateLoanStatus">Update Status</button>
                                        </form>
                                    </div>
                                </div>

                                <?php if (empty($loan['selected_amount']) && $loan['duration_months']): ?>
                                <div class="card">
                                    <div class="card-body">
                                        <h5 class="mb-4">Adjust Offer</h5>
                                        <form id="loanOfferForm">
                                            <input type="hidden" name="loan_id" value="<?= (int) $loan['id'] ?>">
                                            <div class="mb-4">
                                                <label class="form-label text-sm">Offer Amount</label>
                                                <input type="number" step="0.01" min="0" class="form-control" name="offer_amount" value="<?= htmlspecialchars($loan['offer_amount'] ?? $loan['loan_amount_requested']) ?>" required>
                                            </div>
                                            <button type="submit" class="btn btn-outline-primary w-100" id="btnUpdateOffer">Recalculate &amp; Save Offer</button>
                                        </form>
                                    </div>
                                </div>
                                <?php endif; ?>

                                <div class="card">
                                    <div class="card-body">
                                        <h5 class="mb-4">Contact</h5>
                                        <div class="vstack gap-3">
                                            <div>
                                                <span class="surtitle text-dark text-opacity-60">Email</span>
                                                <span class="d-block text-sm"><?= htmlspecialchars($loan['email']) ?></span>
                                            </div>
                                            <div>
                                                <span class="surtitle text-dark text-opacity-60">Phone</span>
                                                <span class="d-block text-sm"><?= htmlspecialchars($loan['phone'] ?: '—') ?></span>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="card">
                                    <div class="card-body">
                                        <h5 class="mb-4">Disbursement Bank Account</h5>
                                        <?php if ($loan['bank_name']): ?>
                                            <div class="vstack gap-1">
                                                <span class="fw-semibold text-sm"><?= htmlspecialchars($loan['bank_name']) ?></span>
                                                <span class="text-sm text-muted"><?= htmlspecialchars($loan['account_name']) ?></span>
                                                <span class="text-sm text-muted"><?= htmlspecialchars($loan['account_number']) ?></span>
                                            </div>
                                        <?php else: ?>
                                            <div class="text-muted text-sm">No bank account selected.</div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </main>
            </div>
        </div>
    </div>

    <?php include "./modals/confirm-action-modal.php"; ?>

    <script src="./assets/js/main.js"></script>
    <script src="./assets/js/switcher.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/notyf@3/notyf.min.js"></script>
    <script>
        document.addEventListener("DOMContentLoaded", function () {
            window._adminNotyf = new Notyf({ duration: 4000, position: { x: 'right', y: 'top' } });
            const loanId = <?= (int) $loan['id'] ?>;

            document.getElementById('loanStatusForm').addEventListener('submit', async function (e) {
                e.preventDefault();
                const btn = document.getElementById('btnUpdateLoanStatus');
                const status = document.getElementById('loanStatusSelect').value;

                btn.disabled = true;
                btn.innerHTML = `<span class="spinner-border spinner-border-sm me-2"></span>Updating...`;

                try {
                    const res = await fetch('./auth/update_loan_status_auth.php', {
                        method: 'POST',
                        body: new URLSearchParams({
                            loan_id: loanId,
                            status: status,
                            csrf_token: document.querySelector('meta[name="csrf-token"]').content,
                        }),
                    });
                    const data = await res.json();
                    if (data.success) {
                        window._adminNotyf.success(data.message || 'Status updated.');
                        setTimeout(() => window.location.reload(), 900);
                    } else {
                        window._adminNotyf.error(data.message || 'Unable to update status.');
                    }
                } catch (err) {
                    console.error(err);
                    window._adminNotyf.error('Something went wrong.');
                } finally {
                    btn.disabled = false;
                    btn.textContent = 'Update Status';
                }
            });

            const offerForm = document.getElementById('loanOfferForm');
            if (offerForm) {
                offerForm.addEventListener('submit', async function (e) {
                    e.preventDefault();
                    const btn = document.getElementById('btnUpdateOffer');
                    btn.disabled = true;
                    btn.innerHTML = `<span class="spinner-border spinner-border-sm me-2"></span>Saving...`;

                    const formData = new FormData(offerForm);
                    formData.append('csrf_token', document.querySelector('meta[name="csrf-token"]').content);

                    try {
                        const res = await fetch('./auth/update_loan_offer_auth.php', { method: 'POST', body: formData });
                        const data = await res.json();
                        if (data.success) {
                            window._adminNotyf.success(data.message || 'Offer updated.');
                            setTimeout(() => window.location.reload(), 900);
                        } else {
                            window._adminNotyf.error(data.message || 'Unable to update offer.');
                        }
                    } catch (err) {
                        console.error(err);
                        window._adminNotyf.error('Something went wrong.');
                    } finally {
                        btn.disabled = false;
                        btn.textContent = 'Recalculate & Save Offer';
                    }
                });
            }

            document.querySelectorAll('.btn-verify-transaction').forEach(function (btn) {
                btn.addEventListener('click', async function () {
                    const transactionId = btn.dataset.id;
                    btn.disabled = true;
                    btn.innerHTML = `<span class="spinner-border spinner-border-sm me-2"></span>Verifying...`;

                    try {
                        const res = await fetch('./auth/verify_transaction_auth.php', {
                            method: 'POST',
                            body: new URLSearchParams({
                                transaction_id: transactionId,
                                csrf_token: document.querySelector('meta[name="csrf-token"]').content,
                            }),
                        });
                        const data = await res.json();
                        if (data.success) {
                            window._adminNotyf.success(data.message || 'Transaction verified.');
                            setTimeout(() => window.location.reload(), 900);
                        } else {
                            window._adminNotyf.error(data.message || 'Unable to verify transaction.');
                            btn.disabled = false;
                            btn.textContent = 'Verify with Paystack';
                        }
                    } catch (err) {
                        console.error(err);
                        window._adminNotyf.error('Something went wrong.');
                        btn.disabled = false;
                        btn.textContent = 'Verify with Paystack';
                    }
                });
            });

            document.querySelectorAll('.btn-mark-repayment').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    const repaymentId = btn.dataset.id;
                    const status = btn.dataset.status;
                    window.confirmAction({
                        title: status === 'paid' ? 'Mark Installment Paid' : 'Mark Installment Overdue',
                        message: `This will mark installment #${repaymentId} as ${status}. Continue?`,
                        endpoint: './auth/update_repayment_status_auth.php',
                        params: { repayment_id: repaymentId, status: status },
                        confirmLabel: 'Confirm',
                        confirmClass: status === 'paid' ? 'btn-success' : 'btn-danger',
                    });
                });
            });
        });
    </script>
</body>
</html>
