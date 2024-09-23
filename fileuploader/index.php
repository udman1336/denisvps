<?php
include '../includes/misc/autoload.phtml';
include '../includes/api/1.0/autoload.phtml';
include '../includes/api/shared/autoload.phtml';
include '../includes/dashboard/autoload.phtml';
$servername = "localhost";
$username = "keyauth";
$password = "mynewpassword";
$database = "fileuploader";

$conn = new mysqli($servername, $username, $password, $database);

if ($conn->connect_error) {
    die(json_encode(['error' => 'Connection failed: ' . $conn->connect_error]));
}

ob_start();

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if (isset($_SESSION['fileuploaderusername'])) {
        $username = $_SESSION['fileuploaderusername'];
        $sha_username = sha1($username);
        $query = $conn->query("SELECT * FROM `users` WHERE `username` = '$sha_username'");
        if ($query->num_rows <= 0) {
            header("Location: login/");
            exit();
        }
    } else {
        header("Location: login/");
        exit();
    }
}

if (!is_dir('uploads')) {
    mkdir('uploads', 0777, true);
}

$maxFileSize = 500 * 1024 * 1024;

function EncryptHASHING($string, $enckey)
{
    return bin2hex(openssl_encrypt($string, 'aes-256-cbc', substr(hash('sha256', $enckey), 0, 32), OPENSSL_RAW_DATA, substr(hash('sha256', $_POST['init_iv']), 0, 16)));
}
function DecryptHASHING($string, $enckey)
{
    return openssl_decrypt(hex2bin($string), 'aes-256-cbc', substr(hash('sha256', $enckey), 0, 32), OPENSSL_RAW_DATA, substr(hash('sha256', $_POST['init_iv']), 0, 16));
}

function SendData($link, $filename, $username)
{
    $url = 'https://spoofer.mom/publicapi/api/webhookprotector.php';
    $authHeader = 'Authorization: XjLskaMUMyb8Xr5dBIVSoN2AdmXaz4';

    $ch = curl_init($url);

    $json_data = json_encode([
        "username" => "Neuternal File Uploader Logs",
        "embeds" => [
            [
                "description" => "File Uploaded: [Click Me]($link)",
                "color" => hexdec("#0d1238"),
                "author" => [
                    "name" => $username,
                ],
            ]
        ]
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [$authHeader]);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $json_data);

    $response = curl_exec($ch);

    curl_close($ch);
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['file'])) {
    $file = $_FILES['file'];

    //$customIdentifier = EncryptHASHING(api\shared\primary\getIp(), "ip");
    if (isset($_SERVER['HTTP_AUTHORIZATION']) && !empty($_SERVER['HTTP_AUTHORIZATION'])) {
        $_SESSION['fileuploaderusername'] = $_SERVER['HTTP_AUTHORIZATION'];
    } else {
        if (!isset($_SESSION['fileuploaderusername'])) {
            die(json_encode(['message' => "Authorization INVALID"]));
        }
    }
    $customIdentifier = $_SESSION['fileuploaderusername'] . "_files";

    if ($file['error'] === UPLOAD_ERR_OK) {
        if ($file['size'] > $maxFileSize) {
            echo json_encode(['error' => 'Error! File size exceeds 500MB.']);
            exit();
        }

        $ext = pathinfo($file['name'], PATHINFO_EXTENSION);

        $directoryPath = 'uploads/' . $customIdentifier;
        if (!is_dir($directoryPath)) {
            mkdir($directoryPath, 0777, true);
        }

        do {
            $randomString = misc\etc\generateRandomString(5);
            $originalFileName = pathinfo($file['name'], PATHINFO_FILENAME);
            $newFileName = $randomString . "_" . $originalFileName . '.' . $ext;
        
            $currentUrl = (isset($_SERVER['HTTPS']) ? "https://" : "http://") . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'];
            $uploadsUrl = str_replace('index.php', '', $currentUrl) . $directoryPath . '/' . $newFileName;
            $uploadsUrl = str_replace(' ', '%20', $uploadsUrl);
        
            $result = $conn->query("SELECT COUNT(*) FROM uploaded_files WHERE link = '$uploadsUrl'");
            $row = $result->fetch_row();
            $keyExists = $row[0] > 0;
        
            $fileExists = file_exists($directoryPath . '/' . $newFileName);
        
        } while ($keyExists || $fileExists);
        

        if (move_uploaded_file($file['tmp_name'], $directoryPath . '/' . $newFileName)) {
            SendData($uploadsUrl, $newFileName, $_SESSION['fileuploaderusername']);

            $sha_username = sha1($_SESSION['fileuploaderusername']);
            $creation_time = time();

            $stmt = $conn->prepare("INSERT INTO uploaded_files (link, uploadeduser, creation_time) VALUES (?, ?, ?)");
            $stmt->bind_param("ssi", $uploadsUrl, $sha_username, $creation_time);

            $stmt->execute();

            echo json_encode(['link' => $directoryPath . '/' . $newFileName]);
        } else {
            echo json_encode(['error' => 'Failed to move uploaded file.' . $newFileName]);
        }
    } else {
        if ($file['error'] !== UPLOAD_ERR_OK) {
            switch ($file['error']) {
                case UPLOAD_ERR_INI_SIZE:
                    $error_message = 'The uploaded file exceeds the upload_max_filesize directive in php.ini.';
                    break;
                case UPLOAD_ERR_FORM_SIZE:
                    $error_message = 'The uploaded file exceeds the MAX_FILE_SIZE directive that was specified in the HTML form.';
                    break;
                case UPLOAD_ERR_PARTIAL:
                    $error_message = 'The uploaded file was only partially uploaded.';
                    break;
                case UPLOAD_ERR_NO_FILE:
                    $error_message = 'No file was uploaded.';
                    break;
                case UPLOAD_ERR_NO_TMP_DIR:
                    $error_message = 'Missing a temporary folder.';
                    break;
                case UPLOAD_ERR_CANT_WRITE:
                    $error_message = 'Failed to write file to disk.';
                    break;
                case UPLOAD_ERR_EXTENSION:
                    $error_message = 'File upload stopped by a PHP extension.';
                    break;
                default:
                    $error_message = 'Unknown upload error.';
                    break;
            }
        
            echo json_encode(['error' => $error_message]);
            exit();
        }
    }
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta property="og:title" content="Neuternal File Uploader - Private File Hosting">
    <meta property="og:description" content="Upload your files anonymously and privately. Free and easy to use!">
    <meta property="og:type" content="website">
    <title>Neuternal File Uploader - Private File Hosting</title>
    <link href="https://fonts.googleapis.com/css2?family=Source+Code+Pro:wght@400&display=swap" rel="stylesheet">
    <style>
        .logout-button {
            position: absolute;
            top: 20px;
            right: 20px;
            background-color: #f44336; /* Red */
            color: white;
            border: none;
            padding: 10px 20px;
            cursor: pointer;
            font-size: 16px;
            border-radius: 5px;
        }

        .logout-button:hover {
            background-color: #d32f2f; /* Darker red on hover */
        }

        .allfiles-button {
            position: absolute;
            top: 60px; /* Adjust this to be below the logout button */
            right: 20px; /* Same position from the right */
            background-color: #2196F3; /* Blue */
            color: white;
            border: none;
            padding: 10px 20px;
            cursor: pointer;
            font-size: 17px;
            border-radius: 5px;
            width: 90px;
        }

        .allfiles:hover {
            background-color: #d32f2f; /* Darker red on hover */
        }

        body {
            font-family: 'test', monospace;
            background-color: #0d1238;
            color: #ffffff;
            text-align: center;
            margin: 0;
            padding: 0;
        }
        h1 {
            margin: 20px 0;
            font-size: 2.5em;
            font-weight: bold;
        }
        .drop-area {
            border: 2px dashed #3e3e3e;
            border-radius: 5px;
            padding: 40px;
            margin: 20px auto;
            cursor: pointer;
            transition: border-color 0.3s;
            width: 80%;
            max-width: 600px;
        }
        .drop-area.hover {
            border-color: #ffffff;
        }
        #output {
            margin-top: 20px;
        }
        #progress-container {
            background-color: #3e3e3e;
            border-radius: 5px;
            margin: 20px auto;
            width: 80%;
            max-width: 600px;
            height: 20px;
            overflow: hidden;
        }
        #progress-bar {
            height: 100%;
            width: 0;
            background-color: #4caf50;
            transition: width 0.4s;
        }
        footer {
            margin-top: 40px;
            font-size: 14px;
            color: #bbb;
        }
        .api-example {
            background-color: #0d1238; /* Darker background */
            border: 1px solid #444; /* Subtle border */
            padding: 15px;
            border-radius: 5px;
            margin: 20px auto;
            width: 90%; /* Adjust width as needed */
            max-width: 600px; /* Max width for larger screens */
            color: #ffffff; /* White text */
            font-family: 'test', monospace; /* Consistent font */
            overflow-wrap: break-word; /* Handle long text */
        }

        .api-example h2 {
            margin: 0 0 10px;
            font-size: 18px; /* Adjust as needed */
        }

        .api-example code {
            background-color: #2c2f3a; /* Different shade for code */
            padding: 5px 10px;
            border-radius: 3px;
        }
    </style>
</head>
<body>
<h1>Neuternal File Uploader</h1>
<p>Private File Hosting</p>
<div class="drop-area" id="drop-area">Drag and drop a file here or click to upload (max 500MB)</div>
<div class="api-example">
    <h2>cURL API Example:</h2>
        <code>curl -X POST https://spoofer.mom/fileuploader/ -H "Authorization: <?php echo $_SESSION['fileuploaderusername'];?>" -F "file=@C:\path\to\your\file.txt"</code>
</div>
<input type="file" id="fileElem" style="display:none;">
<div id="output"></div>

<div id="progress-container" style="display: none;">
    <div id="progress-bar"></div>
</div>
<p id="progress-text" style="display:none;">0% uploaded (0 bytes)</p>

<div class="button-container" style="position: absolute; top: 20px; right: 20px;">
    <form action="login/" method="POST" onsubmit="logout()" style="margin: 0;">
        <button type="submit" class="logout-button">Logout</button>
    </form>

    <form action="files/" method="GET" style="margin: 0;">
        <button type="submit" class="allfiles-button" style="background-color: #2196F3;">All Files</button>
    </form>
</div>

<footer>
    <div class="w-full mx-auto max-w-screen-xl p-4 md:flex md:items-center md:justify-between">
        <span class="text-sm text-white-500 sm:text-center">
            Copyright © <script>document.write(new Date().getFullYear())</script> Filedrop.top (https://filedrop.top)
        </span>
    </div>
</footer>

<script>
        function logout() {
            sessionStorage.removeItem('fileuploaderusername');
        }
</script>

<footer>
<p>To report abuse, please contact us at <a href="mailto:reportabuse@spoofer.mom" style="color: #bbb;">reportabuse@spoofer.mom</a>. We check abuse reports very fast, make sure to provide the file name and tell us why you are reporting it!.</p>
</footer>

<script>
    const dropArea = document.getElementById('drop-area');
    const fileElem = document.getElementById('fileElem');
    const output = document.getElementById('output');
    const progressContainer = document.getElementById('progress-container');
    const progressBar = document.getElementById('progress-bar');
    const progressText = document.getElementById('progress-text');
    let firstUpload = true;

    dropArea.addEventListener('click', () => fileElem.click());
    dropArea.addEventListener('dragover', (e) => {
        e.preventDefault();
        dropArea.classList.add('hover');
    });
    dropArea.addEventListener('dragleave', () => dropArea.classList.remove('hover'));
    dropArea.addEventListener('drop', (e) => {
        e.preventDefault();
        dropArea.classList.remove('hover');
        const files = e.dataTransfer.files;
        handleFiles(files);
    });

    fileElem.addEventListener('change', (e) => {
        const files = e.target.files;
        handleFiles(files);
    });

    function resetUI() {
        output.innerHTML = ''; 
        progressBar.style.width = '0%';
        progressText.style.display = 'none';
        progressText.textContent = '0% uploaded (0 bytes)';
        progressContainer.style.display = 'none';
    }

    function handleFiles(files) {
        resetUI();

        if (files.length > 0) {
            const fileSize = files[0].size;
            if (fileSize > 500 * 1024 * 1024) {
                output.innerHTML = 'Error! File size exceeds 500MB.';
                return;
            }

            if (firstUpload) {
                startUpload(files);
            } else {
                setTimeout(() => startUpload(files), 500);
            }

            firstUpload = false;
        }
    }

    function startUpload(files) {
        const formData = new FormData();
        formData.append('file', files[0]);

        progressContainer.style.display = 'block';
        progressText.style.display = 'block';

        const xhr = new XMLHttpRequest();
        xhr.open('POST', 'index.php', true);

        xhr.upload.onprogress = function(e) {
            if (e.lengthComputable) {
                const percentComplete = (e.loaded / e.total) * 100;
                progressBar.style.width = percentComplete + '%';
                progressText.textContent = Math.round(percentComplete) + '% uploaded';
            }
        };

        xhr.onload = function() {
            if (xhr.status === 200) {
                const data = JSON.parse(xhr.responseText);
                if (data.link) {
                    output.innerHTML = `File uploaded successfully! Here is your file link: <a href="${data.link}" target="_blank" style="color: #bbb;">${data.link}</a>`;
                } else {
                    output.innerHTML = `Error! ${data.error}`;
                }
            } else {
                output.innerHTML = 'Upload failed.';
            }
        };

        xhr.send(formData);
    }
</script>
</body>
</html>
