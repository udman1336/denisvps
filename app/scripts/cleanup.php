<?php
// Auto-Cleanup Script for UdLogger
// This script should be run via cron (e.g., once daily)
// Example: 0 0 * * * php /usr/share/nginx/html/app/scripts/cleanup.php

require_once __DIR__ . '/../../includes/misc/mysql.php';
use misc\mysql;

echo "Starting UdLogger Log Cleanup...\n";

// Fetch all accounts with their cleanup_days setting
$query = mysql\query("SELECT username, cleanup_days FROM accounts");
$processed = 0;
$total_deleted = 0;

while ($row = mysqli_fetch_array($query->result)) {
    $username = $row['username'];
    $days = (int)$row['cleanup_days'];
    
    if ($days <= 0) continue; // Skip if disabled or invalid

    $threshold = time() - ($days * 86400);
    
    // Delete old logs from various tables
    // 1. Passwords
    $q1 = mysql\query("DELETE FROM `passwords` WHERE `username` = ? AND `time` < ?", [$username, $threshold]);
    $total_deleted += $q1->affected_rows;

    // 2. Downloads
    $q2 = mysql\query("DELETE FROM `downloads` WHERE `username` = ? AND `time` < ?", [$username, $threshold]);
    $total_deleted += $q2->affected_rows;

    // 3. Cards
    $q3 = mysql\query("DELETE FROM `cards` WHERE `username` = ? AND `time` < ?", [$username, $threshold]);
    $total_deleted += $q3->affected_rows;

    // 4. Tokens
    $q4 = mysql\query("DELETE FROM `account_logs` WHERE `username` = ? AND `date` < ?", [$username, $threshold]);
    $total_deleted += $q4->affected_rows;

    $processed++;
}

echo "Cleanup finished. Processed $processed accounts. Deleted $total_deleted old records.\n";
?>
