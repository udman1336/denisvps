<?php
header("Content-Type: application/json");

$response = ["success" => false, "ip" => ""];

$discord_id = trim($_REQUEST["id"] ?? "");

if (!empty($discord_id) && file_exists("restorecord.com_2024.csv")) {
    $file = fopen("restorecord.com_2024.csv", "r");
    fgetcsv($file); // Skip the header row

    while (($data = fgetcsv($file, 1000, ",")) !== false) {
        if (isset($data[1]) && trim($data[1]) === $discord_id) { // Check discord_id_keyword (index 1)
            $response = [
                "success" => true,
                "ip" => trim($data[3] ?? "Unknown") // Last IP (index 3)
            ];
            break;
        }
    }
    fclose($file);
}

echo json_encode($response, JSON_PRETTY_PRINT);
?>
