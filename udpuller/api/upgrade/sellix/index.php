<?php
$servername = "localhost";
$username = "keyauth";
$password = "mynewpassword";
$database = "restorecord";

$conn = new mysqli($servername, $username, $password, $database);

if ($conn->connect_error) {
    die(json_encode(['error' => 'Connection failed: ' . $conn->connect_error]));
}

$log_file = '/usr/share/nginx/html/udpuller/api/upgrade/sellix/apilogs.txt';

function log_message($message) {
    global $log_file;
    $timestamp = date('[Y-m-d H:i:s]');
    file_put_contents($log_file, "$timestamp $message\n", FILE_APPEND);
}

$payload = file_get_contents('php://input');

$secret = "7rnp2qDPGUlev1cfBNlDvWR4f4liaPDe";
$recv_signature = $_SERVER['HTTP_X_SELLIX_SIGNATURE'];
$signature = hash_hmac('sha512', $payload, $secret);

$signature_lower = strtolower($signature);
$recv_signature_lower = strtolower($recv_signature);

$json = json_decode($payload);

if ($signature_lower === $recv_signature_lower) {    

    $orderID = $json->data->id;
    $username = $json->data->custom_fields->username;
    $productTitle = $json->data->product_title;
    $status = $json->data->status;

    log_message("Order ID: $orderID, Username: $username, Product: $productTitle, Status: $status");

    if ($status === 'COMPLETED') {
        switch ($productTitle) {
            case "UdPuller Lifetime":
                $expires = time() + 331556926;
                $stmt = $conn->prepare("UPDATE `udpulleraccounts` SET `purchased` = ?, `expiry` = ? WHERE `username` = ?");
                $purchased = '1';
                $stmt->bind_param("iss", $purchased, $expires, sha1($username));
                if ($stmt->execute()) {
                    log_message("Account upgraded successfully for username: $username");
                } else {
                    log_message("Failed to execute query: " . $stmt->error);
                }
                die("Successfully Upgraded Account!");
            default:
                log_message("Unknown product title: $productTitle");
        }
    }

} else {
    die("Signature verification failed");
}

die("You shouldn't be here");
?>
