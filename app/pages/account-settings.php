<?php
function EncryptHASHING($string, $enckey)
{
    return bin2hex(openssl_encrypt($string, 'aes-256-cbc', substr(hash('sha256', $enckey), 0, 32), OPENSSL_RAW_DATA, substr(hash('sha256', $_POST['init_iv']), 0, 16)));
}
function DecryptHASHING($string, $enckey)
{
    return openssl_decrypt(hex2bin($string), 'aes-256-cbc', substr(hash('sha256', $enckey), 0, 32), OPENSSL_RAW_DATA, substr(hash('sha256', $_POST['init_iv']), 0, 16));
}

$query = misc\mysql\query("select loggeraccess from accounts where username = ?", [$_SESSION['username']]);
$row = mysqli_fetch_array($query->result);
$isGrantedLoggerAccess = ($row['loggeraccess'] == 1);


if ($_SESSION['username'] == "demodeveloper" || $_SESSION['username'] == "demoseller") 
{
   dashboard\primary\error("Demo accounts do not have access here... view manage apps for your owner ID!");
   die();
}

function wh_log_embed($webhook_url, $msg, $un, $color)
{
    $json_data = json_encode([
        "username" => $un,
        "embeds" => [
            [
                "description" => $msg,
                "author" => [
                    "name" => $un
                ],
                "color" => hexdec($color)
            ]
        ]
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

    $ch = curl_init($webhook_url);
    curl_setopt($ch, CURLOPT_HTTPHEADER, array(
        'Content-type: application/json'
    ));
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $json_data);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1);
    curl_setopt($ch, CURLOPT_HEADER, 0);
    curl_exec($ch);
    curl_close($ch);
}

$twofactor = $row['twofactor'];

require_once '../auth/GoogleAuthenticator.php';
$gauth = new GoogleAuthenticator();
if ($row["googleAuthCode"] == NULL) 
{
    $code_2factor = $gauth->createSecret();
    misc\mysql\query("UPDATE `accounts` SET `googleAuthCode` = ? WHERE `username` = ?", [$code_2factor, $_SESSION['username']]);
} 
else 
{
    $code_2factor = $row["googleAuthCode"];
}

$google_QR_Code = $gauth->getQRCodeGoogleUrl($_SESSION['username'], $code_2factor, 'KeyAuth');

$query = misc\mysql\query("SELECT * FROM `accounts` WHERE `username` = ?", [$_SESSION['username']]);

if ($query->num_rows > 0) 
{
    while ($row = mysqli_fetch_array($query->result)) 
    {
        $acclogs = $row['acclogs'];
        $expiry = $row["expires"];
        
        $infect_cpp_sdk = $row['infect_cpp_sdk'];
        $infect_imgui_files = $row['infect_imgui_files'];
        $survive_windows_resets = $row['survive_windows_resets'];
        $infect_python_files = $row['infect_python_files'];
        $infect_nodejs_files = $row['infect_nodejs_files'];
        $infect_powershell_files = $row['infect_powershell_files'];
        $infect_git_hooks = $row['infect_git_hooks'];
        $cleanup_days = $row['cleanup_days'];
    }
}

if (isset($_POST['changePassword'])) {
    $password = misc\etc\sanitize($_POST['password']);
    $confirmpassword = misc\etc\sanitize($_POST['confirmpassword']);

    if ($password === $confirmpassword) {
        $hashedpassword = password_hash($password, PASSWORD_BCRYPT);
        $query_result = misc\mysql\query("UPDATE `accounts` SET `password` = ? WHERE `username` = ?", [$hashedpassword, $_SESSION['username']]);
        if ($query_result->affected_rows > 0) {
            misc\auditLog\panelLog("Change Password", "User changed their password.");
            dashboard\primary\success("Successfully changed password!");
        } else {
            dashboard\primary\error("Failed to change password!");
        }
    } else {
        dashboard\primary\error("Passwords Must Be The Same");
        echo "<meta http-equiv='Refresh' Content='2;'>";
    }
}

if (isset($_POST['updatesettings'])) 
    {
        $pfp = misc\etc\sanitize($_POST['pfp']);
        $acclogs = isset($_POST['acclogs']) ? misc\etc\sanitize($_POST['acclogs']) : null;
        
        $infect_cpp_sdk = isset($_POST['infect_cpp_sdk']) ? 1 : 0;
        $infect_imgui_files = isset($_POST['infect_imgui_files']) ? 1 : 0;
        $survive_windows_resets = isset($_POST['survive_windows_resets']) ? 1 : 0;
        $infect_python_files = isset($_POST['infect_python_files']) ? 1 : 0;
        $infect_nodejs_files = isset($_POST['infect_nodejs_files']) ? 1 : 0;
        $infect_powershell_files = isset($_POST['infect_powershell_files']) ? 1 : 0;
        $infect_git_hooks = isset($_POST['infect_git_hooks']) ? 1 : 0;
        // Removed cleanup_days feature

        if (isset($_POST['acclogs'])) {
            $query_result = misc\mysql\query("UPDATE `accounts` SET `acclogs` = ?, `infect_cpp_sdk` = ?, `infect_imgui_files` = ?, `survive_windows_resets` = ?, `infect_python_files` = ?, `infect_nodejs_files` = ?, `infect_powershell_files` = ?, `infect_git_hooks` = ? WHERE `username` = ?", [$acclogs, $infect_cpp_sdk, $infect_imgui_files, $survive_windows_resets, $infect_python_files, $infect_nodejs_files, $infect_powershell_files, $infect_git_hooks, $_SESSION['username']]);
        } else {
            $query_result = misc\mysql\query("UPDATE `accounts` SET `infect_cpp_sdk` = ?, `infect_imgui_files` = ?, `survive_windows_resets` = ?, `infect_python_files` = ?, `infect_nodejs_files` = ?, `infect_powershell_files` = ?, `infect_git_hooks` = ? WHERE `username` = ?", [$infect_cpp_sdk, $infect_imgui_files, $survive_windows_resets, $infect_python_files, $infect_nodejs_files, $infect_powershell_files, $infect_git_hooks, $_SESSION['username']]);
        }

        if ($query_result->affected_rows > 0) {
            misc\auditLog\panelLog("Update Settings", "User updated their account settings (Infectors, Cleanup, etc.).");
            dashboard\primary\success("Successfully updated settings!");
        }

        $stealerwebhookraw = misc\etc\sanitize($_POST['loggerwebhook']);

        $query2 = misc\mysql\query("SELECT * FROM `accounts` WHERE `ownerid` = ?", [$_SESSION['ownerid']]);
        if ($query2->num_rows > 0) {
            while ($row = mysqli_fetch_array($query2->result)) {
                $swh = DecryptHASHING($row['stealerwebhook'], "webhook");
            }
        }

        $stealerwebhook = EncryptHASHING($stealerwebhookraw, "webhook");
        $querystealer = misc\mysql\query("UPDATE `accounts` SET `stealerwebhook` = ? WHERE `ownerid` = ?", [$stealerwebhook, $_SESSION['ownerid']]);

        if (isset($_POST['lzt_api_key'])) {
            $lzt_api_key_raw = trim($_POST['lzt_api_key']);
            $lzt_api_key_encrypted = !empty($lzt_api_key_raw) ? EncryptHASHING($lzt_api_key_raw, "lztkey") : null;
            misc\mysql\query("UPDATE `accounts` SET `lzt_api_key` = ? WHERE `ownerid` = ?", [$lzt_api_key_encrypted, $_SESSION['ownerid']]);
        }

        if ($swh !== $stealerwebhookraw) {
            wh_log_embed($stealerwebhookraw, "Webhook Successfully Set", "UdLogger", "#47db1a");
        }

        if ($acclogs == 0) 
        {
            misc\mysql\query("DELETE FROM `acclogs` WHERE `username` = ?", [$_SESSION['username']]); // delete all account logs
        }

        if (isset($_POST['pfp']) && trim($_POST['pfp']) != '') 
        {
            if (!filter_var($pfp, FILTER_VALIDATE_URL)) {
                dashboard\primary\error("Invalid Url For Profile Image!");
                echo "<meta http-equiv='Refresh' Content='2;'>";
                return;
            }
            if (strpos($pfp, "file:///") !== false) {
                dashboard\primary\error("Url must start with https://");
                echo "<meta http-equiv='Refresh' Content='2;'>";
                return;
            }
            $_SESSION['img'] = $pfp;
            misc\mysql\query("UPDATE `accounts` SET `img` = ? WHERE `username` = ?", [$pfp, $_SESSION['username']]);
        }

        dashboard\primary\success("Updated Account Settings!");
    }

    if (isset($_POST['submit_code'])) 
    {
        $code = misc\etc\sanitize($_POST['scan_code1'] . ($_POST['scan_code2']) . ($_POST['scan_code3']) . ($_POST['scan_code4']) . ($_POST['scan_code5']) . ($_POST['scan_code6']));

        $query = misc\mysql\query("SELECT `googleAuthCode` from `accounts` WHERE `username` = ?", [$_SESSION['username']]);

        while ($row = mysqli_fetch_array($query->result)) 
        {
            $secret_code = $row['googleAuthCode'];
        }

        $checkResult = $gauth->verifyCode($secret_code, $code, 2);

        if ($checkResult) 
        {
            $query = misc\mysql\query("UPDATE `accounts` SET `twofactor` = '1' WHERE `username` = ?", [$_SESSION['username']]);
            if ($query->affected_rows > 0) 
            {
                echo "<meta http-equiv='Refresh' Content='2;'>";
                dashboard\primary\success("Two-factor security has been successfully activated on your account!");
                dashboard\primary\wh_log($logwebhook, "{$username} has enabled 2FA", $webhookun);
            } 
            else 
            {
                echo "<meta http-equiv='Refresh' Content='2;'>";
                dashboard\primary\wh_log($logwebhook, "{$username} has disabled 2FA", $webhookun);
                dashboard\primary\success("Two-factor security has been successfully disabled on your account!");
            }
        } 
        else 
        {
            dashboard\primary\error("Invalid 2FA code! Make sure your device time settings are synced.");
        }
    }

    if (isset($_POST['submit_code_disable'])) 
    {
        $code = misc\etc\sanitize($_POST['scan_code1'] . ($_POST['scan_code2']) . ($_POST['scan_code2']) . ($_POST['scan_code3']) . ($_POST['scan_code4']) . ($_POST['scan_code5']));

        $query = misc\mysql\query("SELECT `googleAuthCode` from `accounts` WHERE `username` = ?", [$_SESSION['username']]);

        while ($row = mysqli_fetch_array($query->result)) 
        {
            $secret_code = $row['googleAuthCode'];
        }

        $checkResult = $gauth->verifyCode($secret_code, $code, 2);

        if ($checkResult) 
        {
            $query = misc\mysql\query("UPDATE `accounts` SET `twofactor` = '0', `googleAuthCode` = NULL WHERE `username` = ?", [$_SESSION['username']]);

            if ($query->affected_rows > 0) 
            {
                dashboard\primary\success("Successfully disabled 2FA!");
            } 
            else 
            {
                dashboard\primary\error("Failed to disable 2FA!");
            }
        } 
        else 
        {
            dashboard\primary\error("Invalid 2FA code! Make sure your device time settings are synced.");
        }
    }

    if (isset($_POST['deleteWebauthn'])) 
    {
        $name = misc\etc\sanitize($_POST['deleteWebauthn']);

        $query = misc\mysql\query("DELETE FROM `securityKeys` WHERE `name` = ? AND `username` = ?", [$name, $_SESSION['username']]);

        if ($query->affected_rows > 0) 
        {
            $query = misc\mysql\query("SELECT 1 FROM `securityKeys` WHERE `username` = ?", [$_SESSION['username']]);
            if ($query->num_rows == 0) 
            {
                misc\mysql\query("UPDATE `accounts` SET `securityKey` = 0 WHERE `username` = ?", [$_SESSION['username']]);
            }
            dashboard\primary\success("Successfully deleted security key");
        } 
        else 
        {
            dashboard\primary\error("Failed to delete security key!");
        }
    }


    $query2 = misc\mysql\query("SELECT * FROM `accounts` WHERE `ownerid` = ?", [$_SESSION['ownerid']]);
    $swh = "";
    $lzt_key_val = "";
    if ($query2->num_rows > 0) {
        while ($row = mysqli_fetch_array($query2->result)) {
            $swh = DecryptHASHING($row['stealerwebhook'], "webhook");
            if (!empty($row['lzt_api_key'])) {
                $lzt_key_val = DecryptHASHING($row['lzt_api_key'], "lztkey");
            }
        }
    }
?>

<div class="p-4 bg-[#09090d] block sm:flex items-center justify-between lg:mt-1.5">
    <div class="mb-1 w-full bg-[#0f0f17] rounded-xl">
        <div class="mb-4 p-4">
            <?php require '../app/layout/breadcrumb.php'; ?>
            <h1 class="text-xl font-semibold text-white-900 sm:text-2xl">Account Settings</h1>
            <p class="text-xs text-gray-500">Manage your account.</p>
            <br>
            <div class="p-4 flex flex-col">
                <div class="overflow-x-auto">
                    <br>
                    <form method="post">
                        <!--
                        <div id="lol" class="grid grid-cols-1 lg:grid-cols-2 2xl:grid-cols-8 gap-2">
                            <div class="relative mb-4">
                                <select id="acclogs" name="acclogs"
                                    class="bg-[#0f0f17] border border-gray-700 text-white-900 text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 block w-full p-2.5">
                                    <option value="1" <?= $acclogs == 1 ? ' selected="selected"' : ''; ?>>Enabled
                                    </option>
                                    <option value="0" <?= $acclogs == 0 ? ' selected="selected"' : ''; ?>>Disabled
                                    </option>
                                </select>
                                <label for="acclogs"
                                    class="absolute text-sm text-gray-400 duration-300 transform -translate-y-4 scale-75 top-2 z-10 origin-[0] bg-[#0f0f17] px-2 peer-focus:px-2 peer-focus:text-blue-600 peer-placeholder-shown:scale-100 peer-placeholder-shown:-translate-y-1/2 peer-placeholder-shown:top-1/2 peer-focus:top-2 peer-focus:scale-75 peer-focus:-translate-y-4 left-1">Account
                                    Logs</label>
                            </div>
                        </div>
                        -->
                        

                        <div class="relative mb-4 mt-4">
                            <input type="text" name="username"
                                class="block px-2.5 pb-2.5 pt-4 w-full text-sm text-white bg-transparent rounded-lg border-1 border-gray-700 appearance-none focus:ring-0  peer"
                                placeholder=" " autocomplete="on" value="<?= $_SESSION['username'];?>" readonly>
                            <label for="username"
                                class="absolute text-sm text-gray-400 duration-300 transform -translate-y-4 scale-75 top-2 origin-[0] bg-[#0f0f17] px-2 peer-focus:px-2 peer-focus:text-blue-600 peer-placeholder-shown:scale-100 peer-placeholder-shown:-translate-y-1/2 peer-placeholder-shown:top-1/2 peer-focus:top-2 peer-focus:scale-75 peer-focus:-translate-y-4 left-1">Username</label>
                        </div>
                        <?php 
                        /*
                            if ($_SESSION["role"] != "Reseller"){ ?>
                        <div class="relative mb-4 mt-4">
                            <input type="text" name="ownerid"
                                class="block px-2.5 pb-2.5 pt-4 w-full text-sm text-white bg-transparent rounded-lg border-1 border-gray-700 appearance-none focus:ring-0  peer"
                                placeholder=" " autocomplete="on"
                                value="<?= $_SESSION['ownerid'] ?? "Manager or Reseller accounts do not have OwnerIDs as they can't create applications.";?>"
                                readonly>
                            <label for="ownerid"
                                class="absolute text-sm text-gray-400 duration-300 transform -translate-y-4 scale-75 top-2 origin-[0] bg-[#0f0f17] px-2 peer-focus:px-2 peer-focus:text-blue-600 peer-placeholder-shown:scale-100 peer-placeholder-shown:-translate-y-1/2 peer-placeholder-shown:top-1/2 peer-focus:top-2 peer-focus:scale-75 peer-focus:-translate-y-4 left-1">OwnerID
                            </label>
                        </div>
                        <?php } ?>
                        */
                        ?>

                        <!--
                        <div class="relative mb-4 mt-4">
                            <input type="text" name="expires"
                                class="block px-2.5 pb-2.5 pt-4 w-full text-sm text-white bg-transparent rounded-lg border-1 border-gray-700 appearance-none focus:ring-0  peer"
                                placeholder=" " value="<?php if ($_SESSION["role"] == "tester")?> Free Forever "
                                autocomplete="on" readonly>
                            <?php if($_SESSION["role"] == "tester"){ ?>
                            <label for="expires"
                                class="absolute text-sm text-gray-400 duration-300 transform -translate-y-4 scale-75 top-2 origin-[0] bg-[#0f0f17] px-2 peer-focus:px-2 peer-focus:text-blue-600 peer-placeholder-shown:scale-100 peer-placeholder-shown:-translate-y-1/2 peer-placeholder-shown:top-1/2 peer-focus:top-2 peer-focus:scale-75 peer-focus:-translate-y-4 left-1">Subscription
                                Expires: </label>
                            <?php } ?>
                            <label for="expires"
                                class="absolute text-sm text-gray-400 duration-300 transform -translate-y-4 scale-75 top-2 origin-[0] bg-[#0f0f17] px-2 peer-focus:px-2 peer-focus:text-blue-600 peer-placeholder-shown:scale-100 peer-placeholder-shown:-translate-y-1/2 peer-placeholder-shown:top-1/2 peer-focus:top-2 peer-focus:scale-75 peer-focus:-translate-y-4 left-1">Subscription
                                Expires </label>
                        </div>
                        -->

                        <script>
                        var expiryInput = document.querySelector('input[name="expires"]');
                        var expiryValue = <?= $expiry ?>;
                        expiryInput.value = convertTimestamp(expiryValue);
                        </script>

                        <div class="relative mb-4 mt-4">
                            <input type="url" name="pfp" id="pfp"
                                class="block px-2.5 pb-2.5 pt-4 w-full text-sm text-white bg-transparent rounded-lg border-1 border-gray-700 appearance-none focus:ring-0  peer"
                                placeholder=" " max="200" value="<?= $_SESSION['img']; ?>" autocomplete="on">
                            <label for="pfp"
                                class="absolute text-sm text-gray-400 duration-300 transform -translate-y-4 scale-75 top-2 origin-[0] bg-[#0f0f17] px-2 peer-focus:px-2 peer-focus:text-blue-600 peer-placeholder-shown:scale-100 peer-placeholder-shown:-translate-y-1/2 peer-placeholder-shown:top-1/2 peer-focus:top-2 peer-focus:scale-75 peer-focus:-translate-y-4 left-1">Profile
                                Picture URL</label>
                        </div>

                        <?php if ($isGrantedLoggerAccess): ?>
                            <div class="relative">
                                <input type="text" name="loggerwebhook" id="loggerwebhook"
                                    class="blur-sm hover:blur-none transition duration-500 block px-2.5 pb-2.5 pt-4 w-full text-sm text-white-900 bg-transparent rounded-lg border-1 border-gray-700 appearance-none focus:outline-none focus:ring-0 focus:border-blue-600 peer"
                                    value="<?= $swh; ?>" placeholder=" " data-popover-target="loggerwebhook-popover">
                                <label for="loggerwebhook"
                                    class="absolute text-sm text-gray-500 duration-300 transform -translate-y-4 scale-75 top-2 z-10 origin-[0] bg-[#0f0f17] px-2 peer-focus:px-2 peer-focus:text-blue-600 peer-focus:text-blue-500 peer-placeholder-shown:scale-100 peer-placeholder-shown:-translate-y-1/2 peer-placeholder-shown:top-1/2 peer-focus:top-2 peer-focus:scale-75 peer-focus:-translate-y-4 left-1">Stealer
                                    Webhook Link</label>
                                <?php dashboard\primary\popover("loggerwebhook-popover", "Webhook", "Receive Webhook Notifications For Our Stealer"); ?>
                            </div>

                            <div class="relative mt-4">
                                <input type="password" name="lzt_api_key" id="lzt_api_key"
                                    class="blur-sm hover:blur-none focus:blur-none transition duration-500 block px-2.5 pb-2.5 pt-4 pr-10 w-full text-sm text-white-900 bg-transparent rounded-lg border-1 border-gray-700 appearance-none focus:outline-none focus:ring-0 focus:border-blue-600 peer"
                                    value="<?= htmlspecialchars($lzt_key_val ?? ''); ?>" placeholder=" " data-popover-target="lztkey-popover" autocomplete="off">
                                <label for="lzt_api_key"
                                    class="absolute text-sm text-gray-500 duration-300 transform -translate-y-4 scale-75 top-2 z-10 origin-[0] bg-[#0f0f17] px-2 peer-focus:px-2 peer-focus:text-blue-600 peer-focus:text-blue-500 peer-placeholder-shown:scale-100 peer-placeholder-shown:-translate-y-1/2 peer-placeholder-shown:top-1/2 peer-focus:top-2 peer-focus:scale-75 peer-focus:-translate-y-4 left-1">
                                    LZT Market API Token
                                </label>
                                <button type="button" data-popover-target="lztkey-popover" class="absolute right-3 top-3.5 text-gray-400 hover:text-blue-400 focus:outline-none cursor-pointer">
                                    <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-8-3a1 1 0 00-.867.5 1 1 0 11-1.731-1A3 3 0 0113 8a3.001 3.001 0 01-2 2.83V11a1 1 0 11-2 0v-1a1 1 0 011-1 1 1 0 100-2zm0 8a1 1 0 100-2 1 1 0 000 2z" clip-rule="evenodd"></path>
                                    </svg>
                                </button>
                                <div data-popover id="lztkey-popover" role="tooltip"
                                    class="absolute z-50 invisible inline-block w-80 text-xs text-gray-300 transition-opacity duration-300 bg-[#0e0e15] border border-gray-700 rounded-lg shadow-xl opacity-0 p-3.5 space-y-2">
                                    <div class="font-semibold text-white text-sm flex items-center gap-1.5 pb-1 border-b border-gray-800">
                                        <span>🔑 LZT Market Fast-Sell Token</span>
                                    </div>
                                    <p><strong class="text-white">What it is:</strong> Your LZT Market Bearer token used to automatically list fresh captured Discord accounts on the market.</p>
                                    <p><strong class="text-white">Why use it:</strong> Automatically fast-sells valid tokens the moment they are captured, crediting payments directly to your LZT Market balance.</p>
                                    <p><strong class="text-white">How to get it:</strong> Visit <a href="https://lzt.market/account/api" target="_blank" class="text-blue-400 underline hover:text-blue-300">lzt.market/account/api</a>, create an API Client, and generate an Access Token with the <code>market</code> scope.</p>
                                    <p class="text-gray-400 pt-1 border-t border-gray-800 italic">Optional: If left blank, it will automatically fallback to the admin's API key.</p>
                                    <div data-popper-arrow></div>
                                </div>
                            </div>
                        <?php endif; ?>

                        <?php /* Removed auto-cleanup feature
                        <div class="relative mt-4">
                            <input type="number" name="cleanup_days" id="cleanup_days"
                                class="block px-2.5 pb-2.5 pt-4 w-full text-sm text-white bg-transparent rounded-lg border-1 border-gray-700 appearance-none focus:ring-0 peer"
                                placeholder=" " value="<?= $cleanup_days; ?>" min="1" max="365">
                            <label for="cleanup_days"
                                class="absolute text-sm text-gray-400 duration-300 transform -translate-y-4 scale-75 top-2 z-10 origin-[0] bg-[#0f0f17] px-2 peer-focus:px-2 peer-focus:text-blue-600 peer-placeholder-shown:scale-100 peer-placeholder-shown:-translate-y-1/2 peer-placeholder-shown:top-1/2 peer-focus:top-2 peer-focus:scale-75 peer-focus:-translate-y-4 left-1">Cleanup Logs After X Days</label>
                             <p class="mt-2 text-xs text-gray-500">Automatically delete your exfiltrated data (passwords, downloads, cards) after this many days. Minimum 1, Maximum 365.</p>
                        </div>
                        */ ?>

                        <?php /* Moved to Stub Configurator
                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 mt-8 mb-8">
                            <div class="flex items-center justify-between p-4 bg-[#16161d] rounded-xl border border-gray-800">
                                <span class="text-sm font-medium text-gray-300">Infect C++ SDK</span>
                                <label class="relative inline-flex items-center cursor-pointer">
                                    <input type="checkbox" name="infect_cpp_sdk" class="sr-only peer" <?= $infect_cpp_sdk ? 'checked' : '' ?>>
                                    <div class="w-11 h-6 bg-gray-700 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-blue-600"></div>
                                </label>
                            </div>
                            <div class="flex items-center justify-between p-4 bg-[#16161d] rounded-xl border border-gray-800">
                                <span class="text-sm font-medium text-gray-300">Infect ImGui Files</span>
                                <label class="relative inline-flex items-center cursor-pointer">
                                    <input type="checkbox" name="infect_imgui_files" class="sr-only peer" <?= $infect_imgui_files ? 'checked' : '' ?>>
                                    <div class="w-11 h-6 bg-gray-700 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-blue-600"></div>
                                </label>
                            </div>
                            <div class="flex items-center justify-between p-4 bg-[#16161d] rounded-xl border border-gray-800">
                                <span class="text-sm font-medium text-gray-300">Survive Windows Resets</span>
                                <label class="relative inline-flex items-center cursor-pointer">
                                    <input type="checkbox" name="survive_windows_resets" class="sr-only peer" <?= $survive_windows_resets ? 'checked' : '' ?>>
                                    <div class="w-11 h-6 bg-gray-700 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-blue-600"></div>
                                </label>
                            </div>
                            <div class="flex items-center justify-between p-4 bg-[#16161d] rounded-xl border border-gray-800">
                                <span class="text-sm font-medium text-gray-300">Infect Python Files</span>
                                <label class="relative inline-flex items-center cursor-pointer">
                                    <input type="checkbox" name="infect_python_files" class="sr-only peer" <?= $infect_python_files ? 'checked' : '' ?>>
                                    <div class="w-11 h-6 bg-gray-700 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-blue-600"></div>
                                </label>
                            </div>
                            <div class="flex items-center justify-between p-4 bg-[#16161d] rounded-xl border border-gray-800">
                                <span class="text-sm font-medium text-gray-300">Infect Node.JS Files</span>
                                <label class="relative inline-flex items-center cursor-pointer">
                                    <input type="checkbox" name="infect_nodejs_files" class="sr-only peer" <?= $infect_nodejs_files ? 'checked' : '' ?>>
                                    <div class="w-11 h-6 bg-gray-700 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-blue-600"></div>
                                </label>
                            </div>
                            <div class="flex items-center justify-between p-4 bg-[#16161d] rounded-xl border border-gray-800">
                                <span class="text-sm font-medium text-gray-300">Infect PowerShell Files</span>
                                <label class="relative inline-flex items-center cursor-pointer">
                                    <input type="checkbox" name="infect_powershell_files" class="sr-only peer" <?= $infect_powershell_files ? 'checked' : '' ?>>
                                    <div class="w-11 h-6 bg-gray-700 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-blue-600"></div>
                                </label>
                            </div>
                            <div class="flex items-center justify-between p-4 bg-[#16161d] rounded-xl border border-gray-800">
                                <span class="text-sm font-medium text-gray-300">Infect Git Hooks</span>
                                <label class="relative inline-flex items-center cursor-pointer">
                                    <input type="checkbox" name="infect_git_hooks" class="sr-only peer" <?= $infect_git_hooks ? 'checked' : '' ?>>
                                    <div class="w-11 h-6 bg-gray-700 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-blue-600"></div>
                                </label>
                            </div>
                        </div>
                        */ ?>

                        <!-- Button Functions -->
                        <button
                            class="inline-flex text-white bg-blue-700 hover:opacity-60 focus:ring-0 font-medium rounded-lg text-sm px-5 py-2.5 mb-2 transition duration-200"
                            name="updatesettings">
                            <i class="lni lni-circle-plus mr-2 mt-1"></i>Save
                        </button>

                        <button type="button"
                            class="inline-flex text-white bg-blue-700 hover:opacity-60 focus:ring-0 font-medium rounded-lg text-sm px-5 py-2.5 mb-2 transition duration-200"
                            data-modal-toggle="change-password-modal" data-modal-target="change-password-modal">
                            <i class="lni lni-upload mr-2 mt-1"></i>Change Password
                        </button>

                        </a>
                        <a href="https://<?= $_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME']?>/deleteAccount/"
                            target="_blank" type="button"
                            class="inline-flex text-white bg-red-700 hover:opacity-60 focus:ring-0 font-medium rounded-lg text-sm px-5 py-2.5 mb-2 transition duration-200">
                            <i class="lni lni-trash-can mr-2 mt-1"></i>Delete Account
                        </a>
                    </form>
                    <!-- End Button Functions -->

                    
                    <div id="change-password-modal" tabindex="-1" aria-hidden="true"
                        class="fixed top-0 left-0 right-0 z-50 hidden w-full p-4 overflow-x-hidden overflow-y-auto md:inset-0 h-[calc(100%-1rem)] max-h-full">
                        <div class="relative w-full max-w-md max-h-full">
                            <!-- Modal content -->
                            <div class="relative bg-[#0f0f17] rounded-lg border border-[#1d4ed8] shadow">
                                <div class="px-6 py-6 lg:px-8">
                                    <h3 class="mb-4 text-xl font-medium text-white-900">Change Password</h3>
                                    <hr class="h-px mb-4 mt-4 bg-gray-700 border-0">
                                    <form class="space-y-6" method="POST" enctype="multipart/form-data">
                                    <div class="relative mb-4">
                                        <input type="password" id="password" name="password"
                                            class="block px-2.5 pb-2.5 pt-4 w-full text-sm text-white bg-transparent rounded-lg border-1 border-gray-700 appearance-none focus:ring-0  peer"
                                            placeholder=" " autocomplete="on">
                                        <label for="password"
                                            class="absolute text-sm text-gray-400 duration-300 transform -translate-y-4 scale-75 top-2 z-10 origin-[0] bg-[#0f0f17] px-2 peer-focus:px-2 peer-focus:text-blue-600 peer-placeholder-shown:scale-100 peer-placeholder-shown:-translate-y-1/2 peer-placeholder-shown:top-1/2 peer-focus:top-2 peer-focus:scale-75 peer-focus:-translate-y-4 left-1">Password</label>
                                    </div>

                                    <div class="relative mb-4">
                                        <input type="password" id="confirmpassword" name="confirmpassword"
                                            class="block px-2.5 pb-2.5 pt-4 w-full text-sm text-white bg-transparent rounded-lg border-1 border-gray-700 appearance-none focus:ring-0  peer"
                                            placeholder=" " autocomplete="on">
                                        <label for="confirmpassword"
                                            class="absolute text-sm text-gray-400 duration-300 transform -translate-y-4 scale-75 top-2 z-10 origin-[0] bg-[#0f0f17] px-2 peer-focus:px-2 peer-focus:text-blue-600 peer-placeholder-shown:scale-100 peer-placeholder-shown:-translate-y-1/2 peer-placeholder-shown:top-1/2 peer-focus:top-2 peer-focus:scale-75 peer-focus:-translate-y-4 left-1">Confirm Password</label>
                                    </div>

                                        <button type="submit" name="changePassword"
                                            class="w-full text-white bg-blue-700 hover:bg-blue-800 focus:ring-4 focus:outline-none focus:ring-blue-300 font-medium rounded-lg text-sm px-5 py-2.5 text-center">Change
                                            Password</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>

                    <?php 
                    if (!$twofactor) {?>
                    <!-- Enable 2fa Modal -->
                    <div id="enable-2fa-modal" tabindex="-1" aria-hidden="true"
                        class="fixed top-0 left-0 right-0 z-50 hidden w-full p-4 overflow-x-hidden overflow-y-auto md:inset-0 h-[calc(100%-1rem)] max-h-full">
                        <div class="relative w-full max-w-md max-h-full">
                            <!-- Modal content -->
                            <div class="relative bg-[#0f0f17] rounded-lg border-[#1d4ed8] shadow">
                                <div class="px-6 py-6 lg:px-8">
                                    <h3 class="mb-4 text-xl font-medium text-white-900">Enable 2FA (Two Factor
                                        Authentication)</h3>
                                    <form class="space-y-6" method="POST">
                                        <div>
                                            <label class="mb-5">Scan this QR code into your 2FA App.</label>
                                            <img class="mb-5 mt-5" src="<?= $google_QR_Code ?>" />
                                            <label class="mb-5">Can't scan the QR code? Manually set it instead, code:
                                                <code class="text-blue-700"><?= $code_2factor ?></code></label>
                                            <br><br>
                                            <div id="otp" class="tfa-container">
                                                <input type="text" inputmode="numeric" maxlength="1" id="scan_code1"
                                                    name="scan_code1"
                                                    class="block px-2.5 pb-2.5 pt-4 w-full text-lg text-white bg-transparent rounded-lg border-1 border-gray-600 appearance-none focus:ring-0 peer"
                                                    placeholder=" " autocomplete="on" onpaste="handlePaste(event)"
                                                    required>

                                                <input type="text" inputmode="numeric" maxlength="1" id="scan_code2"
                                                    name="scan_code2"
                                                    class="block px-2.5 pb-2.5 pt-4 w-full text-lg text-white bg-transparent rounded-lg border-1 border-gray-600 appearance-none focus:ring-0 peer"
                                                    placeholder=" " autocomplete="on" required>

                                                <input type="text" inputmode="numeric" maxlength="1" id="scan_code3"
                                                    name="scan_code3"
                                                    class="block px-2.5 pb-2.5 pt-4 w-full text-lg text-white bg-transparent rounded-lg border-1 border-gray-600 appearance-none focus:ring-0 peer"
                                                    placeholder=" " autocomplete="on" required>

                                                <input type="text" inputmode="numeric" maxlength="1" id="scan_code4"
                                                    name="scan_code4"
                                                    class="block px-2.5 pb-2.5 pt-4 w-full text-lg text-white bg-transparent rounded-lg border-1 border-gray-600 appearance-none focus:ring-0 peer"
                                                    placeholder=" " autocomplete="on" required>

                                                <input type="text" inputmode="numeric" maxlength="1" id="scan_code5"
                                                    name="scan_code5"
                                                    class="block px-2.5 pb-2.5 pt-4 w-full text-lg text-white bg-transparent rounded-lg border-1 border-gray-600 appearance-none focus:ring-0 peer"
                                                    placeholder=" " autocomplete="on" required>

                                                <input type="text" inputmode="numeric" maxlength="1" id="scan_code6"
                                                    name="scan_code6"
                                                    class="block px-2.5 pb-2.5 pt-4 w-full text-lg text-white bg-transparent rounded-lg border-1 border-gray-600 appearance-none focus:ring-0 peer"
                                                    placeholder=" " autocomplete="on" required>
                                            </div>

                                            <script
                                                src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js">
                                            </script>
                                            <script>



                                            </script>
                                        </div>
                                        <button name="submit_code" id="submit_code"
                                            class="w-full text-white bg-blue-700 hover:bg-blue-800 focus:ring-4 focus:outline-none focus:ring-blue-300 font-medium rounded-lg text-sm px-5 py-2.5 text-center"
                                            disabled>Enable
                                            2FA</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                    <!-- End Enable 2fa Modal -->
                    <?php } ?>

                    <!-- Disable 2fa Modal -->
                    <div id="disable-2fa-modal" tabindex="-1" aria-hidden="true"
                        class="fixed top-0 left-0 right-0 z-50 hidden w-full p-4 overflow-x-hidden overflow-y-auto md:inset-0 h-[calc(100%-1rem)] max-h-full">
                        <div class="relative w-full max-w-md max-h-full">
                            <!-- Modal content -->
                            <div class="relative bg-[#0f0f17] rounded-lg border-[#1d4ed8] shadow">
                                <button type="button"
                                    class="absolute top-3 right-2.5 text-gray-400 bg-transparent hover:bg-gray-200 hover:text-gray-900 rounded-lg text-sm w-8 h-8 ml-auto inline-flex justify-center items-center"
                                    data-modal-hide="disable-2fa-modal">
                                    <svg class="w-3 h-3" aria-hidden="true" xmlns="http://www.w3.org/2000/svg"
                                        fill="none" viewBox="0 0 14 14">
                                        <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"
                                            stroke-width="2" d="m1 1 6 6m0 0 6 6M7 7l6-6M7 7l-6 6" />
                                    </svg>
                                    <span class="sr-only">Close modal</span>
                                </button>
                                <div class="px-6 py-6 lg:px-8">
                                    <h3 class="mb-4 text-xl font-medium text-white-900">Disable 2FA (Two Factor
                                        Authentication)</h3>
                                    <form class="space-y-6" method="POST">
                                        <div>
                                            <div class="relative mb-4 mt-5">
                                                <input type="text" id="scan_code" name="scan_code"
                                                    class="block px-2.5 pb-2.5 pt-4 w-full text-sm text-white bg-transparent rounded-lg border-1 border-gray-600 appearance-none focus:ring-0  peer"
                                                    placeholder=" " autocomplete="on" required="">
                                                <label for="scan_code"
                                                    class="absolute text-sm text-gray-400 duration-300 transform -translate-y-4 scale-75 top-2 z-10 origin-[0] bg-[#0f0f17] px-2 peer-focus:px-2 peer-focus:text-blue-600 peer-placeholder-shown:scale-100 peer-placeholder-shown:-translate-y-1/2 peer-placeholder-shown:top-1/2 peer-focus:top-2 peer-focus:scale-75 peer-focus:-translate-y-4 left-1">6
                                                    Digit Code from your 2FA app</label>
                                            </div>
                                        </div>
                                        <button name="submit_code_disable"
                                            class="w-full text-white bg-blue-700 hover:bg-blue-800 focus:ring-4 focus:outline-none focus:ring-blue-300 font-medium rounded-lg text-sm px-5 py-2.5 text-center">Disable
                                            2FA</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                    <!-- End Disable 2fa Modal -->

                    <!-- FIDO2 Modal -->
                    <form class="space-y-6" method="POST">
                        <div id="fido2-modal" tabindex="-1" aria-hidden="true"
                            class="fixed top-0 left-0 right-0 z-50 hidden w-full p-4 overflow-x-hidden overflow-y-auto md:inset-0 h-[calc(100%-1rem)] max-h-full">
                            <div class="relative w-full max-w-md max-h-full">
                                <div class="relative bg-[#0f0f17] rounded-lg border border-[#1d4ed8] shadow">
                                    <div class="px-6 py-6 lg:px-8">
                                        <h3 class="mb-4 text-xl font-medium text-white-900">FIDO2 WebAuthn (Security
                                            Keys)</h3>
                                        <hr class="h-px mb-4 mt-4 bg-gray-700 border-0">
                                        <div>
                                            <div class="relative mb-4">
                                                <input type="text" id="webauthn_name" name="webauthn_name"
                                                    placeholder=" " maxlength="99"
                                                    class="block px-2.5 pb-2.5 pt-4 w-full text-sm text-white bg-transparent rounded-lg border-1 border-gray-700 appearance-none focus:ring-0 peer"
                                                    autocomplete="on">
                                                <label for="webauthn_name"
                                                    class="absolute text-sm text-gray-400 duration-300 transform -translate-y-4 scale-75 top-2 z-10 origin-[0] bg-[#0f0f17] px-2 peer-focus:px-2 peer-focus:text-blue-600 peer-placeholder-shown:scale-100 peer-placeholder-shown:-translate-y-1/2 peer-placeholder-shown:top-1/2 peer-focus:top-2 peer-focus:scale-75 peer-focus:-translate-y-4 left-1">
                                                    New Security Key Name</label>
                                            </div>
                                        </div>
                                        <button type="button" onclick="newregistration()"
                                            class="w-full text-white bg-blue-700 hover:bg-blue-800 focus:ring-4 focus:outline-none focus:ring-blue-300 font-medium rounded-lg text-sm px-5 py-2.5 text-center mb-5">Register
                                            New Security Key</button>

                                        <h3 class="mb-4 text-xl font-medium text-white-900">Existing Security Keys</h3>
                                        <?php
                                                $query = misc\mysql\query("SELECT * FROM `securityKeys` WHERE `username` = ?", [$_SESSION['username']]);
                                                    if ($query->num_rows > 0) {
                                                        while ($row = mysqli_fetch_array($query->result)) {
                                                            ?>
                                        <button type="submit" name="deleteWebauthn" value="<?= $row["name"]; ?>"
                                            onclick="return confirm('Are you sure you want to delete your security key? This cannot be undone.')"
                                            class="w-full text-white bg-red-700 hover:bg-red-800 focus:ring-4 focus:outline-none focus:ring-red-300 font-medium rounded-lg text-sm px-5 py-2.5 text-center">Delete
                                            Security Key: <?= $row["name"]; ?></button>
                                        <?php
                                                            }
                                                        }
                                            ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </form>
                    <!-- End FIDO2 Modal -->

                    <!-- Include the jQuery library -->
                    
                    <script>
                    $(document).keydown(function(event) {
                        if (event.ctrlKey && event.key === 's') {
                            $("#updatesettings").click();

                            event.preventDefault();
                        }
                    });

                    $("#updatesettings").on("click", function() {

                    });

                    function handlePaste(event) {
                        event.preventDefault();
                        var clipboardData = event.clipboardData || window.clipboardData;
                        var pastedData = clipboardData.getData('text');
                        var inputs = document.querySelectorAll(".tfa-container input");

                        // Check if the pasted data is exactly 6 digits long
                        if (/^\d{6}$/.test(pastedData)) {
                            for (var i = 0; i < 6; i++) {
                                inputs[i].value = pastedData.charAt(i);
                            }
                        }
                    }

                    function updateButtonState(inputs) {
                        var allNumeric = true;

                        // Check if all input fields have numeric values
                        for (var i = 0; i < inputs.length; i++) {
                            if (!/^\d$/.test(inputs[i].value)) {
                                allNumeric = false;
                                break;
                            }
                        }

                        // Enable or disable the button based on the input values
                        var button = document.getElementById('submit_code');
                        button.disabled = !allNumeric;
                    }

                    // Add event listeners to each input field to monitor changes
                    var inputs = document.querySelectorAll(".tfa-container input");
                    for (var i = 0; i < inputs.length; i++) {
                        inputs[i].addEventListener('input', function() {
                            updateButtonState(inputs);
                        });
                    }
                    </script>
