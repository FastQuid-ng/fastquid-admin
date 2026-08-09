<?php
// Thin Paystack REST client (verify transaction only) via cURL — mirrors
// fastquid-user/utils/paystack.php, trimmed to what the admin app needs:
// looking up a transaction's real status to confirm before marking it paid.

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

if (!isset($_ENV['PAYSTACK_SECRET_KEY'])) {
    $dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/..');
    $dotenv->load();
}

// Whether Paystack is configured at all — gates whether admin can verify
// transactions directly instead of relying on the webhook/borrower redirect.
function paystackEnabled(): bool {
    return !empty($_ENV['PAYSTACK_SECRET_KEY']);
}

function paystackRequest(string $method, string $endpoint): ?array {
    $secretKey = $_ENV['PAYSTACK_SECRET_KEY'] ?? '';

    if (!$secretKey) {
        error_log("Paystack: PAYSTACK_SECRET_KEY is not set in .env");
        return null;
    }

    $ch = curl_init("https://api.paystack.co{$endpoint}");

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_HTTPHEADER => [
            "Authorization: Bearer {$secretKey}",
            "Content-Type: application/json",
        ],
        CURLOPT_TIMEOUT => 15,
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);

    if ($error) {
        error_log("Paystack request error ({$endpoint}): {$error}");
        return null;
    }

    $decoded = json_decode($response, true);

    if (!is_array($decoded) || $httpCode >= 400 || empty($decoded['status'])) {
        error_log("Paystack request failed ({$endpoint}): HTTP {$httpCode} — " . $response);
        return null;
    }

    return $decoded['data'] ?? null;
}

// Verifies a transaction by reference. Returns the raw `data` object (status,
// amount in kobo, currency, reference, etc.) or null if the lookup failed.
function paystackVerifyTransaction(string $reference): ?array {
    return paystackRequest('GET', '/transaction/verify/' . rawurlencode($reference));
}
