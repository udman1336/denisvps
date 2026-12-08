<!-- sidebar.php -->
<style>
    .sidebar {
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

    .sidebar a {
        color: #ffffff; /* White text for links */
        text-decoration: none; /* Remove underline */
        display: block; /* Block display for links */
        margin: 10px 0; /* Spacing between links */
        padding: 10px; /* Padding for links */
        border-radius: 5px; /* Rounded corners */
        transition: background-color 0.3s; /* Transition for hover effect */
    }

    .sidebar a:hover {
        background-color: #444; /* Change background on hover */
    }
</style>

<div class="sidebar">
    <h2>Navigation</h2>
    <a href="../../../../autobio/dashboard/design">Dashboard->Design</a>
    <a href="../../../../autobio/dashboard/information/">Dashboard->Information</a>
    <a href="../../../../autobio/logout.php">Logout</a>
</div>

<?php
    //    <a href="../../../../autobio/leaderboard/">Home->Leaderboard</a>
?>