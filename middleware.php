<?php
session_start();

// Define allowed public pages (accessible without login)
$allowed_pages = [
    "/User/login.php",
    "/User/register.php",
    "/assets/",
    "/uploads/" // Allow static files like images
];

// Get the current request URI
$request_uri = $_SERVER["REQUEST_URI"];

// Function to check if a request is allowed
function isPublicPage($uri, $allowed_pages) {
    foreach ($allowed_pages as $allowed) {
        if (strpos($uri, $allowed) === 0) {
            return true;
        }
    }
    return false;
}

// Redirect unauthenticated users
if (!isset($_SESSION["user_id"]) && !isPublicPage($request_uri, $allowed_pages)) {
    header("Location: /User/login.php");
    exit();
}

// Function to check user roles and permissions
function checkPermission($required_role) {
    if (!isset($_SESSION["role"]) || $_SESSION["role"] !== $required_role) {
        header("Location: /User/no_access.php");
        exit();
    }
}
?>
