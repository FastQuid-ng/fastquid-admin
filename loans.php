<?php
$pageTitle = 'loans';
include "./components/header.php";
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/utils/loan_helpers.php';

$loans = $pdo->query("
    SELECT la.id, la.status, la.offer_status, la.loan_amount_requested, la.offer_amount, la.selected_amount, la.created_at,
           lt.name AS loan_type_name, u.first_name, u.last_name, u.email
    FROM loan_applications la
    LEFT JOIN loan_types lt ON lt.id = la.loan_type_id
    INNER JOIN users u ON u.id = la.user_id
    ORDER BY la.created_at DESC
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
                                <h1 class="ls-tight">Loan Applications</h1>
                            </div>
                        </div>
                    </header>

                    <div class="row g-6 align-items-end justify-content-between mb-6">
                        <div class="col">
                            <h4 class="fw-semibold mb-1">All Applications</h4>
                            <p class="text-sm text-muted">Review, approve, and track every loan application.</p>
                        </div>
                    </div>

                    <div class="card">
                        <div class="card-body">
                            <table class="table table-sm table-hover card-table" id="loansTable" style="width: 100%;">
                                <thead>
                                    <tr>
                                        <th>Applicant</th>
                                        <th>Type</th>
                                        <th>Amount</th>
                                        <th>Status</th>
                                        <th>Applied</th>
                                        <th></th>
                                    </tr>
                                </thead>
                                <tbody class="fs-base">
                                    <?php foreach ($loans as $loan): ?>
                                        <tr>
                                            <td class="fw-semibold"><?= htmlspecialchars($loan['first_name'] . ' ' . $loan['last_name']) ?></td>
                                            <td><?= htmlspecialchars($loan['loan_type_name'] ?? '—') ?></td>
                                            <td>&#8358;<?= number_format(loanDisplayAmount($loan), 2) ?></td>
                                            <td>
                                                <span class="badge bg-<?= loanStatusBadgeClass($loan['status']) ?> bg-opacity-25 text-<?= loanStatusBadgeClass($loan['status']) ?> text-capitalize">
                                                    <?= htmlspecialchars($loan['status']) ?>
                                                </span>
                                            </td>
                                            <td><?= date('M j, Y', strtotime($loan['created_at'])) ?></td>
                                            <td class="text-end">
                                                <a href="./loan-detail?id=<?= (int) $loan['id'] ?>" class="btn btn-sm btn-outline-secondary" title="View">
                                                    <i class="bi bi-eye"></i>
                                                </a>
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

    <script src="./assets/js/main.js"></script>
    <script src="./assets/js/switcher.js"></script>
    <script src="https://code.jquery.com/jquery-3.7.1.js"></script>
    <script src="https://cdn.datatables.net/v/bs5/dt-2.3.8/r-3.0.8/datatables.min.js"></script>
    <script>
        document.addEventListener("DOMContentLoaded", function () {
            $("#loansTable").DataTable({
                responsive: true,
                order: [[4, 'desc']],
                columnDefs: [
                    { orderable: false, targets: -1, responsivePriority: 1 },
                    { responsivePriority: 2, targets: 0 }
                ],
                language: {
                    search: "",
                    searchPlaceholder: "Search applications...",
                    paginate: { previous: "Prev", next: "Next" }
                }
            });
        });
    </script>
</body>
</html>
