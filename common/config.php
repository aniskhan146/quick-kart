<?php
session_start();
ob_start();

// Database configuration
define('DB_HOST', $_ENV['DB_HOST'] ?? 'sql113.infinityfree.com');
define('DB_USER', $_ENV['DB_USER'] ?? 'if0_39762909');
define('DB_PASS', $_ENV['DB_PASS'] ?? 'ynUs6jxzTQ6m');
define('DB_NAME', $_ENV['DB_NAME'] ?? 'if0_39762909_Khanmarket');

// Create connection
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Set charset to utf8
$conn->set_charset("utf8");

// Function to sanitize input data
function sanitize_input($data) {
    global $conn;
    return htmlspecialchars(strip_tags(trim($conn->real_escape_string($data))));
}

// Check if user is logged in
function is_user_logged_in() {
    return isset($_SESSION['user_id']);
}

// Check if admin is logged in
function is_admin_logged_in() {
    return isset($_SESSION['admin_id']);
}

// Redirect if not logged in (for user)
function require_user_login() {
    if (!is_user_logged_in()) {
        header("Location: ../login.php");
        exit();
    }
}

// Redirect if not logged in (for admin)
function require_admin_login() {
    if (!is_admin_logged_in()) {
        header("Location: login.php");
        exit();
    }
}

// Format price in INR
function format_price($price) {
    return '৳' . number_format($price, 2);
}
?>