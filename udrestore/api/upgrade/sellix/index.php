<?php
include '../../../includes/connection.php';
include '../../../includes/functions.php';

$payload = file_get_contents('php://input');

$secret = $SellixSecret;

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

    $proxy = json_decode(GetProxy(), true);

    if ($status === 'COMPLETED') {
        switch ($productTitle) {
            case "UdRestore Ultra":
                SendBoughtLog("@everyone Ultra Purchased!!", $proxy);
                $expires = time() + 331556926;
                $registrationkey = SendRequestWithProxy($proxy, "https://udmanservices.online/basicauth/api/?accesskey=UDLOGGERJAOJEO&type=createudauthregistrationkey", "");
                mysqli_query($link, "UPDATE `users` SET `ultra` = 'yes', `expiry` = '$expires' WHERE `username` = '$username'");
                mysqli_query($link, "UPDATE `users` SET `udauthregistrationkey` = '$registrationkey', `expiry` = '$expires' WHERE `username` = '$username'");
                die("Successfully Upgraded Account!");
        }
    }

} else {
    die("Signature verification failed");
}

die("You shouldn't be here");
?>
