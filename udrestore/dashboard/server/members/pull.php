<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

include '../../../includes/connection.php';
include '../../../includes/functions.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['udrestoreaccountloggedinusername'])) {
    header("Location: ../../../login/");
    exit();
}

if (isset($_POST['serverId'])) {
    $serverId = intval($_POST['serverId']);

    LogError("server id found -> $serverId");
    
    AddUsersToGuild($serverId);
    LogError(json_encode(['status' => 'success', 'message' => 'Users are being added to the guild.']));
    echo json_encode(['status' => 'success', 'message' => 'Users are being added to the guild.']);
} else {
    LogError(json_encode(['status' => 'error', 'message' => 'Server ID not provided.']));
    echo json_encode(['status' => 'error', 'message' => 'Server ID not provided.']);
}
?>
