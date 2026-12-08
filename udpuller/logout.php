<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
unset($_SESSION['udpullerusername']);
session_destroy();
header("Location: login/");
?>