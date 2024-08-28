<?php
include '../includes/misc/autoload.phtml';

set_exception_handler(function ($exception) {
        error_log("\n--------------------------------------------------------------\n");
        error_log($exception);
        error_log("\nRequest data:");
        error_log(print_r($_POST, true));
        error_log("\n--------------------------------------------------------------");
        http_response_code(500);
        die("Error: " . $exception->getMessage());
});


if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $command = $_POST['command'];
    $key = $_POST['key'];

    if (!empty($command) && !empty($key)) {
        misc\mysql\query("INSERT INTO `commandlinequery` (`command`, `key`) VALUES (?, ?)", [$command, $key]);
    } else {
        echo "Invalid command or key.";
    }
} else {
    echo "Invalid request method.";
}

?>
