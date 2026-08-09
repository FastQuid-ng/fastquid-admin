<?php
$pageTitle = 'repayments';
include "./components/header.php";
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/utils/admin_helpers.php';

$repayments = $pdo->query("
    SELECT lr.*, la.id AS loan_id, la.reference AS loan_reference, u.first_name, u.last_name
    FROM loan_repayments lr
    INNER JOIN loan_applications la ON la.id = lr.loan_application_id
    INNER JOIN users u ON u.id = la.user_id
    ORDER BY lr.due_date ASC
")->fetchAll(PDO::FETCH_ASSOC);
?>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/notyf@3/notyf.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/v/bs5/dt-2.3.8/r-3.0.8/datatables.min.css">

    <div class="d-flex flex-column flex-lg-row h-lg-100 gap-1">
        <?php include "./components/side-nav.php"; ?>

        <div class="flex-lg-fill overflow-x-auto ps-lg-1 vstack vh-lg-100 position-relative">
            <?php include "./components/top-nav.php"; ?>
            <div class="flex-fill overflow-y-lg-auto scrollbar bg-body rounded-top-4 rounded-top-start-lg-4 rounded-top-end-lg-0 border-top border-lg shadow-2">
                <main class="container-fluid px-3 py-5 p-lg-6 p-xxl-8">
                    <header class="border-bottom mb-10">
                        <div class="row align-items-center">
                            <div class="col-sm-6 col-12">
                                <h1 class="ls-tight">Repayments</h1>
                            </div>
                        </div>
                    </header>

                    <div class="row g-6 align-items-end justify-content-between mb-6">
                        <div class="col">
                            <h4 class="fw-semibold mb-1">Installment Reconciliation</h4>
                            <p class="text-sm text-muted">Track and reconcile every repayment installment across all loans.</p>
                        </div>
                    </div>

                    <div class="card">
                        <div class="card-body">
                            <table class="table table-sm table-hover card-table" id="repaymentsTable" style="width: 100%;">
                                <thead>
                                    <tr>
                                        <th>Borrower</th>
                                        <th>Loan #</th>
                                        <th>Installment</th>
                                        <th>Due Date</th>
                                        <th>Amount</th>
                                        <th>Paid</th>
                                        <th>Status</th>
                                        <th></th>
                                    </tr>
                                </thead>
                                <tbody class="fs-base">
                                    <?php foreach ($repayments as $rp): ?>
                                        <tr>
                                            <td class="fw-semibold"><?= htmlspecialchars($rp['first_name'] . ' ' . $rp['last_name']) ?></td>
                                            <td><a href="./loan-detail?id=<?= (int) $rp['loan_id'] ?>">#<?= htmlspecialchars($rp['loan_reference'] ?? $rp['loan_id']) ?></a></td>
                                            <td><?= (int) $rp['installment_number'] ?></td>
                                            <td><?= date('M j, Y', strtotime($rp['due_date'])) ?></td>
                                            <td><?= formatMoney($rp['amount']) ?></td>
                                            <td><?= (float) $rp['amount_paid'] > 0 ? formatMoney($rp['amount_paid']) : '—' ?></td>
                                            <td>
                                                <span class="badge bg-<?= repaymentStatusBadgeClass($rp['status']) ?> bg-opacity-25 text-<?= repaymentStatusBadgeClass($rp['status']) ?> text-capitalize">
                                                    <?= htmlspecialchars($rp['status']) ?>
                                                </span>
                                            </td>
                                            <td class="text-end">
                                                <?php if ($rp['status'] !== 'paid'): ?>
                                                    <button type="button" class="btn btn-sm btn-outline-success btn-mark-repayment" data-id="<?= (int) $rp['id'] ?>" data-status="paid">Mark Paid</button>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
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
    <script src="https://code.jquery.com/jquery-3.7.1.js"></script>
    <script src="https://cdn.datatables.net/v/bs5/dt-2.3.8/r-3.0.8/datatables.min.js"></script>
    <script>
        document.addEventListener("DOMContentLoaded", function () {
            window._adminNotyf = new Notyf({ duration: 4000, position: { x: 'right', y: 'top' } });

            $("#repaymentsTable").DataTable({
                responsive: true,
                order: [[3, 'asc']],
                columnDefs: [
                    { orderable: false, targets: -1, responsivePriority: 1 }
                ],
                language: {
                    search: "",
                    searchPlaceholder: "Search repayments...",
                    paginate: { previous: "Prev", next: "Next" }
                }
            });

            document.querySelectorAll('.btn-mark-repayment').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    const repaymentId = btn.dataset.id;
                    window.confirmAction({
                        title: 'Mark Installment Paid',
                        message: `This will mark installment #${repaymentId} as paid. Continue?`,
                        endpoint: './auth/update_repayment_status_auth.php',
                        params: { repayment_id: repaymentId, status: 'paid' },
                        confirmLabel: 'Confirm',
                        confirmClass: 'btn-success',
                    });
                });
            });
        });
    </script>
</body>
</html>
