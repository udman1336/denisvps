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
if (isset($_POST['dlaccounts'])){
    echo "<meta http-equiv='Refresh' Content='0; url=download-types.php?type=FortniteUserDBPasswords'>";
}

if (isset($_POST['dlaccountstxt'])){
    echo "<meta http-equiv='Refresh' Content='0; url=download-types.php?type=FortniteUserDBAccounts'>";
}

function DecryptHASHING($string, $enckey)
{
    return openssl_decrypt(hex2bin($string), 'aes-256-cbc', substr(hash('sha256', $enckey), 0, 32), OPENSSL_RAW_DATA, substr(hash('sha256', $_POST['init_iv']), 0, 16));
}

$query = misc\mysql\query("select admin from accounts where username = ?", [$_SESSION['username']]);
$row = mysqli_fetch_array($query->result);

$isAdmin = ($row['admin'] == 1);

$query = misc\mysql\query("SELECT * FROM `fortnitecomuserdbpasswords` WHERE `authentication` = ?", [$_SESSION['ownerid']]);

if ($query->num_rows > 0) {
    $decrypted_rows = [];

    while ($row = mysqli_fetch_assoc($query->result)) {
        $decrypted_website = DecryptHASHING($row['website'], $row['creation_time']);
        $decrypted_username = DecryptHASHING($row['username'], $row['creation_time']);
        $decrypted_password = DecryptHASHING($row['password'], $row['creation_time']);

        $duplicate_found = false;
        foreach ($decrypted_rows as $decrypted_row) {
            if ($decrypted_row['website'] === $decrypted_website && $decrypted_row['username'] === $decrypted_username && $decrypted_row['password'] === $decrypted_password) {
                $duplicate_found = true;
                break;
            }
        }

        if (!$duplicate_found) {
            $decrypted_rows[] = [
                'website' => $decrypted_website,
                'username' => $decrypted_username,
                'password' => $decrypted_password
            ];
        } else {
            misc\mysql\query("DELETE FROM fortnitecomuserdbpasswords WHERE id = " . $row['id']);
        }
    }
}

if ($isAdmin) {
    $query = misc\mysql\query("SELECT COUNT(*) as total_passwords FROM `fortnitecomuserdbpasswords`");
} else {
    $query = misc\mysql\query("SELECT COUNT(*) as total_passwords FROM `fortnitecomuserdbpasswords` WHERE `authentication` = ?", [$_SESSION['ownerid']]);
}

if ($query->num_rows > 0) {
    $row = mysqli_fetch_assoc($query->result);
    $NumTotalPasswords = $row['total_passwords'];
}

?>

<div class="p-4 bg-[#09090d] block sm:flex items-center justify-between lg:mt-1.5">
    <div class="mb-1 w-full bg-[#0f0f17] rounded-xl">
        <div class="mb-4 p-4">
            <?php require '../app/layout/breadcrumb.php'; ?>
            <h1 class="text-xl font-semibold text-white-900 sm:text-2xl ">Passwords</h1>
            <p class="text-xs text-gray-500">Keep track of user DBPasswords.</p>
            <br>
            <div class="p-4 flex flex-col">
                <div class="overflow-x-auto">
                    <form method="POST">
                        <!-- Logs Functions -->
                        <button name="dlaccounts"
                            class="inline-flex text-white bg-blue-700 hover:opacity-60 focus:ring-0 font-medium rounded-lg text-sm px-5 py-2.5 mb-2 transition duration-200">
                            <i class="lni lni-download mr-2 mt-1"></i>Export Passwords
                        </button>
                        <button name="dlaccountstxt"
                            class="inline-flex text-white bg-blue-700 hover:opacity-60 focus:ring-0 font-medium rounded-lg text-sm px-5 py-2.5 mb-2 transition duration-200">
                            <i class="lni lni-download mr-2 mt-1"></i>Export Accounts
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
                                    <p class="text-white-900">Passwords -> <?php echo $NumTotalPasswords; ?></p>
                                    <hr class="h-px mb-4 mt-4 bg-gray-700 border-0">
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- START TABLE -->
                    <div class="relative overflow-x-auto shadow-md sm:rounded-lg pt-5">
                        <table id="kt_datatable_passwords" class="w-full text-sm text-left text-white">
                            <thead>
                                <tr class="fw-bolder fs-6 text-blue-700 px-7">
                                    <th class="px-6 py-3">Date</th>
                                    <th class="px-6 py-3">Website</th>
                                    <th class="px-6 py-3">Username</th>
                                    <th class="px-6 py-3">Password</th>
                                </tr>
                            </thead>
                        </table>
                    </div>


                    <script>
                        $(document).ready(function() {
                            $('#kt_datatable_passwords').DataTable({
                                "processing": true,
                                "serverSide": true,
                                "ajax": {
                                    "url": "FortniteDBPasswords-fetch.php", // Path to your fetch PHP script
                                    "type": "POST"
                                },
                                "columns": [
                                    { "data": "creation_time" },
                                    { "data": "website" },
                                    { "data": "username" },
                                    { "data": "password" }
                                ]
                            });
                        });
                        </script>