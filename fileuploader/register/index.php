<?php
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

$servername = "localhost";
$username = "keyauth";
$password = "mynewpassword";
$database = "fileuploader";

$conn = new mysqli($servername, $username, $password, $database);

if ($conn->connect_error) {
    die(json_encode(['error' => 'Connection failed: ' . $conn->connect_error]));
}

ob_start();

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['username'], $_POST['password'], $_POST['key'])) {
    $username = $_POST['username'];
    $password = password_hash($_POST['password'], PASSWORD_BCRYPT);
    $key = $_POST['key'];
    $creation_date = time();

    $stmt = $conn->prepare("SELECT * FROM fileuploaderkeys WHERE `key` = ?");
    $stmt->bind_param("s", $key);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $row = $result->fetch_array(MYSQLI_ASSOC);
        if ($row['used'] === "no") {
            $randomstring = generateRandomString(100);
            $stmt = $conn->prepare("INSERT INTO users (username, password, userid, created_at) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("sssi", sha1($username), $password, sha1($randomstring), $creation_date);

            if ($stmt->execute()) {
                $conn->query("UPDATE fileuploaderkeys SET `used` = 'yes' WHERE `key` = '$key'");

                echo "User registered successfully!";
                header("Location: ../login/");
                exit();
            } else {
                echo "Registration failed: " . $stmt->error;
            }
            $stmt->close();
        } else {
            echo "Key Already Used!";
        }
    } else {
        echo "Key Invalid!";
    }
    $stmt->close();
}

?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Register</title>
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
<h1>Register</h1>
<form method="POST" action="">
    <div class="input-container">
        <input type="text" id="username" name="username" placeholder=" " required>
        <label for="username">Username</label>
    </div>
    <div class="input-container">
        <input type="password" id="password" name="password" placeholder=" " required>
        <label for="password">Password</label>
    </div>
    <div class="input-container">
        <input type="key" id="key" name="key" placeholder=" " required>
        <label for="key">Key</label>
    </div>
    <div class="create-account">
        No Key? <a href="https://discord.gg/j5G9mRqrNr" style="color: #4caf50;">Get One!</a>
    </div>
    <div class="create-account">
        Already Have An Account? <a href="../login/" style="color: #4caf50;">Login!</a>
    </div>
    <button type="submit" class="submit-button">Register</button>
</form>
</body>
</html>