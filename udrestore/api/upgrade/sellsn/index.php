<?php
include '../../../includes/connection.php';
include '../../../includes/functions.php';

$payload = file_get_contents('php://input');

$secret = $SellSNSecret;

$recv_signature = $_SERVER['HTTP_X_WEBHOOK_SIGNATURE'];

$signature = hash_hmac('sha256', $payload, $secret);

$signature_lower = strtolower($signature);
$recv_signature_lower = strtolower($recv_signature);
$json = json_decode($payload);

if ($signature_lower === $recv_signature_lower) {
    if ($json->type === 'order:complete') {
        $un = '';

        $product = $json->products[0]->product;
		$customer = $json->customer;

		$email = $customer->emailAddress;

		$email = str_replace("@gmail.com", "", $email);

        $proxy = json_decode(GetProxy(), true);
		SendBoughtLog("@everyone Ultra Purchased!!", $proxy);

        switch($product->name) {
            case "UdRestore Ultra":
                $expires = time() + 331556926;
                $registrationkey = SendRequestWithProxy($proxy, "https://udmanservices.online/basicauth/api/?accesskey=UDLOGGERJAOJEO&type=createudauthregistrationkey", "");
                mysqli_query($link, "UPDATE `users` SET `ultra` = 'yes', `expiry` = '$expires' WHERE `username` = '$email'");
                mysqli_query($link, "UPDATE `users` SET `udauthregistrationkey` = '$registrationkey', `expiry` = '$expires' WHERE `username` = '$email'");
                die("Successfully Upgraded Account!");

        }
    } else {
        die("didn't pay");
    }
} else {
    die("Signature verification failed");
}

die("You shouldn't be here");
?>
