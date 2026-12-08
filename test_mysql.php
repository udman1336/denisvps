<?php
mysqli_report(MYSQLI_REPORT_STRICT | MYSQLI_REPORT_ERROR);
echo "Starting test with 127.0.0.1...\n";
include __DIR__ . '/includes/credentials.php';

try {
    $conn = new mysqli('127.0.0.1', $databaseUsername, $databasePassword, $databaseName);
    echo "Connected successfully!\n";
    $result = $conn->query("SHOW STATUS LIKE 'Connections'");
    $row = $result->fetch_assoc();
    echo "Connections: " . $row['Value'] . "\n";
    
    echo "\nProcesslist:\n";
    $result = $conn->query("SHOW FULL PROCESSLIST");
    while ($row = $result->fetch_assoc()) {
        printf("%-10s %-20s %-20s %-10s %-10s %-10s %-20s %s\n", 
            $row['Id'], $row['User'], $row['Host'], $row['db'], $row['Command'], $row['Time'], $row['State'], $row['Info']);
    }
    $conn->close();
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
echo "Done.\n";
?>
