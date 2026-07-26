<?php
$pageTitle = 'user-detail';
include "./components/header.php";
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/utils/loan_helpers.php';
require_once __DIR__ . '/utils/admin_helpers.php';

$userId = (int) ($_GET['id'] ?? 0);

$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? LIMIT 1");
$stmt->execute([$userId]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    header('Location: ./users');
    exit;
}

$banksStmt = $pdo->prepare("SELECT * FROM user_bank_accounts WHERE user_id = ? ORDER BY is_primary DESC, created_at DESC");
$banksStmt->execute([$userId]);
$bankAccounts = $banksStmt->fetchAll(PDO::FETCH_ASSOC);

$loansStmt = $pdo->prepare("
    SELECT la.id, la.status, la.loan_amount_requested, la.offer_amount, la.selected_amount, la.created_at, lt.name AS loan_type_name
    FROM loan_applications la
    LEFT JOIN loan_types lt ON lt.id = la.loan_type_id
    WHERE la.user_id = ?
    ORDER BY la.created_at DESC
");
$loansStmt->execute([$userId]);
$loans = $loansStmt->fetchAll(PDO::FETCH_ASSOC);

$ticketsStmt = $pdo->prepare("SELECT id, ticket_number, subject, status, created_at FROM support_tickets WHERE user_id = ? ORDER BY created_at DESC");
$ticketsStmt->execute([$userId]);
$tickets = $ticketsStmt->fetchAll(PDO::FETCH_ASSOC);

$fullName = trim($user['first_name'] . ' ' . $user['last_name']);
?>
    <div class="d-flex flex-column flex-lg-row h-lg-100 gap-1">
        <?php include "./components/side-nav.php"; ?>

        <div class="flex-lg-fill overflow-x-auto ps-lg-1 vstack vh-lg-100 position-relative">
            <?php include "./components/top-nav.php"; ?>
            <div class="flex-fill overflow-y-lg-auto scrollbar bg-body rounded-top-4 rounded-top-start-lg-4 rounded-top-end-lg-0 border-top border-lg shadow-2">
                <main class="container-fluid px-3 py-5 p-lg-6 p-xxl-8">
                    <a href="./users" class="d-inline-flex align-items-center gap-1 text-muted text-sm mb-4">
                        <i class="bi bi-arrow-left"></i> Back to Users
                    </a>

                    <header class="border-bottom mb-8">
                        <div class="row align-items-center">
                            <div class="col">
                                <h1 class="ls-tight mb-1"><?= htmlspecialchars($fullName) ?></h1>
                                <p class="text-muted mb-4">
                                    <?= htmlspecialchars($user['email']) ?>
                                    <span class="badge bg-<?= userStatusBadgeClass($user['status']) ?> bg-opacity-25 text-<?= userStatusBadgeClass($user['status']) ?> text-capitalize ms-2" id="userStatusBadge"><?= htmlspecialchars($user['status']) ?></span>
                                </p>
                            </div>
                            <div class="col-auto">
                                <div class="hstack gap-2">
                                    <button type="button" class="btn btn-sm btn-outline-secondary" id="btnEditUser" data-bs-toggle="modal" data-bs-target="#editUserModal">
                                        <i class="bi bi-pencil me-1"></i> Edit
                                    </button>
                                    <?php if ($user['status'] === 'suspended'): ?>
                                        <button type="button" class="btn btn-sm btn-success" id="btnActivateUser">
                                            <i class="bi bi-check-circle me-1"></i> Activate
                                        </button>
                                    <?php else: ?>
                                        <button type="button" class="btn btn-sm btn-danger" id="btnSuspendUser">
                                            <i class="bi bi-slash-circle me-1"></i> Suspend
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </header>

                    <div class="row g-6">
                        <div class="col-xxl-8">
                            <div class="vstack gap-6">
                                <div class="card">
                                    <div class="card-body">
                                        <h5 class="mb-4">Profile &amp; KYC</h5>
                                        <div class="row g-4">
                                            <div class="col-6 col-md-4">
                                                <span class="surtitle text-dark text-opacity-60">Phone</span>
                                                <span class="d-block"><?= htmlspecialchars($user['phone'] ?: '—') ?></span>
                                            </div>
                                            <div class="col-6 col-md-4">
                                                <span class="surtitle text-dark text-opacity-60">Date of Birth</span>
                                                <span class="d-block"><?= $user['date_of_birth'] ? htmlspecialchars(date('M j, Y', strtotime($user['date_of_birth']))) : '—' ?></span>
                                            </div>
                                            <div class="col-6 col-md-4">
                                                <span class="surtitle text-dark text-opacity-60">Gender</span>
                                                <span class="d-block"><?= htmlspecialchars($user['gender'] ?: '—') ?></span>
                                            </div>
                                            <div class="col-6 col-md-4">
                                                <span class="surtitle text-dark text-opacity-60">Marital Status</span>
                                                <span class="d-block"><?= htmlspecialchars($user['marital_status'] ?: '—') ?></span>
                                            </div>
                                            <div class="col-6 col-md-4">
                                                <span class="surtitle text-dark text-opacity-60">State</span>
                                                <span class="d-block"><?= htmlspecialchars($user['state'] ?: '—') ?></span>
                                            </div>
                                            <div class="col-6 col-md-4">
                                                <span class="surtitle text-dark text-opacity-60">LGA</span>
                                                <span class="d-block"><?= htmlspecialchars($user['lga'] ?: '—') ?></span>
                                            </div>
                                            <div class="col-12">
                                                <span class="surtitle text-dark text-opacity-60">Residential Address</span>
                                                <span class="d-block"><?= htmlspecialchars($user['residential_address'] ?: '—') ?></span>
                                            </div>
                                            <div class="col-6 col-md-4">
                                                <span class="surtitle text-dark text-opacity-60">Referee</span>
                                                <span class="d-block"><?= htmlspecialchars($user['referee'] ?: '—') ?></span>
                                            </div>
                                            <div class="col-6 col-md-4">
                                                <span class="surtitle text-dark text-opacity-60">Joined</span>
                                                <span class="d-block"><?= htmlspecialchars(date('M j, Y', strtotime($user['created_at']))) ?></span>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="card">
                                    <div class="card-body">
                                        <h5 class="mb-4">Loan History</h5>
                                        <?php if (empty($loans)): ?>
                                            <div class="text-center py-6 text-muted text-sm">No loan applications yet.</div>
                                        <?php else: ?>
                                            <div class="table-responsive">
                                                <table class="table table-sm card-table">
                                                    <thead>
                                                        <tr><th>Type</th><th>Amount</th><th>Status</th><th>Applied</th><th></th></tr>
                                                    </thead>
                                                    <tbody>
                                                        <?php foreach ($loans as $loan): ?>
                                                            <tr>
                                                                <td><?= htmlspecialchars($loan['loan_type_name'] ?? 'Loan') ?></td>
                                                                <td><?= formatMoney(loanDisplayAmount($loan)) ?></td>
                                                                <td><span class="badge bg-<?= loanStatusBadgeClass($loan['status']) ?> bg-opacity-25 text-<?= loanStatusBadgeClass($loan['status']) ?> text-capitalize"><?= htmlspecialchars($loan['status']) ?></span></td>
                                                                <td><?= date('M j, Y', strtotime($loan['created_at'])) ?></td>
                                                                <td class="text-end"><a href="./loan-detail?id=<?= (int)$loan['id'] ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-eye"></i></a></td>
                                                            </tr>
                                                        <?php endforeach; ?>
                                                    </tbody>
                                                </table>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <div class="card">
                                    <div class="card-body">
                                        <h5 class="mb-4">Support Tickets</h5>
                                        <?php if (empty($tickets)): ?>
                                            <div class="text-center py-6 text-muted text-sm">No support tickets yet.</div>
                                        <?php else: ?>
                                            <div class="table-responsive">
                                                <table class="table table-sm card-table">
                                                    <thead>
                                                        <tr><th>Ticket #</th><th>Subject</th><th>Status</th><th>Date</th><th></th></tr>
                                                    </thead>
                                                    <tbody>
                                                        <?php foreach ($tickets as $ticket): ?>
                                                            <tr>
                                                                <td>#<?= htmlspecialchars($ticket['ticket_number']) ?></td>
                                                                <td><?= htmlspecialchars($ticket['subject']) ?></td>
                                                                <td><span class="badge bg-<?= ticketStatusBadgeClass($ticket['status']) ?> bg-opacity-25 text-<?= ticketStatusBadgeClass($ticket['status']) ?> text-capitalize"><?= htmlspecialchars(str_replace('_', ' ', $ticket['status'])) ?></span></td>
                                                                <td><?= date('M j, Y', strtotime($ticket['created_at'])) ?></td>
                                                                <td class="text-end"><a href="./view-ticket?id=<?= (int)$ticket['id'] ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-eye"></i></a></td>
                                                            </tr>
                                                        <?php endforeach; ?>
                                                    </tbody>
                                                </table>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-xxl-4">
                            <div class="card">
                                <div class="card-body">
                                    <h5 class="mb-4">Bank Accounts</h5>
                                    <?php if (empty($bankAccounts)): ?>
                                        <div class="text-center py-6 text-muted text-sm">No bank accounts added.</div>
                                    <?php else: ?>
                                        <div class="vstack gap-3">
                                            <?php foreach ($bankAccounts as $bank): ?>
                                                <div class="p-3 rounded-3 bg-body-secondary">
                                                    <div class="d-flex justify-content-between">
                                                        <span class="fw-semibold text-sm"><?= htmlspecialchars($bank['bank_name']) ?></span>
                                                        <?php if ((int)$bank['is_primary'] === 1): ?><span class="badge bg-primary bg-opacity-25 text-primary">Primary</span><?php endif; ?>
                                                    </div>
                                                    <div class="text-sm text-muted"><?= htmlspecialchars($bank['account_name']) ?></div>
                                                    <div class="text-sm text-muted"><?= htmlspecialchars($bank['account_number']) ?></div>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </main>
            </div>
        </div>
    </div>

    <?php include "./modals/edit-user-modal.php"; ?>
    <?php include "./modals/confirm-action-modal.php"; ?>

    <script src="./assets/js/main.js"></script>
    <script src="./assets/js/switcher.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/notyf@3/notyf.min.js"></script>
    <script>
        document.addEventListener("DOMContentLoaded", function () {
            window._adminNotyf = new Notyf({ duration: 4000, position: { x: 'right', y: 'top' } });

            const userId = <?= (int) $user['id'] ?>;

            const suspendBtn = document.getElementById('btnSuspendUser');
            if (suspendBtn) {
                suspendBtn.addEventListener('click', function () {
                    window.confirmAction({
                        title: 'Suspend User',
                        message: 'This will prevent the user from logging in or using their account. Continue?',
                        endpoint: './auth/update_user_status_auth.php',
                        params: { user_id: userId, status: 'suspended' },
                        confirmLabel: 'Yes, Suspend',
                        confirmClass: 'btn-danger',
                    });
                });
            }

            const activateBtn = document.getElementById('btnActivateUser');
            if (activateBtn) {
                activateBtn.addEventListener('click', function () {
                    window.confirmAction({
                        title: 'Activate User',
                        message: 'This will restore the user\'s access to their account. Continue?',
                        endpoint: './auth/update_user_status_auth.php',
                        params: { user_id: userId, status: 'active' },
                        confirmLabel: 'Yes, Activate',
                        confirmClass: 'btn-success',
                    });
                });
            }
        });
    </script>
</body>
</html>
