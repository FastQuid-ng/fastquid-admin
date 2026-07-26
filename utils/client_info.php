<?php

// Resolve the real client IP, accounting for common reverse-proxy/CDN headers.
// Falls back to REMOTE_ADDR if none of the proxy headers are present or valid.
function getClientIp(): string {
    $candidates = [
        'HTTP_CF_CONNECTING_IP', // Cloudflare
        'HTTP_X_REAL_IP',
        'HTTP_X_FORWARDED_FOR',
    ];

    foreach ($candidates as $header) {
        if (!empty($_SERVER[$header])) {
            // X-Forwarded-For may contain a comma-separated chain; the first entry is the original client
            $ip = trim(explode(',', $_SERVER[$header])[0]);
            if (filter_var($ip, FILTER_VALIDATE_IP)) {
                return $ip;
            }
        }
    }

    return $_SERVER['REMOTE_ADDR'] ?? 'Unknown IP';
}

// Extract just the browser name from a User-Agent string.
// Order matters: browsers like Edge/Opera/Chrome embed "Safari"/"Chrome"
// tokens from the engines they're built on, so the most specific match must win.
function getBrowserName(string $userAgent): string {
    if ($userAgent === '') {
        return 'Unknown Browser';
    }

    $browsers = [
        'Edg/'     => 'Edge',
        'OPR/'     => 'Opera',
        'Opera/'   => 'Opera',
        'Chrome/'  => 'Chrome',
        'Firefox/' => 'Firefox',
        'Safari/'  => 'Safari',
        'MSIE '    => 'Internet Explorer',
        'Trident/' => 'Internet Explorer',
    ];

    foreach ($browsers as $token => $name) {
        if (stripos($userAgent, $token) !== false) {
            return $name;
        }
    }

    return 'Unknown Browser';
}

// Utility: Get IP, device (browser name), and precise location (city, region, country)
function getClientInfo(): array {
    $ip = getClientIp();
    $device = getBrowserName($_SERVER['HTTP_USER_AGENT'] ?? '');
    $location = 'Unknown Location';

    // Geolocation only works for public IPs; skip the lookup for local/private addresses
    if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
        try {
            $curl = curl_init("https://ipapi.co/{$ip}/json/");
            curl_setopt_array($curl, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT => 3,
                CURLOPT_TIMEOUT        => 4,
                CURLOPT_USERAGENT      => 'FastQuid',
            ]);
            $json = curl_exec($curl);
            curl_close($curl);

            if ($json) {
                $data = json_decode($json, true);
                if (empty($data['error'])) {
                    // Build the most specific name available: city, region (state/province), country
                    $parts = array_filter([
                        $data['city'] ?? null,
                        $data['region'] ?? null,
                        $data['country_name'] ?? null,
                    ]);
                    if ($parts) {
                        $location = implode(', ', $parts);
                    }
                }
            }
        } catch (Throwable $e) {
            // fail silently — location is best-effort, never block login on it
        }
    }

    return [
        'ip' => $ip,
        'device' => $device,
        'location' => $location,
    ];
}
