<?php
error_reporting(E_ALL);
ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
// session_name('screenshotportal');
session_start();
// Check if user is NOT logged in
if (!isset($_SESSION["user_id"])) {
    header("Location: https://34.48.128.30/antsaudit/users/login.php"); // Redirect to login
    exit();
}
?>
