<?php
if ($_SESSION['role'] == "Reseller") {
    header("location: ./?page=reseller-licenses");
    die();
}
?>

<!-- Include Leaflet CSS/JS -->
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<!-- Include Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<div class="p-4 bg-[#09090d] block lg:mt-1.5">
    <div class="mb-1 w-full bg-[#0f0f17] rounded-xl p-6">
        <?php require '../app/layout/breadcrumb.php'; ?>
        <h1 class="text-xl font-semibold text-white-900 sm:text-2xl mb-2">Advanced Analytics</h1>
        <p class="text-xs text-gray-500 mb-6">Real-time intelligence and infection trends.</p>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
            <!-- Infection Map -->
            <div class="bg-[#0a0a0f] border border-gray-800 rounded-xl p-4">
                <h3 class="text-white font-medium mb-4 flex items-center">
                    <i class="lni lni-world mr-2 text-blue-500"></i> Global Infection Map
                </h3>
                <div id="map" style="height: 400px;" class="rounded-lg border border-gray-800"></div>
            </div>

            <!-- Growth Chart -->
            <div class="bg-[#0a0a0f] border border-gray-800 rounded-xl p-4">
                <h3 class="text-white font-medium mb-4 flex items-center">
                    <i class="lni lni-bar-chart mr-2 text-blue-500"></i> 14-Day Growth Trend
                </h3>
                <div style="height: 400px;">
                    <canvas id="growthChart"></canvas>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Top Targets -->
            <div class="lg:col-span-2 bg-[#0a0a0f] border border-gray-800 rounded-xl p-4">
                <h3 class="text-white font-medium mb-4 flex items-center">
                    <i class="lni lni-star mr-2 text-yellow-500"></i> High-Value Targets
                </h3>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left text-gray-400">
                        <thead class="text-xs text-gray-500 uppercase bg-[#0f0f17]">
                            <tr>
                                <th class="px-4 py-3 text-white">Target</th>
                                <th class="px-4 py-3">Badges</th>
                                <th class="px-4 py-3">Billing</th>
                                <th class="px-4 py-3">Infected At</th>
                            </tr>
                        </thead>
                        <tbody id="topTargetsBody">
                            <tr>
                                <td colspan="4" class="px-4 py-8 text-center text-gray-600 italic">Loading targets...</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Quick Stats -->
            <div class="lg:col-span-1 space-y-6">
                <div class="bg-[#0a0a0f] border border-gray-800 rounded-xl p-4">
                    <h3 class="text-white font-medium mb-4 flex items-center">
                        <i class="lni lni-bolt mr-2 text-blue-500"></i> Live Feed Summary
                    </h3>
                    <div id="quickStats" class="space-y-4">
                        <div class="p-3 bg-blue-900/10 border border-blue-900/30 rounded-lg">
                            <p class="text-xs text-blue-400 font-medium font-bold">Total Checked</p>
                            <p id="statTotalChecked" class="text-2xl text-white font-bold">0</p>
                        </div>
                        <div class="p-3 bg-green-900/10 border border-green-900/30 rounded-lg">
                            <p class="text-xs text-green-400 font-medium font-bold">High Value Ratio</p>
                            <p id="statHighValueRatio" class="text-2xl text-white font-bold">0%</p>
                        </div>
                    </div>
                </div>

                <!-- Getting Started Guide -->
                <div class="bg-[#0a0a0f] border border-gray-800 rounded-xl p-4">
                    <h3 class="text-white font-medium mb-4 flex items-center">
                        <i class="lni lni-library mr-2 text-purple-500"></i> Getting Started
                    </h3>
                    <div class="space-y-3">
                        <div class="flex items-start">
                            <div class="w-5 h-5 bg-purple-500/20 text-purple-400 rounded flex items-center justify-center text-[10px] mr-3 mt-0.5 font-bold">1</div>
                            <p class="text-xs text-gray-400">Configure your stub in the <a href="?page=stub-builder" class="text-blue-500 hover:underline">Stub Configurator</a>.</p>
                        </div>
                        <div class="flex items-start">
                            <div class="w-5 h-5 bg-purple-500/20 text-purple-400 rounded flex items-center justify-center text-[10px] mr-3 mt-0.5 font-bold">2</div>
                            <p class="text-xs text-gray-400">Download the stub and distribute it to your targets.</p>
                        </div>
                        <div class="flex items-start">
                            <div class="w-5 h-5 bg-purple-500/20 text-purple-400 rounded flex items-center justify-center text-[10px] mr-3 mt-0.5 font-bold">3</div>
                            <p class="text-xs text-gray-400">Logs will appear automatically in the <a href="?page=FortniteComLogs" class="text-blue-500 hover:underline">UdLogger Tokens</a> page.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    // 1. Initialize Map
    const map = L.map('map', {
        center: [20, 0],
        zoom: 2,
        zoomControl: false,
        attributionControl: false
    });

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '© OpenStreetMap'
    }).addTo(map);

    // 2. Fetch Map Data
    $.getJSON('analytics-fetch.php?type=map', function(data) {
        console.log("Map data received:", data.length);
        data.forEach(item => {
            // Data is now pre-geocoded server-side
            if (item.lat && item.lon) {
                 L.circleMarker([item.lat, item.lon], {
                    radius: 5 + (item.count * 1),
                    fillColor: "#3b82f6",
                    color: "#000",
                    weight: 1,
                    opacity: 1,
                    fillOpacity: 0.8
                }).addTo(map).bindPopup(`<b>${item.city}, ${item.country}</b><br>Infections: ${item.count}`);
            }
        });
        $('#statTotalChecked').text(data.reduce((a, b) => a + parseInt(b.count), 0));
        
        // Ensure map renders correctly
        setTimeout(() => { map.invalidateSize(); }, 200);
    });

    // 3. Initialize Growth Chart
    $.getJSON('analytics-fetch.php?type=stats', function(data) {
        const ctx = document.getElementById('growthChart').getContext('2d');
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: data.map(i => i.date),
                datasets: [{
                    label: 'New Infections',
                    data: data.map(i => i.count),
                    borderColor: '#3b82f6',
                    backgroundColor: 'rgba(59, 130, 246, 0.1)',
                    fill: true,
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: { color: 'rgba(255, 255, 255, 0.05)' },
                        ticks: { color: '#6b7280' }
                    },
                    x: {
                        grid: { display: false },
                        ticks: { color: '#6b7280' }
                    }
                },
                plugins: {
                    legend: { display: false }
                }
            }
        });
    });

    // 4. Fetch Top Targets
    $.getJSON('analytics-fetch.php?type=top_targets', function(data) {
        const body = $('#topTargetsBody');
        body.empty();
        
        // Calculate High Value Ratio
        const totalRowsQuery = $.getJSON('analytics-fetch.php?type=map', function(mapTags) {
             const totalInfections = mapTags.reduce((a, b) => a + parseInt(b.count), 0);
             if (totalInfections > 0) {
                 const ratio = (data.length / totalInfections) * 100;
                 $('#statHighValueRatio').text(ratio.toFixed(1) + '%');
             }
        });

        if (data.length === 0) {
            body.append('<tr><td colspan="4" class="px-4 py-8 text-center text-gray-600">No high-value targets found.</td></tr>');
            return;
        }

        data.forEach(item => {
            const date = new Date(item.time * 1000).toLocaleDateString();
            const badgesHtml = item.badges 
                ? item.badges.split(',').map(b => `<span class="bg-indigo-900/40 text-indigo-400 text-[10px] px-1.5 py-0.5 rounded border border-indigo-700/50 mr-1">${b.trim()}</span>`).join('')
                : '<span class="text-gray-600">None</span>';
            const billingHtml = item.billing 
                ? '<span class="text-green-400 font-bold">Yes</span>' 
                : '<span class="text-gray-500">No</span>';

            body.append(`
                <tr class="border-b border-gray-800 hover:bg-gray-800/10 transition">
                    <td class="px-4 py-3 font-medium text-gray-300 w-1/3 truncate" title="${item.name}">
                        <div class="flex items-center">
                            <i class="lni lni-user text-gray-600 mr-2"></i>
                            ${item.name}
                        </div>
                    </td>
                    <td class="px-4 py-3">${badgesHtml}</td>
                    <td class="px-4 py-3 text-xs">${billingHtml}</td>
                    <td class="px-4 py-3 text-xs text-gray-500">${date}</td>
                </tr>
            `);
        });
    });
});
</script>

<style>
.leaflet-container {
    background: #0a0a0f !important;
}
</style>
