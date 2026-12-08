<?php
include "connection.php";

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

 ini_set('display_errors', 1);
 ini_set('display_startup_errors', 1);
 error_reporting(E_ALL);

function sanitize($input)
{
	if(empty($input) & !is_numeric($input))
	{
		return NULL;
	}
	
    global $link; // needed to refrence active MySQL connection
    return mysqli_real_escape_string($link, strip_tags(trim($input))); // return string with quotes escaped to prevent SQL injection, script tags stripped to prevent XSS attach, and trimmed to remove whitespace
}

function LogError($message) {
    $logFile = '/usr/share/nginx/html/fullweblogs/error.txt';
    $formattedMessage = date('Y-m-d H:i:s') . " - " . $message . PHP_EOL;
    
    // Append the error message to the log file
    file_put_contents($logFile, $formattedMessage, FILE_APPEND);
}

function generateRandomString_UPPERCASE($length = 10)
{ // https://stackoverflow.com/a/4356295
    $characters = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';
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
$database = "restorecord";

$conn = new mysqli($servername, $username, $password, $database);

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

function GetProxy() {
    global $link;
    $result = mysqli_query($link, "SELECT ip AS proxy_address, port, username, password FROM proxies WHERE valid = 1 ORDER BY RAND() LIMIT 1");

    if (!$result) {
        return json_encode(array("error" => "Database query failed: " . mysqli_error($link)));
    }

    if (mysqli_num_rows($result) === 0) {
        return json_encode(array("error" => "No valid proxies available."));
    }

    $proxy = mysqli_fetch_assoc($result);
    
    return json_encode($proxy);
}


function SendRequestWithProxy($proxy, $target_url, $headers) {
    $ch = curl_init();

    $proxy_address = $proxy['proxy_address'] . ':' . $proxy['port'];
    $proxy_auth = $proxy['username'] . ':' . $proxy['password'];


    curl_setopt($ch, CURLOPT_URL, $target_url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    if (!empty($headers)) {
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    }

    $response = curl_exec($ch);

    curl_close($ch);

    return $response;
}

function SendBoughtLog($message, $proxy)
{
    $proxy_address = $proxy['proxy_address'] . ':' . $proxy['port'];
    $proxy_auth = $proxy['username'] . ':' . $proxy['password'];

    $json_data = json_encode([
        "username" => "New Ultra UdRestore Purchase!",
        "content" => $message
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

    $ch = curl_init("https://discord.com/api/webhooks/1289770772574769152/4uHUSJXNt9Fgt4foWZcLPYQ1sdNn_-M1dVZV2aOZC3dV7xntVe0JJlOSYU0jo-DArPUy");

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
}

function CustomStringEncrypt(string $string) {
    global $conn;

    $maxAttempts = 5;

    for ($i = 0; $i < $maxAttempts; $i++) {

        $key = sha1(misc\etc\generateRandomString(30));

        $result = $conn->query("SELECT COUNT(*) AS c FROM customencryptiondb WHERE stringkey = '$key'");

        if (!$result) {
            return false;
        }

        $row = $result->fetch_assoc();
        $keyExists = ((int)$row['c'] > 0);

        $result->free();

        if ($keyExists) {
            continue;
        }

        $stmt = $conn->prepare("INSERT INTO customencryptiondb (stringraw, stringkey) VALUES (?, ?)");

        if (!$stmt) {
            return false;
        }

        $stmt->bind_param("ss", $string, $key);

        if ($stmt->execute()) {
            $stmt->close();
            return $key;
        }

        $stmt->close();
    }

    return false;
}


function CustomStringDecrypt($decryptionKey) {
    global $conn;

    $query = "SELECT * FROM customencryptiondb WHERE stringkey = ?";
    $stmt = $conn->prepare($query);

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

function get_client_ip() {
    if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
        $ip = $_SERVER['HTTP_CLIENT_IP'];
    } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $ip = $_SERVER['HTTP_X_FORWARDED_FOR'];
    } elseif (!empty($_SERVER['HTTP_CF_CONNECTING_IP'])) {
        $ip = $_SERVER['HTTP_CF_CONNECTING_IP'];
    } else {
        $ip = $_SERVER['REMOTE_ADDR'];
    }

    return filter_var($ip, FILTER_VALIDATE_IP);
}

function EncryptHASHING($string, $enckey) {
    $iv = '1234567890123456';
    return bin2hex(openssl_encrypt($string, 'aes-256-cbc', substr(hash('sha256', $enckey), 0, 32), OPENSSL_RAW_DATA, $iv));
}

function DecryptHASHING($string, $enckey) {
    $iv = '1234567890123456'; 
    return openssl_decrypt(hex2bin($string), 'aes-256-cbc', substr(hash('sha256', $enckey), 0, 32), OPENSSL_RAW_DATA, $iv);
}

function GetMemberByUserId($link, $userId) {
    $query = "SELECT * FROM members WHERE userid = ?";
    
    $stmt = mysqli_prepare($link, $query);
    if (!$stmt) {
        die("Error preparing statement: " . mysqli_error($link));
    }
    
    mysqli_stmt_bind_param($stmt, 's', $userId);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $member = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);
    
    return $member ?: null;
}

function GetServerByServerId($link, $guildId) {
    $query = "SELECT * FROM servers WHERE guildid = ?";
    
    $stmt = mysqli_prepare($link, $query);
    if (!$stmt) {
        die("Error preparing statement: " . mysqli_error($link));
    }
    
    mysqli_stmt_bind_param($stmt, 'i', $guildId);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $server = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);
    
    return $server ?: null;
}

function GetMembersByServerId($link, $serverId) {
    $query = "SELECT * FROM `members` WHERE `server` = ?";
    
    $stmt = mysqli_prepare($link, $query);
    if (!$stmt) {
        die("Error preparing statement: " . mysqli_error($link));
    }
    
    mysqli_stmt_bind_param($stmt, 'i', $serverId);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $members = mysqli_fetch_all($result, MYSQLI_ASSOC);
    mysqli_stmt_close($stmt);
    
    return $members ?: [];
}

function UpdateMemberTokens($link, $userId, $accessToken, $refreshToken) {
    $query = "UPDATE members SET access_token = ?, refresh_token = ? WHERE userid = ?";
    
    $stmt = mysqli_prepare($link, $query);
    if (!$stmt) {
        die("Error preparing statement: " . mysqli_error($link));
    }
    
    mysqli_stmt_bind_param($stmt, 'ssi', $accessToken, $refreshToken, $userId);
    $success = mysqli_stmt_execute($stmt);
    $affectedRows = mysqli_stmt_affected_rows($stmt);
    mysqli_stmt_close($stmt);
    
    return $success ? $affectedRows : false;
}

function DoesUserHaveVerifiedRole($guild_id, $user_id, $verified_role_id) {
    global $BotToken;
    $proxy = json_decode(GetProxy(), true);
    $proxy_address = $proxy['proxy_address'] . ':' . $proxy['port'];
    $proxy_auth = $proxy['username'] . ':' . $proxy['password'];
    $url = "https://discord.com/api/v10/guilds/$guild_id/members/$user_id";
    
    $curl = curl_init($url);

    curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($curl, CURLOPT_HTTPHEADER, [
        "Authorization: Bot $BotToken",
        "Content-Type: application/json"
    ]);

    $response = curl_exec($curl);

    if (curl_errno($curl)) {
        return false;
    } else {
        $status_code = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        
        if ($status_code == 200) {
            $guild_member = json_decode($response, true);
            
            $roles = $guild_member['roles'];

            if (in_array($verified_role_id, $roles)) {
                return true;
            } else {
                return false;
            }
        } else {
            return false;
        }
    }

    curl_close($curl);
}

function GetDBMembersByGuildId($serverid) {
    global $conn;
    $query = "SELECT * FROM members WHERE server = ?";
    
    if ($stmt = $conn->prepare($query)) {
        $stmt->bind_param("i", $serverid);
        
        $stmt->execute();
        
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $members = $result->fetch_all(MYSQLI_ASSOC);
            return $members;
        } else {
            return [];
        }
        
        $stmt->close();
    } else {
        return null;
    }
}
function AddUserToGuild($member, $server, $proxy) {
    global $BotToken;
    
    if (!empty($server['guildid']) && !empty($member['userid'])) {
        $url = "https://discord.com/api/guilds/{$server['guildid']}/members/{$member['userid']}";
    } else {
        logError("Error: guildid or userid is missing. Server: " . json_encode($server) . ", Member: " . json_encode($member));
    }
    
    $headers = [
        "Authorization: Bot " . $BotToken,
        "X-RateLimit-Precision: millisecond",
        "User-Agent: UdRestore (public release, 1.0.0.0)",
        "Content-Type: application/json"
    ];

    $data = [
        "access_token" => $member['access_token'] // Make sure to use $member not $user
    ];

    if (!is_null($server['roleid'])) {
        $data['roles'] = [(int)$server['roleid']];
    }

    $proxy_address = $proxy['proxy_address'] . ':' . $proxy['port'];
    $proxy_auth = $proxy['username'] . ':' . $proxy['password'];

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "PUT");
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    
    // Log the response
    if ($httpCode !== 204) {
        LogError("Failed to add user: $httpCode - Response: $response - Url: $url");
        error("Failed to add user: $httpCode - Response: $response - Url: $url");
    }

    curl_close($ch);

    if ($httpCode !== 204) {
        return ['status' => 'error', 'code' => $httpCode];
    }

    return ['status' => 'success', 'code' => $httpCode];
}

function RefreshUserToken($link, $userId) {
    global $client_id, $client_secret;
    $member = GetMemberByUserId($link, $userId);

    if (!$member) {
        return 404;
    }

    $url = "https://discordapp.com/api/oauth2/token";
    $postFields = http_build_query([
        'client_id' => $client_id,
        'client_secret' => $client_secret,
        'grant_type' => 'refresh_token',
        'refresh_token' => $member['refresh_token'],
        'redirect_uri' => 'https://udmanservices.online/udrestore/auth/',
        'scope' => 'identify guilds.join'
    ]);
    $proxy = json_decode(GetProxy(), true);
    $proxy_address = $proxy['proxy_address'] . ':' . $proxy['port'];
    $proxy_auth = $proxy['username'] . ':' . $proxy['password'];

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $postFields);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/x-www-form-urlencoded'
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if (!$response || $httpCode !== 200) {
        return $httpCode === 0 ? 400 : $httpCode;
    }

    $result = json_decode($response, true);

    if ($result === null) {
        return 400;
    }

    $accessToken = $result['access_token'];
    $refreshToken = $result['refresh_token'];

    return UpdateMemberTokens($link, $userId, $accessToken, $refreshToken) ? 200 : 500;
}

function AddUsersToGuild($serverId) {
    global $link;
    $members = GetMembersByServerId($link, $serverId);
    $memberCount = 0;
    $successfulPullCount = 0;
    $count = 0;

    $proxy = json_decode(GetProxy(), true);

    if (!empty($members)) {
        foreach ($members as $member) {
            if ($member['server'] != $serverId || $member['pullable'] !== 1) {
                continue;
            }

            $count++;
            $memberCount++;

            $server = GetServerByServerId($link, $serverId);

            if (AddUserToGuild($member, $server, $proxy)['status'] !== 'success') {
                if (RefreshUserToken($link, $member['userid']) === 200) {
                    if (AddUserToGuild($member, $server, $proxy)['status'] !== 'success') {
                        continue;
                    }
                }
            }

            if ($count >= 10) {
                $proxy = json_decode(GetProxy(), true);
                $count = 0;
            }

            $successfulPullCount++;
            usleep(60000);
        }
    }
}

function GetServerRoles($serverid, $proxy) {
    global $BotToken;
    $BackedUpRoles = [];

    $headers = ["Authorization: Bot $BotToken"];

    $response = SendRequestWithProxy($proxy, "https://discord.com/api/v10/guilds/{$serverid}/roles", $headers);

    $responseArray = json_decode($response, true);

    if (is_array($responseArray) && !empty($responseArray)) {
        foreach ($responseArray as $role) {
            if (isset($role['name']) && isset($role['permissions']) && !isset($role['tags']['bot_id'])) {
                $BackedUpRoles[] = [
                    'name' => $role['name'],
                    'permissions' => $role['permissions'],
                    'color' => $role['color'],
                    'hoist' => $role['hoist'],
                    'mentionable' => $role['mentionable']
                ];
            }
        }
    }

    return $BackedUpRoles;
}

function GetServerChannels($serverid, $proxy) {
    global $BotToken;
    $BackedUpChannels = [
        'categories' => [],
        'voice_channels' => [],
        'text_channels' => [],
    ];

    $headers = ["Authorization: Bot $BotToken"];

    $response = SendRequestWithProxy($proxy, "https://discord.com/api/v10/guilds/{$serverid}/channels", $headers);

    $responseArray = json_decode($response, true);

    if (is_array($responseArray) && !empty($responseArray)) {
        foreach ($responseArray as $channel) {
            switch ($channel['type']) {
                case 4:
                    $BackedUpChannels['categories'][] = [
                        'id' => $channel['id'],
                        'name' => $channel['name'],
                        'position' => $channel['position'],
                        'permission_overwrites' => $channel['permission_overwrites'],
                    ];
                    break;
                case 0:
                    $BackedUpChannels['text_channels'][] = [
                        'id' => $channel['id'],
                        'name' => $channel['name'],
                        'position' => $channel['position'],
                        'parent_id' => $channel['parent_id'],
                        'permission_overwrites' => $channel['permission_overwrites'],
                    ];
                    break;
                case 2:
                    $BackedUpChannels['voice_channels'][] = [
                        'id' => $channel['id'],
                        'name' => $channel['name'],
                        'position' => $channel['position'],
                        'parent_id' => $channel['parent_id'],
                        'permission_overwrites' => $channel['permission_overwrites'],
                    ];
                    break;
            }
        }
    }

    return $BackedUpChannels;
}

function GetServerInfo($serverid, $proxy) {
    global $BotToken;
    $BackedUpServerData = [];

    $headers = ["Authorization: Bot $BotToken"];

    $response = SendRequestWithProxy($proxy, "https://discord.com/api/v10/guilds/{$serverid}", $headers);

    $responseArray = json_decode($response, true);

    if (!empty($responseArray)) {
        if (isset($responseArray['name'])) {
            $BackedUpServerData[] = [
                'name' => $responseArray['name'],
                'system_channel_flags' => $responseArray['system_channel_flags'],
                'afk_timeout' => $responseArray['afk_timeout'],
                'icon' => $responseArray['icon']
            ];
        }
    }

    return $BackedUpServerData;
}

function GetServerIdentification($link, $serverid) {
    $query = "SELECT serveridentification FROM servers WHERE guildid = ?";
    
    if ($stmt = mysqli_prepare($link, $query)) {
        mysqli_stmt_bind_param($stmt, 's', $serverid);
        
        mysqli_stmt_execute($stmt);
        
        mysqli_stmt_bind_result($stmt, $serverIdentification);
        
        if (mysqli_stmt_fetch($stmt)) {
            return $serverIdentification;
        } else {
            return null;
        }
        
        mysqli_stmt_close($stmt);
    } else {
        custom_error_log("Error preparing SQL query: " . mysqli_error($link));
        return null;
    }
}

function GetMessages($channelId, $proxy = null) {
    global $BotToken;

    $url = "https://discord.com/api/v9/channels/$channelId/messages?limit=100";
    $messages = [];

    $proxy_address = $proxy['proxy_address'] . ':' . $proxy['port'];
    $proxy_auth = $proxy['username'] . ':' . $proxy['password'];

    do {
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Authorization: Bot ' . $BotToken
        ]);
        
        if ($proxy) {
        }
        
        $response = curl_exec($ch);
        curl_close($ch);

        $channelMessages = json_decode($response, true);
        if (isset($channelMessages['message'])) {
            error_log("Error retrieving messages: " . $channelMessages['message']);
            break;
        }

        $messages = array_merge($messages, $channelMessages);

        if (count($channelMessages) < 100) {
            break;
        }

        $lastMessageId = end($channelMessages)['id'];
        $url = "https://discord.com/api/v9/channels/$channelId/messages?limit=100&before=$lastMessageId";
    } while (true);

    return $messages;
}

function GetAllServerChannels($serverId, $proxy = null) {
    global $BotToken;

    $proxy_address = $proxy['proxy_address'] . ':' . $proxy['port'];
    $proxy_auth = $proxy['username'] . ':' . $proxy['password'];

    $url = "https://discord.com/api/v9/guilds/$serverId/channels";
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Authorization: Bot ' . $BotToken
    ]);
    
    if ($proxy) {

    }
    
    $response = curl_exec($ch);
    curl_close($ch);

    return json_decode($response, true);
}


function CheckToken($link, $row, &$proxy, &$amountoftokenschecked)
{
    $id = $row['id'];
    $AuthToken = $row['access_token'];

    $headers = ["Authorization: Bearer $AuthToken"];
    $url = "https://discord.com/api/users/@me";
    $response = SendRequestWithProxy($proxy, $url, $headers);
    
    $ResponseArray = json_decode($response, true);
    $IsPullable = 0;

    if (isset($ResponseArray['id']) && $ResponseArray['id'] !== "None") {
        $IsPullable = 1;
        $globalname = EncryptHASHING($ResponseArray['global_name'], "s");
        $username = EncryptHASHING($ResponseArray['username'], "s");

        $stmt = mysqli_prepare($link, "UPDATE `members` SET globalname = ?, username = ? WHERE `id` = ?");
        mysqli_stmt_bind_param($stmt, 'ssi', $globalname, $username, $id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    } else {
        if (RefreshUserToken($link, $row['userid']) === 200) {
            $newRow = GetMemberByUserId($link, $row['userid']);
            $AuthToken = $newRow['access_token'];
            $headers = ["Authorization: Bearer $AuthToken"];
            $response = SendRequestWithProxy($proxy, $url, $headers);
            $ResponseArray = json_decode($response, true);
            
            if (isset($ResponseArray['id']) && $ResponseArray['id'] !== "None") {
                $IsPullable = 1;
                $globalname = EncryptHASHING($ResponseArray['global_name'], "s");
                $username = EncryptHASHING($ResponseArray['username'], "s");

                $stmt = mysqli_prepare($link, "UPDATE `members` SET globalname = ?, username = ? WHERE `id` = ?");
                mysqli_stmt_bind_param($stmt, 'ssi', $globalname, $username, $id);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);                
            }
        }
    }

    // Update the pullable status
    $stmt = mysqli_prepare($link, "UPDATE `members` SET pullable = ? WHERE `id` = ?");
    mysqli_stmt_bind_param($stmt, 'ii', $IsPullable, $id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    // Update last checked timestamp
    $current_time = time();
    $stmt = mysqli_prepare($link, "UPDATE `members` SET last_checked = ? WHERE `id` = ?");
    mysqli_stmt_bind_param($stmt, 'ii', $current_time, $id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    $amountoftokenschecked++;
    if ($amountoftokenschecked >= 5) {
        $proxy = json_decode(GetProxy(), true);
        $amountoftokenschecked = 0;
    }
}

function InsertDiscordBackup($link, $serverId, $rolesJson, $channelJson, $serverJson, $messagesJson) {
    $checkStmt = mysqli_prepare($link, "SELECT COUNT(*) FROM discordserverbackups WHERE server_id = ?");
    $checkStmt->bind_param('s', $serverId);
    mysqli_stmt_execute($checkStmt);
    mysqli_stmt_bind_result($checkStmt, $count);
    mysqli_stmt_fetch($checkStmt);
    mysqli_stmt_close($checkStmt);

    if ($count > 0) {
        $stmt = mysqli_prepare($link, 
            "UPDATE discordserverbackups SET roles = ?, channels = ?, messages = ?, serverinfo = ? WHERE server_id = ?"
        );
        $stmt->bind_param('sssss', $rolesJson, $channelJson, $messagesJson, $serverJson, $serverId);
    } else {
        $stmt = mysqli_prepare($link, 
            "INSERT INTO discordserverbackups (server_id, roles, channels, messages, serverinfo) 
             VALUES (?, ?, ?, ?, ?)"
        );
        $stmt->bind_param('sssss', $serverId, $rolesJson, $channelJson, $messagesJson, $serverJson);
    }

    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
}



function GetDiscordBackup($link, $serverId) {
    $stmt = mysqli_prepare($link, "SELECT roles, channels, serverinfo, messages FROM discordserverbackups WHERE server_id = ?");
    
    $stmt->bind_param('s', $serverId);
    mysqli_stmt_execute($stmt);
    
    $result = mysqli_stmt_get_result($stmt);
    $backupData = mysqli_fetch_assoc($result);
    
    mysqli_stmt_close($stmt);

    if ($backupData) {
        $backupData['roles'] = json_decode($backupData['roles'], true);
        $backupData['channels'] = json_decode($backupData['channels'], true);
        $backupData['serverinfo'] = json_decode($backupData['serverinfo'], true);
        $backupData['messages'] = json_decode($backupData['messages'], true);
    }
    
    return $backupData;
}


function SendDiscordRequest($target_url, $method = 'GET', $data = null, $proxy) {
    global $BotToken;
    $ch = curl_init();

    $proxy_address = $proxy['proxy_address'] . ':' . $proxy['port'];
    $proxy_auth = $proxy['username'] . ':' . $proxy['password'];

    $headers = ["Authorization: Bot $BotToken",
                "Content-Type: application/json"
            ];

    curl_setopt($ch, CURLOPT_URL, $target_url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, strtoupper($method));
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    
    if (!empty($data)) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    }

    $response = curl_exec($ch);

    if ($response === false) {
        $error = curl_error($ch);
        curl_close($ch);
        return [
            "status" => "error",
            "message" => $error
        ];
    }

    curl_close($ch);
    return json_decode($response, true);
}

function CreateRole($serverId, $roleData, $proxy) {
    $url = "https://discord.com/api/v10/guilds/$serverId/roles";

    $data = [
        "name" => $roleData['name'],
        "color" => $roleData['color'],
        "permissions" => $roleData['permissions'],
        "hoist" => $roleData['hoist'],
        "mentionable" => $roleData['mentionable']
    ];

    if ($data['name'] == "@everyone") return;
    

    SendDiscordRequest($url, 'POST', $data, $proxy);
}

function custom_error_log($msg) {
    $oldcontents = file_get_contents("/usr/share/nginx/html/udrestore/api/1.0/test.txt");

    file_put_contents("/usr/share/nginx/html/udrestore/api/1.0/test.txt", $oldcontents . "\n" . $msg);
}

function UpdateServerSettings($serverId, $serverInfo, $proxy) {
    global $BotToken;
    $url = "https://discord.com/api/v9/guilds/$serverId";

    $proxy_address = $proxy['proxy_address'] . ':' . $proxy['port'];
    $proxy_auth = $proxy['username'] . ':' . $proxy['password'];

    $data = json_encode($serverInfo);
    custom_error_log("Updating server with data: " . $data);

    $data = str_replace("[", "", $data);
    $data = str_replace("]", "", $data);

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'PATCH');
    curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Authorization: Bot ' . $BotToken
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode === 200) {
        $updatedServerInfo = json_decode($response, true);
        custom_error_log("Server settings updated successfully: " . print_r($response, true));
        return $updatedServerInfo;
    } else {
        custom_error_log("Error updating server settings: $response");
        return null;
    }
}

function CreateChannel($serverId, $channelData, $proxy) {
    global $BotToken;
    $url = "https://discord.com/api/v9/guilds/$serverId/channels";

    $proxy_address = $proxy['proxy_address'] . ':' . $proxy['port'];
    $proxy_auth = $proxy['username'] . ':' . $proxy['password'];

    $channelData['name'] = $channelData['name'] ?? 'New Channel';
    $channelData['type'] = $channelData['type'] ?? 0;
    $channelData['position'] = $channelData['position'] ?? 0;
    $channelData['permission_overwrites'] = $channelData['permission_overwrites'] ?? [];

    $data = json_encode($channelData);
    custom_error_log("Creating channel with data: " . $data);

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Authorization: Bot ' . $BotToken
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode === 201) {
        return json_decode($response, true);
    } else {
        custom_error_log("Error creating channel: $response");
        return null;
    }
}

function CreateAllChannels($serverId, $backupData, $proxy) {
    $newChannelIds = [];

    // Process categories
    if (isset($backupData['categories'])) {
        foreach ($backupData['categories'] as $category) {
            $category['type'] = 4; // Category type
            $category['position'] = $category['position'] ?? 0; // Default position

            $createdCategory = CreateChannel($serverId, $category, $proxy); // Create the category
            if ($createdCategory) {
                // Store the new ID by the old ID
                $newChannelIds[$category['id']] = $createdCategory['id'];
            }
        }
    }

    // Create text channels
    if (isset($backupData['text_channels'])) {
        foreach ($backupData['text_channels'] as $textChannel) {
            $textChannel['type'] = 0; // Text channel type
            $textChannel['position'] = $textChannel['position'] ?? 0; // Default position
            
            // Replace old parent_id with new one if exists
            if (isset($newChannelIds[$textChannel['parent_id']])) {
                $textChannel['parent_id'] = $newChannelIds[$textChannel['parent_id']];
            }

            $createdChannel = CreateChannel($serverId, $textChannel, $proxy); // Create the text channel
            if ($createdChannel) {
                $newChannelIds[$textChannel['id']] = $createdChannel['id']; // Store new channel ID
            }
        }
    }

    // Create voice channels
    if (isset($backupData['voice_channels'])) {
        foreach ($backupData['voice_channels'] as $voiceChannel) {
            $voiceChannel['type'] = 2; // Voice channel type
            $voiceChannel['position'] = $voiceChannel['position'] ?? 0; // Default position
            
            // Replace old parent_id with new one if exists
            if (isset($newChannelIds[$voiceChannel['parent_id']])) {
                $voiceChannel['parent_id'] = $newChannelIds[$voiceChannel['parent_id']];
            }

            $createdChannel = CreateChannel($serverId, $voiceChannel, $proxy); // Create the voice channel
            if ($createdChannel) {
                $newChannelIds[$voiceChannel['id']] = $createdChannel['id']; // Store new channel ID
            }
        }
    }

    return $newChannelIds; // Return the mapping of old to new channel IDs
}


function DeleteChannel($serverId, $channelId, $proxy) {
    global $BotToken;
    $url = "https://discord.com/api/v9/channels/$channelId";

    $proxy_address = $proxy['proxy_address'] . ':' . $proxy['port'];
    $proxy_auth = $proxy['username'] . ':' . $proxy['password'];

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "DELETE");
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Authorization: Bot ' . $BotToken
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode !== 204) {
        custom_error_log("Error deleting channel $channelId: $response");
    }
}

function DeleteAllChannels($serverId, $proxy) {
    global $BotToken;
    $url = "https://discord.com/api/v9/guilds/$serverId/channels";
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Authorization: Bot ' . $BotToken
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode === 200) {
        $channels = json_decode($response, true);

        foreach ($channels as $channel) {
            DeleteChannel($serverId, $channel['id'], $proxy);
        }
    } else {
        custom_error_log("Error fetching channels: $response");
    }
}

function SendWebhook($webhookUrl, $authorName, $messageContent, $proxy) {
    $data = json_encode([
        "username" => $authorName,
        "content" => $messageContent
    ]);

    $proxy_address = $proxy['proxy_address'] . ':' . $proxy['port'];
    $proxy_auth = $proxy['username'] . ':' . $proxy['password'];

    $ch = curl_init($webhookUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json'
    ]);

    $response = curl_exec($ch);
    curl_close($ch);

    if ($response === false) {
        error_log("Failed to send webhook.");
    } else {
        error_log("Webhook sent successfully: " . $response);
    }
}

function CreateWebhook($channelId, $proxy) {
    global $BotToken;

    $webhookData = [
        'name' => 'Webhook for Channel ID ' . $channelId,
    ];

    $proxy_address = $proxy['proxy_address'] . ':' . $proxy['port'];
    $proxy_auth = $proxy['username'] . ':' . $proxy['password'];

    $url = "https://discord.com/api/v9/channels/$channelId/webhooks";
    $data = json_encode($webhookData);

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Authorization: Bot ' . $BotToken,
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if (isset(json_decode($response, true)['url'])) {
        return json_decode($response, true)['url'];
    } else {
        custom_error_log("Failed to create webhook for channel ID $channelId: $response");
        return null;
    }
}



function GetAllRoles($serverId, $proxy) {
    $url = "https://discord.com/api/v10/guilds/$serverId/roles";

    $response = SendDiscordRequest($url, 'GET', [], $proxy);
    
    return $response;
}

function DeleteRole($serverId, $roleId, $proxy) {
    $url = "https://discord.com/api/v10/guilds/$serverId/roles/$roleId";

    SendDiscordRequest($url, 'DELETE', [], $proxy);
}

function DeleteAllRoles($serverId, $proxy) {
    $roles = GetAllRoles($serverId, $proxy);

    foreach ($roles as $role) {
        if ($role['name'] === '@everyone') {
            continue;
        }

        DeleteRole($serverId, $role['id'], $proxy);
    }
}

function RemoveUserRole($guild_id, $user_id, $role_id) {
    global $BotToken;
    $proxy = json_decode(GetProxy(), true);
    $proxy_address = $proxy['proxy_address'] . ':' . $proxy['port'];
    $proxy_auth = $proxy['username'] . ':' . $proxy['password'];
    $url = "https://discord.com/api/v10/guilds/$guild_id/members/$user_id";

    $curl = curl_init($url);
    curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($curl, CURLOPT_HTTPHEADER, [
        "Authorization: Bot $BotToken",
        "Content-Type: application/json"
    ]);

    $response = curl_exec($curl);
    $status_code = curl_getinfo($curl, CURLINFO_HTTP_CODE);

    if ($status_code == 200) {
        $guild_member = json_decode($response, true);
        $roles = $guild_member['roles'];

        if (in_array($role_id, $roles)) {
            $new_roles = array_diff($roles, [$role_id]);

            $patch_url = "https://discord.com/api/v10/guilds/$guild_id/members/$user_id";
            $patch_data = json_encode(['roles' => array_values($new_roles)]);

            $curl_patch = curl_init($patch_url);
            curl_setopt($curl_patch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($curl_patch, CURLOPT_CUSTOMREQUEST, "PATCH");
            curl_setopt($curl_patch, CURLOPT_POSTFIELDS, $patch_data);
            curl_setopt($curl_patch, CURLOPT_HTTPHEADER, [
                "Authorization: Bot $BotToken",
                "Content-Type: application/json"
            ]);

            $patch_response = curl_exec($curl_patch);
            $patch_status = curl_getinfo($curl_patch, CURLINFO_HTTP_CODE);

            curl_close($curl_patch);
        }
    }

    curl_close($curl);
}


function CheckAccessTokens()
{
    global $link;
    
    $query = mysqli_query($link, "SELECT * FROM `members` ORDER BY `id` DESC");
    $proxy = json_decode(GetProxy(), true);
    $amountoftokenschecked = 0;

    $rows = mysqli_fetch_all($query, MYSQLI_ASSOC);

    foreach ($rows as $row) {
        $lastcheck = $row['last_checked'];

        if (time() - $lastcheck > 600) {
            CheckToken($link, $row, $proxy, $amountoftokenschecked);
        }
    }
}



function heador()
{
    global $link; // needed to refrence active MySQL connection
    global $role; // needed to refrence role
    $servertomanage = $_SESSION['server_to_manage'];
    $owner = $_SESSION['udrestoreaccountloggedinusername'];
    $result = mysqli_query($link, "SELECT serveridentification FROM `servers` WHERE `name` = '$servertomanage' AND `owner` = '$owner'");
    $row = mysqli_fetch_assoc($result);
    $serverid = $row['serveridentification'];
		?>
        <form class="text-left" method="POST">
		<p class="mb-4">Name:
			<br><?php echo $_SESSION['server_to_manage']; ?><br />
			<div class="mb-4">Verify Link:
                <br><a href="<?php echo "https://". ($_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME']) . "/udrestore/verify/?id=" . $serverid; ?>" style="color:#00FFFF;" target="verifylink"><?php echo "https://". ($_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME']) . "/udrestore/verify/?id=" . $serverid; ?></a><br />
			</div><a style="color:#4e73df;cursor: pointer;" id="mylink">Change</a>
			<button style="border: none;padding:0;background:0;color:#FF0000;padding-left:5px;" name="deleteserver" onclick="return confirm('Are you sure you want to delete server and all associated members?')">Delete</button>
		</p>
		</form>
		<?php
        if (isset($_POST['deleteserver']))
        {

            $server = sanitize($_SESSION['server_to_manage']);
            $serverid = $_SESSION['serverid'];

			mysqli_query($link, "DELETE FROM `members` WHERE `server` = '$serverid'") or die(mysqli_error($link)); // delete members
            mysqli_query($link, "DELETE FROM `servers` WHERE `name` = '$server' AND `owner` = '" . $_SESSION['udrestoreaccountloggedinusername'] . "'") or die(mysqli_error($link)); // delete server

            if (mysqli_affected_rows($link) != 0)
            {
                $_SESSION['server_to_manage'] = NULL;
                $_SESSION['serverid'] = NULL;
                success("Successfully deleted Server!");
                echo "<meta http-equiv='Refresh' Content='2;'>";
            }
            else
            {
                error("Server Deletion Failed!");
                echo "<meta http-equiv='Refresh' Content='2;'>";
            }
        }

        if (isset($_POST['renameserver']))
        {
            $name = sanitize($_POST['name']);

            $result = mysqli_query($link, "SELECT * FROM `servers` WHERE `owner` = '" . $_SESSION['udrestoreaccountloggedinusername'] . "' AND `name` = '$name'");
            $num = mysqli_num_rows($result);
            if ($num > 0)
            {
                error("You already have a server with this name!");
                echo "<meta http-equiv='Refresh' Content='2;'>";
                return;
            }
			
			$server = sanitize($_SESSION['server_to_manage']);

            mysqli_query($link, "UPDATE `servers` SET `name` = '$name' WHERE `name` = '$server' AND `owner` = '$server'");

            $_SESSION['server_to_manage'] = $name;

            if (mysqli_affected_rows($link) != 0)
            {
                success("Successfully Renamed Server!");
                echo "<meta http-equiv='Refresh' Content='2;'>";
            }
            else
            {
                error("Server Rename Failed!");
                echo "<meta http-equiv='Refresh' Content='2;'>";
            }
        }
		
		if (isset($_POST['ccreateapp']))
        {
            $appname = sanitize($_POST['appname']);
            $result = mysqli_query($link, "SELECT * FROM servers WHERE name='$appname' AND owner='" . $_SESSION['udrestoreaccountloggedinusername'] . "'");
            if (mysqli_num_rows($result) > 0)
            {
                mysqli_close($link);
                error("You already own server with this name!");
                echo "<meta http-equiv='Refresh' Content='2;'>";
                return;
            }

            $owner = $_SESSION['udrestoreaccountloggedinusername'];

            if ($role == "free")
            {
                $result = mysqli_query($link, "SELECT * FROM servers WHERE owner='$owner'");

                if (mysqli_num_rows($result) > 0)
                {
                    mysqli_close($link);
                    error("Free plan only supports one server!");
                    echo "<meta http-equiv='Refresh' Content='2;'>";

                    return;
                }

            }
			
			if(strlen($appname) > 999)
			{		
				mysqli_close($link);
                error("Character limit for server name is 999 characters, please try again with shorter name.");
                echo "<meta http-equiv='Refresh' Content='2;'>";
                return;
			}

            $serveridentification = generateRandomString_UPPERCASE(10);
			
            $result = mysqli_query($link, "INSERT INTO `servers`(`owner`, `name`, `serveridentification`) VALUES ('$owner','$appname', '$serveridentification')");
            if (!$result) {
                error("Query failed: " . mysqli_error($link));
            }

            if (mysqli_affected_rows($link) != 0)
            {
                $_SESSION['server_to_manage'] = $appname;
                $_SESSION['serverid'] = NULL;
                success("Successfully Created Server!");
                echo "<meta http-equiv='Refresh' Content='2;'>";
            }
            else
            {
                error("Failed to create application!");
            }
        }

}

function sidebar($admin, $adminpage = false)
{
	$path = $adminpage ? "../dashboard/" : "../../";

	?>
	<li class="nav-small-cap"><i class="mdi mdi-dots-horizontal"></i> <span class="hide-menu">Server</span></li>
	<li class="sidebar-item"> <a class="sidebar-link waves-effect waves-dark sidebar-link" href="<?php echo $path; ?>server/settings/" aria-expanded="false"><i data-feather="settings"></i><span class="hide-menu">Settings</span></a></li> 
	<li class="sidebar-item"> <a class="sidebar-link waves-effect waves-dark sidebar-link" href="<?php echo $path; ?>server/members/" aria-expanded="false"><i data-feather="users"></i><span class="hide-menu">Members</span></a></li>
	<li class="sidebar-item"> <a class="sidebar-link waves-effect waves-dark sidebar-link" href="<?php echo $path; ?>server/blacklist/" aria-expanded="false"><i data-feather="user-x"></i><span class="hide-menu">Blacklist</span></a></li>
    <li class="sidebar-item"> <a class="sidebar-link waves-effect waves-dark sidebar-link" href="<?php echo $path; ?>server/backups/" aria-expanded="false"><i data-feather="check-circle"></i><span class="hide-menu">Backups</span></a></li>
    <li class="nav-small-cap"><i class="mdi mdi-dots-horizontal"></i> <span class="hide-menu">Account</span></li>
	<li class="sidebar-item"> <a class="sidebar-link waves-effect waves-dark sidebar-link" href="<?php echo $path; ?>account/settings/" aria-expanded="false"><i data-feather="settings"></i><span class="hide-menu">Settings</span></a></li>
	<li class="sidebar-item"> <a class="sidebar-link waves-effect waves-dark sidebar-link" href="<?php echo $path; ?>account/upgrade/" aria-expanded="false"><i data-feather="activity"></i><span class="hide-menu">Upgrade</span></a></li>
    <?php
	if ($admin)
	{
	?>
	<li class="nav-small-cap"><i class="mdi mdi-dots-horizontal"></i> <span class="hide-menu">Admin</span></li>
	<li class="sidebar-item"> <a class="sidebar-link waves-effect waves-dark sidebar-link" href="../../../admin/" aria-expanded="false"><i data-feather="move"></i><span class="hide-menu">Panel</span></a></li>
	<?php
	}
}


function error($msg)
{
    echo '<script src="https://cdn.jsdelivr.net/npm/notyf@3/notyf.min.js"></script><link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/notyf@3/notyf.min.css"><script type=\'text/javascript\'>
                
                            const notyf = new Notyf();
                            notyf
                              .error({
                                message: \'' . addslashes($msg) . '\',
                                duration: 3500,
                                dismissible: true
                              });               
                
                </script>';
}

function success($msg)
{
    echo '<script src="https://cdn.jsdelivr.net/npm/notyf@3/notyf.min.js"></script><link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/notyf@3/notyf.min.css"><script type=\'text/javascript\'>
                
                            const notyf = new Notyf();
                            notyf
                              .success({
                                message: \'' . addslashes($msg) . '\',
                                duration: 3500,
                                dismissible: true
                              });               
                
                </script>';
}

function premium_check($username)
{
	global $link; // needed to refrence active MySQL connection
	$result = mysqli_query($link, "SELECT * FROM `users` WHERE `username` = '$username' AND `role` IN ('premium', 'ultra')");
	if(mysqli_num_rows($result) === 1)
	{
		$expiry = mysqli_fetch_array($result)["expiry"];
		if($expiry < time())
		{
			mysqli_query($link, "UPDATE `users` SET `role` = 'free' WHERE `username` = '$username'");
		}
	}
}

function apiRequest($url, $post = false, $params = array(), $method = 'POST') {
    $ch = curl_init($url);

    curl_setopt($ch, CURLOPT_RETURNTRANSFER, TRUE);

    if ($method === 'POST') {
        curl_setopt($ch, CURLOPT_POST, TRUE);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($params));
    }

    // Optional: Set headers, including Content-Type
    curl_setopt($ch, CURLOPT_HTTPHEADER, array(
        'Content-Type: application/x-www-form-urlencoded'
    ));

    $response = curl_exec($ch);
    if (!$response) {
        die('Error: "' . curl_error($ch) . '" - Code: ' . curl_errno($ch));
    }

    curl_close($ch);

    return json_decode($response);
}




function wh_log($webhook_url, $msg, $un)
{
    if (empty($webhook_url))
    {
        return;
    }

    $timestamp = date("c", strtotime("now"));

    $json_data = json_encode([
    // Message
    "content" => $msg,

    // Username
    "username" => "$un",

    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

    $ch = curl_init($webhook_url);
    curl_setopt($ch, CURLOPT_HTTPHEADER, array(
        'Content-type: application/json'
    ));
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $json_data);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1);
    curl_setopt($ch, CURLOPT_HEADER, 0);

    curl_exec($ch);
    curl_close($ch);
}

function get($key, $default=NULL) {
  return array_key_exists($key, $_GET) ? $_GET[$key] : $default;
}

function session($key, $default=NULL) {
  return array_key_exists($key, $_SESSION) ? $_SESSION[$key] : $default;
}

?>