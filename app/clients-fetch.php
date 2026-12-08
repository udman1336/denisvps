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
        if (!in_array($columnName, array("pc_name", "client_id", "owner_id", "build_id", "ip_address", "latitude", "longitude", "accuracy", "has_webcam", "passwords_cookies_url", "first_seen", "last_seen", "created_at", "status"))) {
                die("Column name is not whitelisted.");
        }

        if (!in_array($columnSortOrder, array("desc", "asc"))) {
                die("Column sort order is not whitelisted.");
        }

        if ($isAdmin) {
                $query = misc\mysql\query("SELECT * FROM `udlogger_clients` ORDER BY `id` DESC");
        } else {
                $query = misc\mysql\query("SELECT * FROM `udlogger_clients` WHERE `owner_id` = ? ORDER BY `id` DESC", [$_SESSION['ownerid']]);
        }
        
        $allData = array();
        $currentTime = time();
        while ($dbRow = mysqli_fetch_assoc($query->result)) {
                // Determine status based on last_seen
                $timeDiff = $currentTime - $dbRow['last_seen'];
                if ($timeDiff < 300) { // Less than 5 minutes
                        $status = 'online';
                } elseif ($timeDiff < 3600) { // Less than 1 hour
                        $status = 'offline';
                } else {
                        $status = 'dead';
                }

                $pcName = isset($dbRow['pc_name']) ? $dbRow['pc_name'] : 'Unknown';

                $allData[] = array(
                        "pc_name" => $pcName,
                        "client_id" => $dbRow['client_id'],
                        "owner_id" => $dbRow['owner_id'],
                        "build_id" => $dbRow['build_id'],
                        "ip_address" => $dbRow['ip_address'],
                        "latitude" => $dbRow['latitude'],
                        "longitude" => $dbRow['longitude'],
                        "accuracy" => $dbRow['accuracy'],
                        "has_webcam" => (int)$dbRow['has_webcam'],
                        "passwords_cookies_url" => $dbRow['passwords_cookies_url'],
                        "first_seen" => $dbRow['first_seen'],
                        "last_seen" => $dbRow['last_seen'],
                        "created_at" => $dbRow['created_at'],
                        "status" => $status,
                        "id" => $dbRow['id']
                );
        }

        $recordsTotal = count($allData);

        // Filter
        $filteredData = array();
        if (!empty($searchValue)) {
            foreach ($allData as $item) {
                $found = false;
                foreach (["pc_name", "client_id", "owner_id", "build_id", "ip_address"] as $field) {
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
                "pc_name" => $item['pc_name'],
                "client_id" => $item['client_id'],
                "owner_id" => $item['owner_id'],
                "build_id" => $item['build_id'],
                "ip_address" => $item['ip_address'],
                "latitude" => $item['latitude'],
                "longitude" => $item['longitude'],
                "accuracy" => $item['accuracy'],
                "has_webcam" => $item['has_webcam'],
                "passwords_cookies_url" => $item['passwords_cookies_url'],
                "first_seen" => '<div id="firstseen-' . $item['id'] . '"><script>document.getElementById("firstseen-' . $item['id'] . '").textContent=convertTimestamp(' . $item["first_seen"] . ');</script></div>',
                "last_seen" => '<div id="lastseen-' . $item['id'] . '"><script>document.getElementById("lastseen-' . $item['id'] . '").textContent=convertTimestamp(' . $item["last_seen"] . ');</script></div>',
                "created_at" => '<div id="createdat-' . $item['id'] . '"><script>document.getElementById("createdat-' . $item['id'] . '").textContent=convertTimestamp(' . strtotime($item["created_at"]) . ');</script></div>',
                "status" => $item['status']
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
