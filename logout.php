<?php
session_start();
require_once 'includes/config.php';

// Log logout activity
if (isset($_SESSION['user_id'])) {
    logActivity($_SESSION['user_id'], 'Logout', 'User logged out');
}

// Destroy session
session_destroy();

// Redirect to login page
header('Location: index.php');
exit();
?>