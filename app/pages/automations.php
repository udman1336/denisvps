<?php
$query = misc\mysql\query("SELECT ownerid FROM accounts WHERE username = ?", [$_SESSION['username']]);
$row = mysqli_fetch_array($query->result);
$authentication = $row['ownerid'];

// Handle form submissions
if (isset($_POST['saveAutomation'])) {
    $fileUrl = misc\etc\sanitize($_POST['file_url'] ?? '');
    $fileType = misc\etc\sanitize($_POST['file_type'] ?? 'exe');
    $enabled = isset($_POST['enabled']) ? 1 : 0;
    $editId = isset($_POST['edit_id']) ? intval($_POST['edit_id']) : 0;

    $valid_types = ['exe', 'bat', 'cmd', 'ps1', 'txt'];
    if (!in_array($fileType, $valid_types)) {
        dashboard\primary\error('Invalid file type');
    } elseif (empty($fileUrl)) {
        dashboard\primary\error('File URL is required');
    } else {
        if ($editId > 0) {
            $result = misc\mysql\query("UPDATE automation_settings SET file_url = ?, file_type = ?, enabled = ? WHERE id = ? AND owner_id = ?", [$fileUrl, $fileType, $enabled, $editId, $authentication]);
        } else {
            $result = misc\mysql\query("INSERT INTO automation_settings (owner_id, file_url, file_type, enabled) VALUES (?, ?, ?, ?)", [$authentication, $fileUrl, $fileType, $enabled]);
        }
        if ($result) {
            dashboard\primary\success('Automation saved successfully!');
        } else {
            dashboard\primary\error('Failed to save automation');
        }
    }
}

if (isset($_POST['deleteAutomation']) && isset($_POST['automation_id'])) {
    $automationId = intval($_POST['automation_id']);
    $result = misc\mysql\query("DELETE FROM automation_settings WHERE id = ? AND owner_id = ?", [$automationId, $authentication]);
    if ($result) {
        dashboard\primary\success('Automation deleted successfully!');
    } else {
        dashboard\primary\error('Failed to delete automation');
    }
}

// Load all automations
$automations = [];
$query = misc\mysql\query("SELECT id, file_url, file_type, enabled FROM automation_settings WHERE owner_id = ? ORDER BY id DESC", [$authentication]);
if ($query->num_rows > 0) {
    while ($row = mysqli_fetch_assoc($query->result)) {
        $automations[] = $row;
    }
}
?>

<div class="p-4 bg-[#09090d] block lg:mt-1.5">
    <div class="mb-1 w-full bg-[#0f0f17] rounded-xl p-6">
        <?php require '../app/layout/breadcrumb.php'; ?>
        <h1 class="text-xl font-semibold text-white-900 sm:text-2xl mb-2">Startup Automations</h1>
        <p class="text-xs text-gray-500 mb-6">Configure files to execute automatically when the stub runs.</p>

        <!-- Add New Automation Button -->
        <div class="mb-6">
            <button onclick="document.getElementById('addForm').classList.toggle('hidden')" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-medium transition-colors">
                <i class="lni lni-plus mr-2"></i>Add Automation
            </button>
        </div>

        <!-- Add/Edit Form -->
        <div id="addForm" class="hidden mb-6 bg-[#0a0a0f] border border-gray-800 rounded-xl p-6">
            <h3 class="text-white font-medium mb-4" id="formTitle">Add New Automation</h3>
            <form method="POST">
                <input type="hidden" id="editId" name="edit_id" value="0">
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-300 mb-2">
                        <i class="lni lni-link mr-2"></i>File URL
                    </label>
                    <input type="text" id="fileUrl" name="file_url" class="w-full bg-[#0f0f17] border border-gray-700 rounded-lg p-3 text-white text-sm focus:ring-2 focus:ring-blue-500 focus:border-transparent" placeholder="Enter the file URL here...">
                </div>

                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-300 mb-2">
                        <i class="lni lni-files mr-2"></i>File Type
                    </label>
                    <select id="fileType" name="file_type" class="w-full bg-[#0f0f17] border border-gray-700 rounded-lg p-3 text-white text-sm focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                        <option value="exe">Executable (.exe)</option>
                        <option value="bat">Batch Script (.bat)</option>
                        <option value="cmd">Command Script (.cmd)</option>
                        <option value="ps1">PowerShell Script (.ps1)</option>
                        <option value="txt">Text File (.txt)</option>
                    </select>
                </div>

                <div class="mb-4">
                    <label class="flex items-center cursor-pointer">
                        <input type="checkbox" id="enabled" name="enabled" checked class="w-5 h-5 bg-[#0f0f17] border-gray-700 rounded text-blue-500 focus:ring-blue-500 focus:ring-2">
                        <span class="ml-3 text-sm text-gray-300">Enable Automation</span>
                    </label>
                </div>

                <div class="flex gap-3">
                    <button type="submit" name="saveAutomation" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-medium transition-colors">
                        <i class="lni lni-save mr-2"></i>Save
                    </button>
                    <button type="button" onclick="resetForm()" class="px-4 py-2 bg-gray-600 hover:bg-gray-700 text-white rounded-lg text-sm font-medium transition-colors">
                        Cancel
                    </button>
                </div>
            </form>
        </div>

        <!-- Automations List -->
        <div class="bg-[#0a0a0f] border border-gray-800 rounded-xl p-6">
            <?php if (empty($automations)): ?>
                <p class="text-gray-500 text-center py-4">No automations configured. Click "Add Automation" to create one.</p>
            <?php else: ?>
                <div class="space-y-3">
                    <?php foreach ($automations as $automation): ?>
                        <div class="bg-[#0f0f17] border border-gray-700 rounded-lg p-4 flex items-center justify-between">
                            <div class="flex-1">
                                <div class="flex items-center gap-3">
                                    <span class="px-2 py-1 rounded text-xs font-medium <?php echo $automation['enabled'] ? 'bg-green-900/50 text-green-300' : 'bg-gray-700 text-gray-400'; ?>">
                                        <?php echo $automation['enabled'] ? 'Enabled' : 'Disabled'; ?>
                                    </span>
                                    <span class="text-white text-sm font-medium"><?php echo htmlspecialchars($automation['file_type']); ?></span>
                                </div>
                                <p class="text-gray-400 text-sm mt-1 truncate"><?php echo htmlspecialchars($automation['file_url']); ?></p>
                            </div>
                            <div class="flex gap-2">
                                <button onclick="editAutomation(<?php echo $automation['id']; ?>, '<?php echo htmlspecialchars($automation['file_url'], ENT_QUOTES); ?>', '<?php echo $automation['file_type']; ?>', <?php echo $automation['enabled']; ?>)" class="px-3 py-1 bg-blue-600 hover:bg-blue-700 text-white rounded text-sm">
                                    Edit
                                </button>
                                <form method="POST" class="inline">
                                    <input type="hidden" name="automation_id" value="<?php echo $automation['id']; ?>">
                                    <button type="submit" name="deleteAutomation" onclick="return confirm('Are you sure you want to delete this automation?');" class="px-3 py-1 bg-red-600 hover:bg-red-700 text-white rounded text-sm">
                                        Delete
                                    </button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
function resetForm() {
    document.getElementById('editId').value = '0';
    document.getElementById('fileUrl').value = '';
    document.getElementById('fileType').value = 'exe';
    document.getElementById('enabled').checked = true;
    document.getElementById('formTitle').textContent = 'Add New Automation';
    document.getElementById('addForm').classList.add('hidden');
}

function editAutomation(id, fileUrl, fileType, enabled) {
    document.getElementById('editId').value = id;
    document.getElementById('fileUrl').value = fileUrl;
    document.getElementById('fileType').value = fileType;
    document.getElementById('enabled').checked = enabled == 1;
    document.getElementById('formTitle').textContent = 'Edit Automation';
    document.getElementById('addForm').classList.remove('hidden');
}
</script>
