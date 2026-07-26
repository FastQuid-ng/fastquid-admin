<?php
$pageTitle = 'view-ticket';
include "./components/header.php";
require_once __DIR__ . '/config/db.php';

$ticketId = (int) ($_GET['id'] ?? 0);

$stmt = $pdo->prepare("
    SELECT st.id, st.ticket_number, st.category, st.subject, st.message, st.status, st.created_at,
           u.id AS user_id, u.first_name, u.last_name, u.email
    FROM support_tickets st
    INNER JOIN users u ON u.id = st.user_id
    WHERE st.id = ?
    LIMIT 1
");
$stmt->execute([$ticketId]);
$ticket = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$ticket) {
    header('Location: ./tickets');
    exit;
}

$repliesStmt = $pdo->prepare("SELECT id, sender_type, sender_name, message, created_at FROM support_ticket_replies WHERE ticket_id = ? ORDER BY created_at ASC");
$repliesStmt->execute([$ticketId]);
$replies = $repliesStmt->fetchAll(PDO::FETCH_ASSOC);

$categoryLabels = [
    'account' => 'Account',
    'loan'    => 'Loan',
    'payment' => 'Payment',
    'bank'    => 'Bank Details',
    'other'   => 'Other',
];

$statusBadges = [
    'open'        => 'bg-warning text-white',
    'in_progress' => 'bg-info text-white',
    'resolved'    => 'bg-success',
    'closed'      => 'bg-secondary',
];

function ticketBubble($senderType, $senderName, $message, $createdAt) {
    $isUser = $senderType === 'user';
    $displayName = $isUser ? 'User' : ($senderName ?: 'Support Team');
    $initial = htmlspecialchars(mb_strtoupper(mb_substr(trim($displayName), 0, 1)) ?: '?');
    $justify = $isUser ? 'flex-start' : 'flex-end';
    $colAlign = $isUser ? 'align-items-start' : 'align-items-end';
    $avatarBg = $isUser ? '#6c757d' : '#0d6efd';
    $bubbleBg = $isUser ? '#fff' : '#0d6efd';
    $bubbleColor = $isUser ? '#212529' : '#fff';
    $radius = $isUser ? '1rem 1rem 1rem 0.25rem' : '1rem 1rem 0.25rem 1rem';
    $dateStr = htmlspecialchars(date('M j, Y g:i A', strtotime($createdAt)));
    $messageSafe = nl2br(htmlspecialchars($message));
    $displayNameSafe = htmlspecialchars($displayName);

    $avatar = <<<HTML
        <div class="d-flex align-items-center justify-content-center rounded-circle fw-semibold"
            style="width:32px;height:32px;font-size:.75rem;flex-shrink:0;background:{$avatarBg};color:#fff;">{$initial}</div>
    HTML;

    $col = <<<HTML
        <div class="d-flex flex-column {$colAlign}" style="max-width:75%;">
            <div class="px-3 py-2" style="background:{$bubbleBg};color:{$bubbleColor};border-radius:{$radius};box-shadow:0 .125rem .25rem rgba(0,0,0,.075);">
                <div class="small fw-semibold mb-1" style="opacity:.85;">{$displayNameSafe}</div>
                <div style="white-space:pre-wrap;word-break:break-word;">{$messageSafe}</div>
            </div>
            <span class="text-muted mt-1" style="font-size:.7rem;">{$dateStr}</span>
        </div>
    HTML;

    $children = $isUser ? ($avatar . $col) : ($col . $avatar);

    return <<<HTML
    <div class="d-flex align-items-end gap-2" style="justify-content:{$justify};">
        {$children}
    </div>
    HTML;
}
?>
    <div class="d-flex flex-column flex-lg-row h-lg-100 gap-1">
        <?php include "./components/side-nav.php"; ?>

        <div class="flex-lg-fill overflow-x-auto ps-lg-1 vstack vh-lg-100 position-relative">
            <?php include "./components/top-nav.php"; ?>
            <div class="flex-fill overflow-y-lg-auto scrollbar bg-body rounded-top-4 rounded-top-start-lg-4 rounded-top-end-lg-0 border-top border-lg shadow-2">
                <main class="container-fluid px-3 py-5 p-lg-6 p-xxl-8">
                    <a href="./tickets" class="d-inline-flex align-items-center gap-1 text-muted text-sm mb-4">
                        <i class="bi bi-arrow-left"></i> Back to Tickets
                    </a>

                    <header class="border-bottom mb-8">
                        <div class="row align-items-center">
                            <div class="col">
                                <h1 class="ls-tight mb-1">Ticket #<?= htmlspecialchars($ticket['ticket_number']) ?></h1>
                                <p class="text-muted mb-4"><?= htmlspecialchars($ticket['subject']) ?> &middot; <a href="./user-detail?id=<?= (int) $ticket['user_id'] ?>"><?= htmlspecialchars($ticket['first_name'] . ' ' . $ticket['last_name']) ?></a></p>
                            </div>
                        </div>
                    </header>

                    <div class="row g-4 mb-6">
                        <div class="col-6 col-md-3">
                            <span class="surtitle text-dark text-opacity-60">Category</span>
                            <span class="d-block h6"><?= htmlspecialchars($categoryLabels[$ticket['category']] ?? ucfirst($ticket['category'])) ?></span>
                        </div>
                        <div class="col-6 col-md-3">
                            <span class="surtitle text-dark text-opacity-60">Status</span>
                            <span class="d-block">
                                <select class="form-select form-select-sm" id="ticketStatusSelect" style="width:auto;">
                                    <?php foreach (array_keys($statusBadges) as $status): ?>
                                        <option value="<?= $status ?>" <?= $ticket['status'] === $status ? 'selected' : '' ?>><?= ucwords(str_replace('_', ' ', $status)) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </span>
                        </div>
                        <div class="col-12 col-md-6">
                            <span class="surtitle text-dark text-opacity-60">Submitted</span>
                            <span class="d-block h6"><?= htmlspecialchars(date('M j, Y g:i A', strtotime($ticket['created_at']))) ?></span>
                        </div>
                    </div>

                    <div class="card">
                        <div class="card-body">
                            <span class="surtitle text-dark text-opacity-60">Conversation</span>
                            <div id="viewTicketThread" class="vstack gap-4 mt-2 mb-4 p-3 bg-body-tertiary rounded-3" style="height: 50vh; min-height: 320px; overflow-y: auto;">
                                <?= ticketBubble('user', $ticket['first_name'], $ticket['message'], $ticket['created_at']) ?>
                                <?php foreach ($replies as $reply): ?>
                                    <?= ticketBubble($reply['sender_type'], $reply['sender_name'], $reply['message'], $reply['created_at']) ?>
                                <?php endforeach; ?>
                            </div>

                            <form id="ticketReplyForm">
                                <input type="hidden" id="replyTicketId" name="ticket_id" value="<?= (int) $ticket['id'] ?>">
                                <div class="input-group">
                                    <textarea class="form-control" id="replyMessage" name="message" rows="2" placeholder="Type your reply..." required></textarea>
                                    <button type="submit" class="btn btn-primary" id="btnSendReply">Send</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </main>
            </div>
        </div>
    </div>

    <script src="./assets/js/main.js"></script>
    <script src="./assets/js/switcher.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/notyf@3/notyf.min.js"></script>

    <script>
        document.addEventListener("DOMContentLoaded", function () {
            const notyf = new Notyf({ duration: 4000, position: { x: 'right', y: 'top' } });

            const statusBadges = <?= json_encode($statusBadges) ?>;

            const viewTicketThread = document.getElementById("viewTicketThread");
            const replyForm = document.getElementById("ticketReplyForm");
            const replyTicketId = document.getElementById("replyTicketId");
            const replyMessage = document.getElementById("replyMessage");
            const btnSendReply = document.getElementById("btnSendReply");
            const statusSelect = document.getElementById("ticketStatusSelect");

            function formatDate(iso) {
                const d = new Date(iso);
                return d.toLocaleString('en-US', { month: 'short', day: 'numeric', year: 'numeric', hour: 'numeric', minute: '2-digit' });
            }

            function appendBubble(senderType, senderName, message, createdAt) {
                const isUser = senderType === 'user';
                const displayName = isUser ? 'User' : (senderName || 'Support Team');
                const initial = displayName.trim().charAt(0).toUpperCase() || '?';

                const row = document.createElement('div');
                row.className = 'd-flex align-items-end gap-2';
                row.style.justifyContent = isUser ? 'flex-start' : 'flex-end';

                const avatar = document.createElement('div');
                avatar.className = 'd-flex align-items-center justify-content-center rounded-circle fw-semibold';
                avatar.style.width = '32px';
                avatar.style.height = '32px';
                avatar.style.fontSize = '0.75rem';
                avatar.style.flexShrink = '0';
                avatar.style.background = isUser ? '#6c757d' : '#0d6efd';
                avatar.style.color = '#fff';
                avatar.textContent = initial;

                const col = document.createElement('div');
                col.className = 'd-flex flex-column ' + (isUser ? 'align-items-start' : 'align-items-end');
                col.style.maxWidth = '75%';

                const bubble = document.createElement('div');
                bubble.className = 'px-3 py-2';
                bubble.style.background = isUser ? '#fff' : '#0d6efd';
                bubble.style.color = isUser ? '#212529' : '#fff';
                bubble.style.borderRadius = isUser ? '1rem 1rem 1rem 0.25rem' : '1rem 1rem 0.25rem 1rem';
                bubble.style.boxShadow = '0 .125rem .25rem rgba(0,0,0,.075)';

                const label = document.createElement('div');
                label.className = 'small fw-semibold mb-1';
                label.style.opacity = '0.85';
                label.textContent = displayName;
                bubble.appendChild(label);

                const text = document.createElement('div');
                text.style.whiteSpace = 'pre-wrap';
                text.style.wordBreak = 'break-word';
                text.textContent = message;
                bubble.appendChild(text);

                col.appendChild(bubble);

                const time = document.createElement('span');
                time.className = 'text-muted mt-1';
                time.style.fontSize = '0.7rem';
                time.textContent = formatDate(createdAt);
                col.appendChild(time);

                if (isUser) {
                    row.appendChild(avatar);
                    row.appendChild(col);
                } else {
                    row.appendChild(col);
                    row.appendChild(avatar);
                }

                viewTicketThread.appendChild(row);
            }

            replyForm.addEventListener("submit", async function (e) {
                e.preventDefault();

                const message = replyMessage.value.trim();
                if (!message) return;

                btnSendReply.disabled = true;

                try {
                    const res = await fetch("auth/reply_ticket_auth.php", {
                        method: "POST",
                        body: new URLSearchParams({
                            ticket_id: replyTicketId.value,
                            message: message,
                            csrf_token: document.querySelector('meta[name="csrf-token"]').content
                        })
                    });

                    const data = await res.json();

                    if (data.success) {
                        appendBubble(data.reply.sender_type, data.reply.sender_name, data.reply.message, data.reply.created_at);
                        viewTicketThread.scrollTop = viewTicketThread.scrollHeight;
                        if (data.status) statusSelect.value = data.status;
                        replyMessage.value = "";
                    } else {
                        notyf.error(data.message || "Unable to send your reply.");
                    }
                } catch (err) {
                    console.error(err);
                    notyf.error("Something went wrong. Please try again.");
                } finally {
                    btnSendReply.disabled = false;
                }
            });

            statusSelect.addEventListener("change", async function () {
                try {
                    const res = await fetch("auth/update_ticket_status_auth.php", {
                        method: "POST",
                        body: new URLSearchParams({
                            ticket_id: replyTicketId.value,
                            status: statusSelect.value,
                            csrf_token: document.querySelector('meta[name="csrf-token"]').content
                        })
                    });
                    const data = await res.json();
                    if (data.success) {
                        notyf.success(data.message || "Status updated.");
                    } else {
                        notyf.error(data.message || "Unable to update status.");
                    }
                } catch (err) {
                    console.error(err);
                    notyf.error("Something went wrong. Please try again.");
                }
            });

            viewTicketThread.scrollTop = viewTicketThread.scrollHeight;
        });
    </script>
</body>
</html>
