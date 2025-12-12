<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';

// Check if user is logged in
if (!isLoggedIn()) {
    redirect('login.php');
}

// Redirect to appropriate dashboard based on role
$role = $_SESSION['user_role'];
switch ($role) {
    case 'student':
        redirect('student/dashboard.php');
    case 'tutor':
        redirect('tutor/dashboard.php');
    case 'admin':
        redirect('admin/dashboard.php');
    default:
        // Unknown role, logout and redirect to login
        session_destroy();
        redirect('login.php');
}
?>

