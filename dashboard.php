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
$outstandingBalance = (float) $pdo->query("SELECT COALESCE(SUM(amount - amount_paid), 0) FROM loan_repayments WHERE status != 'paid'")->fetchColumn();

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

$trafficDays = 14;
$dailyVisitsStmt = $pdo->prepare("
    SELECT DATE(created_at) AS day, COUNT(*) AS total
    FROM site_visits
    WHERE created_at >= CURDATE() - INTERVAL ? DAY
    GROUP BY DATE(created_at)
");
$dailyVisitsStmt->execute([$trafficDays - 1]);
$dailyVisitsByDay = array_column($dailyVisitsStmt->fetchAll(PDO::FETCH_ASSOC), 'total', 'day');

$trafficLabels = [];
$trafficSeries = [];
for ($i = $trafficDays - 1; $i >= 0; $i--) {
    $day = date('Y-m-d', strtotime("-{$i} days"));
    $trafficLabels[] = date('M j', strtotime($day));
    $trafficSeries[] = (int) ($dailyVisitsByDay[$day] ?? 0);
}

// Traffic-source medium (set by fastquid-user/utils/traffic.php) rolled up into
// the four channels shown on the dashboard donut.
$mediumToChannel = [
    'none'     => 'Direct',
    'internal' => 'Direct',
    'organic'  => 'Organic',
    'social'   => 'Social',
    'referral' => 'Referral',
    'campaign' => 'Referral',
];
$trafficChannelCounts = ['Direct' => 0, 'Social' => 0, 'Organic' => 0, 'Referral' => 0];
$channelStmt = $pdo->query("
    SELECT medium, COUNT(*) AS total
    FROM site_visits
    WHERE created_at >= CURDATE() - INTERVAL 30 DAY
    GROUP BY medium
");
foreach ($channelStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
    $channel = $mediumToChannel[$row['medium']] ?? 'Referral';
    $trafficChannelCounts[$channel] += (int) $row['total'];
}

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

                    <div class="row g-3 g-xl-6 mb-6 mb-xl-10">
                        <div class="col-xxl-8">
                            <div class="card h-100">
                                <div class="card-body pb-5">
                                    <div class="mb-2 d-flex align-items-center">
                                        <h5>Site Traffic</h5>
                                        <div class="ms-auto text-end text-sm text-muted">Last <?= $trafficDays ?> days</div>
                                    </div>
                                    <hr />
                                    <div style="height: 260px;"><canvas id="chart-site-traffic"></canvas></div>
                                </div>
                            </div>
                        </div>

                        <div class="col-xxl-4">
                            <div class="card h-100">
                                <div class="card-body pb-5">
                                    <div class="mb-2 d-flex align-items-center">
                                        <h5>Traffic Channels</h5>
                                        <div class="ms-auto text-end text-sm text-muted">Last 30 days</div>
                                    </div>
                                    <hr />
                                    <?php if (array_sum($trafficChannelCounts) === 0): ?>
                                    <div class="text-center py-6">
                                        <img src="./assets/img/no-info.png" width="120" alt="">
                                        <p class="text-sm text-muted mb-0 mt-2">No traffic data yet.</p>
                                    </div>
                                    <?php else: ?>
                                    <div style="height: 260px;"><canvas id="chart-traffic-channels"></canvas></div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row g-3 g-xl-6">
                        <div class="col-lg-6">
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

                        <div class="col-lg-6">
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
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4"></script>
    <script>
        (function () {
            <?php $jsonFlags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT; ?>
            const trafficLabels = <?= json_encode($trafficLabels, $jsonFlags) ?>;
            const trafficSeries = <?= json_encode($trafficSeries, $jsonFlags) ?>;
            const channelLabels = <?= json_encode(array_keys($trafficChannelCounts), $jsonFlags) ?>;
            const channelSeries = <?= json_encode(array_values($trafficChannelCounts), $jsonFlags) ?>;

            // Fixed hue-per-channel, snapped separately for the light/dark surface
            // (see the dataviz palette check — same hues, different lightness steps).
            const palettes = {
                light: { direct: '#ef2c5a', organic: '#00CC88', social: '#0088AA', referral: '#FF8C00', text: '#475569', muted: '#94a3b8', grid: '#e2e8f0', surface: '#ffffff' },
                dark: { direct: '#ef2c5a', organic: '#00A868', social: '#0088AA', referral: '#D9750A', text: '#cbd5e1', muted: '#64748b', grid: '#1e293b', surface: '#0f172a' },
            };
            const channelColorKeys = { Direct: 'direct', Organic: 'organic', Social: 'social', Referral: 'referral' };

            function currentMode() {
                return document.documentElement.getAttribute('data-bs-theme') === 'dark' ? 'dark' : 'light';
            }

            let trafficChart = null;
            let channelChart = null;

            function renderCharts() {
                const mode = currentMode();
                const p = palettes[mode];

                const trafficCanvas = document.querySelector('#chart-site-traffic');
                if (trafficCanvas) {
                    if (trafficChart) trafficChart.destroy();
                    const maxVisits = Math.max(0, ...trafficSeries);
                    trafficChart = new Chart(trafficCanvas, {
                        type: 'bar',
                        data: {
                            labels: trafficLabels,
                            datasets: [{
                                label: 'Visits',
                                data: trafficSeries,
                                backgroundColor: p.direct,
                                borderRadius: 20,
                                categoryPercentage: 0.6,
                                barPercentage: 0.35,
                            }],
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            layout: { padding: { top: 20 } },
                            plugins: {
                                legend: { display: false },
                                tooltip: { mode: 'index', intersect: false },
                            },
                            scales: {
                                x: {
                                    grid: { display: false },
                                    border: { display: false },
                                    ticks: { color: p.muted },
                                },
                                y: {
                                    beginAtZero: true,
                                    suggestedMax: maxVisits <= 0 ? 1 : Math.ceil(maxVisits * 1.25),
                                    grid: { color: p.grid, drawTicks: false, borderDash: [4, 4] },
                                    border: { display: false, dash: [4, 4] },
                                    ticks: { color: p.muted, precision: 0 },
                                },
                            },
                        },
                    });
                }

                const channelCanvas = document.querySelector('#chart-traffic-channels');
                if (channelCanvas) {
                    if (channelChart) channelChart.destroy();
                    const total = channelSeries.reduce((a, b) => a + b, 0);
                    channelChart = new Chart(channelCanvas, {
                        type: 'doughnut',
                        data: {
                            labels: channelLabels,
                            datasets: [{
                                data: channelSeries,
                                backgroundColor: channelLabels.map((label) => p[channelColorKeys[label]] || p.direct),
                                borderColor: p.surface,
                                borderWidth: 2,
                            }],
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: {
                                legend: {
                                    position: 'bottom',
                                    align: 'start',
                                    labels: { color: p.text, usePointStyle: true, pointStyle: 'circle', boxWidth: 8, padding: 16 },
                                },
                                tooltip: {
                                    callbacks: {
                                        label: (ctx) => `${ctx.label}: ${ctx.parsed} (${total ? Math.round(ctx.parsed / total * 100) : 0}%)`,
                                    },
                                },
                            },
                        },
                    });
                }
            }

            renderCharts();

            // Re-theme after switcher.js (loaded above) applies the new
            // data-bs-theme attribute for the click/system-preference event.
            document.querySelectorAll('[data-bs-theme-value]').forEach(function (btn) {
                btn.addEventListener('click', function () { setTimeout(renderCharts, 0); });
            });
            window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', function () {
                setTimeout(renderCharts, 0);
            });
        })();
    </script>
</body>

</html>
