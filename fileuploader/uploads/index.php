<?php
error_reporting(E_ALL & ~E_WARNING);
ini_set('display_errors', 0);


include "../includes/variables.php";
$servername = "localhost";
$username = "keyauth";
$password = "mynewpassword";
$database = "fileuploader";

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

$directory = $_GET['directory'] ?? $_POST['directory'];
$filename = $_GET['filename'] ?? $_POST['filename'];

$requrl = $_SERVER['REQUEST_URI'];
$uri = trim($_SERVER['REQUEST_URI'], '/');
$pieces = explode('/', $uri);

if (isset($pieces[2]) && isset($pieces[3])) {
    $directory = $pieces[2];
    $filename = $pieces[3];
} else {
    $directory = $_GET['directory'] ?? $_POST['directory'];
    $filename = $_GET['filename'] ?? $_POST['filename'];
}

if (isset($directory) && isset($filename)) {
    $directory = $conn->real_escape_string($directory);
    $filename = $conn->real_escape_string($filename);
    $sha_username = sha1($directory);
    $query = $conn->prepare("SELECT * FROM `users` WHERE username = ?");
    $query->bind_param("s", $sha_username);
    $query->execute();
    $result = $query->get_result();
    $row = $result->fetch_assoc();
    $encryptedwebhook = $row['webhook'];
    $webhook = CustomStringDecrypt($encryptedwebhook);

    $query = $conn->prepare("SELECT * FROM uploaded_files WHERE directory = SHA1(?) AND filename = SHA1(?)");
    $query->bind_param("ss", $directory, $filename);
    $query->execute();
    $result = $query->get_result();

    if ($result->num_rows > 0) {
        ini_set('memory_limit', '-1');
        $row = $result->fetch_assoc();
        $fileId = $row['id'];
        $contentKey = $row['contents'];

        $decryptedContent = DecryptHASHING(CustomStringDecrypt($contentKey), "s");
        $encryptedIP = hash('sha256', $_SERVER['REMOTE_ADDR']);

        $conn->query("INSERT INTO file_views (file_id, encrypted_ip) VALUES ($fileId, '$encryptedIP')");
        $conn->query("UPDATE uploaded_files SET views = views + 1 WHERE id = $fileId");
        
        if ($decryptedContent !== false) {
            $underscorePos = strpos($filename, '_');
            if ($underscorePos !== false) {
                $filename = substr($filename, $underscorePos + 1);
            }

            $ip = get_client_ip();

            if ($ip == "173.252.43.30") {
                $ip = "REDACTED";
            }

            if (isset($webhook)) {
                SendWebhookEmbed($webhook, "File Download Logs", "**User Downloaded File -> **" . $filename . "\n**IP -> " . $ip . "**", "28b01e");
            }
            $FileExtension = pathinfo($filename, PATHINFO_EXTENSION);

            if (in_array(strtolower($FileExtension), ['jpg', 'jpeg', 'png', 'gif', 'bmp', 'webp', 'mp3'])) {
                header('Content-Type: ' . mime_content_type($filename));
                header('Content-Disposition: inline; filename="' . basename($filename) . '"');
                header('Cache-Control: must-revalidate');
                header('Pragma: public');
                header('Expires: 0');
                
                echo $decryptedContent;
            } else {
                header('Content-Type: application/octet-stream');
                header('Content-Disposition: attachment; filename="' . basename($filename) . '"');
                header('Content-Length: ' . strlen($decryptedContent));
                header('Cache-Control: must-revalidate');
                header('Pragma: public');
                header('Expires: 0');
                
                echo $decryptedContent;
            }
            exit();
        } else {
            echo "Failed to decrypt the file content.";
        }
    } else {
        echo "File not found., FileName -> " . $filename . ", Directory -> " . $directory;
    }
}

$conn->close();
?>
