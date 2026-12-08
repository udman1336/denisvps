<?php

header("Access-Control-Allow-Origin: *"); // allow browser applications to request API
header('Content-Type: charset=utf-8');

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

$servername = "localhost";
$username = "keyauth";
$password = "mynewpassword";
$database = "main";

$conn = new mysqli($servername, $username, $password, $database);

if ($conn->connect_error) {
    die(json_encode(['error' => 'Connection failed: ' . $conn->connect_error]));
}

function EncryptHASHING($string, $enckey)
{
    return bin2hex(openssl_encrypt($string, 'aes-256-cbc', substr(hash('sha256', $enckey), 0, 32), OPENSSL_RAW_DATA, substr(hash('sha256', $_POST['init_iv']), 0, 16)));
}
function DecryptHASHING($string, $enckey)
{
    return openssl_decrypt(hex2bin($string), 'aes-256-cbc', substr(hash('sha256', $enckey), 0, 32), OPENSSL_RAW_DATA, substr(hash('sha256', $_POST['init_iv']), 0, 16));
}

function generateRandomString($length = 10)
{
    $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $charactersLength = strlen($characters);
    $randomString = '';
    for ($i = 0; $i < $length; $i++) 
    {
        $randomString .= $characters[rand(0, $charactersLength - 1)];
    }
    return $randomString;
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

function GetUserTimezone() {
    $ip = get_client_ip();
    $response = file_get_contents("http://ip-api.com/json/{$ip}");
    $data = json_decode($response, true);
    return isset($data['timezone']) ? $data['timezone'] : 'UTC'; // Default to UTC if not available
}

date_default_timezone_set(GetUserTimezone());

function FormatTimestamp($timestamp) {
    return date('Y-m-d \@ g:i A', $timestamp);
}

$type = $_GET['type'] ?? $_POST['type'];

switch ($type)
{
    case 'getip':
        die(get_client_ip());
        break;
    case 'addwebhooktowebhookprotector':
        header('Content-Type: application/json; charset=utf-8');
        $webhook = EncryptHASHING($_GET['webhook'] ?? '', "webhookrawdata");

        do {
            $key = generateRandomString(30);
            $hashedkey = sha1($key);
            $result = $conn->query("SELECT COUNT(*) FROM `protectedwebhooks` WHERE `key` = '$hashedkey'");
            $row = $result->fetch_row();
            $keyExists = $row[0] > 0;
        } while ($keyExists);

        if ($conn->query("INSERT INTO `protectedwebhooks` (`key`, `webhook`) VALUES ('$hashedkey', '$webhook')") === TRUE) {
            die(json_encode(array(
                "success" => true,
                "message" => "Webhook Successfully Added To Database",
                "key" => $hashedkey
            )));
        } else {
            die(json_encode(array(
                "success" => false,
                "message" => "Error Adding Webhook To Database: " . $conn->error
            )));
        }
        break;
    case 'getrvnaddress':
        die("RFqCSEhQQzmfquhbesqW7yetGcxFDqTtCM");
        break;
    case 'getltcaddress':
        die("LVWQQeHDqUvcpuonJ2YXtYNZ8JhCop3kWg");
        break;
    case 'formatunixtime':
        $unixtime = $_GET['unixtime'] ?? $_POST['unixtime'];
        die(FormatTimestamp($unixtime));
        break;
}


?>