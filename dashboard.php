<?php
$pageTitle = 'dashboard';
include "./components/header.php";
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/utils/loan_helpers.php';
require_once __DIR__ . '/utils/admin_helpers.php';

$totalUsers = (int) $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$activeLoans = (int) $pdo->query("SELECT COUNT(*) FROM loan_applications WHERE status IN ('approved', 'disbursed')")->fetchColumn();
$pendingApplications = (int) $pdo->query("SELECT COUNT(*) FROM loan_applications WHERE status IN ('pending', 'reviewing')")->fetchColumn();
$openTickets = (int) $pdo->query("SELECT COUNT(*) FROM support_tickets WHERE status IN ('open', 'in_progress')")->fetchColumn();
$pendingProofs = (int) $pdo->query("SELECT COUNT(*) FROM payment_proofs WHERE status = 'Pending'")->fetchColumn();
$outstandingBalance = (float) $pdo->query("SELECT COALESCE(SUM(amount), 0) FROM loan_repayments WHERE status IN ('pending', 'overdue')")->fetchColumn();

$recentLoansStmt = $pdo->query("
    SELECT la.id, la.status, la.loan_amount_requested, la.offer_amount, la.selected_amount, la.created_at,
           lt.name AS loan_type_name, u.first_name, u.last_name
    FROM loan_applications la
    LEFT JOIN loan_types lt ON lt.id = la.loan_type_id
    INNER JOIN users u ON u.id = la.user_id
    ORDER BY la.created_at DESC
    LIMIT 6
");
$recentLoans = $recentLoansStmt->fetchAll(PDO::FETCH_ASSOC);

$recentTicketsStmt = $pdo->query("
    SELECT st.id, st.ticket_number, st.subject, st.status, st.created_at, u.first_name, u.last_name
    FROM support_tickets st
    INNER JOIN users u ON u.id = st.user_id
    ORDER BY st.created_at DESC
    LIMIT 6
");
$recentTickets = $recentTicketsStmt->fetchAll(PDO::FETCH_ASSOC);

$stats = [
    ['label' => 'Total Users', 'value' => number_format($totalUsers), 'icon' => 'bi-people-fill', 'color' => 'primary', 'href' => 'users'],
    ['label' => 'Active Loans', 'value' => number_format($activeLoans), 'icon' => 'bi-currency-exchange', 'color' => 'success', 'href' => 'loans'],
    ['label' => 'Pending Applications', 'value' => number_format($pendingApplications), 'icon' => 'bi-hourglass-split', 'color' => 'warning', 'href' => 'loans'],
    ['label' => 'Open Tickets', 'value' => number_format($openTickets), 'icon' => 'bi-chat-left-text-fill', 'color' => 'info', 'href' => 'tickets'],
    ['label' => 'Pending Proofs', 'value' => number_format($pendingProofs), 'icon' => 'bi-receipt', 'color' => 'secondary', 'href' => 'payment-proofs'],
    ['label' => 'Outstanding Balance', 'value' => formatMoney($outstandingBalance), 'icon' => 'bi-wallet2', 'color' => 'danger', 'href' => 'repayments'],
];
?>
    <div class="d-flex flex-column flex-lg-row h-lg-100 gap-1">
        <?php include "./components/side-nav.php"; ?>

        <div class="flex-lg-fill overflow-x-auto ps-lg-1 vstack vh-lg-100 position-relative">
            <?php include "./components/top-nav.php"; ?>

            <div class="flex-fill overflow-y-lg-auto scrollbar bg-body rounded-top-4 rounded-top-start-lg-4 rounded-top-end-lg-0 border-top border-lg shadow-2">
                <main class="container-fluid px-3 py-5 p-lg-6 p-xxl-8">
                    <div class="mb-6 mb-xl-10">
                        <div class="row g-3 align-items-center">
                            <div class="col">
                                <h1 class="ls-tight"><span style="font-weight: 300">Hello,</span> <?= $firstName ?></h1>
                                <span class="eyebrow mb-1">Here's what's happening across FastQuid today.</span>
                            </div>
                        </div>
                    </div>

                    <div class="row g-3 g-xl-6 mb-6 mb-xl-10">
                        <?php foreach ($stats as $stat): ?>
                        <div class="col-6 col-md-4 col-xxl-2">
                            <a href="<?= $stat['href'] ?>" class="card h-100 text-decoration-none">
                                <div class="card-body">
                                    <div class="icon icon-shape w-rem-8 h-rem-8 rounded-circle text-sm bg-<?= $stat['color'] ?> bg-opacity-25 text-<?= $stat['color'] ?> mb-3">
                                        <i class="bi <?= $stat['icon'] ?>"></i>
                                    </div>
                                    <span class="d-block h4 mb-0"><?= $stat['value'] ?></span>
                                    <span class="d-block text-sm text-muted"><?= $stat['label'] ?></span>
                                </div>
                            </a>
                        </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="row g-3 g-xl-6">
                        <div class="col-xxl-6">
                            <div class="card">
                                <div class="card-body pb-5">
                                    <div class="mb-2 d-flex align-items-center">
                                        <h5>Recent Loan Applications</h5>
                                        <div class="ms-auto text-end">
                                            <a href="loans" class="text-sm fw-semibold">View all</a>
                                        </div>
                                    </div>
                                    <hr />
                                    <?php if (empty($recentLoans)): ?>
                                    <div class="text-center py-6">
                                        <img src="./assets/img/no-info.png" width="120" alt="">
                                        <p class="text-sm text-muted mb-0 mt-2">No loan applications yet.</p>
                                    </div>
                                    <?php else: ?>
                                    <?php foreach ($recentLoans as $loan): ?>
                                    <div class="vstack gap-2 mx-n3">
                                        <a href="loan-detail?id=<?= (int) $loan['id'] ?>" class="position-relative d-flex align-items-center p-3 rounded-3 bg-body-secondary-hover text-decoration-none text-body">
                                            <div class="d-none d-xl-inline-flex icon icon-shape w-rem-8 h-rem-8 rounded-circle text-sm bg-<?= loanStatusBadgeClass($loan['status']) ?> bg-opacity-25 text-<?= loanStatusBadgeClass($loan['status']) ?>">
                                                <i class="bi bi-currency-exchange"></i>
                                            </div>
                                            <div class="ms-3 ms-md-4 flex-fill">
                                                <div class="text-limit text-sm text-heading fw-semibold"><?= htmlspecialchars($loan['first_name'] . ' ' . $loan['last_name']) ?></div>
                                                <div class="d-block text-xs gap-2 mt-1"><span><?= htmlspecialchars($loan['loan_type_name'] ?? 'Loan') ?> &middot; <?= date('d M, Y', strtotime($loan['created_at'])) ?></span></div>
                                            </div>
                                            <div class="d-none d-sm-block ms-auto text-end">
                                                <span class="badge bg-<?= loanStatusBadgeClass($loan['status']) ?> bg-opacity-25 text-<?= loanStatusBadgeClass($loan['status']) ?> text-capitalize"><?= htmlspecialchars($loan['status']) ?></span>
                                                <div class="d-none d-sm-block text-xs text-muted mt-2"><?= formatMoney(loanDisplayAmount($loan)) ?></div>
                                            </div>
                                        </a>
                                    </div>
                                    <?php endforeach; ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <div class="col-xxl-6">
                            <div class="card">
                                <div class="card-body pb-5">
                                    <div class="mb-2 d-flex align-items-center">
                                        <h5>Recent Support Tickets</h5>
                                        <div class="ms-auto text-end">
                                            <a href="tickets" class="text-sm fw-semibold">View all</a>
                                        </div>
                                    </div>
                                    <hr />
                                    <?php if (empty($recentTickets)): ?>
                                    <div class="text-center py-6">
                                        <img src="./assets/img/no-info.png" width="120" alt="">
                                        <p class="text-sm text-muted mb-0 mt-2">No support tickets yet.</p>
                                    </div>
                                    <?php else: ?>
                                    <?php foreach ($recentTickets as $ticket): ?>
                                    <div class="vstack gap-2 mx-n3">
                                        <a href="view-ticket?id=<?= (int) $ticket['id'] ?>" class="position-relative d-flex align-items-center p-3 rounded-3 bg-body-secondary-hover text-decoration-none text-body">
                                            <div class="d-none d-xl-inline-flex icon icon-shape w-rem-8 h-rem-8 rounded-circle text-sm bg-<?= ticketStatusBadgeClass($ticket['status']) ?> bg-opacity-25 text-<?= ticketStatusBadgeClass($ticket['status']) ?>">
                                                <i class="bi bi-chat-left-text-fill"></i>
                                            </div>
                                            <div class="ms-3 ms-md-4 flex-fill">
                                                <div class="text-limit text-sm text-heading fw-semibold">#<?= htmlspecialchars($ticket['ticket_number']) ?> &middot; <?= htmlspecialchars($ticket['subject']) ?></div>
                                                <div class="d-block text-xs gap-2 mt-1"><span><?= htmlspecialchars($ticket['first_name'] . ' ' . $ticket['last_name']) ?> &middot; <?= date('d M, Y', strtotime($ticket['created_at'])) ?></span></div>
                                            </div>
                                            <div class="d-none d-sm-block ms-auto text-end">
                                                <span class="badge bg-<?= ticketStatusBadgeClass($ticket['status']) ?> bg-opacity-25 text-<?= ticketStatusBadgeClass($ticket['status']) ?> text-capitalize"><?= htmlspecialchars(str_replace('_', ' ', $ticket['status'])) ?></span>
                                            </div>
                                        </a>
                                    </div>
                                    <?php endforeach; ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </main>
            </div>
        </div>
    </div>

    <script src="./assets/js/main.js"></script>
    <script src="./assets/js/switcher.js"></script>
</body>

</html>
