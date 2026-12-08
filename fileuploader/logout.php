<?php
ob_start();

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
unset($_SESSION['fileuploaderusername']);
session_destroy();
header("Location: login/");
?>