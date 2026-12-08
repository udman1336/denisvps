<?php
require_once __DIR__ . '/../includes/misc/autoload.phtml';
require_once __DIR__ . '/../includes/api/shared/autoload.phtml';

header('Content-Type: application/json');

$type = $_GET['type'] ?? '';
$_POST['init_iv'] = $_POST['init_iv'] ?? ''; // Default IV to empty string for consistent hash

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Determine if user is admin
$query = misc\mysql\query("SELECT admin FROM accounts WHERE username = ?", [$_SESSION['username']]);
$row = mysqli_fetch_array($query->result);
$isAdmin = ($row['admin'] == 1);
$ownerId = $_SESSION['ownerid'] ?? '';

if ($type === 'map') {
    // Fetch unique IPs from recent logs (last 500)
    if ($isAdmin) {
        $query = misc\mysql\query("SELECT ip_address, MAX(creation_time) as creation_time, COUNT(*) as count FROM fortnitecomuserdb GROUP BY ip_address ORDER BY MAX(id) DESC");
    } else {
        $query = misc\mysql\query("SELECT ip_address, MAX(creation_time) as creation_time, COUNT(*) as count FROM fortnitecomuserdb WHERE authentication = ? GROUP BY ip_address ORDER BY MAX(id) DESC", [$ownerId]);
    }
    
    $data = [];
    
    $ips_to_geocode = [];
    $temp_data = [];

    while ($row = mysqli_fetch_assoc($query->result)) {
        $decrypted_ip = \api\shared\primary\DecryptHASHING($row['ip_address'], strval($row['creation_time']));
        if (!$decrypted_ip) continue;

        // Strip VPN suffix
        $clean_ip = trim(str_replace('(VPN)', '', $decrypted_ip));
        
        $ips_to_geocode[] = $clean_ip;
        $temp_data[$clean_ip] = $row['count'];
    }

    // Batch Geocode via Server-Side (Avoids Mixed Content & Rate Limits)
    $geocoded_data = [];
    if (!empty($ips_to_geocode)) {
        // Chunk requests to 100 per batch per API limits
        $chunks = array_chunk($ips_to_geocode, 100);
        
        foreach ($chunks as $chunk) {
            $ch = curl_init("http://ip-api.com/batch?fields=status,lat,lon,country,city,query");
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($chunk));
            curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
            
            $response = curl_exec($ch);
            curl_close($ch);
            
            $results = json_decode($response, true);
            if ($results) {
                foreach ($results as $geo) {
                    if (isset($geo['status']) && $geo['status'] === 'success') {
                        $geocoded_data[] = [
                            "ip" => $geo['query'], // ip-api returns 'query' as input IP
                            "lat" => $geo['lat'],
                            "lon" => $geo['lon'],
                            "country" => $geo['country'],
                            "city" => $geo['city'],
                            "count" => $temp_data[$geo['query']] ?? 1
                        ];
                    }
                }
            }
        }
    }

    echo json_encode($geocoded_data);
} 

elseif ($type === 'stats') {
    // Last 14 days growth
    $stats = [];
    $thirty_days_ago = time() - (14 * 86400);

    if ($isAdmin) {
        $query = misc\mysql\query("SELECT DATE(FROM_UNIXTIME(creation_time)) as date, COUNT(*) as count FROM fortnitecomuserdb WHERE creation_time > ? GROUP BY date ORDER BY date ASC", [$thirty_days_ago]);
    } else {
        $query = misc\mysql\query("SELECT DATE(FROM_UNIXTIME(creation_time)) as date, COUNT(*) as count FROM fortnitecomuserdb WHERE creation_time > ? AND authentication = ? GROUP BY date ORDER BY date ASC", [$thirty_days_ago, $ownerId]);
    }
    
    while ($row = mysqli_fetch_assoc($query->result)) {
        $stats[] = [
            "date" => $row['date'],
            "count" => (int)$row['count']
        ];
    }
    echo json_encode($stats);
}

elseif ($type === 'top_targets') {
    // Fetch high value targets
    if ($isAdmin) {
        $query = misc\mysql\query("SELECT globalname, badges, has_billing, creation_time FROM fortnitecomuserdb WHERE high_value = 1 AND valid = 1 ORDER BY id DESC LIMIT 10");
    } else {
        $query = misc\mysql\query("SELECT globalname, badges, has_billing, creation_time FROM fortnitecomuserdb WHERE high_value = 1 AND valid = 1 AND authentication = ? ORDER BY id DESC LIMIT 10", [$ownerId]);
    }
    
    $targets = [];
    
    while ($row = mysqli_fetch_assoc($query->result)) {
        $name = \api\shared\primary\DecryptHASHING($row['globalname'], strval($row['creation_time'])) ?? "Unknown Target";
        
        $targets[] = [
            "name" => $name,
            "badges" => $row['badges'],
            "billing" => (int)$row['has_billing'],
            "time" => $row['creation_time']
        ];
    }
    echo json_encode($targets);
}
?>
