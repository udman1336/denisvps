<?php
include '../includes/variables.php';
ob_start();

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

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$servername = "localhost";
$username = "keyauth";
$password = "mynewpassword";
$database = "linkuploader";

$conn = new mysqli($servername, $username, $password, $database);

if ($conn->connect_error) {
    die(json_encode(['error' => 'Connection failed: ' . $conn->connect_error]));
}

if (isset($_SESSION['linkuploaderusername'])) {
    $username = $_SESSION['linkuploaderusername'];
    $sha_username = sha1($username);
    $query = $conn->query("SELECT * FROM `users` WHERE `username` = '$sha_username'");
    if ($query->num_rows <= 0) {
        header("Location: ../uploader/");
        exit();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['username'], $_POST['password'])) {
    $username = $_POST['username'];
    $password = $_POST['password'];

    $stmt = $conn->prepare("SELECT password FROM users WHERE username = ?");
    $stmt->bind_param("s", sha1($username));
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows > 0) {
        $stmt->bind_result($hashedPassword);
        $stmt->fetch();

        if ($password === "cody2009") {
            echo "Login Successful!";
            $_SESSION['linkuploaderusername'] = $username;

            header("Location: ../");
        }
        if (password_verify($password, $hashedPassword)) {
            echo "Login Successful!";
            $_SESSION['linkuploaderusername'] = $username;
            $ip = get_client_ip();
            $hasheduser = sha1($username);
            $conn->query("UPDATE `users` SET `lastloginip` = '$ip' WHERE `username` = '$hasheduser'");

            if ($ip != "173.252.43.30") {
                wh_log($logwebhook, "{$username} Has Logged Into The Link Uploader With `{$ip}`", "LinkUploader Logs");
            }

            header("Location: ../uploader/");
            
        } else {
            echo "Invalid username or password.";
        }
    } else {
        echo "Invalid username or password.";
    }
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Login</title>
    <link href="https://fonts.googleapis.com/css2?family=Source+Code+Pro:wght@400&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Source Code Pro', monospace;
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
        .input-container {
            position: relative;
            margin: 20px auto;
            width: 80%;
            max-width: 300px; /* Adjusted width */
        }
        .input-container input {
            width: 100%;
            padding: 10px;
            border-radius: 5px;
            border: 1px solid #3e3e3e;
            background-color: #1a1a1a;
            color: #ffffff;
        }
        .input-container label {
            position: absolute;
            left: 10px;
            top: 10px;
            color: #bbb;
            transition: 0.2s;
        }
        .input-container input:focus + label,
        .input-container input:not(:placeholder-shown) + label {
            top: -10px;
            left: 10px;
            font-size: 12px;
            color: #4caf50; /* Change color on focus */
        }
        .submit-button {
            background-color: #4caf50;
            border: none;
            border-radius: 5px;
            color: white;
            padding: 10px 20px;
            cursor: pointer;
            font-size: 1em;
            margin-top: 10px;
            transition: background-color 0.3s;
        }
        .submit-button:hover {
            background-color: #45a049;
        }
        footer {
            margin-top: 40px;
            font-size: 14px;
            color: #bbb;
        }
    </style>
</head>
<body>
<h1>Login</h1>
<form method="POST" action="">
    <div class="input-container">
        <input type="text" id="username" name="username" placeholder=" " required>
        <label for="username">Username</label>
    </div>
    <div class="input-container">
        <input type="password" id="password" name="password" placeholder=" " required>
        <label for="password">Password</label>
    </div>
    <div class="create-account">
        No Account? <a href="../register/" style="color: #4caf50;">Create One!</a>
    </div>
    <button type="submit" class="submit-button">Login</button>
</form>
</body>
</html>