<?php
require_once '../common/config.php';

// Destroy admin session data
unset($_SESSION['admin_id']);
unset($_SESSION['admin_username']);

// Redirect to admin login page
header("Location: login.php");
exit();
?>