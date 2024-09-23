<?php
include '../../includes/misc/autoload.phtml';
include '../../includes/api/1.0/autoload.phtml';
include '../../includes/api/shared/autoload.phtml';
include '../../includes/dashboard/autoload.phtml';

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

$headers = apache_request_headers();
$auth_key = isset($headers['Authorization']) ? $headers['Authorization'] : '';
$auth_key_requests = $_GET['key'] ?? $_POST['key'];
if (isset($auth_key_requests)) {
    $auth_key = $auth_key_requests;
}
$auth_key_hashed = sha1($auth_key);

$webhook_url = "";

$ProtectedWebhooksQuery = $conn->query("SELECT * FROM protectedwebhooks");

if ($ProtectedWebhooksQuery) {
    $WebhookFound = false;

    while ($row = mysqli_fetch_array($ProtectedWebhooksQuery)) {

        if ($auth_key_hashed === $row['key']) {
            $WebhookFound = true;

            $webhook_url = DecryptHASHING($row['webhook'], "webhookrawdata");

            break;
        }
    }

    if (!$WebhookFound) {
        http_response_code(403);
        die(json_encode(['error' => 'Unauthorized']));
        exit();
    }
} else {
    echo "Failed to execute query.";
}

$content = file_get_contents('php://input');

$payload = json_decode($content, true);

$proxy = json_decode(api\shared\primary\GetProxy(), true);

$proxy_address = $proxy['proxy_address'] . ':' . $proxy['port'];
$proxy_auth = $proxy['username'] . ':' . $proxy['password'];


$ch = curl_init($webhook_url);

curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
curl_setopt($ch, CURLOPT_HTTPHEADER, array(
    'Content-Type: application/json'
));
curl_setopt($ch, CURLOPT_PROXY, $proxy_address); // Set proxy address and port
curl_setopt($ch, CURLOPT_PROXYUSERPWD, $proxy_auth); // Set proxy authentication

curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

$response = curl_exec($ch);

if (curl_errno($ch)) {
    $error_msg = curl_error($ch);
    echo json_encode(['error' => $error_msg]);
    curl_close($ch);
    exit();
}

curl_close($ch);

die($response);
?>
