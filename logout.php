<?php
session_start();

// Log activity if user is logged in
if (isset($_SESSION['user_id'])) {
    require_once 'config/database.php';
    require_once 'includes/functions.php';
    
    try {
        logActivity($_SESSION['user_id'], 'logout', 'User logged out');
    } catch (Exception $e) {
        // Continue with logout even if logging fails
    }
}

// Destroy session
session_destroy();

// Redirect to login page
header('Location: login.php');
exit;
?>
