<?php

$logwebhook = "https://discord.com/api/webhooks/1288801496682594406/CwxvQbMdMQoFCIo_OdkkbAibCIgVnitDInhbarwAG4IIFMhG9TbYaNeVVrhTdUykLzfN";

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

function SendWebhookEmbed($webhook_url, $title, $description, $color = "1e23b0", $footer_text = "", $timestamp = null) {
    $embed = [
        "embeds" => [
            [
                "title" => $title,
                "description" => $description,
                "color" => hexdec($color),
                "footer" => [
                    "text" => $footer_text
                ],
                "timestamp" => $timestamp ? $timestamp : date("c")
            ]
        ],
        "username" => "File Uploader Logs",
    ];    

    $ch = curl_init();

    curl_setopt($ch, CURLOPT_URL, $webhook_url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($embed));
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json'
    ]);

    $response = curl_exec($ch);

    curl_close($ch);

    return $response;
}


?>