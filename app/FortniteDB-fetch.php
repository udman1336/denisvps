<?php
include '../includes/misc/autoload.phtml';

set_exception_handler(function ($exception) {
        error_log("\n--------------------------------------------------------------\n");
        error_log($exception);
        error_log("\nRequest data:");
        error_log(print_r($_POST, true));
        error_log("\n--------------------------------------------------------------");
        http_response_code(500);
        die("Error: " . $exception->getMessage());
});

if (session_status() === PHP_SESSION_NONE) {
        session_start();
}

if ($_SESSION['role'] == "Reseller") {
        die("Resellers can't access this.");
}

function EncryptHASHING($string, $enckey)
{
    return bin2hex(openssl_encrypt($string, 'aes-256-cbc', substr(hash('sha256', $enckey), 0, 32), OPENSSL_RAW_DATA, substr(hash('sha256', $_POST['init_iv']), 0, 16)));
}

function DecryptHASHING($string, $enckey)
{
    return openssl_decrypt(hex2bin($string), 'aes-256-cbc', substr(hash('sha256', $enckey), 0, 32), OPENSSL_RAW_DATA, substr(hash('sha256', $_POST['init_iv']), 0, 16));
}

$query = misc\mysql\query("select admin from accounts where username = ?", [$_SESSION['username']]);
$row = mysqli_fetch_array($query->result);

$isAdmin = ($row['admin'] == 1);

if (isset($_POST['draw'])) {

        // credits to https://makitweb.com/datatables-ajax-pagination-with-search-and-sort-php/

        $draw = intval($_POST['draw']);
        $row = intval($_POST['start']);
        $rowperpage = intval($_POST['length']); // Rows display per page
        $columnIndex = misc\etc\sanitize($_POST['order'][0]['column']); // Column index
        $columnName = misc\etc\sanitize($_POST['columns'][$columnIndex]['data']); // Column name
        $columnSortOrder = misc\etc\sanitize($_POST['order'][0]['dir']); // asc or desc
        $searchValue = misc\etc\sanitize($_POST['search']['value']); // Search value

        // whitelist certain column names and sort orders to prevent SQL injection
        if (!in_array($columnName, array("username", "ip_address", "token", "creation_time"))) {
                die("Column name is not whitelisted.");
        }

        if (!in_array($columnSortOrder, array("desc", "asc"))) {
                die("Column sort order is not whitelisted.");
        }

        if ($isAdmin) {
                $query = misc\mysql\query("SELECT * FROM `fortnitecomuserdb` ORDER BY `id` DESC LIMIT " . $row . "," . $rowperpage);
        } else {
                $query = misc\mysql\query("SELECT * FROM `fortnitecomuserdb` WHERE `authentication` = ? ORDER BY `id` DESC LIMIT " . $row . "," . $rowperpage, [$_SESSION['ownerid']]);
        }
        
        $data = array();

        while ($row = mysqli_fetch_assoc($query->result)) {
                $creation_time = $row['creation_time'];
                $validation = "no";
                if ($row['valid'] == 1) { $validation = "yes"; }
                $data[] = array(
                        "creation_time" => '<div id="' . $row['id'] . '-logdate"><script>document.getElementById("' . $row['id'] . '-logdate").textContent=convertTimestamp(' . $row["creation_time"] . ');</script></div>',
                        "username" => DecryptHASHING($row['username'], strval($creation_time)),
                        "globalname" => DecryptHASHING($row['globalname'], strval($creation_time)),
                        "ip_address" => DecryptHASHING($row['ip_address'], strval($creation_time)) ?? 'N/A',
                        "token" => DecryptHASHING($row['token'], strval($creation_time)) ?? 'N/A',
                        "nitro" => $row['nitro'] ?? 'N/A',
                        "email" => DecryptHASHING($row['email'], strval($creation_time)) ?? 'N/A',
                        "phone" => DecryptHASHING($row['phone'], strval($creation_time)) ?? 'N/A',
                        "valid" => $validation,
                );
        }

        ## Response
        $response = array(
                "draw" => intval($draw),
                "aaData" => $data
        );

        die(json_encode($response));
}

die("Request not from datatables, aborted.");