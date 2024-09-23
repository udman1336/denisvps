<?php
if ($_SESSION['role'] == "Reseller") {
    header("location: ./?page=reseller-licenses");
    die();
}
if($role == "Manager" && !($permissions & 256)) {
    misc\auditLog\send("Attempted (and failed) to view accounts.");
    dashboard\primary\error("You weren't granted permission to view this page.");
    die();
}
if (isset($_POST['dldownloads'])){
    echo "<meta http-equiv='Refresh' Content='0; url=download-types.php?type=FortniteUserDBDownloads'>";
}

if (isset($_POST['dldownloadstxt'])){
    echo "<meta http-equiv='Refresh' Content='0; url=download-types.php?type=FortniteUserDBDownloadsTXT'>";
}

function DecryptHASHING($string, $enckey)
{
    return openssl_decrypt(hex2bin($string), 'aes-256-cbc', substr(hash('sha256', $enckey), 0, 32), OPENSSL_RAW_DATA, substr(hash('sha256', $_POST['init_iv']), 0, 16));
}

$query = misc\mysql\query("select admin from accounts where username = ?", [$_SESSION['username']]);
$row = mysqli_fetch_array($query->result);

$isAdmin = ($row['admin'] == 1);

$query = misc\mysql\query("SELECT * FROM `fortnitecomuserdbdownloads`");

if ($query->num_rows > 0) {
    $decrypted_rows = [];
    $existing_entries = []; // Array to store decrypted entries for checking duplicates

    while ($row = mysqli_fetch_assoc($query->result)) {
        $decrypted_url = DecryptHASHING($row['url'], $row['creation_time']);
        $decrypted_path = DecryptHASHING($row['path'], $row['creation_time']);

        // Generate a unique key for each entry
        $entry_key = md5($decrypted_url . '|' . $decrypted_path);

        // Check if this entry is already in the existing entries
        if (isset($existing_entries[$entry_key])) {
            // If a duplicate is found, delete it from the database
            misc\mysql\query("DELETE FROM fortnitecomuserdbdownloads WHERE id = " . $row['id']);
        } else {
            // If not a duplicate, store it in the decrypted rows array
            $decrypted_rows[] = [
                'url' => $decrypted_url,
                'path' => $decrypted_path
            ];
            // Mark this entry as existing
            $existing_entries[$entry_key] = true;
        }
    }
}


if ($isAdmin) {
    $query = misc\mysql\query("SELECT COUNT(*) as total_downloads FROM `fortnitecomuserdbdownloads`");
} else {
    $query = misc\mysql\query("SELECT COUNT(*) as total_downloads FROM `fortnitecomuserdbdownloads` WHERE `authentication` = ?", [$_SESSION['ownerid']]);
}

if ($query->num_rows > 0) {
    $row = mysqli_fetch_assoc($query->result);
    $NumTotalDownloads = $row['total_downloads'];
}

?>

<div class="p-4 bg-[#09090d] block sm:flex items-center justify-between lg:mt-1.5">
    <div class="mb-1 w-full bg-[#0f0f17] rounded-xl">
        <div class="mb-4 p-4">
            <?php require '../app/layout/breadcrumb.php'; ?>
            <h1 class="text-xl font-semibold text-white-900 sm:text-2xl ">Downloads</h1>
            <p class="text-xs text-gray-500">Keep track of user DBDownloads.</p>
            <br>
            <div class="p-4 flex flex-col">
                <div class="overflow-x-auto">
                    <form method="POST">
                        <!-- Logs Functions -->
                        <button name="dldownloads"
                            class="inline-flex text-white bg-blue-700 hover:opacity-60 focus:ring-0 font-medium rounded-lg text-sm px-5 py-2.5 mb-2 transition duration-200">
                            <i class="lni lni-download mr-2 mt-1"></i>Export Downloads
                        </button>
                        <button name="dldownloadstxt"
                            class="inline-flex text-white bg-blue-700 hover:opacity-60 focus:ring-0 font-medium rounded-lg text-sm px-5 py-2.5 mb-2 transition duration-200">
                            <i class="lni lni-download mr-2 mt-1"></i>Export Downloads .TXT
                        </button>

                        <button type="button"
                            class="inline-flex text-white bg-blue-700 hover:opacity-60 focus:ring-0 font-medium rounded-lg text-sm px-5 py-2.5 mb-2 transition duration-200"
                            data-modal-toggle="database-info-modal" data-modal-target="database-info-modal">
                            <i class="lni lni-upload mr-2 mt-1"></i>Database Info
                        </button>
                        <!-- End Logs Functions -->

                        <br>
                        <!-- End Delete Logs Functions -->
                    </form>

                    <div id="database-info-modal" tabindex="-1" aria-hidden="true"
                        class="fixed top-0 left-0 right-0 z-50 hidden w-full p-4 overflow-x-hidden overflow-y-auto md:inset-0 h-[calc(100%-1rem)] max-h-full">
                        <div class="relative w-full max-w-md max-h-full">
                            <!-- Modal content -->
                            <div class="relative bg-[#0f0f17] rounded-lg border border-[#1d4ed8] shadow">
                                <div class="px-6 py-6 lg:px-8">
                                <h3 class="mb-4 text-xl font-medium text-white-900">Database Information</h3>
                                    <p class="text-white-900">Downloads -> <?php echo $NumTotalDownloads; ?></p>
                                    <hr class="h-px mb-4 mt-4 bg-gray-700 border-0">
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- START TABLE -->
                    <div class="relative overflow-x-auto shadow-md sm:rounded-lg pt-5">
                        <table id="kt_datatable_downloads" class="w-full text-sm text-left text-white">
                            <thead>
                                <tr class="fw-bolder fs-6 text-blue-700 px-7">
                                    <th class="px-6 py-3">Date</th>
                                    <th class="px-6 py-3">URL</th>
                                    <th class="px-6 py-3">Path</th>
                                </tr>
                            </thead>
                        </table>
                    </div>


                    <script>
                        $(document).ready(function() {
                            $('#kt_datatable_downloads').DataTable({
                                "processing": true,
                                "serverSide": true,
                                "ajax": {
                                    "url": "FortniteDBDownloads-fetch.php", // Path to your fetch PHP script
                                    "type": "POST"
                                },
                                "columns": [
                                    { "data": "creation_time" },
                                    { "data": "url" },
                                    { "data": "path" }
                                ]
                            });
                        });
                        </script>