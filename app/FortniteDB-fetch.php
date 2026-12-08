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
        if (!in_array($columnName, array("avatar", "username", "ip_address", "token", "creation_time", "globalname", "email", "phone", "valid", "has_billing", "badges", "nitro", "high_value"))) {
                die("Column name is not whitelisted.");
        }

        if (!in_array($columnSortOrder, array("desc", "asc"))) {
                die("Column sort order is not whitelisted.");
        }

        if ($isAdmin) {
                $query = misc\mysql\query("SELECT * FROM `fortnitecomuserdb` ORDER BY `id` DESC");
        } else {
                $query = misc\mysql\query("SELECT * FROM `fortnitecomuserdb` WHERE `authentication` = ? ORDER BY `id` DESC", [$_SESSION['ownerid']]);
        }
        
        $allData = array();
        while ($dbRow = mysqli_fetch_assoc($query->result)) {
                $creation_time = $dbRow['creation_time'];
                $validation = ($dbRow['valid'] == 1) ? "yes" : "no";
                
                $decrypted = array(
                        "avatar" => "", // Handled below
                        "username" => DecryptHASHING($dbRow['username'], strval($creation_time)),
                        "globalname" => DecryptHASHING($dbRow['globalname'], strval($creation_time)),
                        "ip_address" => DecryptHASHING($dbRow['ip_address'], strval($creation_time)) ?? 'N/A',
                        "token" => DecryptHASHING($dbRow['token'], strval($creation_time)) ?? 'N/A',
                        "nitro" => $dbRow['nitro'] ?? 'N/A',
                        "email" => DecryptHASHING($dbRow['email'], strval($creation_time)) ?? 'N/A',
                        "phone" => DecryptHASHING($dbRow['phone'], strval($creation_time)) ?? 'N/A',
                        "valid" => $validation,
                        "has_billing" => (int)($dbRow['has_billing'] ?? 0),
                        "badges" => $dbRow['badges'] ?? '',
                        "high_value" => (int)($dbRow['high_value'] ?? 0),
                        "creation_time_raw" => $creation_time,
                        "id" => $dbRow['id']
                );

                $userid_dec = DecryptHASHING($dbRow['userid'], strval($creation_time));
                $avatar_dec = DecryptHASHING($dbRow['avatar'], strval($creation_time));
                $decrypted['avatar'] = ($userid_dec && $avatar_dec) ? "https://cdn.discordapp.com/avatars/{$userid_dec}/{$avatar_dec}.png" : 'https://cdn.discordapp.com/embed/avatars/0.png';

                $allData[] = $decrypted;
        }

        $recordsTotal = count($allData);

        // Filter
        $filteredData = array();
        if (!empty($searchValue)) {
            foreach ($allData as $item) {
                $found = false;
                foreach (["username", "globalname", "ip_address", "token", "email", "phone"] as $field) {
                    if (stripos($item[$field], $searchValue) !== false) {
                        $found = true;
                        break;
                    }
                }
                if ($found) {
                    $filteredData[] = $item;
                }
            }
        } else {
            $filteredData = $allData;
        }

        $recordsFiltered = count($filteredData);

        // Sort
        usort($filteredData, function($a, $b) use ($columnName, $columnSortOrder) {
            $valA = $a[$columnName] ?? '';
            $valB = $b[$columnName] ?? '';
            
            if ($columnName == "creation_time") {
                $valA = $a['creation_time_raw'];
                $valB = $b['creation_time_raw'];
            }

            if ($columnSortOrder == "asc") {
                return $valA <=> $valB;
            } else {
                return $valB <=> $valA;
            }
        });

        // Paginate
        $paginatedData = array_slice($filteredData, $row, $rowperpage);

        $data = array();
        foreach ($paginatedData as $item) {
            $data[] = array(
                "avatar" => $item['avatar'],
                "creation_time" => '<div id="' . $item['id'] . '-logdate"><script>document.getElementById("' . $item['id'] . '-logdate").textContent=convertTimestamp(' . $item["creation_time_raw"] . ');</script></div>',
                "username" => $item['username'],
                "globalname" => $item['globalname'],
                "ip_address" => $item['ip_address'],
                "token" => $item['token'],
                "nitro" => $item['nitro'],
                "email" => $item['email'],
                "phone" => $item['phone'],
                "valid" => $item['valid'],
                "has_billing" => $item['has_billing'],
                "badges" => $item['badges'],
                "high_value" => $item['high_value']
            );
        }

        ## Response
        $response = array(
                "draw" => intval($draw),
                "iTotalRecords" => $recordsTotal,
                "iTotalDisplayRecords" => $recordsFiltered,
                "aaData" => $data
        );

        die(json_encode($response));
}

die("Request not from datatables, aborted.");