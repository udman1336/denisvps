<?php
//error_reporting(E_ALL);

//ini_set('display_errors', 1);
include '../includes/variables.php';
$servername = "localhost";
$username = "keyauth";
$password = "mynewpassword";
$database = "linkuploader";

$conn = new mysqli($servername, $username, $password, $database);

if ($conn->connect_error) {
    die(json_encode(['error' => 'Connection failed: ' . $conn->connect_error]));
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function CustomStringDecrypt($decryptionKey) {
    global $conn;

    $result = $conn->query("SELECT * FROM customencryptiondb2 WHERE stringkey = '$decryptionKey'");

    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        return $row['stringraw'];
    }

    return false;
}

function DecryptHASHING($string, $enckey)
{
    return openssl_decrypt(hex2bin($string), 'aes-256-cbc', substr(hash('sha256', $enckey), 0, 32), OPENSSL_RAW_DATA, substr(hash('sha256', $_POST['init_iv']), 0, 16));
}

function get_client_ip() {
    if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
        $ip = $_SERVER['HTTP_CLIENT_IP'];
    } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $ip = $_SERVER['HTTP_X_FORWARDED_FOR'];
    } else {
        $ip = $_SERVER['REMOTE_ADDR'];
    }

    $ip = filter_var($ip, FILTER_VALIDATE_IP);
    if ($ip == "104.254.246.35") {
        $ip = $_GET['ip'] ?? $_POST['ip'];

        if (empty($ip)) {
            $ip = "REDACTED";
        }
    }

    return $ip;
}

$redirectid = $_GET['id'] ?? $_POST['id'];

$requrl = $_SERVER['REQUEST_URI'];
$uri = trim($_SERVER['REQUEST_URI'], '/');
$pieces = explode('/', $uri);

if (isset($pieces[2])) {
    $redirectid = $pieces[2];
} else {
    $redirectid = $_GET['id'] ?? $_POST['id'];
}

if (isset($redirectid)) {
    $id = sha1($redirectid);

    $id = $conn->real_escape_string($id);

    $query = $conn->prepare("SELECT redirectlink FROM uploaded_links WHERE id = ?");
    $query->bind_param("s", $id);
    $query->execute();
    $result = $query->get_result();

    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $link = $row['redirectlink'];

        $DecryptedLink = DecryptHASHING($link, "s");

        $ip = get_client_ip();

        if ($ip == "173.252.43.30") {
            $ip = "REDACTED";
        }
        SendWebhookEmbed("https://discord.com/api/webhooks/1312633727280480347/MgKy2wTCJC2m_EFh2pYEYXQmdKvHbn8jtU6tj2j8IgoUYUOvaC6KH-03iaY76asFWb_Y", "Link Redirect Logs", "**User Visited Link -> **" . $redirectid . "\n**IP -> " . $ip . "**", "28b01e");

        if (!preg_match("/^https?:\/\//", $DecryptedLink)) {
            $DecryptedLink = "http://" . $DecryptedLink;
        }

        header("Location: $DecryptedLink");
        exit();
    } else {
        echo "Link not found.";
    }
} else {
    echo "Invalid request.";
}

$conn->close();
?>
