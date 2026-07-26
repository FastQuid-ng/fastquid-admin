<?php
// Session-authenticated replacement for fastquid-user's stopgap
// admin_reply_support_ticket_auth.php (which used a shared API key since that
// app has no admin panel of its own). This writes directly into the shared
// support_ticket_replies table with sender_type='admin'.

require_once __DIR__ . '/../utils/admin_guard.php';
$admin = require_admin();
header('Content-Type: application/json');
error_reporting(0);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../utils/email_templates.php';

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        echo json_encode(["success" => false, "message" => "Invalid request method."]);
        exit;
    }

    csrf_verify_or_fail();

    $ticketId = (int) ($_POST['ticket_id'] ?? 0);
    $message = trim($_POST['message'] ?? '');

    if (!$ticketId) {
        echo json_encode(["success" => false, "message" => "Invalid ticket."]);
        exit;
    }

    if ($message === '') {
        echo json_encode(["success" => false, "message" => "Please enter a message."]);
        exit;
    }

    $stmt = $pdo->prepare("
        SELECT st.id, st.ticket_number, st.subject, st.status, u.email, u.first_name
        FROM support_tickets st
        INNER JOIN users u ON u.id = st.user_id
        WHERE st.id = ?
        LIMIT 1
    ");
    $stmt->execute([$ticketId]);
    $ticket = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$ticket) {
        echo json_encode(["success" => false, "message" => "Ticket not found."]);
        exit;
    }

    $adminName = $admin['name'] ?: 'Support Team';

    $insert = $pdo->prepare("INSERT INTO support_ticket_replies (ticket_id, sender_type, sender_name, message) VALUES (?, 'admin', ?, ?)");
    $insert->execute([$ticketId, $adminName, $message]);
    $replyId = $pdo->lastInsertId();

    // Replying re-opens a resolved/closed ticket into in_progress; otherwise status is left as-is here
    // (use update_ticket_status_auth.php to change status independently).
    $newStatus = $ticket['status'];
    if (in_array($ticket['status'], ['resolved', 'closed'], true)) {
        $newStatus = 'in_progress';
        $pdo->prepare("UPDATE support_tickets SET status = ? WHERE id = ?")->execute([$newStatus, $ticketId]);
    }

    $messageSafe = nl2br(htmlspecialchars($message));
    $subjectSafe = htmlspecialchars($ticket['subject']);

    @sendTemplatedMail($pdo, 'support_ticket_reply', $ticket['email'], [
        'first_name' => $ticket['first_name'],
        'ticket_number' => $ticket['ticket_number'],
        'ticket_subject' => $subjectSafe,
        'reply_message' => $messageSafe,
    ]);

    echo json_encode([
        "success" => true,
        "message" => "Reply sent.",
        "status" => $newStatus,
        "reply" => [
            "id" => $replyId,
            "sender_type" => "admin",
            "sender_name" => $adminName,
            "message" => $message,
            "created_at" => date('c'),
        ],
    ]);
    exit;

} catch (Exception $e) {
    error_log("Admin Ticket Reply Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "Server error. Please try again later."]);
    exit;
}
