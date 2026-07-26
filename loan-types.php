<?php
$pageTitle = 'loan-types';
include "./components/header.php";
require_once __DIR__ . '/config/db.php';

$loanTypes = $pdo->query("SELECT * FROM loan_types ORDER BY created_at ASC")->fetchAll(PDO::FETCH_ASSOC);

$durationsStmt = $pdo->query("SELECT * FROM loan_type_durations ORDER BY duration_months ASC");
$allDurations = $durationsStmt->fetchAll(PDO::FETCH_ASSOC);
$durationsByType = [];
foreach ($allDurations as $duration) {
    $durationsByType[$duration['loan_type_id']][] = $duration;
}
?>
    <div class="d-flex flex-column flex-lg-row h-lg-100 gap-1">
        <?php include "./components/side-nav.php"; ?>

        <div class="flex-lg-fill overflow-x-auto ps-lg-1 vstack vh-lg-100 position-relative">
            <?php include "./components/top-nav.php"; ?>
            <div class="flex-fill overflow-y-lg-auto scrollbar bg-body rounded-top-4 rounded-top-start-lg-4 rounded-top-end-lg-0 border-top border-lg shadow-2">
                <main class="container-fluid px-3 py-5 p-lg-6 p-xxl-8">
                    <header class="border-bottom mb-10">
                        <div class="row align-items-center">
                            <div class="col-sm-6 col-12">
                                <h1 class="ls-tight">Loan Types</h1>
                            </div>
                        </div>
                    </header>

                    <div class="row g-6 align-items-end justify-content-between mb-6">
                        <div class="col">
                            <h4 class="fw-semibold mb-1">Loan Products</h4>
                            <p class="text-sm text-muted">Manage the loan types and durations users can apply for.</p>
                        </div>
                        <div class="col-12 col-sm-auto">
                            <button type="button" class="btn btn-sm btn-primary" id="btnAddLoanType" data-bs-toggle="modal" data-bs-target="#loanTypeModal">
                                <i class="bi bi-plus-lg me-1"></i> Add Loan Type
                            </button>
                        </div>
                    </div>

                    <div class="row g-6">
                        <?php foreach ($loanTypes as $type): ?>
                            <div class="col-12 col-lg-6">
                                <div class="card h-100">
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between align-items-start mb-2">
                                            <div>
                                                <h5 class="mb-1"><?= htmlspecialchars($type['name']) ?></h5>
                                                <span class="badge bg-<?= $type['status'] === 'active' ? 'success' : 'secondary' ?> bg-opacity-25 text-<?= $type['status'] === 'active' ? 'success' : 'secondary' ?> text-capitalize"><?= htmlspecialchars($type['status']) ?></span>
                                            </div>
                                            <div class="hstack gap-2">
                                                <button type="button" class="btn btn-sm btn-outline-secondary btn-edit-loan-type"
                                                    data-id="<?= (int) $type['id'] ?>"
                                                    data-name="<?= htmlspecialchars($type['name'], ENT_QUOTES) ?>"
                                                    data-rate="<?= htmlspecialchars($type['interest_rate']) ?>"
                                                    data-description="<?= htmlspecialchars($type['description'] ?? '', ENT_QUOTES) ?>"
                                                    data-status="<?= htmlspecialchars($type['status']) ?>"
                                                    data-bs-toggle="modal" data-bs-target="#loanTypeModal">
                                                    <i class="bi bi-pencil"></i>
                                                </button>
                                            </div>
                                        </div>
                                        <p class="text-sm text-muted mb-3"><?= htmlspecialchars($type['description'] ?: 'No description.') ?></p>
                                        <div class="text-sm mb-4"><span class="fw-semibold"><?= htmlspecialchars($type['interest_rate']) ?>%</span> monthly interest rate</div>

                                        <hr>

                                        <div class="mb-2 text-sm fw-semibold">Durations</div>
                                        <div class="hstack gap-2 flex-wrap mb-3" id="durations-<?= (int) $type['id'] ?>">
                                            <?php foreach ($durationsByType[$type['id']] ?? [] as $duration): ?>
                                                <span class="badge bg-body-secondary text-dark d-inline-flex align-items-center gap-2 py-2 px-3">
                                                    <?= (int) $duration['duration_months'] ?> mo
                                                    <i class="bi bi-x-lg text-danger" style="cursor:pointer;" role="button"
                                                        title="Remove duration"
                                                        onclick="deleteDuration(<?= (int) $duration['id'] ?>, <?= (int) $type['id'] ?>)"></i>
                                                </span>
                                            <?php endforeach; ?>
                                            <?php if (empty($durationsByType[$type['id']])): ?>
                                                <span class="text-muted text-sm">No durations set.</span>
                                            <?php endif; ?>
                                        </div>

                                        <form class="hstack gap-2 add-duration-form" data-type-id="<?= (int) $type['id'] ?>">
                                            <input type="number" min="1" max="60" class="form-control form-control-sm" style="max-width:110px;" placeholder="Months" required>
                                            <button type="submit" class="btn btn-sm btn-outline-primary">Add Duration</button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </main>
            </div>
        </div>
    </div>

    <?php include "./modals/loan-type-modal.php"; ?>

    <script src="./assets/js/main.js"></script>
    <script src="./assets/js/switcher.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/notyf@3/notyf.min.js"></script>
    <script>
        document.addEventListener("DOMContentLoaded", function () {
            window._adminNotyf = new Notyf({ duration: 4000, position: { x: 'right', y: 'top' } });

            document.querySelectorAll('.add-duration-form').forEach(function (form) {
                form.addEventListener('submit', async function (e) {
                    e.preventDefault();
                    const typeId = form.dataset.typeId;
                    const monthsInput = form.querySelector('input');
                    const months = monthsInput.value;
                    if (!months) return;

                    try {
                        const res = await fetch('./auth/create_loan_duration_auth.php', {
                            method: 'POST',
                            body: new URLSearchParams({
                                loan_type_id: typeId,
                                duration_months: months,
                                csrf_token: document.querySelector('meta[name="csrf-token"]').content,
                            }),
                        });
                        const data = await res.json();
                        if (data.success) {
                            window._adminNotyf.success(data.message || 'Duration added.');
                            setTimeout(() => window.location.reload(), 700);
                        } else {
                            window._adminNotyf.error(data.message || 'Unable to add duration.');
                        }
                    } catch (err) {
                        console.error(err);
                        window._adminNotyf.error('Something went wrong.');
                    }
                });
            });
        });

        async function deleteDuration(durationId, typeId) {
            if (!confirm('Remove this duration option?')) return;
            try {
                const res = await fetch('./auth/delete_loan_duration_auth.php', {
                    method: 'POST',
                    body: new URLSearchParams({
                        duration_id: durationId,
                        csrf_token: document.querySelector('meta[name="csrf-token"]').content,
                    }),
                });
                const data = await res.json();
                if (data.success) {
                    window._adminNotyf.success(data.message || 'Duration removed.');
                    setTimeout(() => window.location.reload(), 700);
                } else {
                    window._adminNotyf.error(data.message || 'Unable to remove duration.');
                }
            } catch (err) {
                console.error(err);
                window._adminNotyf.error('Something went wrong.');
            }
        }
    </script>
</body>
</html>
