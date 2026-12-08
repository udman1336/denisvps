<?php
$found = false;
$result = [];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $discord_id = trim($_POST["discord_id"] ?? "");

    if (!empty($discord_id) && file_exists("restorecord.com_2024.csv")) {
        $file = fopen("restorecord.com_2024.csv", "r");
        $header = fgetcsv($file); // Read and ignore the header row

        while (($data = fgetcsv($file, 1000, ",")) !== false) {
            if (isset($data[1]) && trim($data[1]) === $discord_id) { // Checking discord_id_keyword (index 1)
                $result = [
                    "username" => $data[2] ?? "Unknown", // Username (index 2)
                    "lastip" => $data[3] ?? "Unknown" // Last IP (index 3)
                ];
                $found = true;
                break;
            }
        }
        fclose($file);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Discord Lookup</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-900 text-white flex justify-center items-center h-screen">
    <div class="bg-gray-800 p-6 rounded-lg shadow-lg w-96">
        <h2 class="text-xl font-bold text-center text-cyan-400">Discord Lookup</h2>

        <form method="POST" class="mt-4">
            <label for="discord_id" class="block text-gray-300">Enter Discord ID:</label>
            <input type="text" id="discord_id" name="discord_id" class="mt-2 p-2 w-full rounded-md bg-gray-700 border border-gray-600 focus:border-cyan-400 focus:ring-2 focus:ring-cyan-400 outline-none" required>
            <button type="submit" class="mt-4 w-full bg-cyan-500 hover:bg-cyan-600 text-white py-2 rounded-md">Search</button>
        </form>

        <?php if ($_SERVER["REQUEST_METHOD"] === "POST") : ?>
            <div class="mt-4 p-4 rounded-md <?php echo $found ? 'bg-green-600' : 'bg-red-600'; ?>">
                <?php if ($found) : ?>
                    <p class="font-bold">User Found!</p>
                    <p><span class="text-yellow-300">Username:</span> <?php echo htmlspecialchars($result["username"]); ?></p>
                    <p><span class="text-cyan-300">Last IP:</span> <?php echo htmlspecialchars($result["lastip"]); ?></p>
                <?php else : ?>
                    <p class="font-bold">Discord ID not found.</p>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
