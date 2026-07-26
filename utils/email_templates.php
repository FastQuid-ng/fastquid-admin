<?php
// DB-backed email templates: lets admins customize the subject/body of every
// outbound email (see the "Email Templates" settings page) without a code
// deploy. Templates use {{variable}} tokens, substituted at send time.

require_once __DIR__ . '/mailer.php';

function getEmailTemplate(PDO $pdo, string $key): ?array {
    $stmt = $pdo->prepare("SELECT * FROM email_templates WHERE template_key = ? LIMIT 1");
    $stmt->execute([$key]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

// Substitutes {{var}} tokens in a template's subject/body_html. `year` is
// always available even if the caller doesn't pass it.
function renderEmailTemplate(array $template, array $vars): array {
    $vars += ['year' => date('Y')];

    $tokens = [];
    foreach ($vars as $key => $value) {
        $tokens['{{' . $key . '}}'] = (string) $value;
    }

    return [
        'subject' => strtr($template['subject'], $tokens),
        'html'    => strtr($template['body_html'], $tokens),
    ];
}

// Fetches the named template, renders it with $vars, and sends it. Returns
// false (and logs) if the template is missing or the send fails, mirroring
// sendMail()'s own best-effort return contract.
function sendTemplatedMail(PDO $pdo, string $key, string $to, array $vars): bool {
    $template = getEmailTemplate($pdo, $key);

    if (!$template) {
        error_log("Mailer: email template '{$key}' not found in database.");
        return false;
    }

    $rendered = renderEmailTemplate($template, $vars);

    return sendMail($to, $rendered['subject'], $rendered['html']);
}
