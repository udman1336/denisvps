<?php
include '../../includes/misc/autoload.phtml';
include '../../includes/api/1.0/autoload.phtml';
include '../../includes/api/shared/autoload.phtml';
include '../../includes/dashboard/autoload.phtml';
$servername = "localhost";
$username = "keyauth";
$password = "mynewpassword";
$database = "linkuploader";

$conn = new mysqli($servername, $username, $password, $database);

if ($conn->connect_error) {
    die(json_encode(['error' => 'Connection failed: ' . $conn->connect_error]));
}

ob_start();

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function CustomStringEncrypt($string) {
    global $conn;

    do {
        $key = misc\etc\generateRandomString(10);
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

if (isset($_SESSION['linkuploaderusername'])) {
    $username = $_SESSION['linkuploaderusername'];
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

function EncryptHASHING($string, $enckey)
{
    return bin2hex(openssl_encrypt($string, 'aes-256-cbc', substr(hash('sha256', $enckey), 0, 32), OPENSSL_RAW_DATA, substr(hash('sha256', $_POST['init_iv']), 0, 16)));
}
function DecryptHASHING($string, $enckey)
{
    return openssl_decrypt(hex2bin($string), 'aes-256-cbc', substr(hash('sha256', $enckey), 0, 32), OPENSSL_RAW_DATA, substr(hash('sha256', $_POST['init_iv']), 0, 16));
}

function SendData($link, $username)
{
    $url = 'https://udmanservices.online/publicapi/api/webhookprotector.php';
    $authHeader = 'Authorization: XjLskaMUMyb8Xr5dBIVSoN2AdmXaz4';

    $ch = curl_init($url);

    $json_data = json_encode([
        "username" => "Neuternal Link Uploader Logs",
        "embeds" => [
            [
                "description" => "Link Uploaded: [Click Me]($link)",
                "color" => hexdec("#0d1238"),
            ]
        ]
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [$authHeader]);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $json_data);

    $response = curl_exec($ch);

    curl_close($ch);
}

function generateUniqueId($table) {
    global $conn;
    do {
        $uniqueId = misc\etc\generateRandomString(5);
        $result = $conn->query("SELECT COUNT(*) FROM $table WHERE id = '$uniqueId'");
        $row = $result->fetch_row();
        $idExists = $row[0] > 0;
    } while ($idExists);

    return $uniqueId;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['link'])) {
    header('Content-Type: application/json');

    $redirectlink = EncryptHASHING($_POST['link'], "s");

    if ($linkExists > 0) {
        echo json_encode(['error' => 'This link already exists.']);
    } else {
        do {
            $id = misc\etc\generateRandomString(5);
            $stmt = $conn->prepare("SELECT COUNT(*) FROM uploaded_links WHERE id = ?");
            $stmt->bind_param("s", $id);
            $stmt->execute();
            $stmt->bind_result($idExists);
            $stmt->fetch();
            $stmt->close();
        } while ($idExists > 0);

        $sha_username = sha1($_SESSION['linkuploaderusername']);
        $creation_time = time();
        $stmt = $conn->prepare("INSERT INTO uploaded_links (link, uploadeduser, creation_time, id, redirectlink) VALUES (?, ?, ?, ?, ?)");
        $protocol = isset($_SERVER['HTTPS']) ? "https://" : "http://";
        $host = $_SERVER['HTTP_HOST'];
        $link = $protocol . $host . '/linkuploader/redirect/?id=' . $id;
        $stmt->bind_param("ssiss", $link, $sha_username, $creation_time, sha1($id), $redirectlink);
        
        if ($stmt->execute()) {
            echo json_encode(['success' => 'Link uploaded successfully!', 'link' => $link]);
        } else {
            echo json_encode(['error' => 'Failed to upload link.']);
        }
        $stmt->close();
    }
    exit();
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta property="og:title" content="Neuternal Link Uploader - Private Link Hosting">
    <meta property="og:description" content="Upload your links anonymously and privately. Free and easy to use!">
    <meta property="og:type" content="website">
    <title>Neuternal Link Uploader - Private Link Hosting</title>
    <link href="https://fonts.googleapis.com/css2?family=Source+Code+Pro:wght@400&display=swap" rel="stylesheet">
    <style>
        .logout-button {
            position: absolute;
            top: 20px;
            right: 20px;
            background-color: #f44336; /* Red */
            color: white;
            border: none;
            padding: 10px 20px;
            cursor: pointer;
            font-size: 16px;
            border-radius: 5px;
        }

        .logout-button:hover {
            background-color: #d32f2f; /* Darker red on hover */
        }

        .allfiles-button {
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

        .allfiles:hover {
            background-color: #d32f2f; /* Darker red on hover */
        }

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
        .drop-area {
            border: 2px dashed #3e3e3e;
            border-radius: 5px;
            padding: 40px;
            margin: 20px auto;
            cursor: pointer;
            transition: border-color 0.3s;
            width: 80%;
            max-width: 600px;
        }
        .drop-area.hover {
            border-color: #ffffff;
        }
        #output {
            margin-top: 20px;
        }
        #progress-container {
            background-color: #3e3e3e;
            border-radius: 5px;
            margin: 20px auto;
            width: 80%;
            max-width: 600px;
            height: 20px;
            overflow: hidden;
        }
        #progress-bar {
            height: 100%;
            width: 0;
            background-color: #4caf50;
            transition: width 0.4s;
        }
        footer {
            margin-top: 40px;
            font-size: 14px;
            color: #bbb;
        }
        .api-example {
            background-color: #0d1238; /* Darker background */
            border: 1px solid #444; /* Subtle border */
            padding: 15px;
            border-radius: 5px;
            margin: 20px auto;
            width: 90%; /* Adjust width as needed */
            max-width: 600px; /* Max width for larger screens */
            color: #ffffff; /* White text */
            font-family: 'test', monospace; /* Consistent font */
            overflow-wrap: break-word; /* Handle long text */
        }

        .api-example h2 {
            margin: 0 0 10px;
            font-size: 18px; /* Adjust as needed */
        }

        .api-example code {
            background-color: #2c2f3a; /* Different shade for code */
            padding: 5px 10px;
            border-radius: 3px;
        }
    </style>
</head>
<body>
<h1>Neuternal Link Uploader</h1>
<?php echo $_SESSION['linkuploaderusername']; ?>
<p>Private Link Hosting</p>
<div style="margin: 20px; text-align: center;">
    <input type="text" id="linkInput" placeholder="Enter Your Link..." style="
        width: 50%; 
        padding: 10px; 
        border: 2px solid #444; 
        border-radius: 5px; 
        background-color: #2c2f3a; 
        color: #fff; 
        font-family: 'test', monospace; 
        transition: border-color 0.3s; 
        outline: none;
    " onfocus="this.style.borderColor='#2196F3';" onblur="this.style.borderColor='#444';">
    
    <button id="submitButton" style="
        padding: 10px 20px; 
        background-color: #2196F3; 
        color: white; 
        border: none; 
        border-radius: 5px; 
        cursor: pointer; 
        font-size: 16px; 
        margin-left: 10px;
        transition: background-color 0.3s;
    " onclick="submitLink()">
        Submit
    </button>
    
    <p id="output" style="margin-top: 20px; color: #bbb;"></p>
</div>

<script>
function submitLink() {
    const link = document.getElementById('linkInput').value;
    if (link) {
        const xhr = new XMLHttpRequest();
        xhr.open("POST", "index.php", true);
        xhr.setRequestHeader("Content-Type", "application/x-www-form-urlencoded");
        xhr.onload = function() {
            try {
                const response = JSON.parse(xhr.responseText);
                if (response.success) {
                    document.getElementById('output').innerHTML = `File uploaded successfully! Here is your file link: <a href="${response.link}" target="_blank" style="color: #bbb;">${response.link}</a>`;
                } else if (response.error) {
                    document.getElementById('output').textContent = response.error;
                }
            } catch (e) {
                document.getElementById('output').textContent = 'Try Again.';
            }
        };
        xhr.send(`link=${encodeURIComponent(link)}`);
    } else {
        document.getElementById('output').textContent = 'Please enter a valid link.';
    }
}


</script>

<footer>
<p>To report abuse, please contact us at <a href="mailto:reportabuse@udmanservices.online" style="color: #bbb;">reportabuse@udmanservices.online</a>. We check abuse reports very fast, make sure to provide the link name and tell us why you are reporting it!.</p>
</footer>


</body>
<?php include '../includes/sidebar.php'; ?>
</html>
