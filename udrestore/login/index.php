<?php
include '../includes/connection.php';
include '../includes/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (isset($_SESSION['udrestoreaccountloggedinusername']))
{
    header("Location: ../dashboard/server/settings/");
    exit();
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
<title>UdRestore - Login</title>
    
    <link rel="icon" type="image/png" sizes="300x250" href="https://udmanservices.online/fileuploader/uploads/udman1337/sDOV0o66MR_45fc047a4d037ea0e090b341a46ff4e9.jpg">
    <meta name="theme-color" content="#24292e"/>
    <meta name="description" content="Backup Discord members and add them to new server in the event of a server raid or deletion."/>
    <meta name="og:image" content="https://udmanservices.online/fileuploader/uploads/udman1337/sDOV0o66MR_45fc047a4d037ea0e090b341a46ff4e9.jpg"/>
    
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- External Stylesheets -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/notyf@3/notyf.min.css">
    <link rel="stylesheet" type="text/css" href="https://cdn.keyauth.uk/auth/css/util.css">
    <link rel="stylesheet" type="text/css" href="https://cdn.keyauth.uk/auth/css/main.css">
</head>
<style>
        body {
            background-color: rgb(36, 41, 46) !important;
            font-family: 'Roboto', sans-serif !important;
        }

        h1, h2, h3, h4, h5, h6 {
            color: #fff !important;
        }

        p, span, small {
            color: #eaeaea !important;
        }

        #box {
            width: 400px !important;
            margin: 0 auto !important;
            margin-top: 100px !important;
            border: 2px solid rgb(24, 26, 31) !important;
            border-radius: 10px !important;
            text-align: center !important;
            padding: 20px !important;
            background-color: rgb(49, 54, 63) !important;
            box-shadow: 0px 4px 15px rgba(0, 0, 0, 0.2) !important;
        }

        input[type="text"], input[type="password"], input[name="twofactor"] {
            width: 100% !important;
            padding: 10px 15px !important;
            margin: 10px 0 !important;
            box-sizing: border-box !important;
            background-color: rgb(24, 26, 31) !important;
            color: #eaeaea !important;
            border: 1px solid #555 !important;
            border-radius: 5px !important;
            transition: border-color 0.3s ease !important;
        }

        input[type="text"]:focus, input[type="password"]:focus, input[name="twofactor"]:focus {
            outline: none !important;
            border-color: #24292e !important;
        }

        button.login100-form-btn {
            background-color: #24292e !important;
            border: none !important;
            padding: 12px 20px !important;
            text-align: center !important;
            font-size: 16px !important;
            color: #fff !important;
            border-radius: 5px !important;
            cursor: pointer !important;
            transition: background-color 0.3s ease !important;
            width: 100% !important;
        }

        button.login100-form-btn:hover {
            background-color: #41c841 !important;
        }

        a.txt1 {
            color: #52ef52 !important;
            text-decoration: none !important;
            transition: color 0.3s ease !important;
        }

        a.txt1:hover {
            color: #41c841 !important;
        }

        #server_pic {
            display: block !important;
            border-radius: 50% !important;
            margin: 10px auto !important;
            width: 200px !important;
            border: 2px solid rgb(24, 26, 31) !important;
        }

        hr {
            margin: 20px !important;
            background-color: #eaeaea !important;
        }
    </style>
<body>
	<div class="limiter">
		<div class="container-login100">
			<div class="wrap-login100 p-t-50 p-b-90">
				<form class="login100-form validate-form flex-sb flex-w" method="post">
					<span class="login100-form-title p-b-51">
						Login
					</span>

					
					<div class="wrap-input100 validate-input m-b-16">
						<input class="input100" type="text" name="username" placeholder="Username" required>
						<span class="focus-input100"></span>
					</div>
					
					
					<div class="wrap-input100 validate-input m-b-16">
						<input class="input100" type="password" name="password" placeholder="Password" required>
						<span class="focus-input100"></span>
					</div>

                    <div class="wrap-input100 validate-input m-b-16">
						<input class="input100" name="twofactor" placeholder="Two Factor Code (if applicable)">
						<span class="focus-input100"></span>
					</div>
					
					<input type="hidden" name="recaptcha_response" id="recaptchaResponse">
					
					<div class="flex-sb-m w-full p-t-3 p-b-24">
						<div>
							<a href="../register/" class="txt1">
								Register
							</a>
						</div>

						<div>
							<a href="../forgot/" class="txt1">
								Forgot?
							</a>
						</div>
					</div>

					<div class="container-login100-form-btn m-t-17">
						<button name="login" class="login100-form-btn">
							Login
						</button>
					</div>

				</form>
			</div>
		</div>
	</div>
	
<script src="https://cdn.jsdelivr.net/npm/notyf@3/notyf.min.js"></script>

    <?php
if (isset($_POST['login']))
{
    $username = sanitize($_POST['username']);
    $password = sanitize($_POST['password']);

    ($result = mysqli_query($link, "SELECT * FROM `users` WHERE `username` = '$username'")) or die(mysqli_error($link));

    if (mysqli_num_rows($result) == 0)
    {
        error("Account doesn\'t exist!");
        return;
    }
    while ($row = mysqli_fetch_array($result))
    {
        $pass = $row['password'];
        $email = $row['email'];
        $role = $row['role'];
        $ultra = $row['ultra'];
        $banned = $row['banned'];

        $twofactor_optional = $row['twofactor'];
        $google_Code = $row['googleAuthCode'];
    }

    if (!is_null($banned))
    {
        error("Banned: Reason: " . sanitize($banned));
        return;
    }

    if (!password_verify($password, $pass))
    {
        error("Password is invalid!");
        return;
    }

    if ($twofactor_optional)
    {
        $twofactor = sanitize($_POST['twofactor']);
        if (empty($twofactor))
        {
            error("Two factor field needed for this acccount!");
            return;
        }

        require_once '../auth/GoogleAuthenticator.php';
        $gauth = new GoogleAuthenticator();
        $checkResult = $gauth->verifyCode($google_Code, $twofactor, 2);

        if (!$checkResult)
        {
            error("2FA code Invalid!");
            return;
        }
    }
	
	// webhook start
	$timestamp = date("c", strtotime("now"));
	
	$json_data = json_encode([
	// Message
	"content" => "{$username} has logged in with ip `" . get_client_ip() . "`",
	
	// Username
	"username" => "UdRestore Logs",
	
	], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
	
	$ch = curl_init($Logs);
	curl_setopt($ch, CURLOPT_HTTPHEADER, array(
		'Content-type: application/json'
	));
	curl_setopt($ch, CURLOPT_POST, 1);
	curl_setopt($ch, CURLOPT_POSTFIELDS, $json_data);
	curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1);
	curl_setopt($ch, CURLOPT_HEADER, 0);
	
	curl_exec($ch);
	curl_close($ch);
	// webhook end

    $_SESSION['udrestoreaccountloggedinusername'] = $username;
    $_SESSION['email'] = $email;
    $_SESSION['role'] = $role;
    $_SESSION['ultra'] = $ultra;

    echo "<meta http-equiv='Refresh' Content='0; url=../dashboard/server/settings/'>";
}
?>
</body>
</html>