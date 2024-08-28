<?php
echo '<div class="relative overflow-x-auto shadow-md sm:rounded-lg pt-5">';
echo '<table id="kt_datatable_blacklists" class="w-full text-sm text-left text-white">';
echo '<thead>';
echo '<tr class="fw-bolder fs-6 text-blue-700 px-7">';
echo '<th class="px-6 py-3">Account Name</th>';
echo '<th class="px-6 py-3">Account Role</th>';
echo '<th class="px-6 py-3">Registration IP</th>';
echo '</tr>';
echo '</thead>';
echo '<tbody>';

if ($_SESSION['app']) {
    $query = misc\mysql\query("SELECT * FROM `accounts`");
    if ($query->num_rows > 0) {
        while ($row = mysqli_fetch_array($query->result)) {
            echo '<tr>';
            echo '<td>' . $row["username"] . '</td>';
            echo '<td>' . $row["role"] . '</td>';
            echo '<td>' . $row["registrationip"] . '</td>';
            echo '</tr>';
        }
    }
}
?>
