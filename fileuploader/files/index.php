<?php
ob_start();

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$servername = "localhost";
$username = "keyauth";
$password = "mynewpassword";
$database = "fileuploader";

$conn = new mysqli($servername, $username, $password, $database);

if ($conn->connect_error) {
    die(json_encode(['error' => 'Connection failed: ' . $conn->connect_error]));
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

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if (isset($_SESSION['fileuploaderusername'])) {
        $username = $_SESSION['fileuploaderusername'];
        $sha_username = sha1($username);
        $query = $conn->query("SELECT * FROM `users` WHERE `username` = '$sha_username'");
        if ($query->num_rows <= 0) {
            header("Location: ../login/");
            exit();
        }
    } else {
        header("Location: ../login/");
        exit();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_link'])) {
    $delete_link = $conn->real_escape_string($_POST['delete_link']);
    
    $stmt = $conn->prepare("SELECT contents FROM uploaded_files WHERE link = ?");
    $stmt->bind_param("s", $delete_link);
    
    $stmt->execute();
    
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $content = $row['contents'];

        $stmt->close();
        
        $stmt = $conn->prepare("DELETE FROM uploaded_files WHERE link = ?");
        $stmt->bind_param("s", $delete_link);
        $stmt->execute();

        $stmt = $conn->prepare("DELETE FROM customencryptiondb2 WHERE stringkey = ?");
        $stmt->bind_param("s", $content);
        $stmt->execute();
    }
    
    $stmt->close();
}


$admin_check_query = "SELECT admin FROM users WHERE `username` = '$sha_username'";
$admin_result = $conn->query($admin_check_query);
$is_admin = $admin_result->fetch_assoc()['admin'];

$search_query = '';
if (isset($_GET['search'])) {
    $search_query = $conn->real_escape_string($_GET['search']);
}

function getUserTimezone() {
    $ip = get_client_ip();
    $response = file_get_contents("http://ip-api.com/json/{$ip}");
    $data = json_decode($response, true);
    return isset($data['timezone']) ? $data['timezone'] : 'UTC'; // Default to UTC if not available
}

date_default_timezone_set(getUserTimezone());

function formatTimestamp($timestamp) {
    return date('Y-m-d \@ g:i A', $timestamp);
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Your Uploaded Files</title>
    <link href="https://fonts.googleapis.com/css2?family=Source+Code+Pro:wght@400&display=swap" rel="stylesheet">
    <style>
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
        table {
            margin: 20px auto;
            padding: 20px;
            max-width: 90%;
            background-color: #2c2f3a;
            border-radius: 5px;
            border-collapse: collapse;
        }
        th, td {
            padding: 15px;
            border: 1px solid #444;
            text-align: left;
        }
        th {
            background-color: #1a1d24;
        }
        tr:nth-child(even) {
            background-color: #1c1f27;
        }
        a {
            color: #bbb;
            text-decoration: none;
        }
        a:hover {
            text-decoration: underline;
        }
        .delete-button {
            background-color: #f44336; /* Red */
            color: white;
            border: none;
            padding: 5px 10px;
            cursor: pointer;
            border-radius: 5px;
        }
        .delete-button:hover {
            background-color: #d32f2f; /* Darker red on hover */
        }

        .goback-button {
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

        .goback:hover {
            background-color: #d32f2f; /* Darker red on hover */
        }
    </style>
</head>
<body>
    <h1>Your Uploaded Files</h1>
    
    <div style="margin: 20px;">
    <input type="text" id="search" placeholder="Search For A Link..." style="
        width: 70%; 
        padding: 10px; 
        border: 2px solid #444; 
        border-radius: 5px; 
        background-color: #2c2f3a; 
        color: #fff; 
        font-family: 'test', monospace; 
        transition: border-color 0.3s; 
    " oninput="filterTable()">
</div>

    
    <table>
        <thead>
            <tr>
                <th>Link</th>
                <th>Downloads</th>
                <th>Creation Time</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $sha_username = sha1($_SESSION['fileuploaderusername']);
            $query = "SELECT link, views, creation_time FROM uploaded_files";

            if ($is_admin != 1) {
                $query .= " WHERE `uploadeduser` = '$sha_username'";
            }
            
            if ($search_query) {
                $query .= ($is_admin == 1) ? " WHERE" : " AND";
                $query .= " link LIKE '%$search_query%'";
            }

            $query .= " ORDER BY `creation_time` DESC";
            $result = $conn->query($query);

            if ($result->num_rows > 0) {
                while ($file = $result->fetch_assoc()) {
                    $fileDate = formatTimestamp($file['creation_time']);
                    
                    $full_link = htmlspecialchars($file['link']);
                    $downloads = htmlspecialchars($file['views']);

                    $characteramount = 80;
                    
                    $display_link = (strlen($full_link) > $characteramount) ? '...' . substr($full_link, -$characteramount) : $full_link;
                
                    echo '<tr>
                            <td><a href="' . $full_link . '" target="_blank">' . $display_link . '</a></td>
                            <td>' . $downloads . '</td>
                            <td>' . $fileDate . '</td>
                            <td>
                                <form action="" method="POST" style="display:inline;">
                                    <input type="hidden" name="delete_link" value="' . $full_link . '">
                                    <button type="submit" class="delete-button">Delete</button>
                                </form>
                            </td>
                          </tr>';
                }
                
            } else {
                echo '<tr><td colspan="3">No files uploaded yet.</td></tr>';
            }
            ?>
        </tbody>
    </table>
</body>
<?php include '../includes/sidebar.php'; ?>
<script>
    function filterTable() {
        const input = document.getElementById('search');
        const filter = input.value.toLowerCase();
        const table = document.querySelector('table');
        const rows = table.getElementsByTagName('tr');

        for (let i = 1; i < rows.length; i++) { // Start at 1 to skip the header
            const cells = rows[i].getElementsByTagName('td');
            let found = false;

            for (let j = 0; j < cells.length; j++) {
                if (cells[j]) {
                    const txtValue = cells[j].textContent || cells[j].innerText;
                    if (txtValue.toLowerCase().indexOf(filter) > -1) {
                        found = true;
                    }
                }
            }

            rows[i].style.display = found ? "" : "none";
        }
    }
</script>

</html>
