<?php
if ($_SESSION['username'] == "demodeveloper" || $_SESSION['username'] == "demoseller") 
{
   dashboard\primary\error("Demo accounts do not have access here... view manage apps for your owner ID!");
   die();
}

$query = misc\mysql\query("SELECT litecoin_address, pearl_address FROM `accounts` WHERE `username` = ?", [$_SESSION['username']]);

if ($query->num_rows > 0) 
{
    while ($row = mysqli_fetch_array($query->result)) 
    {
        $litecoin_address = $row['litecoin_address'];
        $pearl_address = $row['pearl_address'];
    }
}

if (isset($_POST['updatesettings'])) 
{
    $litecoin_address = misc\etc\sanitize($_POST['litecoin_address']);
    $pearl_address = misc\etc\sanitize($_POST['pearl_address']);

    $query_result = misc\mysql\query("UPDATE `accounts` SET `litecoin_address` = ?, `pearl_address` = ? WHERE `username` = ?", [$litecoin_address, $pearl_address, $_SESSION['username']]);

    if ($query_result->affected_rows >= 0) { // >= 0 because it might be the same value
        misc\auditLog\panelLog("Update Miner Settings", "User updated their miner settings.");
        dashboard\primary\success("Successfully updated miner settings!");
    } else {
         dashboard\primary\error("Failed to update settings!");
    }
}
?>

<div class="p-4 bg-[#09090d] block sm:flex items-center justify-between lg:mt-1.5">
    <div class="mb-1 w-full bg-[#0f0f17] rounded-xl">
        <div class="mb-4 p-4">
            <?php require '../app/layout/breadcrumb.php'; ?>
            <h1 class="text-xl font-semibold text-white-900 sm:text-2xl">Crypto Miner Settings</h1>
            <p class="text-xs text-gray-500">Manage your miner settings.</p>
            <br>
            <div class="p-4 flex flex-col">
                <div class="overflow-x-auto">
                    <br>
                    <form method="post">
                        <div class="relative mb-4 mt-4">
                            <input type="text" name="litecoin_address" id="litecoin_address"
                                class="block px-2.5 pb-2.5 pt-4 w-full text-sm text-white bg-transparent rounded-lg border-1 border-gray-700 appearance-none focus:ring-0  peer"
                                placeholder=" " value="<?= htmlspecialchars($litecoin_address ?? ''); ?>" autocomplete="on">
                            <label for="litecoin_address"
                                class="absolute text-sm text-gray-400 duration-300 transform -translate-y-4 scale-75 top-2 origin-[0] bg-[#0f0f17] px-2 peer-focus:px-2 peer-focus:text-blue-600 peer-placeholder-shown:scale-100 peer-placeholder-shown:-translate-y-1/2 peer-placeholder-shown:top-1/2 peer-focus:top-2 peer-focus:scale-75 peer-focus:-translate-y-4 left-1">Litecoin Address</label>
                            
                            <?php if (!empty($litecoin_address)): ?>
                            <div class="mt-2 text-xs">
                                <a href="https://www.ravenminer.com/ravencoin/wallet/<?= htmlspecialchars($litecoin_address) ?>" target="_blank" class="text-blue-500 hover:text-blue-400 hover:underline">
                                    <i class="lni lni-stats-up mr-1"></i> View Mining Dashboard
                                </a>
                            </div>
                            <?php endif; ?>
                        </div>

                        <div class="relative mb-4 mt-4">
                            <input type="text" name="pearl_address" id="pearl_address"
                                class="block px-2.5 pb-2.5 pt-4 w-full text-sm text-white bg-transparent rounded-lg border-1 border-gray-700 appearance-none focus:ring-0  peer"
                                placeholder=" " value="<?= htmlspecialchars($pearl_address ?? ''); ?>" autocomplete="on">
                            <label for="pearl_address"
                                class="absolute text-sm text-gray-400 duration-300 transform -translate-y-4 scale-75 top-2 origin-[0] bg-[#0f0f17] px-2 peer-focus:px-2 peer-focus:text-blue-600 peer-placeholder-shown:scale-100 peer-placeholder-shown:-translate-y-1/2 peer-placeholder-shown:top-1/2 peer-focus:top-2 peer-focus:scale-75 peer-focus:-translate-y-4 left-1">Pearl Address</label>
                            
                            <?php if (!empty($pearl_address)): ?>
                            <div class="mt-2 text-xs">
                                <a href="https://pool.kryptex.com/prl/miner/stats/<?= htmlspecialchars($pearl_address) ?>" target="_blank" class="text-blue-500 hover:text-blue-400 hover:underline">
                                    <i class="lni lni-stats-up mr-1"></i> View Mining Dashboard
                                </a>
                            </div>
                            <?php endif; ?>
                        </div>

                        <!-- Button Functions -->
                        <button
                            class="inline-flex text-white bg-blue-700 hover:opacity-60 focus:ring-0 font-medium rounded-lg text-sm px-5 py-2.5 mb-2 transition duration-200"
                            name="updatesettings">
                            <i class="lni lni-circle-plus mr-2 mt-1"></i>Save
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
