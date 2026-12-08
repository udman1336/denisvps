<?php
include '../../../includes/misc/autoload.phtml';
include '../../../includes/api/1.0/autoload.phtml';
include '../../../includes/api/shared/autoload.phtml';
include '../../../includes/dashboard/autoload.phtml';
include '../../includes/variables.php';
$servername = "localhost";
$username = "keyauth";
$password = "mynewpassword";
$database = "autobio";

//error_reporting(E_ALL);
//ini_set('display_errors', 1);


$conn = new mysqli($servername, $username, $password, $database);

if ($conn->connect_error) {
    die(json_encode(['error' => 'Connection failed: ' . $conn->connect_error]));
}

ob_start();

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (isset($_SESSION['autobiousername'])) {
    $username = $_SESSION['autobiousername'];
    $sha_username = sha1($username);

    $query = $conn->query("SELECT * FROM `users` WHERE `username` = '$sha_username'");
    if ($query->num_rows <= 0) {
        header("Location: ../../logout.php");
        exit();
    } else {
        $query = $conn->query("SELECT * FROM `bios` WHERE `name` = '$username'");
        if ($query->num_rows <= 0) {
            $bio = "";
        } else {
            $bioData = $query->fetch_assoc();
            $bio = DecryptHASHING($bioData['bio'], "s") ?? "";
            $musictrack = DecryptHASHING($bioData['musictrack'], "s") ?? "";
            $bioId = $bioData['id'];
            $bioPfp = DecryptHASHING($bioData['pfp'], "s") ?? "";
            $background = DecryptHASHING($bioData['background'], "s") ?? "";
            $currentHost = $_SERVER['HTTP_HOST'];
        
            $autobioLink = "https://$currentHost/autobio/" . urlencode($username);
        }
    }
} else {
    header("Location: ../../login/");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    
    $newBio = EncryptHASHING($_POST['bio'], "s");
    $newPfp = isset($_POST['pfp']) ? EncryptHASHING($_POST['pfp'], "s") : "";
    $newMusictrack = isset($_POST['musictrack']) ? EncryptHASHING($_POST['musictrack'], "s") : "";
    $newBackground = isset($_POST['background']) ? EncryptHASHING($_POST['background'], "s") : "";

    $stmt = $conn->prepare("UPDATE bios SET bio = ?, pfp = ?, musictrack = ?, background = ? WHERE id = ?");
    $stmt->bind_param("sssss", $newBio, $newPfp, $newMusictrack, $newBackground, $bioId);
    
    ob_clean();
    if ($stmt->execute()) {
        echo json_encode(['success' => 'Bio updated successfully!']);
    } else {
        echo json_encode(['error' => 'Failed to update bio.']);
    }
    $stmt->close();
    exit();
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta property="og:title" content="BeyondTheBio - Good Free Autobio">
    <meta property="og:description" content="Upload your links anonymously and privately. Free and easy to use!">
    <meta property="og:type" content="website">
    <title>BeyondTheBio - Good Free Autobio</title>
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
        .bio-input {
            width: 50%;
            padding: 10px;
            border: 2px solid #444;
            border-radius: 5px;
            background-color: #2c2f3a;
            color: #fff;
            font-family: 'test', monospace;
            outline: none;
            margin-bottom: 10px;
            font-family: 'test', monospace;
            outline: none;
            resize: none;
        }
        .submit-button {
            padding: 10px 20px;
            background-color: #2196F3;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            margin-left: 10px;
            transition: background-color 0.3s;
        }
        .submit-button:hover {
            background-color: #1e88e5; /* Darker blue on hover */
        }
        #output {
            margin-top: 20px;
            color: #bbb;
        }
    </style>
</head>
<body>
<h1>BeyondTheBio</h1>
<p>Update Your Bio</p>
<p id="autobioLink">
    <a href="<?php echo htmlspecialchars($autobioLink); ?>" style="color: #2196F3; text-decoration: none;" target="_blank">
        Your Autobio Link
    </a>
</p>
<div class="container">
    <div class="bio-section">
        <textarea class="bio-input" id="bioInput" placeholder="Enter your bio..."><?php echo htmlspecialchars($bio); ?></textarea>
        <textarea class="bio-input" id="pfpInput" placeholder="Enter Profile Picture Link"><?php echo htmlspecialchars($bioPfp); ?></textarea>
        <textarea class="bio-input" id="backgroundInput" placeholder="Enter Background Picture Link"><?php echo htmlspecialchars($background); ?></textarea>
        <textarea class="bio-input" id="musictrackInput" placeholder="Music Track (Optional)"><?php echo htmlspecialchars($musictrack); ?></textarea>

        <p id="output"></p>
    </div>
    <button class="submit-button" id="submitButton" onclick="SubmitBio()">Submit</button>
</div>

<script>
function SubmitBio() {
    const bio = document.getElementById('bioInput').value;
    const pfp = document.getElementById('pfpInput').value;
    const background = document.getElementById('backgroundInput').value;
    const musictrack = document.getElementById('musictrackInput').value;

    const xhr = new XMLHttpRequest();
    xhr.open("POST", "index.php", true);
    xhr.setRequestHeader("Content-Type", "application/x-www-form-urlencoded");
    xhr.onload = function() {
        console.log(xhr.responseText);
        try {
            const response = JSON.parse(xhr.responseText);
            if (response.success) {
                document.getElementById('output').textContent = response.success;
            } else if (response.error) {
                document.getElementById('output').textContent = response.error;
            }
        } catch (e) {
            document.getElementById('output').textContent = 'Try Again.';
        }
    };
    xhr.send(`bio=${encodeURIComponent(bio)}&pfp=${encodeURIComponent(pfp)}&musictrack=${encodeURIComponent(musictrack)}&background=${encodeURIComponent(background)}`);
}

</script>

<?php include '../../includes/sidebar.php'; ?>
</body>
</html>
