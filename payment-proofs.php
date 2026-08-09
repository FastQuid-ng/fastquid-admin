<?php
$pageTitle = 'payment-proofs';
include "./components/header.php";
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/utils/admin_helpers.php';

$proofs = $pdo->query("
    SELECT pp.*, u.first_name, u.last_name, u.email, la.reference AS loan_reference
    FROM payment_proofs pp
    INNER JOIN users u ON u.id = pp.user_id
    LEFT JOIN loan_applications la ON la.id = pp.loan_application_id
    ORDER BY (pp.status = 'Pending') DESC, pp.uploaded_at DESC
")->fetchAll(PDO::FETCH_ASSOC);

// Loan applications per user, for the reviewer to link a proof to a specific loan.
$loansByUser = [];
$loanRows = $pdo->query("
    SELECT la.id, la.reference, la.user_id, la.status, la.selected_amount, la.offer_amount, la.loan_amount_requested
    FROM loan_applications la
    ORDER BY la.created_at DESC
")->fetchAll(PDO::FETCH_ASSOC);
foreach ($loanRows as $row) {
    $loansByUser[$row['user_id']][] = $row;
}
?>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/notyf@3/notyf.min.css">

    <div class="d-flex flex-column flex-lg-row h-lg-100 gap-1">
        <?php include "./components/side-nav.php"; ?>

        <div class="flex-lg-fill overflow-x-auto ps-lg-1 vstack vh-lg-100 position-relative">
            <?php include "./components/top-nav.php"; ?>
            <div class="flex-fill overflow-y-lg-auto scrollbar bg-body rounded-top-4 rounded-top-start-lg-4 rounded-top-end-lg-0 border-top border-lg shadow-2">
                <main class="container-fluid px-3 py-5 p-lg-6 p-xxl-8">
                    <header class="border-bottom mb-10">
                        <div class="row align-items-center">
                            <div class="col-sm-6 col-12">
                                <h1 class="ls-tight">Payment Proofs</h1>
                            </div>
                        </div>
                    </header>

                    <div class="row g-6 align-items-end justify-content-between mb-6">
                        <div class="col">
                            <h4 class="fw-semibold mb-1">Uploaded Proofs</h4>
                            <p class="text-sm text-muted">Review repayment proofs uploaded by users and link them to the correct loan.</p>
                        </div>
                    </div>

                    <?php if (empty($proofs)): ?>
                        <div class="card">
                            <div class="card-body text-center py-10">
                                <img src="./assets/img/no-info.png" width="120" alt="">
                                <p class="text-sm text-muted mb-0 mt-2">No payment proofs uploaded yet.</p>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="row g-6">
                            <?php foreach ($proofs as $proof): ?>
                                <div class="col-12 col-md-6 col-xl-4">
                                    <div class="card h-100">
                                        <div class="card-body">
                                            <div class="d-flex justify-content-between align-items-start mb-2">
                                                <div>
                                                    <div class="fw-semibold text-sm"><?= htmlspecialchars($proof['first_name'] . ' ' . $proof['last_name']) ?></div>
                                                    <div class="text-xs text-muted"><?= htmlspecialchars($proof['email']) ?></div>
                                                </div>
                                                <span class="badge bg-<?= proofStatusBadgeClass($proof['status']) ?> bg-opacity-25 text-<?= proofStatusBadgeClass($proof['status']) ?>"><?= htmlspecialchars($proof['status']) ?></span>
                                            </div>
                                            <div class="text-sm fw-semibold mb-1"><?= formatMoney($proof['amount']) ?></div>
                                            <div class="text-xs text-muted mb-3">Uploaded <?= formatDate($proof['uploaded_at']) ?></div>
                                            <a href="<?= htmlspecialchars(userAppFileUrl($proof['file_path'])) ?>" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary w-100 mb-3">
                                                <i class="bi bi-file-earmark-arrow-down me-1"></i> View File
                                            </a>
                                            <?php if ($proof['status'] === 'Pending'): ?>
                                                <button type="button" class="btn btn-sm btn-primary w-100 btn-review-proof"
                                                    data-id="<?= (int) $proof['id'] ?>"
                                                    data-user-id="<?= (int) $proof['user_id'] ?>"
                                                    data-loan-id="<?= (int) ($proof['loan_application_id'] ?? 0) ?>"
                                                    data-bs-toggle="modal" data-bs-target="#reviewProofModal">
                                                    Review
                                                </button>
                                            <?php else: ?>
                                                <div class="text-xs text-muted">
                                                    Reviewed <?= formatDate($proof['reviewed_at']) ?>
                                                    <?php if ($proof['loan_application_id']): ?>
                                                        &middot; <a href="./loan-detail?id=<?= (int) $proof['loan_application_id'] ?>">Loan #<?= htmlspecialchars($proof['loan_reference'] ?? $proof['loan_application_id']) ?></a>
                                                    <?php endif; ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </main>
            </div>
        </div>
    </div>

    <?php include "./modals/review-proof-modal.php"; ?>

    <script>
        window.loansByUser = <?= json_encode($loansByUser) ?>;
    </script>
    <script src="./assets/js/main.js"></script>
    <script src="./assets/js/switcher.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/notyf@3/notyf.min.js"></script>
    <script>
        document.addEventListener("DOMContentLoaded", function () {
            window._adminNotyf = new Notyf({ duration: 4000, position: { x: 'right', y: 'top' } });
        });
    </script>
</body>
</html>
