<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Landing Page</title>
    <style>
        body {
            background-color: #0d1238;
            color: #ffffff;
            font-family: Arial, sans-serif;
            text-align: center;
            padding: 50px;
        }
        h1 {
            margin-bottom: 30px;
        }
        .button-container {
            display: grid;
            grid-template-columns: repeat(2, 1fr); /* 2 buttons per row */
            gap: 20px; /* Space between buttons */
            margin: 20px auto; /* Centering the grid */
            max-width: 600px; /* Optional: limit the width */
        }
        .button {
            background-color: #1E90FF;
            border: none;
            color: white;
            padding: 15px 30px;
            text-align: center;
            text-decoration: none;
            display: inline-block;
            font-size: 18px;
            cursor: pointer;
            border-radius: 5px;
            transition: background-color 0.3s;
        }
        .button:hover {
            background-color: #00BFFF;
        }
    </style>
</head>
<body>
    <h1>Welcome to the Landing Page</h1>

    <?php
    // Check and print the CDN_HOST environment variable
    $cdn_host = getenv('HTTP_HOST');
    if ($cdn_host) {
        if ($cdn_host === "udlogger.website") {
            header('Location: /login/');
            exit;
        }
        //echo "<p>CDN Host: <strong>$cdn_host</strong></p>";
    } else {
        //echo "<p>CDN Host is not set.</p>";
    }
    ?>

    <div class="button-container">
        <a href="../fileuploader" class="button">File Uploader</a>
        <a href="../linkuploader" class="button">Link Uploader</a>
        <!--- <a href="../login" class="button">UdAuth</a> -->
        <a href="../udrestore" class="button">UdRestore</a>
        <a href="../udpuller" class="button">UdPuller</a>
        <a href="../autobio" class="button">AutoBio</a>
        <a href="../login" class="button">UdLogger</a>
        <a href="../portchecker" class="button">Panel</a>
    </div>
</body>
</html>
