<?php
include '../../includes/connection.php';
include '../../includes/functions.php';

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

header("Access-Control-Allow-Origin: *"); // allow browser applications to request API
header('Content-Type: charset=utf-8');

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


$type = $_GET['type'] ?? '';

function addProxies($link, $ip, $port, $username, $password, $valid) {
    $checkStmt = mysqli_prepare($link, "SELECT COUNT(*) FROM `proxies` WHERE ip = ? AND port = ? AND username = ? AND password = ?");
    
    if (!$checkStmt) {
        die(json_encode(array("success" => false, "message" => "Error preparing check statement: " . mysqli_error($link))));
    }

    mysqli_stmt_bind_param($checkStmt, 'siss', $ip, $port, $username, $password);
    mysqli_stmt_execute($checkStmt);
    mysqli_stmt_bind_result($checkStmt, $count);
    mysqli_stmt_fetch($checkStmt);
    mysqli_stmt_close($checkStmt);

    if ($count > 0) {
        return json_encode(array("success" => false, "message" => "Proxy already exists."));
    }

    $stmt = mysqli_prepare($link, "INSERT INTO `proxies` (ip, port, username, password, valid) VALUES (?, ?, ?, ?, ?)");

    if (!$stmt) {
        die(json_encode(array("success" => false, "message" => "Error preparing insert statement: " . mysqli_error($link))));
    }

    mysqli_stmt_bind_param($stmt, 'sissi', $ip, $port, $username, $password, $valid);

    if (mysqli_stmt_execute($stmt)) {
        $result = mysqli_stmt_affected_rows($stmt);
        mysqli_stmt_close($stmt);
        return json_encode(array("success" => true, "message" => "Proxy added successfully.", "rows" => $result));
    } else {
        error_log("Error inserting proxy: " . mysqli_stmt_error($stmt));
        mysqli_stmt_close($stmt);
        return json_encode(array("success" => false, "message" => "Error inserting proxy: " . mysqli_stmt_error($stmt)));
    }
}


function SendWebhookMessage($removedCount, $keepingCount, $webhook, $servername, $serverprofile) {
    $proxy = json_decode(GetProxy(), true);
    $proxy_address = $proxy['proxy_address'] . ':' . $proxy['port'];
    $proxy_auth = $proxy['username'] . ':' . $proxy['password'];

    $embed = [
        "username" => $servername,
        "avatar_url" => $serverprofile,
        "embeds" => [[
            "title" => "Removed Unverified Role From Unauthorized Member's",
            "description" => "> **Removing:** $removedCount\n> **Keeping:** $keepingCount",
            "color" => hexdec("00FF00"),
            "timestamp" => date('c'),
        ]
        ]
    ];

    $ch = curl_init($webhook);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "POST");
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($embed));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Content-Length: ' . strlen(json_encode($embed))
    ]);
    curl_exec($ch);
    curl_close($ch);
}

function RemoveUnpullableMembers() {
    global $conn;
    global $link;

    $query = "SELECT * FROM servers WHERE removeunpullable = 1";
    $result = $conn->query($query);

    $serversremoved = "";

    if ($result && $result->num_rows > 0) {
        while ($server = $result->fetch_assoc()) {
            $totalRemoved = 0;
            $totalKeeping = 0;
            $serverId = $server['guildid'];
            $webhookURL = $server['webhook'];
            $members = GetDBMembersByGuildId($serverId);

            if (!empty($members)) {
                foreach ($members as $member) {
                    $serversremoved .= DecryptHASHING($member['username'], "s") . "(" . $member['pullable'] . ") ";
                    if ($member['pullable'] == 0) {
                        if (DoesUserHaveVerifiedRole($serverId, $member['userid'], $server['roleid'])) {
                            RemoveUserRole($serverId, $member['userid'], $server['roleid']);
                            $totalRemoved++;
                        } else {
                            $totalKeeping++;
                        }
                    } else {
                        $totalKeeping++;
                    }
                }

                if (!empty($webhookURL)) {
                    SendWebhookMessage($totalRemoved, $totalKeeping, $webhookURL, $server['name'], $server['pic']);
                }
            }
        }

        echo json_encode(['status' => 'success', 'message' => 'Unverified Members Now Have The Verified Role Taken Away!', 'removed' => $totalRemoved, 'keeping' => $totalKeeping, "serversremoved" => $serversremoved]);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'No servers found with removeunpullable enabled.']);
    }
}

switch ($type)
{
    case 'updatepullablemembers':
        set_time_limit(0);
        CheckAccessTokens();
        die("Successfully Updated Access Token Informations");
        break;
    case 'getrandomproxy':
        die(GetProxy());
        break;
    case 'scrapehttpproxies':
        ini_set('max_execution_time', 0);  // Unlimited execution time
        ini_set('max_input_time', -1);     // Unlimited input time
        ini_set('memory_limit', '256M');   // Increase memory limit
        header("Access-Control-Allow-Origin: *");
        header("Content-Type: application/json");
        set_time_limit(0);
        $ProxyLinks = [
            "https://raw.githubusercontent.com/monosans/proxy-list/refs/heads/main/proxies/http.txt"
            //"https://api.proxyscrape.com/v2/?request=getproxies&protocol=https"
        ];
        
        $AllProxies = "";
        $response = ["status" => "failure"]; // Default to failure
        
        foreach ($ProxyLinks as $link) {
            $ProxyData = @file_get_contents($link); // Suppress warnings
        
            if ($ProxyData !== false) {
                $AllProxies .= $ProxyData . "\n"; // Accumulate proxies
                $response["status"] = "success"; // Update status
            } else {
                error_log("Failed to fetch: $link"); // Log error
            }
        }
        
        if (!empty($AllProxies)) {
            $proxiesArray = array_filter(explode("\n", trim(str_replace("\r", "", $AllProxies))));
            
            $formattedProxies = [];
        
            foreach ($proxiesArray as $proxy) {
                list($ip, $port) = explode(':', $proxy);
                $formattedProxies[] = [
                    'ip' => $ip,
                    'port' => $port
                ];
            }
        
            $response['proxies'] = $formattedProxies;
            $response['count'] = count($formattedProxies);
        } else {
            $response['message'] = 'No proxies retrieved.';
        }
        
        
        ob_end_clean();
        die(json_encode($response));

        break;
    case 'restoreserver':
        set_time_limit(0);
        $serverid = $_GET['serverid'] ?? $_POST['serverid'];
        
        $backupData = GetDiscordBackup($link, GetServerIdentification($link, $serverid));
    
        if ($backupData) {
            $roles = $backupData['roles'];
            $channels = $backupData['channels'];
            $serverinfo = $backupData['serverinfo'];
            $messages = $backupData['messages'] ?? [];

    
            $proxy = json_decode(GetProxy(), true);
            DeleteAllChannels($serverid, $proxy);
    
            $proxy = json_decode(GetProxy(), true);
            DeleteAllRoles($serverid, $proxy);
    
            $newChannelIdMapping = CreateAllChannels($serverid, $channels, $proxy);
    
            foreach ($roles as $role) {
                CreateRole($serverid, $role, $proxy);
            }
    
            $proxy = json_decode(GetProxy(), true);
            UpdateServerSettings($serverid, $serverinfo, $proxy);
    
            foreach ($messages as $oldChannelId => $channelMessages) {
                if (isset($newChannelIdMapping[$oldChannelId])) {
                    $newChannelId = $newChannelIdMapping[$oldChannelId];
            
                    $proxy = json_decode(GetProxy(), true);
                    $webhookUrl = CreateWebhook($newChannelId, $proxy);
                    $proxy_address = $proxy['proxy_address'] . ':' . $proxy['port'];
                    $proxy_auth = $proxy['username'] . ':' . $proxy['password'];
                    
                    if ($webhookUrl) {
                        $channelMessages = array_reverse($channelMessages);
                        foreach ($channelMessages as $message) {
                            $messageData = [
                                'content' => $message['content'],
                                'tts' => $message['tts'],
                                'username' => $message['author']['username'],
                                'avatar_url' => "https://cdn.discordapp.com/avatars/{$message['author']['id']}/{$message['author']['avatar']}.png",
                            ];
            
                            $messageDataJson = json_encode($messageData);
            
                            $ch = curl_init($webhookUrl);
                            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                            curl_setopt($ch, CURLOPT_POST, true);
                            curl_setopt($ch, CURLOPT_POSTFIELDS, $messageDataJson);
                            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                                'Content-Type: application/json',
                            ]);
            
                            $response = curl_exec($ch);
                            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                            curl_close($ch);
            
                            if ($httpCode !== 204) {
                                custom_error_log("Failed to send message to webhook for channel ID $newChannelId: $response");
                            }
                        }
                    }
                }
            }
    
            die("Successfully Restored Server");
        } else {
            die("No Backup Found For This Server");
        }
        break;        
    case 'backupserver':
        set_time_limit(0);
        $proxy = json_decode(GetProxy(), true);
        $serverid = $_GET['serverid'] ?? $_POST['serverid'];
        $roles = GetServerRoles($serverid, $proxy);
        $channels = GetServerChannels($serverid, $proxy);
        $serverinfo = GetServerInfo($serverid, $proxy);
        $discordchannels = GetAllServerChannels($serverid, $proxy);

        $allMessages = [];
        foreach ($discordchannels as $channel) {
            if ($channel['type'] == 0) {
                $messages = GetMessages($channel['id'], $proxy);
                $allMessages[$channel['id']] = $messages;
            }
        }

        $serverIdentification = GetServerIdentification($link, $serverid);

        if ($serverIdentification) {
            InsertDiscordBackup($link, $serverIdentification, json_encode($roles), json_encode($channels), json_encode($serverinfo), json_encode($allMessages));
        } else {
            die("Server Not In Database");
        }

        die("Server Backed Up");
        break;
    case 'addproxies':
        $ip = $_GET['ip'] ?? '';
        $port = $_GET['port'] ?? '';
        $username = $_GET['username'] ?? '';
        $password = $_GET['password'] ?? '';
        $valid = isset($_GET['valid']) ? (int)$_GET['valid'] : 0;
    
        die(addProxies($link, $ip, $port, $username, $password, $valid));
        break;
    case 'removeunpullablemembers':
        set_time_limit(0);
        RemoveUnpullableMembers();
        die("Successfully Removed Unpullable Members Roles");
        break;
    
}


?>