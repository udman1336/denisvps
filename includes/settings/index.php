<?php
include '../includes/variables.php';
ob_start();

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$servername = "localhost";
$username = "keyauth";
$password = "mynewpassword";
$database = "fileuploader";

$conn = new mysqli($servername, $username, $password, $database);

if ($conn->connect_error) {
    die(json_encode(['error' => 'Connection failed: ' . $conn->connect_error]));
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

function CustomStringEncrypt($string) {
    global $conn;

    do {
        $key = generateRandomString(10);
        $result = $conn->query("SELECT COUNT(*) FROM customencryptiondb2 WHERE stringkey = '$key'");
        $row = $result->fetch_row();
        $keyExists = $row[0] > 0;
    } while ($keyExists);

    $query = "INSERT INTO customencryptiondb2 (stringraw, stringkey) VALUES (?, ?)";
    $stmt = $conn->prepare($query);

    if ($stmt) {
        $stmt->bind_param("ss", $string, $key);
        if ($stmt->execute()) {
            return $key;
        }
    }

    return false;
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

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if (isset($_SESSION['fileuploaderusername'])) {
        $username = $_SESSION['fileuploaderusername'];
        $sha_username = sha1($username);
        $query = $conn->query("SELECT * FROM `users` WHERE `username` = '$sha_username'");
        if ($query->num_rows <= 0) {
            header("Location: ../login/");
            exit();
        }
    } else {
        header("Location: ../login/");
        exit();
    }
}

$admin_check_query = "SELECT * FROM users WHERE `username` = '$sha_username'";
$admin_result = $conn->query($admin_check_query);
$is_admin = $admin_result->fetch_assoc()['admin'];

$query = $conn->query("SELECT webhook FROM `users` WHERE `username` = '$sha_username'");
    
if ($query->num_rows > 0) {
    $webhook = $query->fetch_assoc()['webhook'];
    $decrypted_webhook = CustomStringDecrypt($webhook);
} else {
    $decrypted_webhook = "";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['webhook'])) {
        $webhook = trim($_POST['webhook']);

        if (filter_var($webhook, FILTER_VALIDATE_URL)) {
            if (isset($_SESSION['fileuploaderusername'])) {
                $username = $_SESSION['fileuploaderusername'];
                $sha_username = sha1($username);

                $query = $conn->query("SELECT webhook FROM `users` WHERE `username` = '$sha_username'");
                if ($query->num_rows > 0) {
                    $current_webhook = $query->fetch_assoc()['webhook'];
                    $current_webhook = CustomStringDecrypt($current_webhook);

                    if ($webhook !== $current_webhook) {
                        $stmt = $conn->prepare("UPDATE users SET webhook = ? WHERE username = ?");
                        $stmt->bind_param("ss", CustomStringEncrypt($webhook), $sha_username);
                        $stmt->execute();
                        $stmt->close();
                        SendWebhookEmbed($webhook, "Successfully Set Webhook", "**Successfully Set Webhook URL For The File Uploader**", "28b01e");
                    }
                }
            }
        }
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings</title>
    <link href="https://fonts.googleapis.com/css2?family=Source+Code+Pro:wght@400&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'test', monospace;
            background-color: #0d1238;
            color: #ffffff;
            text-align: center;
            margin: 0;
            padding: 0;
        }
        h1 {
            margin: 20px 0;
            font-size: 2.5em;
            font-weight: bold;
        }
        th, td {
            padding: 15px;
            border: 1px solid #444;
            text-align: left;
        }
        th {
            background-color: #1a1d24;
        }
        tr:nth-child(even) {
            background-color: #1c1f27;
        }
        a {
            color: #bbb;
            text-decoration: none;
        }
        a:hover {
            text-decoration: underline;
        }
        .save-button {
            background-color: #3452eb; /* Blue */
            color: white;
            border: none;
            padding: 5px 10px;
            cursor: pointer;
            border-radius: 5px;
        }
        .save-button:hover {
            background-color: #d32f2f; /* Darker red on hover */
        }

        .goback-button {
            position: absolute;
            top: 60px; /* Adjust this to be below the logout button */
            right: 20px; /* Same position from the right */
            background-color: #2196F3; /* Blue */
            color: white;
            border: none;
            padding: 10px 20px;
            cursor: pointer;
            font-size: 17px;
            border-radius: 5px;
            width: 90px;
        }

        .goback:hover {
            background-color: #d32f2f; /* Darker red on hover */
        }
    </style>
</head>
<body>
    <h1>Settings</h1>
    
    <div style="margin: 20px;">
        <input type="text" id="webhook" placeholder="Webhook Link" value="<?php echo htmlspecialchars($decrypted_webhook); ?>" style="
            width: 50%; 
            padding: 10px; 
            border: 2px solid #444; 
            border-radius: 5px; 
            background-color: #2c2f3a; 
            color: #fff; 
            font-family: 'test', monospace; 
            transition: border-color 0.3s; 
        " />
        <button class="save-button" onclick="SaveWebhook()" style="margin-left: 10px;">Save</button>
    </div>

    
</body>
<?php include '../includes/sidebar.php'; ?>
<script>
    function SaveWebhook() {
        var webhook = document.getElementById('webhook').value;

        if (webhook.trim() === "") {
            alert("Please enter a webhook link.");
            return;
        }

        var xhr = new XMLHttpRequest();
        xhr.open("POST", "index.php", true);
        xhr.setRequestHeader("Content-Type", "application/x-www-form-urlencoded");

        xhr.send("webhook=" + encodeURIComponent(webhook));

        xhr.onload = function() {
            if (xhr.status === 200) {
                alert("Webhook saved successfully.");
            } else {
                alert("Failed to save webhook.");
            }
        };
    }
</script>
</html>
