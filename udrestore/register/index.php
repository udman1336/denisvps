<?php
include '../includes/connection.php';
include '../includes/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

if (isset($_SESSION['udrestoreaccountloggedinusername']))
{
    header("Location: ../dashboard/server/settings/");
    exit();
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
	<title>UdRestore - Register</title>
	
	<link rel="icon" type="image/png" sizes="300x250" href="https://udmanservices.online/fileuploader/uploads/udman1337/sDOV0o66MR_45fc047a4d037ea0e090b341a46ff4e9.jpg">
	<meta name="theme-color" content="#52ef52"/>
	<meta name="description" content="Backup Discord members and add them to new server in the event of a server raid or deletion."/>
	<meta name="og:image" content="https://udmanservices.online/fileuploader/uploads/udman1337/sDOV0o66MR_45fc047a4d037ea0e090b341a46ff4e9.jpg"/>
	
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/notyf@3/notyf.min.css">
	<link rel="stylesheet" type="text/css" href="https://cdn.keyauth.uk/auth/css/util.css">
	<link rel="stylesheet" type="text/css" href="https://cdn.keyauth.uk/auth/css/main.css">
	<script src="https://www.google.com/recaptcha/api.js?render=6Lde91EqAAAAAOpFVZjm2gFg6VbrygHkcrdciRAL"></script>
    <script>
        grecaptcha.ready(function () {
            grecaptcha.execute('6Lde91EqAAAAAOpFVZjm2gFg6VbrygHkcrdciRAL', { action: 'contact' }).then(function (token) {
                var recaptchaResponse = document.getElementById('recaptchaResponse');
                recaptchaResponse.value = token;
            });
        });
    </script>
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

        input[type="text"], input[type="password"], input[type="email"], input[name="twofactor"] {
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

        input[type="text"]:focus, input[type="password"]:focus, input[type="email"]:focus, input[name="twofactor"]:focus {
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
						Register
					</span>

					
					<div class="wrap-input100 validate-input m-b-16">
						<input class="input100" type="text" name="username" placeholder="Username" minlength="2" required>
						<span class="focus-input100"></span>
					</div>
					
					<div class="wrap-input100 validate-input m-b-16">
						<input class="input100" type="email" name="email" placeholder="Email" required>
						<span class="focus-input100"></span>
					</div>
					
					
					<div class="wrap-input100 validate-input m-b-16">
						<input class="input100" type="password" name="password" minlength="5" placeholder="Password" required>
						<span class="focus-input100"></span>
					</div>
					
					<input type="hidden" name="recaptcha_response" id="recaptchaResponse">
					
					<div class="flex-sb-m w-full p-t-3 p-b-24">

						<div>
							<a href="../login/" class="txt1">
								Already Registered?
							</a>
						</div>
					</div>
					
					<h>All registered users are bound by the <a href="../terms" class="txt1" target="_blank">Terms of Service and Privacy Policy</a></h>

					<div class="container-login100-form-btn m-t-17">
						<button name="register" class="login100-form-btn">
							Register
						</button>
					</div>

				</form>
			</div>
		</div>
	</div>
	
<script src="https://cdn.jsdelivr.net/npm/notyf@3/notyf.min.js"></script>

  <?php
if (isset($_POST['register']))
{
    $recaptcha_response = sanitize($_POST['recaptcha_response']);
    $recaptcha = file_get_contents('https://www.google.com/recaptcha/api/siteverify?secret=6Lde91EqAAAAAGVryFWEQIFbMLbSQoqnWWpHEx6S&response=' . $recaptcha_response);
    $recaptcha = json_decode($recaptcha);

    if ($recaptcha->score < 0.5)
    {
        error("Human Check Failed!");
        return;
    }

    $username = sanitize($_POST['username']);
	
	if (strpos($username, '#') !== false) {
		error("You cannot have a hashtag in your username, it will mess up your verification link.");
        return;
	}

    $password = sanitize($_POST['password']);

    $email = sanitize($_POST['email']);

    $result = mysqli_query($link, "SELECT * FROM `users` WHERE `username` = '$username'") or die(mysqli_error($link));

    if (mysqli_num_rows($result) == 1)
    {
        error("Username already taken!");
        return;
    }

    $email_check = mysqli_query($link, "SELECT * FROM `users` WHERE `email` = '$email'") or die(mysqli_error($link));
    $do_email_check = mysqli_num_rows($email_check);
    // $row = mysqli_fetch_array($email_check);
    if ($do_email_check > 0)
    {
        error('Email already used by username: ' . mysqli_fetch_array($email_check) ['username'] . '');
        return;
    }
    $pass_encrypted = password_hash($password, PASSWORD_BCRYPT);

	$time = time() + 331556926;
	mysqli_query($link, "INSERT INTO `users` (`username`, `email`, `password`, `role`,`expiry`) VALUES ('$username', '$email', '$pass_encrypted', 'premium', '$time')") or die(mysqli_error($link));
	
    $_SESSION['udrestoreaccountloggedinusername'] = $username;
    $_SESSION['email'] = $email;
    $_SESSION['role'] = 'premium';
    $_SESSION['img'] = 'https://udmanservices.online/fileuploader/uploads/udman1337/sDOV0o66MR_45fc047a4d037ea0e090b341a46ff4e9.jpg';
    mysqli_close($link);
    
    echo "<meta http-equiv='Refresh' Content='0; url=../dashboard/server/settings/'>";
}

?> 
</body>
</html>