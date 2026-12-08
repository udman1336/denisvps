<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Port Checker - Panel</title>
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
        .form-container {
            max-width: 500px;
            margin: 0 auto;
            background: rgba(255, 255, 255, 0.1);
            padding: 30px;
            border-radius: 10px;
        }
        .input-group {
            margin-bottom: 20px;
            text-align: left;
        }
        label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
        }
        input {
            width: 100%;
            padding: 10px;
            border: 1px solid #1E90FF;
            border-radius: 5px;
            background: rgba(0, 0, 0, 0.3);
            color: white;
            font-size: 16px;
            box-sizing: border-box;
        }
        input:focus {
            outline: none;
            border-color: #00BFFF;
        }
        button {
            width: 100%;
            padding: 12px;
            background-color: #1E90FF;
            border: none;
            color: white;
            font-size: 16px;
            cursor: pointer;
            border-radius: 5px;
            transition: background-color 0.3s;
        }
        button:hover {
            background-color: #00BFFF;
        }
        .result {
            margin-top: 20px;
            padding: 15px;
            border-radius: 5px;
            font-weight: bold;
        }
        .online {
            background-color: rgba(0, 255, 0, 0.2);
            color: #00ff00;
            border: 1px solid #00ff00;
        }
        .offline {
            background-color: rgba(255, 0, 0, 0.2);
            color: #ff0000;
            border: 1px solid #ff0000;
        }
        .back-link {
            margin-top: 30px;
            display: inline-block;
            color: #1E90FF;
            text-decoration: none;
        }
        .back-link:hover {
            color: #00BFFF;
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <h1>Port Checker</h1>
    
    <div class="form-container">
        <form method="post">
            <div class="input-group">
                <label for="ip">IP Address:</label>
                <input type="text" id="ip" name="ip" placeholder="e.g., 192.168.1.1" required>
            </div>
            <div class="input-group">
                <label for="port">Port:</label>
                <input type="number" id="port" name="port" placeholder="e.g., 80" min="1" max="65535" required>
            </div>
            <button type="submit" name="check">Check Port</button>
        </form>
        
        <?php
        if (isset($_POST['check'])) {
            $ip = trim($_POST['ip']);
            $port = intval($_POST['port']);
            
            // Validate IP
            if (!filter_var($ip, FILTER_VALIDATE_IP)) {
                echo '<div class="result offline">Invalid IP address!</div>';
            } elseif ($port < 1 || $port > 65535) {
                echo '<div class="result offline">Invalid port number! Must be between 1 and 65535.</div>';
            } else {
                $timeout = 3; // 3 second timeout
                $connection = @fsockopen($ip, $port, $errno, $errstr, $timeout);
                
                if ($connection) {
                    fclose($connection);
                    echo '<div class="result online">✓ ' . htmlspecialchars($ip) . ':' . $port . ' is ONLINE</div>';
                } else {
                    echo '<div class="result offline">✗ ' . htmlspecialchars($ip) . ':' . $port . ' is OFFLINE</div>';
                    echo '<div class="result offline" style="font-weight: normal; font-size: 14px;">Error: ' . htmlspecialchars($errstr) . '</div>';
                }
            }
        }
        ?>
    </div>
    
    <a href="../" class="back-link">← Back to Home</a>
</body>
</html>
