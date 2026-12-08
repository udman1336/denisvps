<?php
require __DIR__ . '/vendor/autoload.php';
session_start();

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

$servername = "localhost";
$username = "keyauth";
$password = "mynewpassword";
$database = "gmailgenerator";

$conn = new mysqli($servername, $username, $password, $database);

if ($conn->connect_error) {
    die(json_encode(['error' => 'Connection failed: ' . $conn->connect_error]));
}

function generateEmailWithDots($baseEmail) {
    $localPart = explode('@', $baseEmail)[0];
    $domain = explode('@', $baseEmail)[1];

    $numDots = rand(1, 3);
    $positions = [];

    while (count($positions) < $numDots) {
        $pos = rand(1, strlen($localPart) - 1);

        if (!in_array($pos, $positions) && 
            $localPart[$pos - 1] !== '.' && 
            $localPart[$pos] !== '.' && 
            (count($positions) === 0 || $pos != $positions[count($positions) - 1] + 1)) {
            $positions[] = $pos;
        }
    }

    rsort($positions);

    foreach ($positions as $pos) {
        $localPart = substr_replace($localPart, '.', $pos, 0);
    }

    return $localPart . '@' . $domain;
}

if (isset($_POST['get_email'])) {
    $email = $_POST['email_address'];

    do {
        $newEmail = generateEmailWithDots($email);

        $stmt = $conn->prepare("SELECT COUNT(*) FROM emails WHERE email = ?");
        $stmt->bind_param("s", $newEmail);
        $stmt->execute();
        $stmt->bind_result($count);
        $stmt->fetch();
        $stmt->close();

        if ($count === 0) {
            $stmt = $conn->prepare("INSERT INTO emails (email) VALUES (?)");
            $stmt->bind_param("s", $newEmail);
            if ($stmt->execute()) {
                echo "<div class='success'>Email generated: <strong>$newEmail</strong></div>";
            } else {
                echo "<div class='error'>Error adding email: " . $stmt->error . "</div>";
            }
            $stmt->close();
            break;
        }
    } while ($count > 0);
}

$conn->close();

$credentialsFile = 'credentials.json';

$client = new Google_Client();
$client->setAuthConfig($credentialsFile);

$client->addScope(Google_Service_Gmail::GMAIL_READONLY);
$client->setAccessType('offline');
$client->setPrompt('consent');

$redirect_uri = 'https://services.udman.xyz/fortnitegmailgenerator/';
$client->setRedirectUri($redirect_uri);

if (isset($_GET['code'])) {
    $token = $client->fetchAccessTokenWithAuthCode($_GET['code']);
    $_SESSION['access_token'] = $token;
    header('Location: ' . filter_var($redirect_uri, FILTER_SANITIZE_URL));
    exit;
}

if (isset($_GET['logout'])) {
    session_destroy();
    header("Refresh");
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fortnite Gmail Generator</title>
    <style>
        body {
            background-color: #0d1238;
            color: #ffffff;
            font-family: monospace;
        }

        .container {
            max-width: 600px;
            margin: 50px auto;
            padding: 20px;
            background-color: #2c2f61;
            border-radius: 8px;
            box-shadow: 0 0 15px rgba(0, 0, 0, 0.3);
            text-align: center;
        }

        h1 {
            color: #4bb3e3;
            margin-bottom: 20px;
        }

        input[type="submit"] {
            background-color: #4bb3e3;
            color: #ffffff;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 1em;
        }

        input[type="submit"]:hover {
            background-color: #3699b9;
        }

        a {
            color: #4bb3e3;
            text-decoration: none;
        }

        .success, .error {
            margin-top: 20px;
            padding: 10px;
            border-radius: 4px;
            font-size: 1.2em;
        }

        .success {
            background-color: #2a8f42;
        }

        .error {
            background-color: #b94a48;
        }

        #verification-codes {
            background-color: #2c2f61;
            padding: 15px;
            border-radius: 8px;
            margin-top: 20px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.2);
        }

        #verification-codes p {
            margin: 0;
            font-size: 1.2em;
            line-height: 1.5em;
        }

        #verification-codes strong {
            color: #4bb3e3;
        }

        #refresh-button, #generate-email-button {
            margin-top: 20px;
            padding: 10px 20px;
            border: none;
            background-color: #4bb3e3;
            color: #ffffff;
            cursor: pointer;
            border-radius: 5px;
            font-size: 1em;
        }

        #refresh-button:hover, #generate-email-button:hover {
            background-color: #3699b9;
        }
    </style>
</head>
<body>

<div class="container">
    <h1>Fortnite Gmail Generator</h1>

    <?php
    if (isset($_SESSION['access_token']) && $_SESSION['access_token']) {
        $client->setAccessToken($_SESSION['access_token']);
        
        if ($client->isAccessTokenExpired()) {
            $client->fetchAccessTokenWithRefreshToken($client->getRefreshToken());
            $_SESSION['access_token'] = $client->getAccessToken();
        }

        // Initialize the Gmail service
        $gmail = new Google_Service_Gmail($client); // Initialize the Gmail service

        // Get the email address of the user
        $emailAddress = $gmail->users->getProfile('me')->getEmailAddress(); // Now this line should work
        echo '<div id="verification-codes">';
        echo '<h3>Last 5 Verification Codes:</h3>';
        echo '<div id="code-output"></div>'; // Placeholder for the codes
        echo '</div>';
        
        echo '<form method="POST" action="">
            <input type="hidden" name="email_address" value="' . htmlspecialchars($emailAddress) . '">
            <input type="submit" id="generate-email-button" name="get_email" value="Generate Random Gmail Address">
        </form>';
    } else {
        $authUrl = $client->createAuthUrl();
        echo "<a href='$authUrl'>Authorize Access to Gmail</a>";
    }

    ?>
    

    <script>
        function fetchGmailMessages() {
            var xhr = new XMLHttpRequest();
            xhr.open('GET', 'fetch_gmail.php', true); // Ensure you have a file called fetch_gmail.php
            xhr.onreadystatechange = function () {
                if (xhr.readyState == 4 && xhr.status == 200) {
                    document.getElementById('code-output').innerHTML = xhr.responseText;
                }
            };
            xhr.send();
        }

        //fetchGmailMessages();

        setInterval(fetchGmailMessages, 10000); // Fetch new messages every 10 seconds
        fetchGmailMessages();
    </script>
</div>

</body>
</html>
