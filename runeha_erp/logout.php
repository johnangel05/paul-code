<?php
require_once 'config/database.php';

// Log activity
if (isLoggedIn()) {
    logActivity($_SESSION['user_id'], 'logout', 'auth', 'User logged out');
}

// Destroy session
session_destroy();

// Redirect to login
header('Location: login.php');
exit();
?>