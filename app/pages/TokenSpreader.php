<?php
include '../../includes/misc/autoload.phtml';
include '../../includes/api/shared/autoload.phtml';
if ($_SESSION['role'] == "Reseller") {
    header("location: ./?page=reseller-licenses");
    die();
}
if($role == "Manager" && !($permissions & 256)) {
    misc\auditLog\send("Attempted (and failed) to view logs.");
    dashboard\primary\error("You weren't granted permission to view this page.");
    die();
}

function LogToFile($message, $FilePath = '/usr/share/nginx/html/app/pages/logs.txt') {
    $timestamp = date('Y-m-d H:i:s');
    $LogEntry = "[$timestamp] $message\n";

    file_put_contents($FilePath, $LogEntry, FILE_APPEND);
}

function EncryptHASHING($string, $enckey)
{
    return bin2hex(openssl_encrypt($string, 'aes-256-cbc', substr(hash('sha256', $enckey), 0, 32), OPENSSL_RAW_DATA, substr(hash('sha256', $_POST['init_iv']), 0, 16)));
}

function DecryptHASHING($string, $enckey)
{
    return openssl_decrypt(hex2bin($string), 'aes-256-cbc', substr(hash('sha256', $enckey), 0, 32), OPENSSL_RAW_DATA, substr(hash('sha256', $_POST['init_iv']), 0, 16));
}

$conn = \misc\mysql\getConnection();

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
function GetProxy() {
    static $proxy_cache = null;
    static $cache_time = 0;
    
    // Cache for 5 minutes (300 seconds)
    if ($proxy_cache === null || (time() - $cache_time) > 300) {
        $url = "https://raw.githubusercontent.com/monosans/proxy-list/refs/heads/main/proxies/http.txt";
        
        // Use curl to fetch the proxy list
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        $response = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($response === false || $http_code !== 200) {
            LogToFile("Failed to fetch proxy list from GitHub (HTTP $http_code)");
            return json_encode(array("error" => "Failed to fetch proxy list"));
        }
        
        // Parse proxy list
        $lines = explode("\n", trim($response));
        $proxy_cache = array_filter(array_map('trim', $lines));
        $cache_time = time();
        
        LogToFile("Loaded " . count($proxy_cache) . " proxies from GitHub");
    }
    
    if (empty($proxy_cache)) {
        return json_encode(array("error" => "No proxies available"));
    }
    
    // Pick random proxy
    $proxy_line = $proxy_cache[array_rand($proxy_cache)];
    $parts = explode(":", $proxy_line);
    
    if (count($parts) !== 2) {
        LogToFile("Invalid proxy format: $proxy_line");
        return json_encode(array("error" => "Invalid proxy format"));
    }
    
    list($ip, $port) = $parts;
    
    return json_encode(array(
        "proxy_address" => trim($ip),
        "port" => (int)trim($port),
        "username" => "",
        "password" => ""
    ));
}

function SendRequestWithProxy2($proxy, $target_url, $headers, $PostFields = null) {
    $ch = curl_init();

    curl_setopt($ch, CURLOPT_URL, $target_url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, array_merge($headers, ["User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36"]));
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    
    // Configure Proxy
    if (is_array($proxy) && isset($proxy['proxy_address'])) {
        $proxy_address = $proxy['proxy_address'] . ':' . ($proxy['port'] ?? '');
        curl_setopt($ch, CURLOPT_PROXY, $proxy_address);
        
        if (!empty($proxy['username'])) {
            $proxy_auth = $proxy['username'] . ':' . ($proxy['password'] ?? '');
            curl_setopt($ch, CURLOPT_PROXYUSERPWD, $proxy_auth);
        }
    } else {
        // Log warning if no proxy? Or just proceed? User asked to ENSURE proxy.
        LogToFile("Warning: SendRequestWithProxy2 called without valid proxy.");
    }

    if ($PostFields !== null) {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $PostFields);
    }

    $response = curl_exec($ch);

    if (curl_errno($ch)) {
        $error_msg = curl_error($ch);
        LogToFile("cURL Error: $error_msg\n");
    }

    curl_close($ch);

    return $response;
}



if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['messagetosend'])) {
    // Get tokens and message
    $tokens = explode("\n", trim($_POST['token_input']));
    $messagetosend = htmlspecialchars(trim($_POST['messagetosend']));

    // Clean tokens (remove whitespace and empty lines)
    $tokens = array_filter(array_map('trim', $tokens));

    if (!empty($tokens) && !empty($messagetosend)) {
        // Generate unique job ID
        $job_id = uniqid();
        $job_file = "/tmp/token_spreader_$job_id.json";

        // Save job data
        file_put_contents($job_file, json_encode([
            'tokens' => $tokens,
            'message' => $messagetosend
        ]));

        LogToFile("Created job file: $job_file with " . count($tokens) . " tokens");

        // Trigger background process
        $api_url = "https://udlogger.website/basicauth/api/?accesskey=AOGAEOJGJOAOJIAG&type=spreadtokens&job_file=$job_id";
        $cmd = "curl -s '$api_url' > /dev/null 2>&1 &";
        exec($cmd);

        LogToFile("Triggered background job: $job_id");

        // Return immediately
        dashboard\primary\success("Token spreading job started! Processing " . count($tokens) . " tokens. Check logs for progress.");
    } else {
        dashboard\primary\error("Please enter valid tokens and a message.");
    }
}
?>

<div class="p-4 bg-[#09090d] block sm:flex items-center justify-between lg:mt-1.5">
    <div class="mb-1 w-full bg-[#0f0f17] rounded-xl">
        <div class="mb-4 p-4">
            <?php require '../app/layout/breadcrumb.php'; ?>
            <h1 class="text-xl font-semibold text-white-900 sm:text-2xl ">Token Spreader</h1>
            <br>
            <div class="p-4 flex flex-col">
                <div class="overflow-x-auto">
                    <form method="POST">
                        <!-- Button to open modal -->
                        <button type="button"
                            class="inline-flex text-white bg-blue-700 hover:opacity-60 focus:ring-0 font-medium rounded-lg text-sm px-5 py-2.5 mb-2 transition duration-200"
                            data-modal-toggle="import-key-modal" data-modal-target="import-key-modal">
                            <i class="lni lni-upload mr-2 mt-1"></i>Input Tokens
                        </button>
                        <br>
                    </form>

                    <!-- Modal for multiple token input -->
                    <div id="import-key-modal" tabindex="-1" aria-hidden="true"
                        class="fixed top-0 left-0 right-0 z-50 hidden w-full p-4 overflow-x-hidden overflow-y-auto md:inset-0 h-[calc(100%-1rem)] max-h-full">
                        <div class="relative w-full max-w-md max-h-full">
                            <!-- Modal content -->
                            <div class="relative bg-[#0f0f17] rounded-lg border border-[#1d4ed8] shadow">
                                <div class="px-6 py-6 lg:px-8">
                                    <h3 class="mb-4 text-xl font-medium text-white-900">Input Tokens and Message</h3>
                                    <hr class="h-px mb-4 mt-4 bg-gray-700 border-0">

                                    <!-- Form to submit tokens and message -->
                                    <form class="space-y-6" method="POST" enctype="multipart/form-data">
                                        <!-- Multi-token input field -->
                                        <div class="relative">
                                            <textarea id="token_input" name="token_input"
                                                class="block px-2.5 pb-2.5 pt-4 w-full text-sm text-white bg-transparent rounded-lg border-1 border-gray-700 appearance-none focus:ring-0 peer"
                                                placeholder="Enter tokens (one per line)" autocomplete="on" rows="5"
                                                required></textarea>
                                            <input type="hidden" name="un">
                                            <label for="token_input"
                                                class="absolute text-sm text-gray-400 duration-300 transform -translate-y-4 scale-75 top-2 z-10 origin-[0] bg-[#0f0f17] px-2 peer-focus:px-2 peer-focus:text-blue-600 peer-placeholder-shown:scale-100 peer-placeholder-shown:-translate-y-1/2 peer-placeholder-shown:top-1/2 peer-focus:top-2 peer-focus:scale-75 peer-focus:-translate-y-4 left-1">
                                                Tokens (One per line):</label>
                                        </div>

                                        <!-- Message input field -->
                                        <div class="relative">
                                            <textarea id="messagetosend" name="messagetosend"
                                                class="block px-2.5 pb-2.5 pt-4 w-full text-sm text-white bg-transparent rounded-lg border-1 border-gray-700 appearance-none focus:ring-0 peer"
                                                placeholder="Enter the message to send" autocomplete="on" required></textarea>
                                            <label for="messagetosend"
                                                class="absolute text-sm text-gray-400 duration-300 transform -translate-y-4 scale-75 top-2 z-10 origin-[0] bg-[#0f0f17] px-2 peer-focus:px-2 peer-focus:text-blue-600 peer-placeholder-shown:scale-100 peer-placeholder-shown:-translate-y-1/2 peer-placeholder-shown:top-1/2 peer-focus:top-2 peer-focus:scale-75 peer-focus:-translate-y-4 left-1">
                                                Message to Send:</label>
                                        </div>

                                        <!-- Submit button -->
                                        <button type="submit" name="submitTokens"
                                            class="w-full text-white bg-blue-700 hover:bg-blue-800 focus:ring-4 focus:outline-none focus:ring-blue-300 font-medium rounded-lg text-sm px-5 py-2.5 text-center">
                                            Spread Tokens
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>

