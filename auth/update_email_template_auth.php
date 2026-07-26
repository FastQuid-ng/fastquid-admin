<?php
require_once __DIR__ . '/../utils/admin_guard.php';
$admin = require_admin();
header('Content-Type: application/json');
error_reporting(0);

require_once __DIR__ . '/../config/db.php';

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        echo json_encode(["success" => false, "message" => "Invalid request method."]);
        exit;
    }

    csrf_verify_or_fail();

    $templateKey = trim($_POST['template_key'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $bodyHtml = trim($_POST['body_html'] ?? '');

    if (!$templateKey) {
        echo json_encode(["success" => false, "message" => "Invalid template."]);
        exit;
    }

    if ($subject === '' || mb_strlen($subject) > 255) {
        echo json_encode(["success" => false, "message" => "Subject is required and must be under 255 characters."]);
        exit;
    }

    if ($bodyHtml === '') {
        echo json_encode(["success" => false, "message" => "Email body cannot be empty."]);
        exit;
    }

    $checkStmt = $pdo->prepare("SELECT id FROM email_templates WHERE template_key = ? LIMIT 1");
    $checkStmt->execute([$templateKey]);
    if (!$checkStmt->fetch()) {
        echo json_encode(["success" => false, "message" => "Template not found."]);
        exit;
    }

    $update = $pdo->prepare("
        UPDATE email_templates
        SET subject = ?, body_html = ?, updated_by = ?
        WHERE template_key = ?
    ");
    $update->execute([$subject, $bodyHtml, $admin['id'], $templateKey]);

    $stmt = $pdo->prepare("SELECT updated_at FROM email_templates WHERE template_key = ? LIMIT 1");
    $stmt->execute([$templateKey]);
    $updatedAt = $stmt->fetchColumn();

    echo json_encode([
        "success" => true,
        "message" => "Email template saved.",
        "updated_at" => $updatedAt,
    ]);
    exit;

} catch (Exception $e) {
    error_log("Update Email Template Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "Server error. Please try again later."]);
    exit;
}
