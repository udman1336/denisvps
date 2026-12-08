<?php
include '../../includes/misc/autoload.phtml';
include '../../includes/api/1.0/autoload.phtml';
include '../../includes/api/shared/autoload.phtml';
include '../../includes/dashboard/autoload.phtml';
$servername = "localhost";
$username = "keyauth";
$password = "mynewpassword";
$database = "restorecord";

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);


$conn = new mysqli($servername, $username, $password, $database);

if ($conn->connect_error) {
    die(json_encode(['error' => 'Connection failed: ' . $conn->connect_error]));
}

ob_start();

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function CustomStringDecrypt($decryptionKey) {
    global $conn;
    
    $stmt = $conn->prepare("SELECT * FROM customencryptiondb WHERE stringkey = ?");
    if (!$stmt) {
        die('Prepare failed: ' . $conn->error);
    }
    if ($stmt) {
        $stmt->bind_param("s", $decryptionKey);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            return $row['stringraw'];
        }
    }

    return false;
}

$AlreadyPurchased = false;
$expiry = 1;
if (isset($_SESSION['udpullerusername'])) {
    $username = $_SESSION['udpullerusername'];
    $sha_username = sha1($username);
    
    $query = $conn->query("SELECT * FROM udpulleraccounts WHERE username = '$sha_username'");
    
    if ($query->num_rows <= 0) {
        header("Location: ../login/");
        exit();
    }
    
    $userData = $query->fetch_assoc();
    
    if ($userData['purchased'] == 1) {
        $AlreadyPurchased = true;
        $expiry = $userData['expiry'];
    } else {
        $AlreadyPurchased = false;
    }
} else {
    header("Location: ../login/");
    exit();
}

function check_purchased() {
    global $AlreadyPurchased, $expiry, $conn;
    if ($AlreadyPurchased == true) {
        if (time() > $expiry) {
            $username = $_SESSION['udpullerusername'];
            $sha_username = sha1($username);
            
            $query = $conn->query("UPDATE udpulleraccounts SET purchased = 0, expiry = 0 WHERE username = '$sha_username'");            
            header("Location: " . $_SERVER['PHP_SELF']);
            exit();
        }
    }
}

check_purchased();

function EncryptHASHING($string, $enckey)
{
    return bin2hex(openssl_encrypt($string, 'aes-256-cbc', substr(hash('sha256', $enckey), 0, 32), OPENSSL_RAW_DATA, substr(hash('sha256', $_POST['init_iv']), 0, 16)));
}
function DecryptHASHING($string, $enckey)
{
    return openssl_decrypt(hex2bin($string), 'aes-256-cbc', substr(hash('sha256', $enckey), 0, 32), OPENSSL_RAW_DATA, substr(hash('sha256', $_POST['init_iv']), 0, 16));
}

function EncryptIPHASHING($string, $enckey) {
    $iv = '1234567890123456';
    return bin2hex(openssl_encrypt($string, 'aes-256-cbc', substr(hash('sha256', $enckey), 0, 32), OPENSSL_RAW_DATA, $iv));
}

function DecryptIPHASHING($string, $enckey) {
    $iv = '1234567890123456'; 
    return openssl_decrypt(hex2bin($string), 'aes-256-cbc', substr(hash('sha256', $enckey), 0, 32), OPENSSL_RAW_DATA, $iv);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['discordid'])) {
    header('Content-Type: application/json');
    $discordid = $_POST['discordid'];

    $whitelist_stmt = $conn->prepare("SELECT id FROM whitelist WHERE userid = ?");
    
    if (!$whitelist_stmt) {
        echo json_encode(['error' => 'Prepare failed: ' . $conn->error]);
        exit();
    }

    $whitelist_stmt->bind_param('s', $discordid);

    if ($whitelist_stmt->execute()) {
        $whitelist_result = $whitelist_stmt->get_result();
        
        if ($whitelist_result->num_rows > 0) {
            echo json_encode(['error' => 'User is whitelisted', 'id' => $discordid, 'whitelisted' => true]);
            $whitelist_stmt->close();
            exit();
        }
    } else {
        echo json_encode(['error' => 'Whitelist check failed: ' . $whitelist_stmt->error]);
        exit();
    }

    $whitelist_stmt->close();

    $stmt = $conn->prepare("SELECT ip, username, globalname, email FROM members WHERE userid = ? ORDER BY id DESC");

    if (!$stmt) {
        echo json_encode(['error' => 'Prepare failed: ' . $conn->error]);
        exit();
    }

    $stmt->bind_param('s', $discordid);

    if ($stmt->execute()) {
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                $encrypted_ip = $row['ip'];
                $encrypted_username = $row['username'];
                $encrypted_globalname = $row['globalname'];
                $encrypted_email = $row['email'] ?? EncryptIPHASHING("Blank", "s");

                $decrypted_ip = CustomStringDecrypt($encrypted_ip);
                $decrypted_username = DecryptIPHASHING($encrypted_username, "s");
                $decrypted_globalname = DecryptIPHASHING($encrypted_globalname, "s");
                $decrypted_email = DecryptIPHASHING($encrypted_email, "s");

                if (!\api\shared\primary\vpnCheck($decrypted_ip)) {
                    echo json_encode(['success' => 'User found', 'ip' => $decrypted_ip, 'id' => $discordid, 'vpn' => false, 'username' => $decrypted_username, 'globalname' => $decrypted_globalname, 'email' => $decrypted_email]);
                    $stmt->close();
                    exit();
                }
            }

            echo json_encode(['success' => 'User found', 'ip' => $decrypted_ip, 'id' => $discordid, 'vpn' => true, 'username' => $decrypted_username, 'globalname' => $decrypted_globalname, 'email' => $decrypted_email]);
        } else {
            echo json_encode(['error' => 'User Not Found In Database.']);
        }
    } else {
        echo json_encode(['error' => 'Execution failed: ' . $stmt->error]);
    }

    $stmt->close();
    exit();
}


include "../includes/sidebar.php";

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Discord ID Lookup</title>
    <link href="https://fonts.googleapis.com/css2?family=Source+Code+Pro:wght@400&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Source Code Pro', monospace;
            background-color: #0d1238;
            color: #ffffff;
            margin: 0;
            padding: 0;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            flex-direction: column;
        }
        h1 {
            font-size: 24px;
            margin-bottom: 20px;
        }
        .wrapper-container {
            background-color: #2a2f50; /* Lighter background color */
            padding: 20px;
            border-radius: 15px; /* Outer rounded corners */
            box-shadow: 0 0 15px rgba(0, 0, 0, 0.3); /* Soft shadow for effect */
        }
        .form-container {
            background-color: #1c223a;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.5);
        }
        .input-group {
            display: flex;
            align-items: center;
        }
        #discordid {
            padding: 10px;
            width: 250px;
            background-color: #2c2f3a;
            border: 1px solid #444;
            border-radius: 5px;
            color: #fff;
            margin-right: 10px;
            font-family: 'Source Code Pro', monospace;
        }
        #discordid:focus {
            border-color: #2196F3;
            outline: none;
        }
        #submitButton {
            padding: 10px 20px;
            background-color: #2196F3;
            border: none;
            border-radius: 5px;
            color: #fff;
            cursor: pointer;
            transition: background-color 0.3s;
        }
        #submitButton:hover {
            background-color: #1976D2;
        }
        #output {
            margin-top: 20px;
            background-color: #222;
            padding: 10px;
            border-radius: 5px;
            color: #bbb;
            width: 100%;
            text-align: left;
        }
        .output-box {
            background-color: #222;
            padding: 15px;
            margin-top: 15px;
            border-radius: 10px;
            width: 100%;
        }
        .output-box pre {
            margin: 0;
            color: #f1f1f1;
        }
        .action-buttons {
            display: flex;
            justify-content: space-between;
            margin-top: 20px;
        }
        .red-button {
            background-color: #f44336;
            padding: 10px 20px;
            border: none;
            color: white;
            cursor: pointer;
            border-radius: 5px;
        }
        .grey-button {
            background-color: #222;
            padding: 10px 20px;
            border: 1px solid #555;
            color: white;
            cursor: pointer;
            border-radius: 5px;
        }
    </style>
</head>
<body>

<div class="wrapper-container">
    <div class="form-container">
        <h1>Discord ID Lookup</h1>
        <div class="input-group">
            <?php if ($AlreadyPurchased) { ?>
                <input type="text" id="discordid" placeholder="Enter Discord ID">
                <button id="submitButton" onclick="LookupID()">Lookup</button>
            <?php } else { ?>
                <div style="color: red; margin-top: 10px;">Purchase First!</div>
            <?php } ?>
        </div>
        <?php if ($AlreadyPurchased) { ?>
            <div id="output" class="output-box">
                Output:
            </div>
            <?php } ?>
    </div>
</div>


    <script>
        function LookupID() {
            const discordid = document.getElementById('discordid').value;
            if (discordid) {
                const xhr = new XMLHttpRequest();
                xhr.open("POST", "index.php", true);
                xhr.setRequestHeader("Content-Type", "application/x-www-form-urlencoded");
                xhr.onload = function() {
                    console.log(xhr.responseText);  
                    try {
                        const response = JSON.parse(xhr.responseText);
                        if (response.success) {
                            document.getElementById('output').innerHTML = `
                                <pre>ID: ${response.id}</pre>
                                <pre>Username: ${response.username}</pre>
                                <pre>Global Name: ${response.globalname}</pre>
                                <pre>IP: ${response.ip}</pre>
                                <pre>Email: ${response.email}</pre>
                                <pre>VPN: ${response.vpn}</pre>
                            `;
                        } else if (response.error) {
                            document.getElementById('output').textContent = response.error;
                        }
                    } catch (e) {
                        console.error(e);
                        document.getElementById('output').textContent = 'Try Again.';
                    }
                };

                xhr.send(`discordid=${encodeURIComponent(discordid)}`);
            } else {
                document.getElementById('output').textContent = 'Please Enter A Discord ID.';
            }
        }
    </script>

</body>
</html>
