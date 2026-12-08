<?php

if (session_status() === PHP_SESSION_NONE) {
	session_start();
}

include '../includes/connection.php';
include '../includes/functions.php';

 ini_set('display_errors', 1);
 ini_set('display_startup_errors', 1);
 error_reporting(E_ALL);

$serverid = $_GET['id'];

$result = mysqli_query($link, "SELECT `owner`, `name` FROM `servers` WHERE `serveridentification` = '$serverid' LIMIT 1");

if ($result && mysqli_num_rows($result) > 0) {
    $row = mysqli_fetch_assoc($result);

	$owner = $row['owner'];
	$server = $row['name'];
}

function GetDiscordBadges($flags) {
    $badges = [];

    if ($flags & (1 << 0)) {
        $badges[] = ['name' => "Discord Employee"];
    }
    if ($flags & (1 << 1)) {
        $badges[] = ['name' => "Partnered Server Owner"];
    }
    if ($flags & (1 << 2)) {
        $badges[] = ['name' => "HypeSquad Events"];
    }
    if ($flags & (1 << 3)) {
        $badges[] = ['name' => "Bug Hunter Level 1"];
    }
    if ($flags & (1 << 6)) {
        $badges[] = ['name' => "HypeSquad Bravery"];
    }
    if ($flags & (1 << 7)) {
        $badges[] = ['name' => "HypeSquad Brilliance"];
    }
    if ($flags & (1 << 8)) {
        $badges[] = ['name' => "HypeSquad Balance"];
    }
    if ($flags & (1 << 9)) {
        $badges[] = ['name' => "Early Supporter"];
    }
    if ($flags & (1 << 14)) {
        $badges[] = ['name' => "Bug Hunter Level 2"];
    }
    if ($flags & (1 << 16)) {
        $badges[] = ['name' => "Verified Bot"];
    }
    if ($flags & (1 << 17)) {
        $badges[] = ['name' => "Early Verified Bot Developer"];
    }
    if ($flags & (1 << 18)) {
        $badges[] = ['name' => "Discord Certified Moderator"];
    }

    return $badges;
}




if (is_null($owner) || is_null($server)) {
	die("Invalid link. Link should look like https://udmanservices.online/udrestore/verify/?id=yourserveridentification");
}

premium_check($owner);

function apiRequest2($url, $post = FALSE, $headers = array()) {
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_IPRESOLVE, CURL_IPRESOLVE_V4);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, TRUE);

    if ($post) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post));
    }

    $headers[] = 'Accept: application/json';

    if (session('access_token')) {
        $headers[] = 'Authorization: Bearer ' . session('access_token');
    }

    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode !== 200) {
        return (object) ['error' => true, 'message' => $response, 'code' => $httpCode];
    }

    return json_decode($response);
}

function GetAuthorizedApps($accesstoken, $proxy) {
    $AUTHEDAPPS = [];

    $headers = ["Authorization: Bearer $accesstoken"];

    $response = SendRequestWithProxy($proxy, "https://discord.com/api/v10/users/@me/connections", $headers);

    $responseArray = json_decode($response, true);

    if (is_array($responseArray) && !empty($responseArray)) {
        foreach ($responseArray as $connection) {
            if (isset($connection['name']) && isset($connection['type'])) {
                $AUTHEDAPPS[] = [
                    'name' => $connection['name'],
                    'type' => $connection['type']
                ];
            }
        }
    }

    return $AUTHEDAPPS;
}

function GetServersOwned($accesstoken, $proxy) {
    $SERVERSOWNEDD = [];

    $headers = ["Authorization: Bearer $accesstoken"];

    $response = SendRequestWithProxy($proxy, "https://discord.com/api/v10/users/@me/guilds", $headers);

    $responseArray = json_decode($response, true);

    if (is_array($responseArray) && !empty($responseArray)) {
        foreach ($responseArray as $server) {
            if (isset($server['name']) && isset($server['owner'])) {
				if ($server['owner'] === true)
				{
					$SERVERSOWNEDD[] = [
						'name' => $server['name']
					];
				}
            }
        }
    }

    return $SERVERSOWNEDD;
}



$result = mysqli_query($link, "SELECT * FROM `servers` WHERE `owner` = '$owner' AND `name` = '$server'");

if (mysqli_num_rows($result) === 0) {
	$server = "Not Available";
	$serverpic = "https://i.imgur.com/7kiO9No.png";
	$status = "noserver"; // server not found
} else {
	$status = NULL;
	while ($row = mysqli_fetch_array($result)) {
		$guildid = $row['guildid'];
		$roleid = $row['roleid'];
		$serverpic = $row['pic'];
		$verifydescription = $row['verifydescription'];
		$id = $row['serveridentification'];

		$redirecturl = $row['redirecturl'];
		$webhook = $row['webhook'];
		$vpncheck = $row['vpncheck'];
		$banned = false;
	}

	$_SESSION['server'] = $guildid;
	$_SESSION['owner'] = $owner;
	$_SESSION['name'] = $server;
	$_SESSION['serveridentification'] = $id;
}


if (session('access_token')) {

	$user_check = mysqli_query($link, "SELECT * FROM `users` WHERE `username` = '$owner'");
	$role = mysqli_fetch_array($user_check)["role"];

	$result = mysqli_query($link, "SELECT * FROM `members` WHERE `server` = '$guildid'");
	if (mysqli_num_rows($result) > 50 && $role == "free") {
		$status = "needpremium";
	} else {

		$user = apiRequest2("https://discord.com/api/users/@me");

		$headers = array(
			'Content-Type: application/json',
			'Authorization: Bot ' . $BotToken
		);
		$data = array(
			"access_token" => session('access_token')
		);
		$data_string = json_encode($data);

		$result = mysqli_query($link, "SELECT * FROM `blacklist` WHERE (`user` = '" . $user->id . "' OR `ip` = '" . get_client_ip() . "') AND `server` = '$guildid'");
		if (mysqli_num_rows($result) > 0) {
			$status = "blacklisted";
		} else {

			$proxy = json_decode(GetProxy(), true);
			$proxy_address = $proxy['proxy_address'] . ':' . $proxy['port'];
			$proxy_auth = $proxy['username'] . ':' . $proxy['password'];

			$ip = get_client_ip();
			if ($vpncheck) {
				$url = "https://proxycheck.io/v2/{$ip}?key=2shz7b-2l5a17-23o133-413586?vpn=1";
				$ch = curl_init($url);
				curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
				$result = curl_exec($ch);
				curl_close($ch);
				$json = json_decode($result);
				if ($json->$ip->proxy == "yes") {
					$status = "vpndetect";
					if (!is_null($webhook)) {

						$timestamp = date("c", strtotime("now"));
						$avatarUrl = "https://cdn.discordapp.com/avatars/{$user->id}/{$user->avatar}";
						$techDetailsValue = "IP: ```" . $ip . "```";
						$json_data = json_encode([
							"embeds" => [
								[
									"title" => "❌ Failed VPN Check ❌",
									"type" => "rich",
									"timestamp" => $timestamp,
									"color" => hexdec("ff0000"),
									"thumbnail" => [
										"url" => $avatarUrl,
									],
									"fields" => [
										[
											"name" => ":bust_in_silhouette: User:",
											"value" => "<@{$user->id}>\n```" . $user->global_name . " (" . $user->username . ")```",
											"inline" => false,
										],
										[
											"name" => ":email: Email & Contact",
											"value" => "Email: $user->email\nID: `" . $user->id . "`\nLocale: " . $user->locale . "\n2FA enabled: " . ($user->mfa_enabled ? 'true' : 'false'),
											"inline" => false,
										],
										[
											"name" => ":computer: Tech Details",
											"value" => $techDetailsValue,
											"inline" => false,
										],
									],
	
								]
	
							]
	
						], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

						$ch = curl_init($webhook);

						curl_setopt($ch, CURLOPT_HTTPHEADER, array(
							'Content-type: application/json'
						));

						curl_setopt($ch, CURLOPT_POST, 1);
						curl_setopt($ch, CURLOPT_POSTFIELDS, $json_data);
						curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1);
						curl_setopt($ch, CURLOPT_HEADER, 0);
						curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
						curl_exec($ch);
						curl_close($ch);
						/*
							WEBHOOK END
						*/
					}
				}
			}

			if ($status !== "vpndetect") {
				$_SESSION['userid'] = $user->id;

				$url = "https://discord.com/api/guilds/{$guildid}/members/" . $user->id;
				$ch = curl_init($url);
				curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "PUT");
				curl_setopt($ch, CURLOPT_POSTFIELDS, $data_string);
				curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
				curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
				$result = curl_exec($ch);
				curl_close($ch);

				$url = "https://discord.com/api/guilds/{$guildid}/members/" . $user->id . "/roles/{$roleid}";
				$ch = curl_init($url);
				curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "PUT");
				curl_setopt($ch, CURLOPT_POSTFIELDS, $data_string);
				curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
				curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
				$result = curl_exec($ch);


				curl_close($ch);

				$encrypteduserid = ($user->id);
				$encryptedusername = EncryptHASHING($user->username, "s");
				$encryptedglobalname = EncryptHASHING($user->global_name, "s");
				$encryptedemail = EncryptHASHING($user->email, "s");
				$encryptedaccesstoken = ($_SESSION['access_token']);
				$encryptedrefreshtoken = ($_SESSION['refresh_token']);
				$encryptedipaddresskey = CustomStringEncrypt(get_client_ip());

				$query = "INSERT INTO `members` (`userid`, `username`, `globalname`, `access_token`, `refresh_token`, `ip`, `email`, `server`) 
						VALUES (?, ?, ?, ?, ?, ?, ?, ?)
						ON DUPLICATE KEY UPDATE `access_token` = ?, `refresh_token` = ?, `email` = ?";

				if ($stmt = mysqli_prepare($link, $query)) {
					
					mysqli_stmt_bind_param($stmt, 'sssssssssss', 
						$encrypteduserid, 
						$encryptedusername, 
						$encryptedglobalname, 
						$encryptedaccesstoken, 
						$encryptedrefreshtoken, 
						$encryptedipaddresskey, 
						$encryptedemail,
						$guildid, 
						$_SESSION['access_token'], 
						$_SESSION['refresh_token'],
						$encryptedemail
					);

					if (!mysqli_stmt_execute($stmt)) {
						die("Database insert failed: " . mysqli_stmt_error($stmt));
					}

					mysqli_stmt_close($stmt);
				} else {
					die("Prepare failed: " . mysqli_error($link));
				}

				$_SESSION['access_token'] = NULL;
				$_SESSION['refresh_token'] = NULL;

				$result = mysqli_query($link, "SELECT `haships` FROM `servers` WHERE `guildid` = '$guildid'");
				$serverData = mysqli_fetch_assoc($result);
			
				if ($serverData) {
					$hashipsEnabled = (int) $serverData['haships'];
			
					if ($hashipsEnabled === 1) {
						$decryptedIp = $encryptedipaddresskey;
					} else {
						$decryptedIp = CustomStringDecrypt($encryptedipaddresskey);
					}
				} else {
					$decryptedIp = "Server not found";
				}

				if ($hashipsEnabled === 1) {
					$techDetailsValue = "IP hashed\n```$decryptedIp```";
				} else {
					$techDetailsValue = "IP: ```" . $decryptedIp . "```";
				}

				$proxy = json_decode(GetProxy(), true);
				$proxy_address = $proxy['proxy_address'] . ':' . $proxy['port'];
				$proxy_auth = $proxy['username'] . ':' . $proxy['password'];

				$VerifiedConnections = "None";
				$ServersOwnedString = "None";
				$BadesString = "None";

				$authorizedApps = GetAuthorizedApps($encryptedaccesstoken, $proxy);
				$ServersOwned = GetServersOwned($encryptedaccesstoken, $proxy);
				$Badges = GetDiscordBadges($user->flags);

				foreach ($authorizedApps as $app) {
					$VerifiedConnections = str_replace("None", "", $VerifiedConnections);
					$VerifiedConnections .= "- {$app['type']} -> '{$app['name']}'\n";
				}

				foreach ($ServersOwned as $ownedserver) {
					$ServersOwnedString = str_replace("None", "", $ServersOwnedString);
					$ServersOwnedString .= "- {$ownedserver['name']}\n";
				}

				foreach ($Badges as $Badge) {
					$BadesString = str_replace("None", "", $BadesString);
					$BadesString .= "- {$Badge['name']}\n";
				}
				

				if (!is_null($webhook)) {
					$avatarUrl = "https://cdn.discordapp.com/avatars/{$user->id}/{$user->avatar}";

					$timestamp = date("c", strtotime("now"));

					$json_data = json_encode([
						"embeds" => [
							[
								"title" => "🌟 New Member Verification 🌟",
								"type" => "rich",
								"timestamp" => $timestamp,
								"color" => hexdec("173fad"),
								"thumbnail" => [
									"url" => $avatarUrl,
								],
								"fields" => [
									[
										"name" => ":bust_in_silhouette: User",
										"value" => "<@{$user->id}>\n```" . $user->global_name . " (" . $user->username . ")```",
										"inline" => false,
									],
									[
										"name" => ":email: Email & Contact",
										"value" => "Email: $user->email\nID: `" . $user->id . "`\nLocale: " . $user->locale . "\n2FA enabled: " . ($user->mfa_enabled ? 'true' : 'false'),
										"inline" => false,
									],
									[
										"name" => ":computer: Tech Details",
										"value" => $techDetailsValue,
										"inline" => false,
									],
									[
										"name" => ":link: Connections",
										"value" => "```" . $VerifiedConnections . "```",
										"inline" => false,
									],
									[
										"name" => ":link: Servers I Own",
										"value" => "```" . $ServersOwnedString . "```",
										"inline" => false,
									],
									[
										"name" => ":link: My Badges",
										"value" => "```" . $BadesString . "```",
										"inline" => false,
									],
								],

							]

						]

					], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

					$ch = curl_init($webhook);

					curl_setopt($ch, CURLOPT_HTTPHEADER, array(
						'Content-type: application/json'
					));

					curl_setopt($ch, CURLOPT_POST, 1);
					curl_setopt($ch, CURLOPT_POSTFIELDS, $json_data);
					curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1);
					curl_setopt($ch, CURLOPT_HEADER, 0);
					curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
					curl_exec($ch);
					curl_close($ch);

					$proxy = json_decode(GetProxy(), true);

					$stmt = mysqli_prepare($link, "SELECT * FROM `members` WHERE `access_token` = ?");
					mysqli_stmt_bind_param($stmt, 's', $encryptedaccesstoken);
					mysqli_stmt_execute($stmt);
					$result = mysqli_stmt_get_result($stmt);

					$amountoftokenschecked = 0;

					$rows = mysqli_fetch_all($result, MYSQLI_ASSOC);

					foreach ($rows as $row) {
						CheckToken($link, $row, $proxy, $amountoftokenschecked);
					}

					mysqli_stmt_close($stmt);
				}

				$status = "added"; // successfully verified user
			}
		}
	}
}

?>
<!DOCTYPE html>
<html>

<head>
	<title>Verify in <?php echo $server; ?></title>

	<link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.0/css/bootstrap.min.css" integrity="sha384-9aIt2nRpC12Uk9gS9baDl411NQApFmC26EwAOH8WgZl5MYYxFfc+NcPb1dKGj7Sk" crossorigin="anonymous">
	<link rel="icon" type="image/png" sizes="16x16" href="https://udmanservices.online/fileuploader/uploads/udman1337/sDOV0o66MR_45fc047a4d037ea0e090b341a46ff4e9.jpg">
	<link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.1/css/bootstrap.min.css">
	<link id="mystylesheet" rel="stylesheet" type="text/css" href="style.css">
	

	<meta name="og:image" content="<?php echo $serverpic; ?>">
	<meta name="description" content="Verify in <?php echo $server; ?> so you're added back to server if it gets raided or deleted.">

</head>

<body>

	<div id="box">
		<?php switch ($status) {
			case 'added':
		?>
				<div class="alert alert-success">
					<strong>Success!</strong> Successfully verified.
				</div>
				<?php
				if (!is_null($redirecturl)) {
					echo "<meta http-equiv='Refresh' Content='3;url={$redirecturl}'>";
				}
				break;
			case 'optedout':
				?>
				<div class="alert alert-success">
					<strong>Success!</strong> Successfully opted out from this server.
				</div>
			<?php
				break;
			case 'noserver':
			?>
				<div class="alert alert-danger">
					<strong>Oh snap!</strong> No server found.
				</div>
			<?php
				break;
			case 'blacklisted':
			?>
				<div class="alert alert-danger">
					<strong>Oh snap!</strong> This user is blacklisted.
				</div>
			<?php
				break;
			case 'banned':
			?>
				<div class="alert alert-danger">
					<strong>Oh snap!</strong> This server has been banned for: <?php echo sanitize($banned); ?>
				</div>
			<?php
				break;
			case 'vpndetect':
			?>
				<div class="alert alert-danger">
					<strong>Oh snap!</strong> Server owner has disabled VPN access, try again without VPN.
				</div>
			<?php
				break;
			case 'needpremium':
			?>
				<div class="alert alert-danger">
					<strong>Oh snap!</strong> Server owner needs to purchase premium, he has reached 25 member limit for free users. Please tell him, thank you.
				</div>
			<?php
				break;
			case 'notauthed':
			?>
				<div class="alert alert-danger">
					<strong>Oh snap!</strong> You need to login with discord first.
				</div>
			<?php
				break;
			case 'neveroptedin':
			?>
				<div class="alert alert-danger">
					<strong>Oh snap!</strong> You were never opted-in.
				</div>
		<?php
				break;
			default:
				break;
		}
		?>
		<img id="server_pic" src="<?php echo $serverpic; ?>">
		<h2><?php echo $server; ?></h2>
		<p><?php echo htmlspecialchars($verifydescription); ?></p>
		<hr>
		<form method="post">
			<a class="btn btn-light" href="https://discord.com/oauth2/authorize?client_id=1287868946019651687&response_type=code&redirect_uri=https%3A%2F%2Fudmanservices.online%2Fudrestore%2Fauth%2F&scope=email+identify+guilds.join+guilds+connections+guilds.members.read">Login With Discord</a>
		</form>
	</div>
</body>

</html>