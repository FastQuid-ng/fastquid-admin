<?php
$pageTitle = 'users';
include "./components/header.php";
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/utils/admin_helpers.php';

$users = $pdo->query("
    SELECT id, first_name, last_name, email, phone, status, is_verified, gender, created_at
    FROM users
    ORDER BY created_at DESC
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
                                <h1 class="ls-tight">Users</h1>
                            </div>
                        </div>
                    </header>

                    <div class="row g-6 align-items-end justify-content-between mb-6">
                        <div class="col">
                            <h4 class="fw-semibold mb-1">All Users</h4>
                            <p class="text-sm text-muted">Browse and manage every registered FastQuid user.</p>
                        </div>
                    </div>

                    <div class="card">
                        <div class="card-body">
                            <table class="table table-sm table-hover card-table" id="usersTable" style="width: 100%;">
                                <thead>
                                    <tr>
                                        <th>Name</th>
                                        <th>Email</th>
                                        <th>Phone</th>
                                        <th>Status</th>
                                        <th>Verified</th>
                                        <th>Joined</th>
                                        <th></th>
                                    </tr>
                                </thead>
                                <tbody class="fs-base">
                                    <?php foreach ($users as $user): ?>
                                        <tr>
                                            <td class="fw-semibold"><?= htmlspecialchars($user['first_name'] . ' ' . $user['last_name']) ?></td>
                                            <td><?= htmlspecialchars($user['email']) ?></td>
                                            <td><?= htmlspecialchars($user['phone']) ?></td>
                                            <td>
                                                <span class="badge bg-<?= userStatusBadgeClass($user['status']) ?> bg-opacity-25 text-<?= userStatusBadgeClass($user['status']) ?> text-capitalize">
                                                    <?= htmlspecialchars($user['status']) ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php if ((int)$user['is_verified'] === 1): ?>
                                                    <i class="bi bi-check-circle-fill text-success"></i>
                                                <?php else: ?>
                                                    <i class="bi bi-x-circle-fill text-muted"></i>
                                                <?php endif; ?>
                                            </td>
                                            <td><?= date('M j, Y', strtotime($user['created_at'])) ?></td>
                                            <td class="text-end">
                                                <a href="./user-detail?id=<?= (int) $user['id'] ?>" class="btn btn-sm btn-outline-secondary" title="View">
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
            $("#usersTable").DataTable({
                responsive: true,
                order: [[5, 'desc']],
                columnDefs: [
                    { orderable: false, targets: -1, responsivePriority: 1 },
                    { responsivePriority: 2, targets: 0 }
                ],
                language: {
                    search: "",
                    searchPlaceholder: "Search users...",
                    paginate: { previous: "Prev", next: "Next" }
                }
            });
        });
    </script>
</body>
</html>
