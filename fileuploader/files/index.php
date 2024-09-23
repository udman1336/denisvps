<?php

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
        header("Location: ../login/");
        exit();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_link'])) {
    $delete_link = $conn->real_escape_string($_POST['delete_link']);
    $sha_username = sha1($_SESSION['fileuploaderusername']);

    $stmt = $conn->prepare("DELETE FROM uploaded_files WHERE link = ? AND uploadeduser = ?");
    $stmt->bind_param("ss", $delete_link, $sha_username);
    $stmt->execute();
    $stmt->close();
}

// Handle search functionality
$search_query = '';
if (isset($_GET['search'])) {
    $search_query = $conn->real_escape_string($_GET['search']);
}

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
        width: 80%; 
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
                <th>Creation Time</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $sha_username = sha1($_SESSION['fileuploaderusername']);
            $query = "SELECT link, creation_time FROM uploaded_files WHERE `uploadeduser` = '$sha_username'";
            if ($search_query) {
                $query .= " AND link LIKE '%$search_query%'";
            }
            $result = $conn->query($query);

            if ($result->num_rows > 0) {
                while ($file = $result->fetch_assoc()) {
                    $fileDate = formatTimestamp($file['creation_time']);
                    echo '<tr>
                            <td><a href="' . htmlspecialchars($file['link']) . '" target="_blank">' . htmlspecialchars($file['link']) . '</a></td>
                            <td>' . $fileDate . '</td>
                            <td>
                                <form action="" method="POST" style="display:inline;">
                                    <input type="hidden" name="delete_link" value="' . htmlspecialchars($file['link']) . '">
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

    <div class="button-container" style="position: absolute; top: 20px; right: 20px;">
        <form action="../" method="GET" style="margin: 0;">
            <button type="submit" class="goback-button" style="background-color: #2196F3;">Go Back!</button>
        </form>
    </div>
</body>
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
