<?php
if (isset($_POST["shop"])) {
   dashboard\primary\error("Coming soon!");
}
?>

<nav class="fixed z-30 w-full bg-[#0f0f17] border-[#09090d] h-16">
    <div class="py-2 px-3 lg:px-5">
        <div class="flex justify-between items-center h-full">
            <div class="flex items-center">
                <button id="toggleSidebarMobile" aria-expanded="true" aria-controls="sidebar"
                    class="p-2 text-white rounded cursor-pointer lg:hidden hover:opacity-60 focus:ring-0">
                    <svg id="toggleSidebarMobileHamburger" class="w-6 h-6" fill="currentColor" viewBox="0 0 20 20"
                        xmlns="http://www.w3.org/2000/svg">
                        <path fill-rule="evenodd"
                            d="M3 5a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1zM3 10a1 1 0 011-1h6a1 1 0 110 2H4a1 1 0 01-1-1zM3 15a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1z"
                            clip-rule="evenodd"></path>
                    </svg>
                    <svg id="toggleSidebarMobileClose" class="hidden w-6 h-6" fill="currentColor" viewBox="0 0 20 20"
                        xmlns="http://www.w3.org/2000/svg">
                        <path fill-rule="evenodd"
                            d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z"
                            clip-rule="evenodd"></path>
                    </svg>
                </button>

                <a href="?page-FortniteComLogs">
                    <img src="https://denis.backtrack.lol/ageagaga_translucent.png" alt="KeyAuth Icon"
                        style="max-width: 80px; height: auto;">
                </a>
            </div>

            <div id="dropdownDotsHorizontal"
                class="z-10 hidden bg-[#09090d] divide-y-2 divide-[#1c64f2] border-2 border-[#1c64f2] rounded-lg shadow w-32">
                <ul class="py-2 text-white text-xs" aria-labelledby="dropdownMenuIconHorizontalButton">
                    <li class="">
                        <a href="https://keyauth.readme.io" target="_blank"
                            class="block px-4 py-2 hover:opacity-60 inline-flex">
                            <i class="lni lni-code mr-2 mt-1"></i>Documentation
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</nav>
