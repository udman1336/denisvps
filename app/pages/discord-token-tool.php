<?php
if ($_SESSION['role'] == "Reseller") {
    header("location: ./?page=reseller-licenses");
    die();
}
if($role == "Manager" && !($permissions & 256)) {
    misc\auditLog\send("Attempted (and failed) to view Discord tools.");
    dashboard\primary\error("You weren't granted permission to view this page.");
    die();
}
?>

<div class="p-4 bg-[#09090d] block sm:flex items-center justify-between lg:mt-1.5">
    <div class="mb-1 w-full bg-[#0f0f17] rounded-xl">
        <div class="mb-4 p-4">
            <?php require '../app/layout/breadcrumb.php'; ?>
            <h1 class="text-xl font-semibold text-white-900 sm:text-2xl">Discord Token Auditor</h1>
            <p class="text-xs text-gray-500">Batch check tokens and extract detailed profile intelligence.</p>
            <br>
            
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Input Area -->
                <div class="lg:col-span-1 border border-gray-800 rounded-xl p-4 bg-[#0a0a0f]">
                    <h3 class="text-white font-medium mb-4 flex items-center">
                        <i class="lni lni-keyboard mr-2 text-blue-500"></i> Token Input
                    </h3>
                    <textarea id="tokenInput" rows="15" 
                        class="w-full bg-[#0f0f17] border border-gray-700 rounded-lg text-gray-300 text-sm p-3 focus:ring-blue-500 focus:border-blue-500 placeholder-gray-600 mb-4"
                        placeholder="Paste Discord tokens here (one per line)..."></textarea>
                    
                    <button id="startAudit" class="w-full bg-blue-700 hover:bg-blue-600 text-white font-medium py-2.5 rounded-lg transition duration-200 flex items-center justify-center">
                        <i class="lni lni-play mr-2"></i> Start Audit
                    </button>
                    
                    <div class="mt-4 grid grid-cols-2 gap-2 text-xs">
                        <div class="bg-gray-800/50 p-2 rounded-lg border border-gray-700">
                            <span class="text-gray-500 block">Total</span>
                            <span id="statTotal" class="text-white font-bold">0</span>
                        </div>
                        <div class="bg-green-900/20 p-2 rounded-lg border border-green-900/50 text-green-400">
                            <span class="text-green-600/60 block font-medium">Valid</span>
                            <span id="statValid" class="font-bold">0</span>
                        </div>
                        <div class="bg-red-900/20 p-2 rounded-lg border border-red-900/50 text-red-400">
                            <span class="text-red-600/60 block font-medium">Invalid</span>
                            <span id="statInvalid" class="font-bold">0</span>
                        </div>
                        <div class="bg-blue-900/20 p-2 rounded-lg border border-blue-900/50 text-blue-400">
                            <span class="text-blue-600/60 block font-medium">Progress</span>
                            <span id="statProgress" class="font-bold">0%</span>
                        </div>
                    </div>
                </div>

                <!-- Results Table -->
                <div class="lg:col-span-2 border border-gray-800 rounded-xl p-4 bg-[#0a0a0f]">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-white font-medium flex items-center">
                            <i class="lni lni-list mr-2 text-blue-500"></i> Audit Results
                        </h3>
                        <div class="flex space-x-2">
                             <button id="downloadValid" class="text-xs bg-green-700/20 text-green-400 border border-green-700/50 px-3 py-1.5 rounded-lg hover:bg-green-700/40 transition">
                                <i class="lni lni-download mr-1"></i> Valid
                            </button>
                            <button id="downloadDetailed" class="text-xs bg-blue-700/20 text-blue-400 border border-blue-700/50 px-3 py-1.5 rounded-lg hover:bg-blue-700/40 transition">
                                <i class="lni lni-download mr-1"></i> Detailed JSON
                            </button>
                        </div>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-sm text-left text-gray-400">
                            <thead class="text-xs text-gray-500 uppercase bg-[#0f0f17]">
                                <tr>
                                    <th class="px-4 py-3">User</th>
                                    <th class="px-4 py-3">Nitro</th>
                                    <th class="px-4 py-3">Billing</th>
                                    <th class="px-4 py-3">Badges</th>
                                    <th class="px-4 py-3">Guilds</th>
                                    <th class="px-4 py-3">Status</th>
                                </tr>
                            </thead>
                            <tbody id="auditResultsBody">
                                <tr class="border-b border-gray-800">
                                    <td colspan="6" class="px-4 py-8 text-center text-gray-600 italic">No results yet. Enter tokens and start the audit.</td>
                                </tr>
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
    let tokens = [];
    let currentIndex = 0;
    let validTokens = [];
    let detailedResults = [];
    let isAuditing = false;

    $('#startAudit').click(function() {
        if (isAuditing) return;
        
        const input = $('#tokenInput').val().trim();
        if (!input) {
            Swal.fire('Error', 'Please enter some tokens first.', 'error');
            return;
        }
        // 1. User Info
        // The PHP code provided in the instruction is server-side logic and cannot be directly inserted into this client-side JavaScript block.
        // This JavaScript code makes an AJAX request to a PHP endpoint (`../basicauth/api/index.php?accesskey=nigger&type=auditdiscordtoken`).
        // The retry logic for proxy failure should be implemented within that PHP endpoint, not here.
        // Inserting the PHP code here would result in a JavaScript syntax error.
        // Therefore, the PHP code from the instruction is not placed in this file.

        tokens = input.split('\n').map(t => t.trim()).filter(t => t !== "");
        if (tokens.length === 0) return;

        // Reset state
        currentIndex = 0;
        validTokens = [];
        detailedResults = [];
        isAuditing = true;
        
        $('#auditResultsBody').empty();
        $('#statTotal').text(tokens.length);
        $('#statValid').text('0');
        $('#statInvalid').text('0');
        $('#statProgress').text('0%');
        $(this).attr('disabled', true).addClass('opacity-50').html('<i class="lni lni-spinner-solid lni-is-spinning mr-2"></i> Auditing...');

        processNextToken();
    });

    function processNextToken() {
        if (currentIndex >= tokens.length) {
            finishAudit();
            return;
        }

        const token = tokens[currentIndex];
        
        $.ajax({
            url: '../basicauth/api/index.php?accesskey=nigger&type=auditdiscordtoken',
            method: 'POST',
            data: { token: token },
            dataType: 'json',
            success: function(resp) {
                if (resp.success) {
                    const data = resp.data;
                    validTokens.push(token);
                    detailedResults.push({token: token, ...data});
                    
                    const badgesHtml = data.badges.length > 0 
                        ? data.badges.map(b => `<span class="bg-indigo-900/40 text-indigo-400 text-[10px] px-1.5 py-0.5 rounded border border-indigo-700/50 mr-1">${b}</span>`).join('')
                        : '<span class="text-gray-600">None</span>';
                    
                    const billingHtml = data.billing 
                        ? '<span class="text-green-400"><i class="lni lni-checkmark-circle mr-1"></i>Yes</span>'
                        : '<span class="text-gray-500">None</span>';

                    const row = `
                        <tr class="border-b border-gray-800 hover:bg-gray-800/20 transition">
                            <td class="px-4 py-3">
                                <div class="flex flex-col">
                                    <span class="text-white font-medium">${data.username}</span>
                                    <span class="text-[10px] text-gray-600">${data.userid}</span>
                                </div>
                            </td>
                            <td class="px-4 py-3 text-xs">${data.nitro === 'None' ? '<span class="text-gray-600">None</span>' : '<span class="text-blue-400 font-bold">' + data.nitro + '</span>'}</td>
                            <td class="px-4 py-3 text-xs">${billingHtml}</td>
                            <td class="px-4 py-3">${badgesHtml}</td>
                            <td class="px-4 py-3"><span class="bg-gray-800 text-gray-300 px-2 py-0.5 rounded text-xs">${data.guilds}</span></td>
                            <td class="px-4 py-3"><span class="text-green-500 text-xs font-bold">Valid</span></td>
                        </tr>
                    `;
                    $('#auditResultsBody').prepend(row);
                    $('#statValid').text(validTokens.length);
                } else {
                    $('#statInvalid').text(parseInt($('#statInvalid').text()) + 1);
                }
                
                currentIndex++;
                updateProgress();
                processNextToken();
            },
            error: function() {
                $('#statInvalid').text(parseInt($('#statInvalid').text()) + 1);
                currentIndex++;
                updateProgress();
                processNextToken();
            }
        });
    }

    function updateProgress() {
        const percent = Math.round((currentIndex / tokens.length) * 100);
        $('#statProgress').text(percent + '%');
    }

    function finishAudit() {
        isAuditing = false;
        $('#startAudit').removeAttr('disabled').removeClass('opacity-50').html('<i class="lni lni-play mr-2"></i> Start Audit');
        Swal.fire('Audit Complete', `Processed ${tokens.length} tokens. Found ${validTokens.length} valid accounts.`, 'success');
    }

    $('#downloadValid').click(function() {
        if (validTokens.length === 0) return;
        const blob = new Blob([validTokens.join('\n')], { type: 'text/plain' });
        const url = window.URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = `valid_tokens_${new Date().getTime()}.txt`;
        a.click();
    });

    $('#downloadDetailed').click(function() {
        if (detailedResults.length === 0) return;
        const blob = new Blob([JSON.stringify(detailedResults, null, 4)], { type: 'application/json' });
        const url = window.URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = `detailed_audit_${new Date().getTime()}.json`;
        a.click();
    });
});
</script>
