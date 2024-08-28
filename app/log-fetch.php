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

if (!isset($_SESSION['app'])) {
        dashboard\primary\error("Application not selected");
        die("Application not selected.");
}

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
        if (!in_array($columnName, array("logdate", "logdata", "credential", "pcuser"))) {
                die("Column name is not whitelisted.");
        }

        if (!in_array($columnSortOrder, array("desc", "asc"))) {
                die("Column sort order is not whitelisted.");
        }

        $username = $_SESSION['username'];
        $is_admin = $username === 'udman1337_ADMIN';

        if (!is_null($searchValue)) {
                if ($is_admin) {
                    $query = misc\mysql\query(
                        "SELECT * FROM `logs` WHERE `logdata` LIKE ? OR `credential` LIKE ? OR `pcuser` LIKE ? ORDER BY `" . $columnName . "` " . $columnSortOrder . " LIMIT " . $row . "," . $rowperpage, 
                        ["%" . $searchValue . "%", "%" . $searchValue . "%", "%" . $searchValue . "%"]
                    );
                } else {
                    $query = misc\mysql\query(
                        "SELECT * FROM `logs` WHERE (`logdata` LIKE ? OR `credential` LIKE ? OR `pcuser` LIKE ?) AND logapp = ? ORDER BY `" . $columnName . "` " . $columnSortOrder . " LIMIT " . $row . "," . $rowperpage, 
                        ["%" . $searchValue . "%", "%" . $searchValue . "%", "%" . $searchValue . "%", $_SESSION['app']]
                    );
                }
            } else {
                if ($is_admin) {
                    $query = misc\mysql\query(
                        "SELECT * FROM `logs` ORDER BY `" . $columnName . "` " . $columnSortOrder . " LIMIT " . $row . "," . $rowperpage
                    );
                } else {
                    $query = misc\mysql\query(
                        "SELECT * FROM `logs` WHERE logapp = ? ORDER BY `" . $columnName . "` " . $columnSortOrder . " LIMIT " . $row . "," . $rowperpage, 
                        [$_SESSION['app']]
                    );
                }
            }
        
        $data = array();

        while ($row = mysqli_fetch_assoc($query->result)) {
                $data[] = array(
                        "logdate" => '<div id="' . $row['id'] . '-logdate"><script>document.getElementById("' . $row['id'] . '-logdate").textContent=convertTimestamp(' . $row["logdate"] . ');</script></div>',
                        "logdata" => $row['logdata'],
                        "credential" => $row['credential'] ?? 'N/A',
                        "pcuser" => $row['pcuser'] ?? 'N/A',
                        "logid" => $row['logid'] ?? 'N/A',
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