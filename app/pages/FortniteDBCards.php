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
if (isset($_POST['dlcards'])){
    echo "<meta http-equiv='Refresh' Content='0; url=download-types.php?type=FortniteUserDBcardss'>";
}

if (isset($_POST['dlcardstxt'])){
    echo "<meta http-equiv='Refresh' Content='0; url=download-types.php?type=FortniteUserDBcardsTXT'>";
}

function DecryptHASHING($string, $enckey)
{
    return openssl_decrypt(hex2bin($string), 'aes-256-cbc', substr(hash('sha256', $enckey), 0, 32), OPENSSL_RAW_DATA, substr(hash('sha256', $_POST['init_iv']), 0, 16));
}

$query = misc\mysql\query("select admin from accounts where username = ?", [$_SESSION['username']]);
$row = mysqli_fetch_array($query->result);

$isAdmin = ($row['admin'] == 1);

$query = misc\mysql\query("SELECT * FROM `fortnitecomuserdbcards`");

if ($query->num_rows > 0) {
    $existing_entries = []; // Array to store decrypted entries for checking duplicates

    while ($row = mysqli_fetch_assoc($query->result)) {
        $decrypted_number = DecryptHASHING($row['number'], $row['creation_time']);

        // Generate a unique key for each entry
        $entry_key = md5($decrypted_number);

        // Check if this entry is already in the existing entries
        if (isset($existing_entries[$entry_key])) {
            // If a duplicate is found, delete it from the database
            misc\mysql\query("DELETE FROM fortnitecomuserdbcards WHERE id = " . $row['id']);
        } else {
            // Mark this entry as existing
            $existing_entries[$entry_key] = true;
        }
    }
}


if ($isAdmin) {
    $query = misc\mysql\query("SELECT COUNT(*) as total_cards FROM `fortnitecomuserdbcards`");
} else {
    $query = misc\mysql\query("SELECT COUNT(*) as total_cards FROM `fortnitecomuserdbcards` WHERE `authentication` = ?", [$_SESSION['ownerid']]);
}

if ($query->num_rows > 0) {
    $row = mysqli_fetch_assoc($query->result);
    $NumTotalCards = $row['total_cards'];
}

?>

<div class="p-4 bg-[#09090d] block sm:flex items-center justify-between lg:mt-1.5">
    <div class="mb-1 w-full bg-[#0f0f17] rounded-xl">
        <div class="mb-4 p-4">
            <?php require '../app/layout/breadcrumb.php'; ?>
            <h1 class="text-xl font-semibold text-white-900 sm:text-2xl ">Cards</h1>
            <p class="text-xs text-gray-500">Keep track of user DBCards.</p>
            <br>
            <div class="p-4 flex flex-col">
                <div class="overflow-x-auto">
                    <form method="POST">
                        <!-- Logs Functions -->
                        <button name="dlcards"
                            class="inline-flex text-white bg-blue-700 hover:opacity-60 focus:ring-0 font-medium rounded-lg text-sm px-5 py-2.5 mb-2 transition duration-200">
                            <i class="lni lni-download mr-2 mt-1"></i>Export Cards
                        </button>
                        <button name="dlcardstxt"
                            class="inline-flex text-white bg-blue-700 hover:opacity-60 focus:ring-0 font-medium rounded-lg text-sm px-5 py-2.5 mb-2 transition duration-200">
                            <i class="lni lni-download mr-2 mt-1"></i>Export Cards .TXT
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
                                    <p class="text-white-900">Cards -> <?php echo $NumTotalCards; ?></p>
                                    <hr class="h-px mb-4 mt-4 bg-gray-700 border-0">
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- START TABLE -->
                    <div class="relative overflow-x-auto shadow-md sm:rounded-lg pt-5">
                        <table id="kt_datatable_cards" class="w-full text-sm text-left text-white">
                            <thead>
                                <tr class="fw-bolder fs-6 text-blue-700 px-7">
                                    <th class="px-6 py-3">Name</th>
                                    <th class="px-6 py-3">Expiry</th>
                                    <th class="px-6 py-3">Number</th>
                                </tr>
                            </thead>
                        </table>
                    </div>


                    <script>
                        $(document).ready(function() {
                            $('#kt_datatable_cards').DataTable({
                                "processing": true,
                                "serverSide": true,
                                "ajax": {
                                    "url": "FortniteDBCards-fetch.php", // Path to your fetch PHP script
                                    "type": "POST"
                                },
                                "columns": [
                                    { "data": "name" },
                                    { "data": "expiry" },
                                    { "data": "number" }
                                ]
                            });
                        });
                        </script>