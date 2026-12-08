<?php
// -------------------- Configuration --------------------
$keyauth_url = "https://keyauth.win/api/seller/?sellerkey=d513e93ea31bbc52f334d7e8e21da777&type=add&expiry=1&mask=****-******&level=1&amount=1&format=text";
$vaultbin_api = "https://vaultb.in/api/pastes";

// Rate limit parameters
$max_requests = 2;
$per_seconds = 3600; // 1 hour
$rate_limit_file = __DIR__ . '/rate_limit.json'; // JSON file to store IP timestamps

// -------------------- Helpers --------------------
function client_ip() {
    if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $parts = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
        return trim($parts[0]);
    }
    return $_SERVER['REMOTE_ADDR'] ?? 'unknown';
}

function respond_json($code, $data) {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE);
    exit;
}

function safe_redirect($url) {
    if (filter_var($url, FILTER_VALIDATE_URL) === false) {
        respond_json(500, ['error'=>'invalid_paste_url','value'=>$url]);
    }
    header("Location: " . $url, true, 302);
    exit;
}

// -------------------- Rate limit (file-based) --------------------
$ip = client_ip();
$now = time();
$window_start = $now - $per_seconds;

// Load existing data
$requests = [];
if (file_exists($rate_limit_file)) {
    $json = file_get_contents($rate_limit_file);
    $requests = json_decode($json, true) ?: [];
}

// Clean old timestamps
foreach ($requests as $r_ip => $timestamps) {
    $requests[$r_ip] = array_filter($timestamps, fn($ts) => $ts >= $window_start);
}

// Check current IP
$ip_count = isset($requests[$ip]) ? count($requests[$ip]) : 0;
if ($ip_count >= $max_requests) {
    $earliest_ts = min($requests[$ip]);
    $retry_after = ($earliest_ts + $per_seconds) - $now;
    if ($retry_after < 0) $retry_after = 0;
    header('Retry-After: ' . intval($retry_after));
    respond_json(429, [
        'error' => 'Rate limit exceeded',
        'message' => "Allowed {$max_requests} requests per {$per_seconds} seconds.",
        'retry_after_seconds' => intval($retry_after)
    ]);
}

// Record this request
$requests[$ip][] = $now;
file_put_contents($rate_limit_file, json_encode($requests, JSON_PRETTY_PRINT));

// -------------------- Fetch KeyAuth response --------------------
$curl = curl_init();
curl_setopt($curl, CURLOPT_URL, $keyauth_url);
curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
curl_setopt($curl, CURLOPT_FOLLOWLOCATION, true);
curl_setopt($curl, CURLOPT_TIMEOUT, 10);
curl_setopt($curl, CURLOPT_CONNECTTIMEOUT, 5);
curl_setopt($curl, CURLOPT_USERAGENT, 'VaultPaster/1.0 (+https://yourdomain.example)');
$keyauth_resp = curl_exec($curl);
$http_code = curl_getinfo($curl, CURLINFO_HTTP_CODE);
$curl_errno = curl_errno($curl);
$curl_error = curl_error($curl);
curl_close($curl);

if ($curl_errno !== 0 || $keyauth_resp === false) {
    respond_json(502, ['error'=>'upstream_request_failed','details'=>$curl_error ?: 'unknown']);
}

$keyauth_resp = trim($keyauth_resp);
if (strlen($keyauth_resp) === 0) {
    respond_json(500, ['error'=>'empty_response','message'=>'KeyAuth returned an empty response.']);
}

// -------------------- Create Vaultbin paste --------------------
$payload = [
    'language' => 'text',
    'content' => $keyauth_resp
];

$curl = curl_init();
curl_setopt($curl, CURLOPT_URL, $vaultbin_api);
curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
curl_setopt($curl, CURLOPT_FOLLOWLOCATION, true);
curl_setopt($curl, CURLOPT_TIMEOUT, 10);
curl_setopt($curl, CURLOPT_CONNECTTIMEOUT, 5);
curl_setopt($curl, CURLOPT_POST, true);
curl_setopt($curl, CURLOPT_POSTFIELDS, json_encode($payload));
curl_setopt($curl, CURLOPT_HTTPHEADER, [
    'Content-Type: application/json',
    'Accept: application/json',
    'User-Agent: VaultPaster/1.0'
]);

$vault_resp_raw = curl_exec($curl);
$curl_errno = curl_errno($curl);
$curl_error = curl_error($curl);
$http_code = curl_getinfo($curl, CURLINFO_HTTP_CODE);
curl_close($curl);

if ($curl_errno !== 0 || $vault_resp_raw === false) {
    respond_json(502, ['error'=>'vaultbin_request_failed','details'=>$curl_error ?: 'unknown']);
}

$vault_resp = json_decode($vault_resp_raw, true);
$paste_url = null;

if (is_array($vault_resp)) {
    if (!empty($vault_resp['url'])) {
        $paste_url = $vault_resp['url'];
    } elseif (!empty($vault_resp['paste_url'])) {
        $paste_url = $vault_resp['paste_url'];
    } elseif (!empty($vault_resp['data']['id'])) {
        $paste_url = "https://vaultb.in/" . rawurlencode($vault_resp['data']['id']);
    }
}

if ($paste_url === null) {
    $trim = trim($vault_resp_raw);
    if (filter_var($trim, FILTER_VALIDATE_URL)) $paste_url = $trim;
    elseif (preg_match('/^[A-Za-z0-9_\-]{4,}$/', $trim)) $paste_url = "https://vaultb.in/" . rawurlencode($trim);
}

if ($paste_url === null) {
    respond_json(500, ['error'=>'could_not_determine_paste_url','vaultbin_raw_response'=>$vault_resp_raw]);
}

// Redirect to paste
safe_redirect($paste_url);
