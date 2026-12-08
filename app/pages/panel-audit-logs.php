<?php
if ($_SESSION['role'] == "Reseller") {
    header("location: ./?page=reseller-licenses");
    die();
}
// Only allow developers/admins to view panel audit logs
if (!in_array($_SESSION['role'], array("developer", "seller"))) {
    dashboard\primary\error("You do not have permission to view panel audit logs.");
    die();
}
?>

<div class="p-4 bg-[#09090d] block sm:flex items-center justify-between lg:mt-1.5">
    <div class="mb-1 w-full bg-[#0f0f17] rounded-xl">
        <div class="mb-4 p-4">
            <?php require '../app/layout/breadcrumb.php'; ?>
            <h1 class="text-xl font-semibold text-white-900 sm:text-2xl">Panel Audit Logs</h1>
            <p class="text-xs text-gray-500">History of your actions on the UdLogger panel.</p>
            <br>
            <div class="p-4 flex flex-col">
                <div class="overflow-x-auto">
                    <!-- START TABLE -->
                    <div class="relative overflow-x-auto shadow-md sm:rounded-lg pt-5">
                        <table id="kt_datatable_panel_audit" class="w-full text-sm text-left text-white">
                            <thead>
                                <tr class="fw-bolder fs-6 text-blue-700 px-7">
                                    <th class="px-6 py-3">Username</th>
                                    <th class="px-6 py-3">Action</th>
                                    <th class="px-6 py-3">Details</th>
                                    <th class="px-6 py-3">IP Address</th>
                                    <th class="px-6 py-3">Time</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                    $query = misc\mysql\query("SELECT * FROM `panel_audit_logs` WHERE `username` = ? ORDER BY `timestamp` DESC", [$_SESSION['username']]);
                                    if ($query->num_rows > 0) {
                                        while ($row = mysqli_fetch_array($query->result)) {
                                            echo "<tr>";
                                            echo "  <td class='px-6 py-4'>" . htmlspecialchars($row["username"]) . "</td>";
                                            echo "  <td class='px-6 py-4'>" . htmlspecialchars($row["action"]) . "</td>";
                                            echo "  <td class='px-6 py-4'>" . htmlspecialchars($row["details"]) . "</td>";
                                            echo "  <td class='px-6 py-4'>" . htmlspecialchars($row["ip"]) . "</td>";
                                            echo "  <td class='px-6 py-4'><script>document.write(convertTimestamp(" . $row["timestamp"] . "));</script></td>";
                                            echo "</tr>";
                                        }
                                    }
                                ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    $('#kt_datatable_panel_audit').DataTable({
        "order": [[ 4, "desc" ]],
        "pageLength": 25,
        "language": {
            "emptyTable": "No audit logs found"
        }
    });
});
</script>
