<?php

$autoloadPaths = [
    __DIR__ . '/../vendor/autoload.php',
    __DIR__ . '/../../vendor/autoload.php',
    dirname(__DIR__) . '/vendor/autoload.php',
];

foreach ($autoloadPaths as $path) {
    if (file_exists($path)) {
        require_once $path;
        break;
    }
}

if (!isset($_ENV['RESEND_API_KEY'])) {
    $dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/..');
    $dotenv->load();
}

if (!class_exists('Resend')) {
    error_log("Mailer: Resend class not found. Run: composer require resend/resend-php");

    if (php_sapi_name() !== 'cli') {
        header('Content-Type: application/json');
        echo json_encode(["success" => false, "message" => "Server misconfiguration."]);
    }

    exit;
}

function sendMail(string $to, string $subject, string $bodyHtml, string $bodyAlt = ''): bool {
    $apiKey = $_ENV['RESEND_API_KEY'] ?? '';

    if (empty($apiKey)) {
        error_log("Mailer: RESEND_API_KEY is not set in .env");
        return false;
    }

    try {
        $resend = Resend::client($apiKey);

        $result = $resend->emails->send([
            'from'    => 'FastQuid <no-reply@fastquid.ng>',
            'to'      => [$to],
            'subject' => $subject,
            'html'    => $bodyHtml,
            'text'    => $bodyAlt ?: strip_tags($bodyHtml),
        ]);

        if (!$result->id) {
            error_log("Resend: email accepted but no ID returned for {$to}. Raw response: " . json_encode($result->toArray()));
            return false;
        }

        return true;

    } catch (\Throwable $e) {
        error_log("Resend mailer error — To: {$to} | Error: " . $e->getMessage());
        return false;
    }
}
