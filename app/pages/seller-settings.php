<?php
if ($_SESSION['role'] != "seller") {
    misc\auditLog\send("Attempted (and failed) to view seller settings.");
    dashboard\primary\error("Non-Sellers aren't allowed here.");
    die();
}
if(!isset($_SESSION['app'])) {
    dashboard\primary\error("Application not selected");
    die("Application not selected.");
}
if (isset($_POST['refreshseller'])) {
    $algos = array(
        'ripemd128',
        'md5',
        'md4',
        'tiger128,4',
        'haval128,3',
        'haval128,4',
        'haval128,5'
    );
    $sellerkey = hash($algos[array_rand($algos)], misc\etc\generateRandomString());
    misc\mysql\query("UPDATE `apps` SET `sellerkey` = ? WHERE `secret` = ?",[$sellerkey, $_SESSION['app']]);
    dashboard\primary\success("Successfully reset seller key");
    misc\cache\purge('KeyAuthAppSeller:' . $_SESSION['sellerkey']);
}

if (isset($_POST['whitelist'])) {
    $whitelistedIp = misc\etc\sanitize($_POST['whitelistedIp']);
    $whitelistedRestrictions = misc\etc\sanitize($_POST['restrictions']);
    if (!filter_var($whitelistedIp, FILTER_VALIDATE_IP) && !is_null($whitelistedIp)) {
        dashboard\primary\error("You didn't enter a valid IP address");
    }
    else {
        misc\mysql\query("UPDATE `apps` SET `sellerApiWhitelist` = ? WHERE `secret` = ?",[$whitelistedIp, $_SESSION['app']]);
        dashboard\primary\success("Successfully whitelisted IP");
        misc\cache\purge('KeyAuthAppSeller:' . $_SESSION['sellerkey']);
    }
}

if (isset($_POST['delSellerWhitelist'])){
    $query = misc\mysql\query("UPDATE `apps` SET `sellerApiWhitelist` = NULL WHERE `secret` = ?", [$_SESSION['app']]);
    if ($query !== false) {
        dashboard\primary\success("Successfully removed the IP from the Seller API whitelist!");
    } else {
        dashboard\primary\error("Failed to remove the IP from the Seller API whitelist!");
    }
}

if (isset($_POST["addTeleBot"])){
    dashboard\primary\error("Coming soon");
}
?>

<?php
    $query = misc\mysql\query("SELECT `sellerkey`, `sellerApiWhitelist` FROM `apps` WHERE `secret` = ?",[$_SESSION['app']]);
    if ($query->num_rows > 0) {
        while ($row = mysqli_fetch_array($query->result)) {
            $sellerkey = $row['sellerkey'];
            $whitelistedIp = $row['sellerApiWhitelist'];
        }
    }
?>

<div class="p-4 bg-[#09090d] block sm:flex items-center justify-between lg:mt-1.5">
    <div class="mb-1 w-full bg-[#0f0f17] rounded-xl">
        <div class="mb-4 p-4">
            <?php require '../app/layout/breadcrumb.php'; ?>
            <h1 class="text-xl font-semibold text-white-900 sm:text-2xl ">Seller Settings</h1>
            <p class="text-xs text-gray-500">Manage your seller settings here.</p>
            <br>
            <div class="p-4 flex flex-col">
                <div class="overflow-x-auto">
                    <!-- Seller Settings Functions -->
                    <form method="POST">

                        <button type="button"
                            class="inline-flex text-white bg-green-700 hover:opacity-60 focus:ring-0 font-medium rounded-lg text-sm px-5 py-2.5 mb-2 transition duration-200"
                            data-modal-target="whitelist-seller-ip" data-modal-toggle="whitelist-seller-ip">
                            <i class="lni lni-circle-plus mr-2 mt-1"></i>Whitelist IP
                        </button>

                        <br>

                        <button type="button"
                            class="inline-flex text-white bg-red-700 hover:opacity-60 focus:ring-0 font-medium rounded-lg text-sm px-5 py-2.5 mb-2 transition duration-200"
                            data-modal-toggle="refresh-seller-key-modal" data-modal-target="refresh-seller-key-modal">
                            <i class="lni lni-reload mr-2 mt-1"></i>Reset Seller Key
                        </button>
                    </form>
                    <!-- End Seller Settings Functions -->

                    <br><br>
                    <div class="relative mb-4">
                        <input type="text" id="sellerkeydisplay" name="sellerkeydisplay"
                            class="transition duration-500 block px-2.5 pb-2.5 pt-4 w-full text-sm text-white bg-transparent rounded-lg border-1 border-gray-700 appearance-none focus:ring-0 peer blur-sm hover:blur-none"
                            value="<?= $sellerkey; ?>" readonly></input>
                        <label for="sellerkeydisplay"
                            class="absolute text-sm text-gray-400 duration-300 transform -translate-y-4 scale-75 top-2 z-10 origin-[0] bg-[#0f0f17] px-2 peer-focus:px-2 peer-focus:text-blue-600 peer-placeholder-shown:scale-100 peer-placeholder-shown:-translate-y-1/2 peer-placeholder-shown:top-1/2 peer-focus:top-2 peer-focus:scale-75 peer-focus:-translate-y-4 left-1">Seller
                            Key</label>
                    </div>

                    <!-- Refresh Seller Key Modal -->
                    <div id="refresh-seller-key-modal" tabindex="-1"
                        class="fixed top-0 left-0 right-0 z-50 hidden p-4 overflow-x-hidden overflow-y-auto md:inset-0 h-[calc(100%-1rem)] max-h-full">
                        <div class="relative w-full max-w-md max-h-full">
                            <div class="relative bg-[#0f0f17] border border-red-700 rounded-lg shadow">
                                <div class="p-6 text-center">
                                    <div class="flex items-center p-4 mb-4 text-sm text-white border border-yellow-500 rounded-lg bg-[#0f0f17]"
                                        role="alert">
                                        <span class="sr-only">Info</span>
                                        <div>
                                            <span class="font-medium">Notice!</span> You're about to reset your seller
                                            key. This can not be undone.
                                            </b>
                                        </div>
                                    </div>
                                    <h3 class="mb-5 text-lg font-normal text-gray-200">Are you sure you want to reset
                                        your seller key?</h3>
                                    <form method="POST">
                                        <button data-modal-hide="refresh-seller-key-modal" name="refreshseller"
                                            class="text-white bg-red-600 hover:bg-red-800 focus:ring-4 focus:outline-none focus:ring-red-300 font-medium rounded-lg text-sm inline-flex items-center px-5 py-2.5 text-center mr-2">
                                            Yes, I'm sure
                                        </button>
                                        <button data-modal-hide="refresh-seller-key-modal" type="button"
                                            class="inline-flex text-white bg-gray-700 hover:opacity-60 focus:ring-0 font-medium rounded-lg text-sm px-5 py-2.5 mb-2 transition duration-200">No,
                                            cancel</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                    <!-- End Delete All Unused Keys Modal -->

                    <!-- Whitelist IP Seller Key Modal -->
                    <div id="whitelist-seller-ip" tabindex="-1"
                        class="fixed top-0 left-0 right-0 z-50 hidden p-4 overflow-x-hidden overflow-y-auto md:inset-0 h-[calc(100%-1rem)] max-h-full">
                        <div class="relative w-full max-w-md max-h-full">
                            <div class="relative bg-[#0f0f17] border border-red-700 rounded-lg shadow">
                                <div class="p-6 text-center">
                                    <form method="post">
                                        <div class="flex items-center p-4 mb-4 text-sm text-white border border-yellow-500 rounded-lg bg-[#0f0f17]"
                                            role="alert">
                                            <span class="sr-only">Info</span>
                                            <div>
                                                <span class="font-medium">Notice!</span> You're about to whitelist this
                                                IP,
                                                restricting all other IPs access to any seller api function with your
                                                seller
                                                key!
                                                </b>
                                            </div>
                                        </div>

                                        <div class="relative mb-4">
                                            <input type="text" id="whitelistedIp" name="whitelistedIp"
                                                class="block px-2.5 pb-2.5 pt-4 w-full text-sm text-white bg-transparent rounded-lg border-1 border-gray-700 appearance-none focus:ring-0 peer blur-sm hover:blur-none"
                                                value="<?= $whitelistedIp;?>" placeholder="0.0.0.0">

                                            <label for="whitelistedIp"
                                                class="absolute text-sm text-gray-400 duration-300 transform -translate-y-4 scale-75 top-2 z-10 origin-[0] bg-[#0f0f17] px-2 peer-focus:px-2 peer-focus:text-blue-600 peer-placeholder-shown:scale-100 peer-placeholder-shown:-translate-y-1/2 peer-placeholder-shown:top-1/2 peer-focus:top-2 peer-focus:scale-75 peer-focus:-translate-y-4 left-1">Whitelist
                                                IP</label>
                                        </div>

                                        <button data-modal-hide="whitelist-seller-ip" name="whitelist"
                                            class="text-white bg-green-600 hover:bg-green-800 focus:ring-4 focus:outline-none focus:ring-green-300 font-medium rounded-lg text-sm inline-flex items-center px-5 py-2.5 text-center mr-2">
                                            Yes, I'm sure
                                        </button>
                                        <button name="delSellerWhitelist"
                                            class="text-white bg-red-600 hover:bg-red-800 focus:ring-4 focus:outline-none focus:ring-red-300 font-medium rounded-lg text-sm inline-flex items-center px-5 py-2.5 text-center mr-2">
                                            Clear Current IP
                                        </button>
                                        <button data-modal-hide="whitelist-seller-ip" type="button"
                                            class="inline-flex text-white bg-gray-700 hover:opacity-60 focus:ring-0 font-medium rounded-lg text-sm px-5 py-2.5 mb-2 transition duration-200">No,
                                            cancel</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                    <!-- End Whitelist IP Seller Key Modal -->
