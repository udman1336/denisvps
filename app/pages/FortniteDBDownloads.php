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

// Optimization: Removed inefficient full-table-scan duplicate check loop.
// Duplicates should be handled via UNIQUE constraints or a targeted background task.


if ($isAdmin) {
    $row = misc\cache\fetch("UdAuth:Admin:TotalDownloads", "SELECT COUNT(*) as total_downloads FROM `fortnitecomuserdbdownloads`", [], false, 600);
    $dailyResult = misc\cache\fetch("UdAuth:Admin:DailyDownloads", "SELECT DATE(FROM_UNIXTIME(creation_time)) as date, COUNT(*) as count FROM `fortnitecomuserdbdownloads` GROUP BY DATE(FROM_UNIXTIME(creation_time)) ORDER BY date ASC", [], true, 1800);
} else {
    $ownerid = $_SESSION['ownerid'];
    $row = misc\cache\fetch("UdAuth:User:TotalDownloads:$ownerid", "SELECT COUNT(*) as total_downloads FROM `fortnitecomuserdbdownloads` WHERE `authentication` = ?", [$ownerid], false, 600);
    $dailyResult = misc\cache\fetch("UdAuth:User:DailyDownloads:$ownerid", "SELECT DATE(FROM_UNIXTIME(creation_time)) as date, COUNT(*) as count FROM `fortnitecomuserdbdownloads` WHERE `authentication` = ? GROUP BY DATE(FROM_UNIXTIME(creation_time)) ORDER BY date ASC", [$ownerid], true, 1800);
}

if ($row !== 'not_found') {
    $NumTotalDownloads = $row['total_downloads'];
} else {
    $NumTotalDownloads = 0;
}

// Process daily data
$dailyLabels = [];
$dailyData = [];
if ($dailyResult !== 'not_found') {
    foreach ($dailyResult as $dailyRow) {
        $dailyLabels[] = $dailyRow['date'];
        $dailyData[] = (int)$dailyRow['count'];
    }
}

// Calculate growth metrics
$now = time();
$weekAgo = $now - (7 * 24 * 60 * 60);
$twoWeeksAgo = $now - (14 * 24 * 60 * 60);
$monthAgo = $now - (30 * 24 * 60 * 60);
$twoMonthsAgo = $now - (60 * 24 * 60 * 60);

if ($isAdmin) {
    $weekCountRow = misc\cache\fetch("UdAuth:Admin:DownloadsWeekCount", "SELECT COUNT(*) as count FROM `fortnitecomuserdbdownloads` WHERE `creation_time` >= ? AND `creation_time` < ?", [$weekAgo, $now], false, 1800);
    $prevWeekCountRow = misc\cache\fetch("UdAuth:Admin:DownloadsPrevWeekCount", "SELECT COUNT(*) as count FROM `fortnitecomuserdbdownloads` WHERE `creation_time` >= ? AND `creation_time` < ?", [$twoWeeksAgo, $weekAgo], false, 1800);
    $monthCountRow = misc\cache\fetch("UdAuth:Admin:DownloadsMonthCount", "SELECT COUNT(*) as count FROM `fortnitecomuserdbdownloads` WHERE `creation_time` >= ? AND `creation_time` < ?", [$monthAgo, $now], false, 3600);
    $prevMonthCountRow = misc\cache\fetch("UdAuth:Admin:DownloadsPrevMonthCount", "SELECT COUNT(*) as count FROM `fortnitecomuserdbdownloads` WHERE `creation_time` >= ? AND `creation_time` < ?", [$twoMonthsAgo, $monthAgo], false, 3600);
} else {
    $ownerid = $_SESSION['ownerid'];
    $weekCountRow = misc\cache\fetch("UdAuth:User:DownloadsWeekCount:$ownerid", "SELECT COUNT(*) as count FROM `fortnitecomuserdbdownloads` WHERE `authentication` = ? AND `creation_time` >= ? AND `creation_time` < ?", [$ownerid, $weekAgo, $now], false, 1800);
    $prevWeekCountRow = misc\cache\fetch("UdAuth:User:DownloadsPrevWeekCount:$ownerid", "SELECT COUNT(*) as count FROM `fortnitecomuserdbdownloads` WHERE `authentication` = ? AND `creation_time` >= ? AND `creation_time` < ?", [$ownerid, $twoWeeksAgo, $weekAgo], false, 1800);
    $monthCountRow = misc\cache\fetch("UdAuth:User:DownloadsMonthCount:$ownerid", "SELECT COUNT(*) as count FROM `fortnitecomuserdbdownloads` WHERE `authentication` = ? AND `creation_time` >= ? AND `creation_time` < ?", [$ownerid, $monthAgo, $now], false, 3600);
    $prevMonthCountRow = misc\cache\fetch("UdAuth:User:DownloadsPrevMonthCount:$ownerid", "SELECT COUNT(*) as count FROM `fortnitecomuserdbdownloads` WHERE `authentication` = ? AND `creation_time` >= ? AND `creation_time` < ?", [$ownerid, $twoMonthsAgo, $monthAgo], false, 3600);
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

?>

<div class="p-4 bg-[#09090d] block sm:flex items-center justify-between lg:mt-1.5">
    <div class="mb-1 w-full bg-[#0f0f17] rounded-xl">
        <div class="mb-4 p-4">
            <?php require '../app/layout/breadcrumb.php'; ?>
            <h1 class="text-xl font-semibold text-white-900 sm:text-2xl ">Downloads</h1>
            <p class="text-xs text-gray-500">Keep track of user DBDownloads.</p>
            <br>
            
            <!-- Summary Statistics Card -->
            <div class="grid grid-cols-1 md:grid-cols-1 gap-4 mb-6">
                <div class="bg-[#0f0f17] rounded-xl border border-[#1d4ed8] p-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-xs text-gray-400 mb-1">Total Downloads</p>
                            <p class="text-2xl font-bold text-white"><?php echo number_format($NumTotalDownloads); ?></p>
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
                            <i class="lni lni-download text-blue-500 text-2xl"></i>
                        </div>
                    </div>
                </div>
            </div>
            <!-- End Summary Statistics Card -->

            <div class="p-4 flex flex-col">
                <div class="overflow-x-auto">
                    <form method="POST">
                        <div class="flex flex-wrap gap-2 mb-4">
                            <button name="dldownloads"
                                class="inline-flex items-center text-white bg-blue-700 hover:bg-blue-800 focus:ring-0 font-medium rounded-lg text-sm px-5 py-2.5 transition duration-200">
                                <i class="lni lni-download mr-2"></i>Export Downloads
                            </button>
                            <button name="dldownloadstxt"
                                class="inline-flex items-center text-white bg-blue-700 hover:bg-blue-800 focus:ring-0 font-medium rounded-lg text-sm px-5 py-2.5 transition duration-200">
                                <i class="lni lni-download mr-2"></i>Export Downloads .TXT
                            </button>
                        </div>
                    </form>

                    <!-- Daily Downloads Graph -->
                    <?php if (count($dailyLabels) > 0): ?>
                    <div class="mb-6 p-4 bg-[#0f0f17] rounded-xl border border-[#1d4ed8]">
                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between mb-4">
                            <h2 class="text-lg font-semibold text-white mb-2 sm:mb-0">Daily Download Activity</h2>
                            <div class="flex gap-2">
                                <button onclick="filterChart(7)" class="px-3 py-1 text-xs bg-gray-700 hover:bg-gray-600 text-white rounded transition duration-200" id="filter-7">7 Days</button>
                                <button onclick="filterChart(30)" class="px-3 py-1 text-xs bg-blue-700 hover:bg-blue-800 text-white rounded transition duration-200" id="filter-30">30 Days</button>
                                <button onclick="filterChart(0)" class="px-3 py-1 text-xs bg-gray-700 hover:bg-gray-600 text-white rounded transition duration-200" id="filter-all">All Time</button>
                            </div>
                        </div>
                        <div class="relative" style="height: 350px;">
                            <canvas id="dailyDownloadsChart"></canvas>
                        </div>
                    </div>
                    <?php endif; ?>
                    <!-- End Daily Downloads Graph -->

                    <!-- START TABLE -->
                    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-4">
                        <div class="relative w-full md:w-96">
                            <div class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none">
                                <i class="lni lni-search-alt text-gray-400"></i>
                            </div>
                            <input type="text" id="dlSearch" class="block w-full p-2.5 pl-10 text-sm text-white bg-[#0f0f17] rounded-lg border border-[#1d4ed8] focus:ring-blue-500 focus:border-blue-500" placeholder="Search downloads (URL, Path...)">
                        </div>
                    </div>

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


                    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
                    <script>
                        $(document).ready(function() {
                            $('#kt_datatable_downloads').DataTable({
                                "processing": true,
                                "serverSide": true,
                                "searching": true,
                                "dom": 'lrtip',
                                "ajax": {
                                    "url": "FortniteDBDownloads-fetch.php",
                                    "type": "POST",
                                    "data": function(d) {
                                        d.init_iv = ""; // Pass init_iv to prevent PHP warnings
                                    }
                                },
                                "order": [[0, "desc"]],
                                "columns": [
                                    { "data": "creation_time" },
                                    { "data": "url" },
                                    { "data": "path" }
                                ]
                            });

                            $('#dlSearch').on('keyup', function() {
                                $('#kt_datatable_downloads').DataTable().search(this.value).draw();
                            });

                            <?php if (count($dailyLabels) > 0): ?>
                            // Daily Downloads Chart
                            const allDailyLabels = <?php echo json_encode($dailyLabels); ?>;
                            const allDailyData = <?php echo json_encode($dailyData); ?>;
                            
                            let chartFilterDays = 30;
                            
                            function getFilteredData(days) {
                                if (days === 0) {
                                    return { labels: allDailyLabels, data: allDailyData };
                                }
                                
                                const cutoffDate = new Date();
                                cutoffDate.setDate(cutoffDate.getDate() - days);
                                
                                const filteredLabels = [];
                                const filteredData = [];
                                
                                allDailyLabels.forEach((label, index) => {
                                    const labelDate = new Date(label);
                                    if (labelDate >= cutoffDate) {
                                        filteredLabels.push(label);
                                        filteredData.push(allDailyData[index]);
                                    }
                                });
                                
                                return { labels: filteredLabels, data: filteredData };
                            }
                            
                            function updateChart(days) {
                                chartFilterDays = days;
                                const filtered = getFilteredData(days);
                                
                                dailyDownloadsChart.data.labels = filtered.labels;
                                dailyDownloadsChart.data.datasets[0].data = filtered.data;
                                dailyDownloadsChart.update('active');
                                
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
                            
                            const ctx = document.getElementById('dailyDownloadsChart').getContext('2d');
                            const dailyDownloadsChart = new Chart(ctx, {
                                type: 'line',
                                data: {
                                    labels: initialData.labels,
                                    datasets: [{
                                        label: 'Downloads',
                                        data: initialData.data,
                                        borderColor: 'rgb(59, 130, 246)',
                                        backgroundColor: 'rgba(59, 130, 246, 0.1)',
                                        borderWidth: 2,
                                        fill: true,
                                        tension: 0.4,
                                        pointRadius: 4,
                                        pointHoverRadius: 6,
                                        pointBackgroundColor: 'rgb(59, 130, 246)',
                                        pointBorderColor: '#fff',
                                        pointBorderWidth: 2
                                    }]
                                },
                                options: {
                                    responsive: true,
                                    maintainAspectRatio: false,
                                    plugins: {
                                        legend: {
                                            display: true,
                                            labels: { color: '#ffffff', font: { size: 14 } }
                                        },
                                        tooltip: {
                                            backgroundColor: 'rgba(0, 0, 0, 0.8)',
                                            titleColor: '#ffffff',
                                            bodyColor: '#ffffff',
                                            borderColor: 'rgba(255, 255, 255, 0.2)',
                                            borderWidth: 1,
                                            padding: 12,
                                            displayColors: true
                                        }
                                    },
                                    scales: {
                                        x: {
                                            ticks: { color: '#9ca3af', maxRotation: 45, minRotation: 45 },
                                            grid: { color: 'rgba(255, 255, 255, 0.1)' }
                                        },
                                        y: {
                                            beginAtZero: true,
                                            ticks: { color: '#9ca3af', stepSize: 1 },
                                            grid: { color: 'rgba(255, 255, 255, 0.1)' }
                                        }
                                    }
                                }
                            });
                            
                            document.getElementById('filter-30').classList.remove('bg-gray-700', 'hover:bg-gray-600');
                            document.getElementById('filter-30').classList.add('bg-blue-700', 'hover:bg-blue-800');
                            <?php endif; ?>
                        });
                    </script>