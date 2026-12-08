<?php
include '../../includes/connection.php';
include '../../includes/functions.php';

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

header("Access-Control-Allow-Origin: *"); // allow browser applications to request API
header('Content-Type: charset=utf-8');
header('Content-Type: application/json; charset=utf-8');

set_exception_handler(function ($exception) {
    error_log("\n--------------------------------------------------------------\n");
    error_log("Exception message: " . $exception->getMessage());
    error_log("In file: " . $exception->getFile());
    error_log("On line: " . $exception->getLine());
    error_log("\nRequest data:");
    error_log(print_r($_GET, true));
    error_log("\n--------------------------------------------------------------");
    
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    
    $errorMsg = str_replace("localhost", "REDACTED", $exception->getMessage());
    die(json_encode(array("success" => false, "message" => "Error: " . $errorMsg, "file" => $exception->getFile(), "line" => $exception->getLine())));
});

$headers = getallheaders();
$apiKey = null;

if (isset($headers['Authorization'])) {
    if (preg_match('/Bearer\s(\S+)/', $headers['Authorization'], $matches)) {
        $apiKey = $matches[1];
    }
}

if (!$apiKey) {
    http_response_code(401);
    die(json_encode(array("success" => false, "message" => "Unauthorized: API key missing or invalid")));
} else {
    $stmt = mysqli_prepare($link, "SELECT owner FROM apikeys WHERE token = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt, "s", $apiKey);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_store_result($stmt);
    
    if (mysqli_stmt_num_rows($stmt) === 0) {
        http_response_code(403);
        die(json_encode(array("success" => false, "message" => "Forbidden: Invalid API key")));
    }
    
    mysqli_stmt_bind_result($stmt, $owner);
    mysqli_stmt_fetch($stmt);
    mysqli_stmt_close($stmt);
}


$type = $_GET['type'] ?? '';


switch ($type)
{
    case 'servers':
        $stmt = mysqli_prepare($link, "SELECT serveridentification AS id, name, guildid FROM servers WHERE owner = ?");
        mysqli_stmt_bind_param($stmt, "s", $owner);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        $servers = array();
        while ($row = mysqli_fetch_assoc($result)) {
            $servers[] = array(
                'id' => $row['id'],
                'name' => $row['name'],
                'guildid' => $row['guildid'],
            );
        }
        
        mysqli_stmt_close($stmt);
        
        echo json_encode(array("success" => true, "data" => $servers));
        break;
    case 'checkapikey':
        http_response_code(200);
        if ($apiKey !== "") {
            if ($owner !== "") {
                echo json_encode(array("success" => true));
            }
        }
        break;
    case 'importmembers':
        $jsonData = file_get_contents('php://input');
        $data = json_decode($jsonData, true);
    
        if (!isset($data['serverId'], $data['userId'], $data['username'], $data['accessToken'], $data['refreshToken'], $data['globalname'])) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid input data.']);
            exit;
        }
    
        $guildid = $data['serverId'];
        $userid = $data['userId'];
        $username = $data['username'];
        $username = $data['globalname'];
        $globalname = $data['globalname'];
        $accessToken = $data['accessToken'];
        $refreshToken = $data['refreshToken'];

        $query = "SELECT guildid, roleid FROM servers WHERE serveridentification = '$guildid'";
        $result = mysqli_query($link, $query);
    
        if ($result) {
            if ($row = mysqli_fetch_assoc($result)) {
                $fetchedGuildId = $row['guildid'];
                $fetchedRoleId = $row['roleid'];
            } else {
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'No matching server found.']);
                exit;
            }
        } else {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Database error: ' . mysqli_error($link)]);
            exit;
        }
    
        $url = "https://discord.com/api/guilds/{$fetchedGuildId}/members/{$userid}";
        $headers = [
            "Authorization: Bot MTI4Nzg2ODk0NjAxOTY1MTY4Nw.GKdG38.-bf76XOo71wkfB0h8CBO6qGH0cWnPXXDTkJbEI",
            "Content-Type: application/json"
        ];
        $postFields = json_encode([
            'access_token' => $accessToken
        ]);
    
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "PUT");
        curl_setopt($ch, CURLOPT_POSTFIELDS, $postFields);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        $result = curl_exec($ch);
        curl_close($ch);

        $url = "https://discord.com/api/guilds/{$fetchedGuildId}/members/{$userid}/roles/{$fetchedRoleId}";
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "PUT");
        curl_setopt($ch, CURLOPT_POSTFIELDS, $postFields);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        $result = curl_exec($ch);


        $pullableValue = 1;
    
        // Insert member data into the database
        $encrypteduserid = EncryptHASHING($userid, "s");
        $encryptedusername = EncryptHASHING($username, "s");
        $encryptedglobalname = EncryptHASHING($globalname, "s");
        $encryptedaccesstoken = EncryptHASHING($accessToken, "s");
        $encryptedrefreshtoken = EncryptHASHING($refreshToken, "s");
        $encryptedipaddresskey = CustomStringEncrypt("IMPORTED_NO_IP_VISIBLE");
    
        $query = "INSERT INTO `members` (`userid`, `username`, `globalname`, `access_token`, `refresh_token`, `ip`, `server`, `pullable`) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?) 
        ON DUPLICATE KEY UPDATE `access_token` = ?, `refresh_token` = ?, `pullable` = 1";

        if ($stmt = mysqli_prepare($link, $query)) {
        mysqli_stmt_bind_param($stmt, 'ssssssisss', 
            $encrypteduserid, 
            $encryptedusername, 
            $encryptedglobalname, 
            $encryptedaccesstoken, 
            $encryptedrefreshtoken, 
            $encryptedipaddresskey,
            $fetchedGuildId, 
            $pullableValue,
            $encryptedaccesstoken, 
            $encryptedrefreshtoken
        );

        if (!mysqli_stmt_execute($stmt)) {
            die("Database insert failed: " . mysqli_stmt_error($stmt));
        }
        mysqli_stmt_close($stmt);
        } else {
        die("Prepare failed: " . mysqli_error($link));
        }

    
        if (isset($webhook)) {
            $avatarUrl = "https://cdn.discordapp.com/avatars/{$userid}/avatar.png"; // Adjust avatar URL if necessary
            $timestamp = date("c", strtotime("now"));
    
            $json_data = json_encode([
                "embeds" => [
                    [
                        "title" => "🌟 New Member Imported 🌟",
                        "color" => hexdec("173fad"),
                        "timestamp" => $timestamp,
                        "thumbnail" => ["url" => $avatarUrl],
                        "fields" => [
                            [
                                "name" => ":bust_in_silhouette: User",
                                "value" => "<@{$userid}>\n```{$username}```",
                                "inline" => false,
                            ]
                        ],
                    ]
                ]
            ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    
            $ch = curl_init($webhook);
            curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-type: application/json']);
            curl_setopt($ch, CURLOPT_POST, 1);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $json_data);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
            curl_exec($ch);
            curl_close($ch);
        }
    
        echo json_encode(['success' => true, 'message' => 'Member added successfully.']);
        break;
        
}


?>