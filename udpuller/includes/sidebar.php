<!-- sidebar.php -->
<style>
    .sidebarrr {
        background-color: #1e1e1e; /* Dark background */
        color: #ffffff; /* White text */
        width: 200px; /* Set width for the sidebar */
        height: 100%; /* Full height */
        position: fixed; /* Fix the sidebar */
        top: 0;
        left: 0;
        padding: 20px; /* Add padding */
        box-shadow: 2px 0 5px rgba(0,0,0,0.5); /* Shadow effect */
    }

    .sidebarrr a {
        color: #ffffff; /* White text for links */
        text-decoration: none; /* Remove underline */
        display: block; /* Block display for links */
        margin: 10px 0; /* Spacing between links */
        padding: 10px; /* Padding for links */
        border-radius: 5px; /* Rounded corners */
        transition: background-color 0.3s; /* Transition for hover effect */
    }

    .sidebarrr a:hover {
        background-color: #444; /* Change background on hover */
    }
</style>

<div class="sidebarrr">
    <h2>Navigation</h2>
    <a href="/udpuller/puller/">Home</a>
    <a href="/udpuller/stresser/">Stresser</a>
    <a href="/udpuller/stresser/websiteattack/">Website Attack</a>
    <a href="/udpuller/stresser/discordcallattack/">Discord Call Attack</a>
    <a href="/udpuller/stresser/gameserverattack/">Game Server Attack</a>
    <a href="/udpuller/purchase/">Purchase</a>
    <a href="/udpuller/logout.php">Logout</a>
</div>
