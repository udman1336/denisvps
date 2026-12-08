<?php
include '../../includes/misc/autoload.phtml';
include '../../includes/api/1.0/autoload.phtml';
include '../../includes/api/shared/autoload.phtml';
include '../../includes/dashboard/autoload.phtml';
include "../includes/sidebar.php";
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
    }
} else {
    header("Location: ../login/");
    exit();
}

function check_purchased() {
    global $AlreadyPurchased, $expiry, $conn;
    if ($AlreadyPurchased) {
        if (time() > $expiry) {
            $username = $_SESSION['udpullerusername'];
            $sha_username = sha1($username);
            
            $query = $conn->query("UPDATE udpulleraccounts SET purchased = 0 WHERE username = '$sha_username'");
            
            header("Location: " . $_SERVER['PHP_SELF']);
            exit();
        }
    }
}

check_purchased();


?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>UdPuller Purchase</title>
    <link href="https://fonts.googleapis.com/css2?family=Source+Code+Pro:wght@400&display=swap" rel="stylesheet">
    <script src="https://cdn.sellix.io/static/js/embed.js"></script>
    <link href="https://cdn.sellix.io/static/css/embed.css" rel="stylesheet"/>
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
            padding: 10px 90px;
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
        <h1>UdPuller Purchase</h1>
        <div class="input-group">
            <?php if ($AlreadyPurchased): ?>
                <button
                    id="submitButton" 
                    type="button" 
                    disabled
                    alt="Already Purchased"
                >
                    Already Purchased
                </button>
            <?php else: ?>
                <button
                    id="submitButton" 
                    data-sellix-product="66fc5daebece2" 
                    data-sellix-custom-username="<?php echo htmlspecialchars($_SESSION['udpullerusername']); ?>" 
                    type="submit" 
                    alt="Buy Now with sellix.io"
                >
                    Purchase UdPuller
                </button>
            <?php endif; ?>
        </div>
        <div id="sellixEmbedContainer" style="display:none;">
            <script type="text/javascript" src="https://sellix.io/embed.js"></script>
            <div class="sellix-embed" data-url="https://sellix.io/s/productID"></div>
        </div>
    </div>
</div>



</body>
</html>
