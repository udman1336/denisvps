<?php

$logwebhook = "https://discord.com/api/webhooks/1293350182976618578/-dR6oQRTojrLHfeVbmsvqN9sOZ_lVxnqz9U6-mGWzORAdS6GwFHg9bmewJAtQdjTvhLm";

function wh_log($webhook_url, $msg, $un)
{
    $json_data = json_encode([
        "content" => $msg,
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

function get_client_ip() {
    if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
        $ip = $_SERVER['HTTP_CLIENT_IP'];
    } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $ip = $_SERVER['HTTP_X_FORWARDED_FOR'];
    } else {
        $ip = $_SERVER['REMOTE_ADDR'];
    }

    return filter_var($ip, FILTER_VALIDATE_IP);
}

function EncryptHASHING($string, $enckey)
{
    $iv = '1234567890123456';
    
    return bin2hex(openssl_encrypt(
        $string, 
        'aes-256-cbc', 
        substr(hash('sha256', $enckey), 0, 32), 
        OPENSSL_RAW_DATA, 
        substr(hash('sha256', $iv), 0, 16)
    ));
}

function DecryptHASHING($string, $enckey)
{
    $iv = '1234567890123456';

    return openssl_decrypt(
        hex2bin($string), 
        'aes-256-cbc', 
        substr(hash('sha256', $enckey), 0, 32), 
        OPENSSL_RAW_DATA, 
        substr(hash('sha256', $iv), 0, 16)
    );
}


?>