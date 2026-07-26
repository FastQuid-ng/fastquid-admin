<?php
$pageTitle = 'tickets';
include "./components/header.php";
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/utils/admin_helpers.php';

$tickets = $pdo->query("
    SELECT st.id, st.ticket_number, st.category, st.subject, st.status, st.created_at, u.first_name, u.last_name
    FROM support_tickets st
    INNER JOIN users u ON u.id = st.user_id
    ORDER BY st.created_at DESC
")->fetchAll(PDO::FETCH_ASSOC);

$categoryLabels = [
    'account' => 'Account',
    'loan'    => 'Loan',
    'payment' => 'Payment',
    'bank'    => 'Bank Details',
    'other'   => 'Other',
];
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
                                <h1 class="ls-tight">Support Tickets</h1>
                            </div>
                        </div>
                    </header>

                    <div class="row g-6 align-items-end justify-content-between mb-6">
                        <div class="col">
                            <h4 class="fw-semibold mb-1">All Requests</h4>
                            <p class="text-sm text-muted">Track and respond to every user support request.</p>
                        </div>
                    </div>

                    <div class="card">
                        <div class="card-body">
                            <table class="table table-sm table-hover card-table" id="ticketsTable" style="width: 100%;">
                                <thead>
                                    <tr>
                                        <th>Ticket #</th>
                                        <th>User</th>
                                        <th>Subject</th>
                                        <th>Category</th>
                                        <th>Status</th>
                                        <th>Date</th>
                                        <th></th>
                                    </tr>
                                </thead>
                                <tbody class="fs-base">
                                    <?php foreach ($tickets as $ticket): ?>
                                        <tr>
                                            <td class="fw-semibold">#<?= htmlspecialchars($ticket['ticket_number']) ?></td>
                                            <td><?= htmlspecialchars($ticket['first_name'] . ' ' . $ticket['last_name']) ?></td>
                                            <td><?= htmlspecialchars($ticket['subject']) ?></td>
                                            <td class="text-muted"><?= htmlspecialchars($categoryLabels[$ticket['category']] ?? ucfirst($ticket['category'])) ?></td>
                                            <td>
                                                <span class="badge bg-<?= ticketStatusBadgeClass($ticket['status']) ?> bg-opacity-25 text-<?= ticketStatusBadgeClass($ticket['status']) ?> text-capitalize">
                                                    <?= htmlspecialchars(str_replace('_', ' ', $ticket['status'])) ?>
                                                </span>
                                            </td>
                                            <td><?= date('M j, Y g:i A', strtotime($ticket['created_at'])) ?></td>
                                            <td class="text-end">
                                                <a href="./view-ticket?id=<?= (int) $ticket['id'] ?>" class="btn btn-sm btn-outline-secondary" title="View">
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
            $("#ticketsTable").DataTable({
                responsive: true,
                order: [[5, 'desc']],
                columnDefs: [
                    { orderable: false, targets: -1, responsivePriority: 1 },
                    { responsivePriority: 2, targets: 0 }
                ],
                language: {
                    search: "",
                    searchPlaceholder: "Search tickets...",
                    paginate: { previous: "Prev", next: "Next" }
                }
            });
        });
    </script>
</body>
</html>
