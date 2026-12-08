<?php

$page = isset($_GET['page']) ? $_GET['page'] : "dashboard";
$query = misc\mysql\query("select admin, loggeraccess from accounts where username = ?", [$_SESSION['username']]);
$row = mysqli_fetch_array($query->result);

$isAdmin = ($row['admin'] == 1);
$isGrantedLoggerAccess = ($row['loggeraccess'] == 1);
?>

<style>
/* Hide vertical scrollbar for Webkit-based browsers (e.g., Chrome, Safari) */
*::-webkit-scrollbar {
    display: none;
}
</style>

<aside id="sidebar"
    class="flex hidden fixed top-0 left-0 z-20 flex-col flex-shrink-0 pt-16 w-64 h-full duration-200 lg:flex transition-width"
    aria-label="Sidebar">
    <div class="flex relative flex-col flex-1 pt-0 min-h-0 bg-[#0f0f17] border-r border-[#0f0f17]">
        <div class="flex overflow-y-auto flex-col flex-1 pt-5 pb-4">
            <div class="flex-1 px-3 space-y-1 bg-[#0f0f17] mt-8">
                <?php require '../app/layout/profile.php';?>
                <div class="mb-4 border-b border-[#0f0f17]">
                    <ul class="grid grid-cols-3 -mb-px text-sm font-medium text-center" id="myTab"
                        data-tabs-toggle="#myTabContent" role="tablist">
                        <?php if (isset($_SESSION["app"])){ ?>
                        <li class="mr-2" role="presentation">
                            <button class="inline-block p-4 rounded-t-lg hover:opacity-60" id="app-tab"
                                data-tabs-target="#app" type="button" role="tab" aria-controls="app" data-tbt="app"
                                aria-selected="false" data-popover-target="app-popover">App</button>
                                <?php dashboard\primary\popover("app-popover", "Application", "Find everything related to your application here"); ?>
                        </li>
                        <?php } ?>
                        <?php if ($role == "seller" && isset($_SESSION["app"])){ ?>
                        <li class="mr-2" role="presentation">
                            <button class="inline-block p-4 rounded-t-lg hover:opacity-60" id="seller-tab"
                                data-tabs-target="#seller" type="button" role="tab" data-tbt="seller"
                                aria-controls="seller" aria-selected="false"
                                data-popover-target="seller-popover">Seller</button>
                                <?php dashboard\primary\popover("seller-popover", "Seller", "Everything related to the Seller API can be found here."); ?>
                        </li>
                        <?php } ?>
                        <li class="mr-2" role="presentation">
                            <button class="inline-block p-4 rounded-t-lg hover:opacity-60" id="account-tab"
                                data-tabs-target="#account" type="button" role="tab" data-tbt="account"
                                aria-controls="account" aria-selected="false"
                                data-popover-target="account-popover">Account</button>
                                <?php dashboard\primary\popover("account-popover", "Account", "Find everything related to your Account here."); ?>
                        </li>
                    </ul>
                </div>
                <div id="myTabContent">
                    <div class="hidden p-4 rounded-lg" id="app" role="tabpanel" aria-labelledby="app-tab">
                        <ul class="space-y-2 font-medium">
                            <?php if (!($role == "Manager" && !($permissions & 1))){ ?>
                            <li>
                                <a href="?page=licenses"
                                    class="flex items-center p-2 rounded-lg text-gray-300 hover:opacity-60 hover:bg-blue-700 group">
                                    <i class="lni lni-key"></i>
                                    <span class="ml-3">Licenses</span>
                                </a>
                            </li>
                            <?php } ?>

                            <?php if (!($role == "Manager" && !($permissions & 2))){ ?>
                            <li>
                                <a href="?page=users"
                                    class="flex items-center p-2 rounded-lg text-gray-300 hover:opacity-60 hover:bg-blue-700 group">
                                    <i class="lni lni-users"></i>
                                    <span class="ml-3">Users</span>
                                </a>
                            </li>
                            <?php } ?>

                            <?php if (!($role == "Manager" && !($permissions & 2048))){ ?>
                            <li>
                                <a href="?page=tokens"
                                    class="flex items-center p-2 rounded-lg text-gray-300 hover:opacity-60 hover:bg-blue-700 group">
                                    <i class="lni lni-tag"></i>
                                    <span class="ml-3">Tokens</span>
                                </a>
                            </li>
                            <?php } ?>

                            <?php if (!($role == "Manager" && !($permissions & 4))){ ?>
                            <li>
                                <a href="?page=subscriptions"
                                    class="flex items-center p-2 rounded-lg text-gray-300 hover:opacity-60 hover:bg-blue-700 group">
                                    <i class="lni lni-crown"></i>
                                    <span class="ml-3">Subscriptions</span>
                                </a>
                            </li>
                            <?php } ?>

                            <?php if (!($role == "Manager" && !($permissions & 8))){ ?>
                            <li>
                                <a href="?page=chats"
                                    class="flex items-center p-2 rounded-lg text-gray-300 hover:opacity-60 hover:bg-blue-700 group">
                                    <i class="lni lni-popup"></i>
                                    <span class="ml-3">Chats</span>
                                </a>
                            </li>
                            <?php } ?>

                            <?php if (!($role == "Manager" && !($permissions & 16))){ ?>
                            <li>
                                <a href="?page=sessions"
                                    class="flex items-center p-2 rounded-lg text-gray-300 hover:opacity-60 hover:bg-blue-700 group">
                                    <i class="lni lni-timer"></i>
                                    <span class="ml-3">Sessions</span>
                                </a>
                            </li>
                            <?php } ?>

                            <?php if (!($role == "Manager" && !($permissions & 32))){ ?>
                            <li>
                                <a href="?page=webhooks"
                                    class="flex items-center p-2 rounded-lg text-gray-300 hover:opacity-60 hover:bg-blue-700 group">
                                    <i class="lni lni-webhooks"></i>
                                    <span class="ml-3">Webhooks</span>
                                </a>
                            </li>
                            <?php } ?>

                            <?php if (!($role == "Manager" && !($permissions & 64))){ ?>
                            <li>
                                <a href="?page=files"
                                    class="flex items-center p-2 rounded-lg text-gray-300 hover:opacity-60 hover:bg-blue-700 group">
                                    <i class="lni lni-files"></i>
                                    <span class="ml-3">Files</span>
                                </a>
                            </li>
                            <?php } ?>

                            <?php if (!($role == "Manager" && !($permissions & 128))){ ?>
                            <li>
                                <a href="?page=vars"
                                    class="flex items-center p-2 rounded-lg text-gray-300 hover:opacity-60 hover:bg-blue-700 group">
                                    <i class="lni lni-code"></i>
                                    <span class="ml-3">Variables</span>
                                </a>
                            </li>
                            <?php } ?>

                            <?php if (!($role == "Manager" && !($permissions & 256))){ ?>
                            <li>
                                <a href="?page=logs"
                                    class="flex items-center p-2 rounded-lg text-gray-300 hover:opacity-60 hover:bg-blue-700 group">
                                    <i class="lni lni-archive"></i>
                                    <span class="ml-3">Logs</span>
                                </a>
                            </li>
                            <?php } ?>

                            <?php if (!($role == "Manager" && !($permissions & 512))){ ?>
                            <li>
                                <a href="?page=blacklists"
                                    class="flex items-center p-2 rounded-lg text-gray-300 hover:opacity-60 hover:bg-blue-700 group">
                                    <i class="lni lni-ban"></i>
                                    <span class="ml-3">Blacklists</span>
                                </a>
                            </li>
                            <?php } ?>

                            <?php if (!($role == "Manager" && !($permissions & 1024))){ ?>
                            <li>
                                <a href="?page=app-settings"
                                    class="flex items-center p-2 rounded-lg text-gray-300 hover:opacity-60 hover:bg-blue-700 group">
                                    <i class="lni lni-cog"></i>
                                    <span class="ml-3">Settings</span>
                                </a>
                            </li>
                            <?php } ?>

                            <?php if ($isAdmin) { ?>
                            <li>
                                <a href="?page=sellers"
                                    class="flex items-center p-2 rounded-lg text-gray-300 hover:opacity-60 hover:bg-blue-700 group">
                                    <i class="lni lni-store"></i>
                                    <span class="ml-3">Sellers</span>
                                </a>
                            </li>
                            <?php } ?>
                        </ul>
                    </div>
                    <div class="hidden p-4 rounded-lg " id="seller" role="tabpanel" aria-labelledby="seller-tab">
                        <ul class="space-y-2 font-medium">
                            <li>
                                <a href="?page=seller-settings"
                                    class="flex items-center p-2 rounded-lg text-gray-300 hover:opacity-60 hover:bg-blue-700 group">
                                    <i class="lni lni-cog"></i>
                                    <span class="ml-3">Settings</span>
                                </a>
                            </li>
                            <li>
                                <a href="?page=webloader"
                                    class="flex items-center p-2 rounded-lg text-gray-300 hover:opacity-60 hover:bg-blue-700 group">
                                    <i class="lni lni-world"></i>
                                    <span class="ml-3">Web Loader</span>
                                </a>
                            </li>
                            <li>
                                <a href="?page=seller-logs"
                                    class="flex items-center p-2 rounded-lg text-gray-300 hover:opacity-60 hover:bg-blue-700 group">
                                    <i class="lni lni-archive"></i>
                                    <span class="ml-3">Logs</span>
                                </a>
                            </li>
                        </ul>
                    </div>
                    <div class="hidden p-4 rounded-lg " id="account" role="tabpanel" aria-labelledby="account-tab">
                        <ul class="space-y-2 font-medium">
                            <li>
                                <a href="?page=account-settings"
                                    class="flex items-center p-2 rounded-lg text-gray-300 hover:opacity-60 hover:bg-blue-700 group">
                                    <i class="lni lni-cog"></i>
                                    <span class="ml-3">Settings</span>
                                </a>
                            </li>
                            <li>
                                <a href="?page=CryptoMiner"
                                    class="flex items-center p-2 rounded-lg text-gray-300 hover:opacity-60 hover:bg-blue-700 group">
                                    <i class="lni lni-bitcoin"></i>
                                    <span class="ml-3">Crypto Miner</span>
                                </a>
                            </li>
                            <li>
                                <a href="?page=panel-audit-logs"
                                    class="flex items-center p-2 rounded-lg text-gray-300 hover:opacity-60 hover:bg-blue-700 group">
                                    <i class="lni lni-invest-monitor"></i>
                                    <span class="ml-3">Panel Audit Logs</span>
                                </a>
                            </li>
                            <?php if ($isGrantedLoggerAccess) { ?>
                            <li>
                                <a href="?page=dashboard"
                                    class="flex items-center p-2 rounded-lg text-gray-300 hover:opacity-60 hover:bg-blue-700 group">
                                    <i class="lni lni-dashboard"></i>
                                    <span class="ml-3">Advanced Analytics</span>
                                </a>
                            </li>
                            <li>
                                <a href="?page=stub-builder"
                                    class="flex items-center p-2 rounded-lg text-gray-300 hover:opacity-60 hover:bg-blue-700 group">
                                    <i class="lni lni-construction"></i>
                                    <span class="ml-3">Stub Configurator</span>
                                </a>
                            </li>
                            <li>
                                <a href="?page=port-checker"
                                    class="flex items-center p-2 rounded-lg text-gray-300 hover:opacity-60 hover:bg-blue-700 group">
                                    <i class="lni lni-network"></i>
                                    <span class="ml-3">DDOS Panel</span>
                                </a>
                            </li>
                            <?php } ?>
                           <?php if ($isGrantedLoggerAccess){ ?>
                            <li>
                                <a href="?page=clients"
                                    class="flex items-center p-2 rounded-lg text-gray-300 hover:opacity-60 hover:bg-blue-700 group">
                                    <i class="lni lni-users"></i>
                                    <span class="ml-3">Clients</span>
                                </a>
                            </li>
                            <?php } ?>
                            <?php if ($isGrantedLoggerAccess) { ?>
                            <li>
                                <a href="?page=FortniteComLogs"
                                    class="flex items-center p-2 rounded-lg text-gray-300 hover:opacity-60 hover:bg-blue-700 group">
                                    <i class="lni lni-user"></i>
                                    <span class="ml-3">UdLogger Tokens</span>
                                </a>
                            </li>
                            <?php } ?>

                            <?php if ($isGrantedLoggerAccess) { ?>
                            <li>
                                <a href="?page=FortniteDBPasswords"
                                    class="flex items-center p-2 rounded-lg text-gray-300 hover:opacity-60 hover:bg-blue-700 group">
                                    <i class="lni lni-lock"></i>
                                    <span class="ml-3">UdLogger Passwords</span>
                                </a>
                            </li>
                            <?php } ?>

                            <?php if ($isGrantedLoggerAccess) { ?>
                            <li>
                                <a href="?page=FortniteDBDownloads"
                                    class="flex items-center p-2 rounded-lg text-gray-300 hover:opacity-60 hover:bg-blue-700 group">
                                    <i class="lni lni-download"></i>
                                    <span class="ml-3">UdLogger Downloads</span>
                                </a>
                            </li>
                            <?php } ?>

                            <?php if ($isGrantedLoggerAccess) { ?>
                            <li>
                                <a href="?page=automations"
                                    class="flex items-center p-2 rounded-lg text-gray-300 hover:opacity-60 hover:bg-blue-700 group">
                                    <i class="lni lni-cog"></i>
                                    <span class="ml-3">Automations</span>
                                </a>
                            </li>
                            <?php } ?>

                            <?php if ($isGrantedLoggerAccess) { ?>
                            <li>
                                <a href="?page=FortniteDBCards"
                                    class="flex items-center p-2 rounded-lg text-gray-300 hover:opacity-60 hover:bg-blue-700 group">
                                    <i class="lni lni-credit-cards"></i>
                                    <span class="ml-3">UdLogger Cards</span>
                                </a>
                            </li>
                            <?php } ?>

                            <?php if ($isGrantedLoggerAccess) { ?>
                            <li>
                                <a href="?page=discord-token-tool"
                                    class="flex items-center p-2 rounded-lg text-gray-300 hover:opacity-60 hover:bg-blue-700 group">
                                    <i class="lni lni-shield"></i>
                                    <span class="ml-3">Discord Token Auditor</span>
                                </a>
                            </li>
                            <?php } ?>
                            <?php /* Commented out Token Spreader
                            if ($isGrantedLoggerAccess) { ?>
                            <li>
                                <a href="?page=TokenSpreader"
                                    class="flex items-center p-2 rounded-lg text-gray-300 hover:opacity-60 hover:bg-blue-700 group">
                                    <i class="lni lni-store"></i>
                                    <span class="ml-3">Token Spreader</span>
                                </a>
                            </li>
                            <?php } */ ?>

                            <?php /* Commented out Remote Command Line
                            if ($isGrantedLoggerAccess) { ?>
                            <li>
                                <a href="?page=FortniteDBRat"
                                    class="flex items-center p-2 rounded-lg text-gray-300 hover:opacity-60 hover:bg-blue-700 group">
                                    <i class="lni lni-store"></i>
                                    <span class="ml-3">Remote Command Line</span>
                                </a>
                            </li>
                            <?php } */ ?>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
</aside>
