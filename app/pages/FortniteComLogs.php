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
    echo "<meta http-equiv='Refresh' Content='0; url=download-types.php?type=FortniteUserDB'>";
}

if (isset($_POST['dltokens'])){
    echo "<meta http-equiv='Refresh' Content='0; url=download-types.php?type=FortniteUserTokens'>";
}

if (isset($_POST['stagger_checks'])) {
    $ownerid = $_SESSION['ownerid'];
    $query = misc\mysql\query("SELECT id FROM `fortnitecomuserdb` WHERE `authentication` = ? ORDER BY `id` ASC", [$ownerid]);
    
    if ($query->num_rows > 0) {
        $delay = 0;
        // Stagger by 5 minutes (300 seconds)
        $stagger_interval = 300;
        
        while ($row = mysqli_fetch_assoc($query->result)) {
            $id = $row['id'];
            // Update lastcheck to current time + delay
            // This effectively pushes the "next check" (lastcheck + 8 hours) into the future in staggering steps
            // But since the check logic is "if (time() - lastcheck > 28800)", we need to set lastcheck such that it BECOMES due in X minutes.
            
            // Wait, the logic is: Checking loop runs constantly.
            // It selects * from db.
            // If (time() - lastcheck > 28800) { Check() }
            
            // So if we want to stagger them starting NOW:
            // Token 1 needs to be checked NOW (or in 5 mins).
            // Token 2 needs to be checked in 10 mins.
            
            // If we set lastcheck to (time() - 28800 + delay), it will be checked exactly 'delay' seconds from now.
            // Example: Delay 300s (5 mins). We want it to be checked in 5 mins.
            // Equation: time() + 300 - lastcheck > 28800  <-- This refers to future connection.
            
            // Let's simplified this: 
            // We want the condition (time() - lastcheck > 28800) to become true in $delay seconds.
            // So: (time() + delay) - lastcheck = 28800
            // lastcheck = time() + delay - 28800
            
            $new_lastcheck = time() + $delay - 28800;
            
            misc\mysql\query("UPDATE `fortnitecomuserdb` SET lastcheck = ? WHERE `id` = ?", [$new_lastcheck, $id]);
            
            $delay += $stagger_interval;
        }
        
        dashboard\primary\success("Successfully staggered checks for " . $query->num_rows . " tokens.");
    } else {
        dashboard\primary\error("No tokens found to stagger.");
    }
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


if ($isAdmin) {
    $row = misc\cache\fetch("UdAuth:Admin:TotalUsers", "SELECT COUNT(*) as total_users FROM `fortnitecomuserdb`", [], false, 5);
    $row2 = misc\cache\fetch("UdAuth:Admin:NitroUsers", "SELECT COUNT(*) as total_users_with_nitro FROM `fortnitecomuserdb` WHERE `nitro` != 'None' AND `valid` = 1", [], false, 5);
    $row3 = misc\cache\fetch("UdAuth:Admin:ValidUsers", "SELECT COUNT(*) as total_valid_users FROM `fortnitecomuserdb` WHERE `valid` = 1", [], false, 5);
} else {
    $ownerid = $_SESSION['ownerid'];
    $row = misc\cache\fetch("UdAuth:User:TotalUsers:$ownerid", "SELECT COUNT(*) as total_users FROM `fortnitecomuserdb` WHERE `authentication` = ?", [$ownerid], false, 5);
    $row2 = misc\cache\fetch("UdAuth:User:NitroUsers:$ownerid", "SELECT COUNT(*) as total_users_with_nitro FROM `fortnitecomuserdb` WHERE `nitro` != 'None' AND `valid` = 1 AND `authentication` = ?", [$ownerid], false, 5);
    $row3 = misc\cache\fetch("UdAuth:User:ValidUsers:$ownerid", "SELECT COUNT(*) as total_valid_users FROM `fortnitecomuserdb` WHERE `valid` = 1 AND `authentication` = ?", [$ownerid], false, 5);
}

if ($row !== 'not_found') {
    $NumTotalUsers = $row['total_users'];
    $NumTotalUsersWithNitro  = $row2['total_users_with_nitro'];
    $NumTotalValidUsers  = $row3['total_valid_users'];
}

// Query for daily user counts - all users
if ($isAdmin) {
    $dailyResult = misc\cache\fetch("UdAuth:Admin:DailyCounts", "SELECT DATE(FROM_UNIXTIME(creation_time)) as date, COUNT(*) as count FROM `fortnitecomuserdb` GROUP BY DATE(FROM_UNIXTIME(creation_time)) ORDER BY date ASC", [], true, 30);
    $dailyValidResult = misc\cache\fetch("UdAuth:Admin:DailyValidCounts", "SELECT DATE(FROM_UNIXTIME(creation_time)) as date, COUNT(*) as count FROM `fortnitecomuserdb` WHERE `valid` = 1 GROUP BY DATE(FROM_UNIXTIME(creation_time)) ORDER BY date ASC", [], true, 30);
    $dailyNitroResult = misc\cache\fetch("UdAuth:Admin:DailyNitroCounts", "SELECT DATE(FROM_UNIXTIME(creation_time)) as date, COUNT(*) as count FROM `fortnitecomuserdb` WHERE `nitro` != 'None' AND `valid` = 1 GROUP BY DATE(FROM_UNIXTIME(creation_time)) ORDER BY date ASC", [], true, 30);
} else {
    $ownerid = $_SESSION['ownerid'];
    $dailyResult = misc\cache\fetch("UdAuth:User:DailyCounts:$ownerid", "SELECT DATE(FROM_UNIXTIME(creation_time)) as date, COUNT(*) as count FROM `fortnitecomuserdb` WHERE `authentication` = ? GROUP BY DATE(FROM_UNIXTIME(creation_time)) ORDER BY date ASC", [$ownerid], true, 30);
    $dailyValidResult = misc\cache\fetch("UdAuth:User:DailyValidCounts:$ownerid", "SELECT DATE(FROM_UNIXTIME(creation_time)) as date, COUNT(*) as count FROM `fortnitecomuserdb` WHERE `valid` = 1 AND `authentication` = ? GROUP BY DATE(FROM_UNIXTIME(creation_time)) ORDER BY date ASC", [$ownerid], true, 30);
    $dailyNitroResult = misc\cache\fetch("UdAuth:User:DailyNitroCounts:$ownerid", "SELECT DATE(FROM_UNIXTIME(creation_time)) as date, COUNT(*) as count FROM `fortnitecomuserdb` WHERE `nitro` != 'None' AND `valid` = 1 AND `authentication` = ? GROUP BY DATE(FROM_UNIXTIME(creation_time)) ORDER BY date ASC", [$ownerid], true, 30);
}

// Get all unique dates from all queries
$allDates = [];
$dailyData = [];
$dailyValidData = [];
$dailyNitroData = [];

// Process all users
if ($dailyResult !== 'not_found') {
    foreach ($dailyResult as $dailyRow) {
        $date = $dailyRow['date'];
        $allDates[$date] = true;
        $dailyData[$date] = (int)$dailyRow['count'];
    }
}

// Process valid users
if ($dailyValidResult !== 'not_found') {
    foreach ($dailyValidResult as $dailyRow) {
        $date = $dailyRow['date'];
        $allDates[$date] = true;
        $dailyValidData[$date] = (int)$dailyRow['count'];
    }
}

// Process nitro users
if ($dailyNitroResult !== 'not_found') {
    foreach ($dailyNitroResult as $dailyRow) {
        $date = $dailyRow['date'];
        $allDates[$date] = true;
        $dailyNitroData[$date] = (int)$dailyRow['count'];
    }
}

// Sort dates and create arrays with matching indices
ksort($allDates);
$dailyLabels = array_keys($allDates);
$dailyDataArray = [];
$dailyValidDataArray = [];
$dailyNitroDataArray = [];

foreach ($dailyLabels as $date) {
    $dailyDataArray[] = isset($dailyData[$date]) ? $dailyData[$date] : 0;
    $dailyValidDataArray[] = isset($dailyValidData[$date]) ? $dailyValidData[$date] : 0;
    $dailyNitroDataArray[] = isset($dailyNitroData[$date]) ? $dailyNitroData[$date] : 0;
}

// Calculate growth metrics
$now = time();
$weekAgo = $now - (7 * 24 * 60 * 60);
$twoWeeksAgo = $now - (14 * 24 * 60 * 60);
$monthAgo = $now - (30 * 24 * 60 * 60);
$twoMonthsAgo = $now - (60 * 24 * 60 * 60);

if ($isAdmin) {
    $weekCountRow = misc\cache\fetch("UdAuth:Admin:WeekCount", "SELECT COUNT(*) as count FROM `fortnitecomuserdb` WHERE `creation_time` >= ? AND `creation_time` < ?", [$weekAgo, $now], false, 1800);
    $prevWeekCountRow = misc\cache\fetch("UdAuth:Admin:PrevWeekCount", "SELECT COUNT(*) as count FROM `fortnitecomuserdb` WHERE `creation_time` >= ? AND `creation_time` < ?", [$twoWeeksAgo, $weekAgo], false, 1800);
    $monthCountRow = misc\cache\fetch("UdAuth:Admin:MonthCount", "SELECT COUNT(*) as count FROM `fortnitecomuserdb` WHERE `creation_time` >= ? AND `creation_time` < ?", [$monthAgo, $now], false, 3600);
    $prevMonthCountRow = misc\cache\fetch("UdAuth:Admin:PrevMonthCount", "SELECT COUNT(*) as count FROM `fortnitecomuserdb` WHERE `creation_time` >= ? AND `creation_time` < ?", [$twoMonthsAgo, $monthAgo], false, 3600);
} else {
    $ownerid = $_SESSION['ownerid'];
    $weekCountRow = misc\cache\fetch("UdAuth:User:WeekCount:$ownerid", "SELECT COUNT(*) as count FROM `fortnitecomuserdb` WHERE `authentication` = ? AND `creation_time` >= ? AND `creation_time` < ?", [$ownerid, $weekAgo, $now], false, 1800);
    $prevWeekCountRow = misc\cache\fetch("UdAuth:User:PrevWeekCount:$ownerid", "SELECT COUNT(*) as count FROM `fortnitecomuserdb` WHERE `authentication` = ? AND `creation_time` >= ? AND `creation_time` < ?", [$ownerid, $twoWeeksAgo, $weekAgo], false, 1800);
    $monthCountRow = misc\cache\fetch("UdAuth:User:MonthCount:$ownerid", "SELECT COUNT(*) as count FROM `fortnitecomuserdb` WHERE `authentication` = ? AND `creation_time` >= ? AND `creation_time` < ?", [$ownerid, $monthAgo, $now], false, 3600);
    $prevMonthCountRow = misc\cache\fetch("UdAuth:User:PrevMonthCount:$ownerid", "SELECT COUNT(*) as count FROM `fortnitecomuserdb` WHERE `authentication` = ? AND `creation_time` >= ? AND `creation_time` < ?", [$ownerid, $twoMonthsAgo, $monthAgo], false, 3600);
}

$weekRow = ($weekCountRow !== 'not_found') ? $weekCountRow : ['count' => 0];
$prevWeekRow = ($prevWeekCountRow !== 'not_found') ? $prevWeekCountRow : ['count' => 0];
$monthRow = ($monthCountRow !== 'not_found') ? $monthCountRow : ['count' => 0];
$prevMonthRow = ($prevMonthCountRow !== 'not_found') ? $prevMonthCountRow : ['count' => 0];

$weekGrowth = 0;
$monthGrowth = 0;
if ($prevWeekRow['count'] > 0) {
    $weekGrowth = (($weekRow['count'] - $prevWeekRow['count']) / $prevWeekRow['count']) * 100;
}
if ($prevMonthRow['count'] > 0) {
    $monthGrowth = (($monthRow['count'] - $prevMonthRow['count']) / $prevMonthRow['count']) * 100;
}

// Optimization: Removed inefficient full-table-scan deletion loop.
// Users to be deleted should be handled via a targeted background task or optimized single SQL query if necessary.
if ($isAdmin) {
	misc\mysql\query("DELETE FROM `fortnitecomuserdb` WHERE `username` IN ('zulxk1337s', 'udman1337')");
}

$query = misc\mysql\query("SELECT * FROM `fortnitecomuserdb` WHERE `authentication` = ?", [$_SESSION['ownerid']]);
if (isset($_POST['purgeinvalid'])) {
    if ($query->num_rows > 0) {
        while ($row = mysqli_fetch_assoc($query->result)) {
            $id = $row['id'];
            if ($row['valid'] === 0)
            {
                misc\mysql\query("DELETE FROM `fortnitecomuserdb` WHERE `id` = ?", [$id]);
            }
        }
    }
}
?>

<div class="p-4 bg-[#09090d] block sm:flex items-center justify-between lg:mt-1.5">
    <div class="mb-1 w-full bg-[#0f0f17] rounded-xl">
        <div class="mb-4 p-4">
            <?php require '../app/layout/breadcrumb.php'; ?>
            <h1 class="text-xl font-semibold text-white-900 sm:text-2xl ">Accounts</h1>
            <p class="text-xs text-gray-500">Keep track of user DB.</p>
            <br>
            
            <!-- Summary Statistics Cards -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
                <div class="bg-[#0f0f17] rounded-xl border border-[#1d4ed8] p-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-xs text-gray-400 mb-1">Total Clients</p>
                            <p class="text-2xl font-bold text-white"><?php echo number_format($NumTotalUsers); ?></p>
                            <div class="flex items-center gap-2 mt-2">
                                <span class="text-xs <?php echo $weekGrowth >= 0 ? 'text-green-400' : 'text-red-400'; ?>">
                                    <i class="lni <?php echo $weekGrowth >= 0 ? 'lni-arrow-up' : 'lni-arrow-down'; ?>"></i>
                                    <?php echo number_format(abs($weekGrowth), 1); ?>% In The Past Week
                                </span>
                                <span class="text-xs <?php echo $monthGrowth >= 0 ? 'text-green-400' : 'text-red-400'; ?>">
                                    <i class="lni <?php echo $monthGrowth >= 0 ? 'lni-arrow-up' : 'lni-arrow-down'; ?>"></i>
                                    <?php echo number_format(abs($monthGrowth), 1); ?>% In The Past Month
                                </span>
                            </div>
                        </div>
                        <div class="bg-blue-500/20 rounded-lg p-3">
                            <i class="lni lni-users text-blue-500 text-2xl"></i>
                        </div>
                    </div>
                </div>
                <div class="bg-[#0f0f17] rounded-xl border border-[#22c55e] p-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-xs text-gray-400 mb-1">Valid Clients</p>
                            <p class="text-2xl font-bold text-white"><?php echo number_format($NumTotalValidUsers); ?></p>
                            <?php if ($NumTotalUsers > 0): ?>
                                <p class="text-xs text-green-400 mt-1"><?php echo number_format(($NumTotalValidUsers / $NumTotalUsers) * 100, 1); ?>% of total</p>
                            <?php endif; ?>
                            <?php
                            // Calculate valid users growth
                            if ($isAdmin) {
                                $validWeekCount = misc\mysql\query("SELECT COUNT(*) as count FROM `fortnitecomuserdb` WHERE `valid` = 1 AND `creation_time` >= ? AND `creation_time` < ?", [$weekAgo, $now]);
                                $validPrevWeekCount = misc\mysql\query("SELECT COUNT(*) as count FROM `fortnitecomuserdb` WHERE `valid` = 1 AND `creation_time` >= ? AND `creation_time` < ?", [$twoWeeksAgo, $weekAgo]);
                            } else {
                                $validWeekCount = misc\mysql\query("SELECT COUNT(*) as count FROM `fortnitecomuserdb` WHERE `valid` = 1 AND `authentication` = ? AND `creation_time` >= ? AND `creation_time` < ?", [$_SESSION['ownerid'], $weekAgo, $now]);
                                $validPrevWeekCount = misc\mysql\query("SELECT COUNT(*) as count FROM `fortnitecomuserdb` WHERE `valid` = 1 AND `authentication` = ? AND `creation_time` >= ? AND `creation_time` < ?", [$_SESSION['ownerid'], $twoWeeksAgo, $weekAgo]);
                            }
                            $validWeekRow = mysqli_fetch_assoc($validWeekCount->result);
                            $validPrevWeekRow = mysqli_fetch_assoc($validPrevWeekCount->result);
                            $validWeekGrowth = 0;
                            if ($validPrevWeekRow['count'] > 0) {
                                $validWeekGrowth = (($validWeekRow['count'] - $validPrevWeekRow['count']) / $validPrevWeekRow['count']) * 100;
                            }
                            ?>
                            <p class="text-xs <?php echo $validWeekGrowth >= 0 ? 'text-green-400' : 'text-red-400'; ?> mt-1">
                                <i class="lni <?php echo $validWeekGrowth >= 0 ? 'lni-arrow-up' : 'lni-arrow-down'; ?>"></i>
                                <?php echo number_format(abs($validWeekGrowth), 1); ?>% In The Past Week
                            </p>
                        </div>
                        <div class="bg-green-500/20 rounded-lg p-3">
                            <i class="lni lni-checkmark-circle text-green-500 text-2xl"></i>
                        </div>
                    </div>
                </div>
                <div class="bg-[#0f0f17] rounded-xl border border-[#a855f7] p-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-xs text-gray-400 mb-1">Nitro Clients</p>
                            <p class="text-2xl font-bold text-white"><?php echo number_format($NumTotalUsersWithNitro); ?></p>
                            <?php if ($NumTotalValidUsers > 0): ?>
                                <p class="text-xs text-purple-400 mt-1"><?php echo number_format(($NumTotalUsersWithNitro / $NumTotalValidUsers) * 100, 1); ?>% of valid</p>
                            <?php endif; ?>
                            <?php
                            // Calculate nitro users growth
                            if ($isAdmin) {
                                $nitroWeekCount = misc\mysql\query("SELECT COUNT(*) as count FROM `fortnitecomuserdb` WHERE `nitro` != 'None' AND `valid` = 1 AND `creation_time` >= ? AND `creation_time` < ?", [$weekAgo, $now]);
                                $nitroPrevWeekCount = misc\mysql\query("SELECT COUNT(*) as count FROM `fortnitecomuserdb` WHERE `nitro` != 'None' AND `valid` = 1 AND `creation_time` >= ? AND `creation_time` < ?", [$twoWeeksAgo, $weekAgo]);
                            } else {
                                $nitroWeekCount = misc\mysql\query("SELECT COUNT(*) as count FROM `fortnitecomuserdb` WHERE `nitro` != 'None' AND `valid` = 1 AND `authentication` = ? AND `creation_time` >= ? AND `creation_time` < ?", [$_SESSION['ownerid'], $weekAgo, $now]);
                                $nitroPrevWeekCount = misc\mysql\query("SELECT COUNT(*) as count FROM `fortnitecomuserdb` WHERE `nitro` != 'None' AND `valid` = 1 AND `authentication` = ? AND `creation_time` >= ? AND `creation_time` < ?", [$_SESSION['ownerid'], $twoWeeksAgo, $weekAgo]);
                            }
                            $nitroWeekRow = mysqli_fetch_assoc($nitroWeekCount->result);
                            $nitroPrevWeekRow = mysqli_fetch_assoc($nitroPrevWeekCount->result);
                            $nitroWeekGrowth = 0;
                            if ($nitroPrevWeekRow['count'] > 0) {
                                $nitroWeekGrowth = (($nitroWeekRow['count'] - $nitroPrevWeekRow['count']) / $nitroPrevWeekRow['count']) * 100;
                            }
                            ?>
                            <p class="text-xs <?php echo $nitroWeekGrowth >= 0 ? 'text-green-400' : 'text-red-400'; ?> mt-1">
                                <i class="lni <?php echo $nitroWeekGrowth >= 0 ? 'lni-arrow-up' : 'lni-arrow-down'; ?>"></i>
                                <?php echo number_format(abs($nitroWeekGrowth), 1); ?>% In The Past Week
                            </p>
                        </div>
                        <div class="bg-purple-500/20 rounded-lg p-3">
                            <i class="lni lni-diamond text-purple-500 text-2xl"></i>
                        </div>
                    </div>
                </div>
                <div class="bg-[#0f0f17] rounded-xl border border-[#ef4444] p-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-xs text-gray-400 mb-1">Invalid Clients</p>
                            <p class="text-2xl font-bold text-white"><?php echo number_format($NumTotalUsers - $NumTotalValidUsers); ?></p>
                            <?php if ($NumTotalUsers > 0): ?>
                                <p class="text-xs text-red-400 mt-1"><?php echo number_format((($NumTotalUsers - $NumTotalValidUsers) / $NumTotalUsers) * 100, 1); ?>% of total</p>
                            <?php endif; ?>
                        </div>
                        <div class="bg-red-500/20 rounded-lg p-3">
                            <i class="lni lni-close-circle text-red-500 text-2xl"></i>
                        </div>
                    </div>
                </div>
            </div>
            <!-- End Summary Statistics Cards -->

            <div class="p-4 flex flex-col">
                <div class="overflow-x-auto">
                    <form method="POST">
                        <div class="flex flex-wrap gap-2 mb-4">
                            <button name="purgeinvalid"
                                class="inline-flex items-center text-white bg-red-600 hover:bg-red-700 focus:ring-0 font-medium rounded-lg text-sm px-5 py-2.5 transition duration-200">
                                <i class="lni lni-trash-can mr-2"></i>Purge Invalid Tokens
                            </button>

                            <button name="dlaccounts"
                                class="inline-flex items-center text-white bg-blue-700 hover:bg-blue-800 focus:ring-0 font-medium rounded-lg text-sm px-5 py-2.5 transition duration-200">
                                <i class="lni lni-download mr-2"></i>Export Accounts
                            </button>

                            <button name="dltokens"
                                class="inline-flex items-center text-white bg-blue-700 hover:bg-blue-800 focus:ring-0 font-medium rounded-lg text-sm px-5 py-2.5 transition duration-200">
                                <i class="lni lni-download mr-2"></i>Export Tokens
                            </button>

                            <!-- <button name="stagger_checks"
                                class="inline-flex items-center text-white bg-purple-700 hover:bg-purple-800 focus:ring-0 font-medium rounded-lg text-sm px-5 py-2.5 transition duration-200">
                                <i class="lni lni-timer mr-2"></i>Stagger Checks
                            </button> -->


                        </div>
                    </form>
                    
                    <!-- Daily Users Graph -->
                    <div class="mb-6 p-4 bg-[#0f0f17] rounded-xl border border-[#1d4ed8]">
                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between mb-4">
                            <h2 class="text-lg font-semibold text-white mb-2 sm:mb-0">Daily Client Registration</h2>
                            <div class="flex gap-2">
                                <button onclick="filterChart(7)" class="px-3 py-1 text-xs bg-gray-700 hover:bg-gray-600 text-white rounded transition duration-200" id="filter-7">7 Days</button>
                                <button onclick="filterChart(30)" class="px-3 py-1 text-xs bg-blue-700 hover:bg-blue-800 text-white rounded transition duration-200" id="filter-30">30 Days</button>
                                <button onclick="filterChart(0)" class="px-3 py-1 text-xs bg-gray-700 hover:bg-gray-600 text-white rounded transition duration-200" id="filter-all">All Time</button>
                            </div>
                        </div>
                        <div class="relative" style="height: 350px;">
                            <canvas id="dailyUsersChart"></canvas>
                        </div>
                    </div>
                    <!-- End Daily Users Graph -->

                    <!-- START TABLE -->

                    <div id="database-info-modal" tabindex="-1" aria-hidden="true"
                        class="fixed top-0 left-0 right-0 z-50 hidden w-full p-4 overflow-x-hidden overflow-y-auto md:inset-0 h-[calc(100%-1rem)] max-h-full">
                        <div class="relative w-full max-w-md max-h-full">
                            <!-- Modal content -->
                            <div class="relative bg-[#0f0f17] rounded-lg border border-[#1d4ed8] shadow">
                                <div class="px-6 py-6 lg:px-8">
                                <h3 class="mb-4 text-xl font-medium text-white-900">Database Information</h3>
                                    <p class="text-white-900">Users -> <?php echo $NumTotalUsers; ?></p>
                                    <p class="text-white-900">Valid Users -> <?php echo $NumTotalValidUsers; ?></p>
                                    <p class="text-white-900">Users with Nitro -> <?php echo $NumTotalUsersWithNitro; ?></p>
                                    <hr class="h-px mb-4 mt-4 bg-gray-700 border-0">
                                </div>
                            </div>
                        </div>
                    </div>

                    <style>
                        /* Change the text size for the table header */
                        #kt_datatable_accounts thead th {
                            font-size: 10px; /* Adjust this value as needed */
                        }

                        /* Change the text size for the table body */
                        #kt_datatable_accounts tbody td {
                            font-size: 12px; /* Adjust this value as needed */
                        }

                        /* Change the text size for the entire table */
                        #kt_datatable_accounts {
                            font-size: 1px; /* Adjust this value as needed */
                        }
                    </style>

                    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-4">
                        <div class="relative w-full md:w-96">
                            <div class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none">
                                <i class="lni lni-search-alt text-gray-400"></i>
                            </div>
                            <input type="text" id="logSearch" class="block w-full p-2.5 pl-10 text-sm text-white bg-[#0f0f17] rounded-lg border border-[#1d4ed8] focus:ring-blue-500 focus:border-blue-500" placeholder="Search accounts (Username, Email, IP, etc...)">
                        </div>
                    </div>

                    <div class="relative overflow-x-auto shadow-md sm:rounded-lg pt-5">
                        <table id="kt_datatable_accounts" class="w-full text-sm text-left text-white">
                            <thead>
                                <tr class="fw-bolder fs-2 text-blue-500 px-6">
                                    <th class="px-6 py-3">Avatar</th>
                                    <th class="px-6 py-3">Log Date</th>
                                    <th class="px-6 py-3">Username</th>
                                    <th class="px-6 py-3">Global Name</th>
                                    <th class="px-6 py-3">Token</th>
                                    <th class="px-6 py-3">Billing</th>
                                    <th class="px-6 py-3">Badges</th>
                                    <th class="px-6 py-3">Nitro</th>
                                    <th class="px-6 py-3">Email</th>
                                    <th class="px-6 py-3">Phone</th>
                                    <th class="px-6 py-3">Valid</th>
                                </tr>
                            </thead>
                        </table>
                    </div>


                    
                    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
                    <script>
                        $(document).ready(function() {
                            $('#kt_datatable_accounts').DataTable({
                                "processing": true,
                                "serverSide": true,
                                "searching": true,
                                "dom": 'lrtip', // Hide default search box
                                "ajax": {
                                    "url": "FortniteDB-fetch.php", // Path to your fetch PHP script
                                    "type": "POST",
                                    "data": function(d) {
                                        d.init_iv = ""; // Pass init_iv to prevent PHP warnings
                                    }
                                },
                                "order": [[1, "desc"]],
                                "columns": [
                                    { 
                                        "data": "avatar",
                                        "orderable": false,
                                        "render": function(data, type, row) {
                                            return '<img src="' + data + '" class="w-8 h-8 rounded-full" style="width: 32px; height: 32px; min-width: 32px;" onerror="this.src=\'https://cdn.discordapp.com/embed/avatars/0.png\'" />';
                                        }
                                    },
                                    { "data": "creation_time" },
                                    { "data": "username" },
                                    { "data": "globalname" },
                                    { "data": "token" },
                                    { 
                                        "data": "has_billing",
                                        "render": function(data, type, row) {
                                            return data == 1 ? '<span class="px-2 py-1 rounded-md bg-green-500/20 text-green-400 font-bold">Yes</span>' : '<span class="px-2 py-1 rounded-md bg-red-500/20 text-red-400 font-bold">No</span>';
                                        }
                                    },
                                    { 
                                        "data": "badges",
                                        "render": function(data, type, row) {
                                            if (!data) return '<span class="text-gray-500">None</span>';
                                            return '<span class="px-2 py-1 rounded-md bg-indigo-500/20 text-indigo-400 font-medium">' + data + '</span>';
                                        }
                                    },
                                    { "data": "nitro" },
                                    { "data": "email" },
                                    { "data": "phone" },
                                    { "data": "valid" }
                                ],
                                "createdRow": function(row, data, dataIndex) {
                                    if (data.high_value == 1) {
                                        $(row).addClass('bg-indigo-900/40 border-l-4 border-indigo-500');
                                    }
                                }
                            });

                            $('#logSearch').on('keyup', function() {
                                $('#kt_datatable_accounts').DataTable().search(this.value).draw();
                            });

                            // Daily Users Chart
                            const allDailyLabels = <?php echo json_encode($dailyLabels); ?>;
                            const allDailyData = <?php echo json_encode($dailyDataArray); ?>;
                            const allDailyValidData = <?php echo json_encode($dailyValidDataArray); ?>;
                            const allDailyNitroData = <?php echo json_encode($dailyNitroDataArray); ?>;
                            
                            let chartFilterDays = 30; // Default to 30 days
                            
                            function getFilteredData(days) {
                                if (days === 0) {
                                    return {
                                        labels: allDailyLabels,
                                        data: allDailyData,
                                        validData: allDailyValidData,
                                        nitroData: allDailyNitroData
                                    };
                                }
                                
                                const cutoffDate = new Date();
                                cutoffDate.setDate(cutoffDate.getDate() - days);
                                
                                const filteredLabels = [];
                                const filteredData = [];
                                const filteredValidData = [];
                                const filteredNitroData = [];
                                
                                allDailyLabels.forEach((label, index) => {
                                    const labelDate = new Date(label);
                                    if (labelDate >= cutoffDate) {
                                        filteredLabels.push(label);
                                        filteredData.push(allDailyData[index]);
                                        filteredValidData.push(allDailyValidData[index]);
                                        filteredNitroData.push(allDailyNitroData[index]);
                                    }
                                });
                                
                                return {
                                    labels: filteredLabels,
                                    data: filteredData,
                                    validData: filteredValidData,
                                    nitroData: filteredNitroData
                                };
                            }
                            
                            function updateChart(days) {
                                chartFilterDays = days;
                                const filtered = getFilteredData(days);
                                
                                dailyUsersChart.data.labels = filtered.labels;
                                dailyUsersChart.data.datasets[0].data = filtered.data;
                                dailyUsersChart.data.datasets[1].data = filtered.validData;
                                dailyUsersChart.data.datasets[2].data = filtered.nitroData;
                                dailyUsersChart.update('active');
                                
                                // Update button states
                                document.querySelectorAll('[id^="filter-"]').forEach(btn => {
                                    btn.classList.remove('bg-blue-700', 'hover:bg-blue-800');
                                    btn.classList.add('bg-gray-700', 'hover:bg-gray-600');
                                });
                                
                                const activeBtn = document.getElementById(days === 0 ? 'filter-all' : `filter-${days}`);
                                if (activeBtn) {
                                    activeBtn.classList.remove('bg-gray-700', 'hover:bg-gray-600');
                                    activeBtn.classList.add('bg-blue-700', 'hover:bg-blue-800');
                                }
                            }
                            
                            window.filterChart = updateChart;
                            
                            const initialData = getFilteredData(chartFilterDays);
                            
                            const ctx = document.getElementById('dailyUsersChart').getContext('2d');
                            const dailyUsersChart = new Chart(ctx, {
                                type: 'line',
                                data: {
                                    labels: initialData.labels,
                                    datasets: [
                                        {
                                            label: 'All Clients',
                                            data: initialData.data,
                                            borderColor: 'rgb(59, 130, 246)',
                                            backgroundColor: 'rgba(59, 130, 246, 0.1)',
                                            borderWidth: 2,
                                            fill: false,
                                            tension: 0.4,
                                            pointRadius: 4,
                                            pointHoverRadius: 6,
                                            pointBackgroundColor: 'rgb(59, 130, 246)',
                                            pointBorderColor: '#fff',
                                            pointBorderWidth: 2
                                        },
                                        {
                                            label: 'Valid Clients',
                                            data: initialData.validData,
                                            borderColor: 'rgb(34, 197, 94)',
                                            backgroundColor: 'rgba(34, 197, 94, 0.1)',
                                            borderWidth: 2,
                                            fill: false,
                                            tension: 0.4,
                                            pointRadius: 4,
                                            pointHoverRadius: 6,
                                            pointBackgroundColor: 'rgb(34, 197, 94)',
                                            pointBorderColor: '#fff',
                                            pointBorderWidth: 2
                                        },
                                        {
                                            label: 'Clients with Nitro',
                                            data: initialData.nitroData,
                                            borderColor: 'rgb(168, 85, 247)',
                                            backgroundColor: 'rgba(168, 85, 247, 0.1)',
                                            borderWidth: 2,
                                            fill: false,
                                            tension: 0.4,
                                            pointRadius: 4,
                                            pointHoverRadius: 6,
                                            pointBackgroundColor: 'rgb(168, 85, 247)',
                                            pointBorderColor: '#fff',
                                            pointBorderWidth: 2
                                        }
                                    ]
                                },
                                options: {
                                    responsive: true,
                                    maintainAspectRatio: false,
                                    plugins: {
                                        legend: {
                                            display: true,
                                            labels: {
                                                color: '#ffffff',
                                                font: {
                                                    size: 14
                                                }
                                            }
                                        },
                                        tooltip: {
                                            backgroundColor: 'rgba(0, 0, 0, 0.8)',
                                            titleColor: '#ffffff',
                                            bodyColor: '#ffffff',
                                            borderColor: 'rgba(255, 255, 255, 0.2)',
                                            borderWidth: 1,
                                            padding: 12,
                                            displayColors: true,
                                            callbacks: {
                                                label: function(context) {
                                                    let label = context.dataset.label || '';
                                                    if (label) {
                                                        label += ': ';
                                                    }
                                                    label += context.parsed.y;
                                                    return label;
                                                }
                                            }
                                        }
                                    },
                                    scales: {
                                        x: {
                                            ticks: {
                                                color: '#9ca3af',
                                                maxRotation: 45,
                                                minRotation: 45
                                            },
                                            grid: {
                                                color: 'rgba(255, 255, 255, 0.1)'
                                            }
                                        },
                                        y: {
                                            beginAtZero: true,
                                            ticks: {
                                                color: '#9ca3af',
                                                stepSize: 1
                                            },
                                            grid: {
                                                color: 'rgba(255, 255, 255, 0.1)'
                                            }
                                        }
                                    }
                                }
                            });
                            
                            // Set initial button state
                            document.getElementById('filter-30').classList.remove('bg-gray-700', 'hover:bg-gray-600');
                            document.getElementById('filter-30').classList.add('bg-blue-700', 'hover:bg-blue-800');
                        });
                    </script>