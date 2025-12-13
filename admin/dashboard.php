<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

// Check if user is logged in and is an admin
if (!isLoggedIn() || !hasRole('admin')) {
    redirect('../login.php');
}

$user_id = $_SESSION['user_id'];
$stats = getDashboardStats($user_id, 'admin');

// Get additional admin stats
try {
    $db = new Database();
    $conn = $db->getConnection();
    
    // Pending tutor verifications
    $stmt = $conn->prepare("
        SELECT COUNT(*) as count 
        FROM tutor_profiles 
        WHERE verification_status = 'pending'
    ");
    $stmt->execute();
    $pending_verifications = $stmt->fetch()['count'];
    
    
    // Recent sessions
    $stmt = $conn->prepare("
        SELECT s.*, 
               u1.first_name as student_first_name, u1.last_name as student_last_name,
               u2.first_name as tutor_first_name, u2.last_name as tutor_last_name,
               sub.name as subject_name
        FROM sessions s
        INNER JOIN users u1 ON s.student_id = u1.id
        INNER JOIN users u2 ON s.tutor_id = u2.id
        INNER JOIN subjects sub ON s.subject_id = sub.id
        ORDER BY s.created_at DESC
        LIMIT 10
    ");
    $stmt->execute();
    $recent_sessions = $stmt->fetchAll();
    
    // System statistics
    $stmt = $conn->prepare("
        SELECT 
            (SELECT COUNT(*) FROM users WHERE role = 'student' AND is_active = TRUE) as active_students,
            (SELECT COUNT(*) FROM users WHERE role = 'tutor' AND is_active = TRUE) as active_tutors,
            (SELECT COUNT(*) FROM users WHERE role = 'tutor' AND is_active = TRUE AND id IN (SELECT user_id FROM tutor_profiles WHERE verification_status = 'approved')) as verified_tutors,
            (SELECT COUNT(*) FROM sessions WHERE status = 'completed') as completed_sessions,
            (SELECT COUNT(*) FROM sessions WHERE scheduled_date >= CURDATE()) as upcoming_sessions,
            (SELECT COUNT(*) FROM session_requests WHERE status = 'pending') as pending_requests
    ");
    $stmt->execute();
    $system_stats = $stmt->fetch();
    
} catch (Exception $e) {
    $error = 'Unable to load dashboard data.';
}

// Get notifications
$notifications = getUserNotifications($user_id, 5);
$unread_count = getUnreadNotificationCount($user_id);

// Debug: Log notification data if there's a mismatch
if ($unread_count > 0 && empty($notifications)) {
    error_log("DEBUG: Unread count is $unread_count but notifications array is empty for user_id: $user_id");
    // Try to get notifications directly as fallback
    try {
        $db = new Database();
        $conn = $db->getConnection();
        $stmt = $conn->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 5");
        $stmt->execute([$user_id]);
        $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
        error_log("DEBUG: Direct query returned " . count($notifications) . " notifications");
    } catch (Exception $e) {
        error_log("DEBUG: Fallback query failed: " . $e->getMessage());
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - CoTE Tutoring Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
    <style>
        /* Modern Dashboard Styles */
        body {
            font-family: 'Inter', sans-serif;
            background: #000000;
            min-height: 100vh;
            margin: 0;
            padding: 0;
        }

        .landing-body {
            background: #000000;
            min-height: 100vh;
            position: relative;
            overflow-x: hidden;
        }

        .landing-background {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: -1;
            background: #000000;
        }

        .landing-background::after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-image: 
                linear-gradient(rgba(255, 255, 255, 0.03) 1px, transparent 1px),
                linear-gradient(90deg, rgba(255, 255, 255, 0.03) 1px, transparent 1px);
            background-size: 50px 50px;
            z-index: -1;
        }

        .landing-background::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: 
                radial-gradient(circle at 20% 50%, rgba(255, 255, 255, 0.1) 0%, transparent 50%),
                radial-gradient(circle at 80% 20%, rgba(255, 255, 255, 0.05) 0%, transparent 50%),
                radial-gradient(circle at 40% 80%, rgba(255, 255, 255, 0.08) 0%, transparent 50%);
            animation: float 20s ease-in-out infinite;
        }

        @keyframes float {
            0%, 100% { transform: translateY(0px) rotate(0deg); }
            33% { transform: translateY(-20px) rotate(1deg); }
            66% { transform: translateY(10px) rotate(-1deg); }
        }

        .grid-overlay {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-image: 
                linear-gradient(rgba(255, 255, 255, 0.1) 1px, transparent 1px),
                linear-gradient(90deg, rgba(255, 255, 255, 0.1) 1px, transparent 1px);
            background-size: 50px 50px;
            animation: gridMove 20s linear infinite;
        }

        @keyframes gridMove {
            0% { transform: translate(0, 0); }
            100% { transform: translate(50px, 50px); }
        }

        /* Enhanced Navigation Styles */
        .navbar-modern {
            background: #000000 !important;
            border-bottom: 1px solid #333333 !important;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.5) !important;
        }

        /* Force dark navigation - override any other styles */
        .navbar-modern * {
            color: white !important;
        }

        .navbar-modern .navbar-brand-modern {
            color: white !important;
        }

        .navbar-modern .brand-text {
            color: white !important;
        }

        .navbar-modern .container-fluid {
            display: flex;
            align-items: center;
            justify-content: space-between;
            width: 100%;
            padding: 0 1rem;
        }

        .navbar-brand-modern {
            margin: 0;
            flex-shrink: 0;
            color: white;
            font-weight: 700;
            font-size: 1.5rem;
            text-decoration: none;
            display: flex;
            align-items: center;
            transition: all 0.3s ease;
        }

        .navbar-brand-modern:hover {
            color: white;
            transform: scale(1.05);
        }

        .ctu-logo-nav {
            height: 40px;
            width: auto;
            margin-right: 12px;
        }

        .brand-text {
            color: white !important;
            font-weight: 800;
        }

        .navbar-toggler-modern {
            border: none;
            background: transparent;
            padding: 0.5rem;
        }

        .navbar-toggler-modern:hover {
            background: rgba(255, 255, 255, 0.1);
        }

        .hamburger-line {
            display: block;
            width: 25px;
            height: 3px;
            background: white;
            margin: 4px 0;
            transition: all 0.3s ease;
            border-radius: 2px;
        }

        .navbar-toggler-modern[aria-expanded="true"] .hamburger-line:nth-child(1) {
            transform: rotate(45deg) translate(5px, 5px);
        }

        .navbar-toggler-modern[aria-expanded="true"] .hamburger-line:nth-child(2) {
            opacity: 0;
        }

        .navbar-toggler-modern[aria-expanded="true"] .hamburger-line:nth-child(3) {
            transform: rotate(-45deg) translate(7px, -6px);
        }

        .navbar-modern .navbar-nav {
            display: flex;
            align-items: center;
            gap: 0.25rem;
            margin: 0;
        }

        .nav-link-modern {
            color: rgba(255, 255, 255, 0.8) !important;
            font-weight: 600;
            padding: 0.75rem 1rem !important;
            border-radius: 8px;
            transition: all 0.3s ease;
            position: relative;
            margin: 0 0.25rem;
        }

        /* Ensure all navigation links have consistent color */
        .navbar-nav .nav-link-modern {
            color: rgba(255, 255, 255, 0.8) !important;
        }

        .navbar-nav .nav-link-modern i {
            color: rgba(255, 255, 255, 0.8) !important;
        }

        /* Force color for specific navigation items */
        .navbar-nav .nav-item .nav-link-modern {
            color: rgba(255, 255, 255, 0.8) !important;
        }

        .navbar-nav .nav-item .nav-link-modern i {
            color: rgba(255, 255, 255, 0.8) !important;
        }

        /* Override any Bootstrap or other CSS */
        a.nav-link-modern {
            color: rgba(255, 255, 255, 0.8) !important;
        }

        a.nav-link-modern i {
            color: rgba(255, 255, 255, 0.8) !important;
        }

        .nav-link-modern:hover {
            color: white !important;
            background: rgba(255, 255, 255, 0.1);
            transform: translateY(-2px);
        }

        .navbar-nav .nav-link-modern:hover {
            color: white !important;
        }

        .navbar-nav .nav-link-modern:hover i {
            color: white !important;
        }

        .navbar-nav .nav-item .nav-link-modern:hover {
            color: white !important;
        }

        .navbar-nav .nav-item .nav-link-modern:hover i {
            color: white !important;
        }

        a.nav-link-modern:hover {
            color: white !important;
        }

        a.nav-link-modern:hover i {
            color: white !important;
        }

        .nav-link-modern.active {
            color: white !important;
            background: rgba(255, 255, 255, 0.15);
            font-weight: 700;
        }

        /* Notification Count Red Styling */
        .nav-link-modern .badge {
            background: #dc3545 !important;
            color: white !important;
            border: 1px solid #dc3545;
            font-weight: 600;
            font-size: 0.75rem;
            padding: 0.25rem 0.5rem;
            border-radius: 50px;
            animation: pulse-red 2s infinite;
        }

        .nav-link-modern:hover .badge {
            background: #ff4757 !important;
            border-color: #ff4757;
            transform: scale(1.1);
            transition: all 0.3s ease;
        }

        /* Verify Tutors Button Count Red Styling */
        .btn-modern-dashboard .badge {
            background: #dc3545 !important;
            color: white !important;
            border: 1px solid #dc3545;
            font-weight: 600;
            font-size: 0.8rem;
            padding: 0.3rem 0.6rem;
            border-radius: 50px;
            animation: pulse-red 2s infinite;
            margin-left: 0.5rem;
        }

        .btn-modern-dashboard:hover .badge {
            background: #ff4757 !important;
            border-color: #ff4757;
            transform: scale(1.1);
            transition: all 0.3s ease;
        }

        /* Red Pulse Animation */
        @keyframes pulse-red {
            0% {
                box-shadow: 0 0 0 0 rgba(220, 53, 69, 0.7);
            }
            70% {
                box-shadow: 0 0 0 10px rgba(220, 53, 69, 0);
            }
            100% {
                box-shadow: 0 0 0 0 rgba(220, 53, 69, 0);
            }
        }

        .dropdown-menu {
            background: #2d2d2d;
            border: 1px solid #444444;
            border-radius: 8px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.6);
            margin-top: 0.5rem;
        }

        .dropdown-header {
            background: #333333;
            color: white;
            font-weight: 600;
            border-radius: 8px 8px 0 0;
            margin: -1px -1px 0 -1px;
        }

        .dropdown-item {
            transition: all 0.3s ease;
            border-radius: 8px;
            margin: 2px 8px;
            padding: 0.75rem 1rem;
            color: white;
        }

        .dropdown-item:hover {
            background: #444444;
            transform: translateX(5px);
            color: white;
        }

        .dropdown-item.text-danger:hover {
            background: rgba(239, 68, 68, 0.1);
            color: #dc2626 !important;
        }

        /* Dashboard Container */
        .dashboard-container {
            padding-top: 100px;
            position: relative;
            z-index: 2;
        }

        .dashboard-welcome-modern {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 20px;
            padding: 3rem;
            margin-bottom: 2rem;
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.4);
        }

        .welcome-title-modern {
            font-size: 2.5rem;
            font-weight: 800;
            color: white;
            margin-bottom: 1rem;
            background: linear-gradient(135deg, #ffffff, #cccccc, #999999);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .welcome-subtitle-modern {
            font-size: 1.25rem;
            color: rgba(255, 255, 255, 0.8);
            margin-bottom: 0;
            line-height: 1.6;
        }

        .content-card-modern {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 20px;
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.4);
            transition: all 0.3s ease;
            margin-bottom: 2rem;
        }

        .content-card-modern:hover {
            transform: translateY(-5px);
            border-color: rgba(255, 255, 255, 0.3);
            box-shadow: 0 35px 70px rgba(0, 0, 0, 0.5);
        }

        .content-card-modern .card-header {
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.1), rgba(200, 200, 200, 0.1));
            color: white;
            border-radius: 20px 20px 0 0;
            border: none;
            padding: 1.5rem;
            font-weight: 600;
        }

        .content-card-modern .card-body {
            padding: 2rem;
        }

        .content-card-modern h5 {
            color: white;
            font-weight: 700;
            margin-bottom: 1rem;
        }

        .content-card-modern p {
            color: rgba(255, 255, 255, 0.8);
            margin-bottom: 0.5rem;
        }

        .content-card-modern .text-muted {
            color: rgba(255, 255, 255, 0.6) !important;
        }

        .stat-card-modern {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 20px;
            padding: 2rem;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .stat-card-modern:hover {
            transform: translateY(-5px);
            border-color: rgba(255, 255, 255, 0.3);
            box-shadow: 0 35px 70px rgba(0, 0, 0, 0.5);
        }

        .stat-card-modern .icon {
            width: 60px;
            height: 60px;
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            margin-bottom: 1rem;
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            color: white;
        }

        .stat-card-modern h3 {
            font-size: 2.2rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
            color: white;
        }

        .stat-card-modern p {
            font-size: 1.1rem;
            opacity: 0.95;
            margin-bottom: 0.5rem;
            font-weight: 500;
            color: rgba(255, 255, 255, 0.8);
        }

        .stat-card-modern small {
            font-size: 0.9rem;
            opacity: 0.85;
            color: rgba(255, 255, 255, 0.6);
            font-weight: 400;
        }

        /* Buttons */
        .btn-modern-dashboard {
            background: linear-gradient(135deg, #333333 0%, #555555 100%);
            color: white;
            padding: 0.75rem 1.5rem;
            border-radius: 50px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
            border: none;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.4);
        }

        .btn-modern-dashboard:hover {
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.6);
        }

        .btn-outline-modern {
            color: white;
            border: 2px solid rgba(255, 255, 255, 0.3);
            background: transparent;
            padding: 0.75rem 1.5rem;
            border-radius: 50px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
            backdrop-filter: blur(10px);
        }

        .btn-outline-modern:hover {
            color: white;
            background: rgba(255, 255, 255, 0.1);
            border-color: rgba(255, 255, 255, 0.5);
            transform: translateY(-2px);
        }

        /* Activity Items */
        .activity-item {
            display: flex;
            align-items: center;
            padding: 1rem;
            border-radius: 10px;
            margin-bottom: 0.5rem;
            background: rgba(255, 255, 255, 0.05);
            transition: all 0.3s ease;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .activity-item:hover {
            background: rgba(255, 255, 255, 0.1);
            transform: translateX(5px);
            border-color: rgba(255, 255, 255, 0.2);
        }

        .activity-icon {
            width: 45px;
            height: 45px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.2rem;
            margin-right: 1rem;
            flex-shrink: 0;
            background: rgba(255, 255, 255, 0.1);
        }

        .activity-content h6 {
            margin-bottom: 0.25rem;
            font-weight: 600;
            color: white;
            font-size: 1rem;
        }

        .activity-content p {
            margin-bottom: 0.25rem;
            color: rgba(255, 255, 255, 0.8);
            font-size: 0.95rem;
            font-weight: 400;
        }

        .activity-content small {
            color: rgba(255, 255, 255, 0.6);
            font-size: 0.85rem;
            font-weight: 500;
        }

        /* List Group Items */
        .list-group-item {
            border: none;
            border-radius: 10px !important;
            margin-bottom: 0.5rem;
            background: rgba(255, 255, 255, 0.05);
            transition: all 0.3s ease;
            padding: 1rem;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .list-group-item:hover {
            background: rgba(255, 255, 255, 0.1);
            transform: translateX(5px);
            border-color: rgba(255, 255, 255, 0.2);
        }

        .list-group-item h6 {
            color: white;
            font-weight: 600;
            font-size: 1rem;
            margin-bottom: 0.25rem;
        }

        .list-group-item p {
            color: rgba(255, 255, 255, 0.8);
            font-size: 0.9rem;
            font-weight: 400;
            margin-bottom: 0.25rem;
        }

        .list-group-item small {
            color: rgba(255, 255, 255, 0.6);
            font-size: 0.85rem;
            font-weight: 500;
        }

        /* Avatar */
        .avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(135deg, #333333 0%, #555555 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.1rem;
        }

        /* Badge */
        .badge {
            font-size: 0.75rem;
            padding: 0.5rem 0.75rem;
            border-radius: 20px;
            background: rgba(255, 255, 255, 0.1) !important;
            color: white !important;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        /* Pulse Animation */
        .pulse {
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }

        /* Chart Container */
        .chart-container {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(20px);
            border-radius: 15px;
            padding: 1.5rem;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        /* Admin Dashboard Specific Styles */
        .admin-stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .admin-quick-actions {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
            margin-bottom: 2rem;
        }

        .admin-quick-action-btn {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 15px;
            padding: 1rem 1.5rem;
            color: white;
            text-decoration: none;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-weight: 500;
        }

        .admin-quick-action-btn:hover {
            background: rgba(255, 255, 255, 0.1);
            border-color: rgba(255, 255, 255, 0.3);
            transform: translateY(-2px);
            color: white;
            text-decoration: none;
        }

        .admin-quick-action-btn i {
            font-size: 1.2rem;
            color: rgba(255, 255, 255, 0.8);
        }

        .admin-section-title {
            font-size: 1.5rem;
            font-weight: 700;
            color: white;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .admin-section-title i {
            color: rgba(255, 255, 255, 0.8);
        }

        /* Enhanced Activity Feed */
        .activity-feed {
            scrollbar-width: thin;
            scrollbar-color: rgba(255, 255, 255, 0.3) transparent;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 15px;
        }

        .activity-feed::-webkit-scrollbar {
            width: 6px;
        }

        .activity-feed::-webkit-scrollbar-track {
            background: transparent;
        }

        .activity-feed::-webkit-scrollbar-thumb {
            background-color: rgba(255, 255, 255, 0.3);
            border-radius: 3px;
        }

        .activity-feed::-webkit-scrollbar-thumb:hover {
            background-color: rgba(255, 255, 255, 0.5);
        }

        /* Activity Feed Content */
        .activity-feed .text-center {
            color: rgba(255, 255, 255, 0.8);
        }

        .activity-feed .text-muted {
            color: rgba(255, 255, 255, 0.6) !important;
        }

        .activity-feed .spinner-border {
            color: rgba(255, 255, 255, 0.8) !important;
        }

        /* Activity Footer */
        .card-footer {
            background: rgba(255, 255, 255, 0.05) !important;
            border-top: 1px solid rgba(255, 255, 255, 0.1) !important;
            color: rgba(255, 255, 255, 0.8);
        }

        .card-footer .text-muted {
            color: rgba(255, 255, 255, 0.6) !important;
        }

        .card-footer .btn-outline-primary {
            color: rgba(255, 255, 255, 0.8);
            border-color: rgba(255, 255, 255, 0.3);
            background: transparent;
        }

        .card-footer .btn-outline-primary:hover {
            color: white;
            background: rgba(255, 255, 255, 0.1);
            border-color: rgba(255, 255, 255, 0.5);
        }

        /* Loading States */
        .spinner-border-sm {
            width: 1rem;
            height: 1rem;
            color: rgba(255, 255, 255, 0.8);
        }

        /* Recent Sessions Styling */
        .list-group-item {
            background: rgba(255, 255, 255, 0.05) !important;
            border: 1px solid rgba(255, 255, 255, 0.1) !important;
            color: rgba(255, 255, 255, 0.9) !important;
        }

        .list-group-item:hover {
            background: rgba(255, 255, 255, 0.1) !important;
            border-color: rgba(255, 255, 255, 0.2) !important;
        }

        .list-group-item .text-muted {
            color: rgba(255, 255, 255, 0.6) !important;
        }

        .list-group-item .badge {
            background: rgba(102, 126, 234, 0.3) !important;
            color: white !important;
            border: 1px solid rgba(102, 126, 234, 0.5);
        }

        /* Empty State Styling */
        .text-center .text-muted {
            color: rgba(255, 255, 255, 0.6) !important;
        }

        /* Chart Container */
        .chart-container {
            background: rgba(255, 255, 255, 0.05) !important;
            border: 1px solid rgba(255, 255, 255, 0.1) !important;
        }

        /* Refresh Button */
        #refresh-activities:active {
            transform: rotate(180deg);
            transition: transform 0.3s ease;
        }

        /* Mobile Navigation */
        @media (max-width: 768px) {
            .navbar-nav {
                padding: 0.5rem 0;
                background: rgba(255, 255, 255, 0.05);
                border-radius: 15px;
                margin-top: 1rem;
            }
            
            .nav-link-modern {
                padding: 0.5rem 0.75rem;
                margin: 0.1rem 0;
                border-radius: 10px;
                text-align: center;
            }
            
            .dropdown-menu {
                position: static !important;
                transform: none !important;
                box-shadow: none;
                background: #2d2d2d;
                border: 1px solid #444444;
                margin: 0.5rem 0;
            }

            .admin-quick-actions {
                flex-direction: column;
            }

            .admin-stats-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body class="landing-body" data-user-id="<?php echo $user_id; ?>" data-user-role="<?php echo $_SESSION['user_role']; ?>">
    <!-- Animated Background -->
    <div class="landing-background">
        <div class="grid-overlay"></div>
    </div>
    
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-modern fixed-top">
        <div class="container-fluid px-4">
            <a class="navbar-brand-modern" href="../index.php">
                <img src="../assets/images/ctu-logo.png" alt="CTU Logo" class="ctu-logo-nav">
                <span class="brand-text">CoTE Tutoring Portal</span>
            </a>
            
            <button class="navbar-toggler-modern d-none" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="hamburger-line"></span>
                <span class="hamburger-line"></span>
                <span class="hamburger-line"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item dropdown">
                        <a class="nav-link-modern dropdown-toggle" href="#" id="usersDropdown" role="button" data-bs-toggle="dropdown">
                            <i class="fas fa-users me-1"></i>Users
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="users.php"><i class="fas fa-users me-2"></i>Manage Users</a></li>
                            <li><a class="dropdown-item" href="view_availability.php"><i class="fas fa-calendar-alt me-2"></i>View Availability</a></li>
                        </ul>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link-modern" href="tutor_verification.php">
                            <i class="fas fa-user-check me-1"></i>Verification
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link-modern" href="sessions.php">
                            <i class="fas fa-calendar-alt me-1"></i>Sessions
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link-modern" href="report_management.php">
                            <i class="fas fa-flag me-1"></i>Issue Reports
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link-modern" href="reports.php">
                            <i class="fas fa-chart-bar me-1"></i>Analytics
                        </a>
                    </li>
                </ul>
                
                <ul class="navbar-nav">
                    <li class="nav-item dropdown me-3">
                        <a class="nav-link-modern dropdown-toggle position-relative" href="#" id="notificationsDropdown" role="button" data-bs-toggle="dropdown">
                            <i class="fas fa-bell"></i>
                            <?php if ($unread_count > 0): ?>
                                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                                    <?php echo $unread_count; ?>
                                </span>
                            <?php endif; ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end" style="width: 300px; padding: 0;">
                            <li><h6 class="dropdown-header">Notifications</h6></li>
                            <li>
                                <div class="notification-dropdown-container">
                                    <?php if (empty($notifications) || !is_array($notifications)): ?>
                                        <div class="px-3 py-2 text-muted text-center">No notifications</div>
                                    <?php else: ?>
                                        <?php foreach ($notifications as $notification): ?>
                                            <div class="dropdown-item notification-item <?php echo $notification['is_read'] ? 'read' : 'unread'; ?>" 
                                                 data-notification-id="<?php echo $notification['id']; ?>">
                                                <div class="d-flex align-items-start">
                                                    <div class="flex-shrink-0">
                                                        <i class="fas fa-circle text-<?php echo $notification['type']; ?>"></i>
                                                    </div>
                                                    <div class="flex-grow-1 ms-2 me-2">
                                                        <div class="fw-bold"><?php echo htmlspecialchars($notification['title']); ?></div>
                                                        <div class="small text-muted"><?php echo htmlspecialchars($notification['message']); ?></div>
                                                        <div class="small text-muted"><?php echo formatDate($notification['created_at'], 'M d, Y g:i A'); ?></div>
                                                    </div>
                                                    <button type="button" class="btn btn-sm btn-link text-danger delete-notification-btn" 
                                                            data-notification-id="<?php echo $notification['id']; ?>" title="Delete notification">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </div>
                            </li>
                            <li><hr class="dropdown-divider" style="margin: 0;"></li>
                            <li><a class="dropdown-item text-center" href="../notifications.php">View all notifications</a></li>
                        </ul>
                    </li>
                    
                    <li class="nav-item dropdown">
                        <a class="nav-link-modern dropdown-toggle" href="#" id="profileDropdown" role="button" data-bs-toggle="dropdown">
                            <i class="fas fa-user-circle me-1"></i>
                            <?php echo htmlspecialchars($_SESSION['user_name']); ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="settings.php"><i class="fas fa-cog me-2"></i>Settings</a></li>
                            <li><hr class="dropdown-divider">
                            <li><a class="dropdown-item" href="../logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container-fluid dashboard-container">
        <!-- Welcome Section -->
        <div class="dashboard-welcome-modern">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h2 class="welcome-title-modern">Admin Dashboard</h2>
                    <p class="welcome-subtitle-modern">
                        Monitor platform activity, manage users, and oversee the tutoring system efficiently.
                    </p>
                </div>
                <div class="col-md-4 text-md-end">
                    <div class="d-flex gap-2 justify-content-md-end">
                        <a href="tutor_verification.php" class="btn-modern-dashboard">
                            <i class="fas fa-user-check me-2"></i>
                            Verify Tutors
                            <?php if ($pending_verifications > 0): ?>
                                <span class="badge bg-danger ms-1"><?php echo $pending_verifications; ?></span>
                            <?php endif; ?>
                        </a>
                    </div>
                </div>
            </div>
        </div>


        <!-- Platform Overview -->
        <div class="row mb-4">
            <div class="col-12 mb-4">
                <div class="content-card-modern">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">
                            <i class="fas fa-chart-pie me-2"></i>Platform Overview
                        </h5>
                        <div class="btn-group btn-group-sm" role="group">
                            <button type="button" class="btn btn-outline-modern active" onclick="switchView('overview')">Overview</button>
                        </div>
                    </div>
                    <div class="card-body">
                        <div id="overview-content">
                            <div class="chart-container">
                                <canvas id="platformChart" height="300"></canvas>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>


        <div class="row">
            <!-- Recent Activity Feed -->
            <div class="col-lg-6 mb-4">
                <div class="content-card-modern">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">
                            <i class="fas fa-activity me-2"></i>Live Activity
                        </h5>
                        <span class="badge pulse">Live</span>
                    </div>
                    <div class="card-body p-0">
                        <div id="live-activity-feed" class="activity-feed" style="max-height: 400px; overflow-y: auto; padding: 1rem;">
                            <!-- Loading state -->
                            <div id="activity-loading" class="text-center py-4">
                                <div class="spinner-border text-primary" role="status">
                                    <span class="visually-hidden">Loading...</span>
                                </div>
                                <p class="mt-2 text-muted">Loading live activities...</p>
                            </div>
                            
                            <!-- Activities will be loaded here -->
                            <div id="activity-content" style="display: none;">
                                <!-- Dynamic content -->
                            </div>
                            
                            <!-- Empty state -->
                            <div id="activity-empty" class="text-center py-4" style="display: none;">
                                <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                                <p class="text-muted">No recent activities</p>
                            </div>
                        </div>
                        
                        <!-- Activity footer with refresh info -->
                        <div class="card-footer bg-light py-2">
                            <div class="d-flex justify-content-between align-items-center">
                                <small class="text-muted">
                                    <i class="fas fa-sync-alt me-1"></i>
                                    <span id="last-updated">Last updated: Just now</span>
                                </small>
                                <button id="refresh-activities" class="btn btn-sm btn-outline-primary">
                                    <i class="fas fa-sync-alt"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>


            <!-- Recent Sessions -->
            <div class="col-lg-6 mb-4">
                <div class="content-card-modern">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">
                            <i class="fas fa-calendar-alt me-2"></i>Recent Sessions
                        </h5>
                        <a href="sessions.php" class="btn btn-sm btn-outline-modern">View All</a>
                    </div>
                    <div class="card-body">
                        <?php if (empty($recent_sessions)): ?>
                            <div class="text-center py-4">
                                <i class="fas fa-calendar-times fa-3x text-muted mb-3"></i>
                                <h6 class="text-muted">No recent sessions</h6>
                            </div>
                        <?php else: ?>
                            <div class="list-group list-group-flush">
                                <?php foreach (array_slice($recent_sessions, 0, 4) as $session): ?>
                                    <div class="list-group-item d-flex justify-content-between align-items-center">
                                        <div class="flex-grow-1">
                                            <h6 class="mb-1"><?php echo htmlspecialchars($session['title']); ?></h6>
                                            <p class="text-muted mb-1 small">
                                                <i class="fas fa-user me-1"></i>
                                                <?php echo htmlspecialchars($session['student_first_name'] . ' ' . $session['student_last_name']); ?>
                                                <span class="mx-1">•</span>
                                                <i class="fas fa-chalkboard-teacher me-1"></i>
                                                <?php echo htmlspecialchars($session['tutor_first_name'] . ' ' . $session['tutor_last_name']); ?>
                                            </p>
                                            <small class="text-muted">
                                                <?php echo formatDate($session['scheduled_date'], 'M d, g:i A'); ?>
                                            </small>
                                        </div>
                                        <div>
                                            <span class="badge bg-<?php echo $session['status'] === 'completed' ? 'success' : ($session['status'] === 'confirmed' ? 'primary' : 'warning'); ?>">
                                                <?php echo ucfirst($session['status'] ?? 'pending'); ?>
                                            </span>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>


    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="../assets/js/main.js"></script>
    <script src="../assets/js/chat-polling.js"></script>
    <script>
        // Platform Overview Chart
        const ctx = document.getElementById('platformChart').getContext('2d');
        const platformChart = new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: ['Students', 'Tutors', 'Completed Sessions', 'Pending Requests'],
                datasets: [{
                    data: [
                        <?php echo $system_stats['active_students'] ?? 0; ?>,
                        <?php echo $system_stats['active_tutors'] ?? 0; ?>,
                        <?php echo $system_stats['completed_sessions'] ?? 0; ?>,
                        <?php echo $system_stats['pending_requests'] ?? 0; ?>
                    ],
                    backgroundColor: [
                        '#20c997',
                        '#28a745',
                        '#17a2b8',
                        '#ffc107'
                    ],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            padding: 20,
                            usePointStyle: true
                        }
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                const label = context.label || '';
                                const value = context.parsed;
                                const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                const percentage = ((value / total) * 100).toFixed(1);
                                return `${label}: ${value} (${percentage}%)`;
                            }
                        }
                    }
                }
            }
        });

        // View switching functionality (simplified for overview only)
        function switchView(view) {
            // Since we only have overview, this function is kept for compatibility
            // but no longer needs to switch between different views
            return;
        }


        // Real-time updates
        let lastUpdate = new Date().toISOString();
        
        function updateActivityFeed() {
            fetch(`api/live_updates.php?last_update=${encodeURIComponent(lastUpdate)}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        lastUpdate = data.last_update;
                        
                        // Update activity feed
                        const activityFeed = document.querySelector('.activity-feed');
                        if (activityFeed && data.activities.length > 0) {
                            data.activities.forEach(activity => {
                                const activityItem = document.createElement('div');
                                activityItem.className = 'activity-item';
                                activityItem.innerHTML = `
                                    <div class="activity-icon bg-${activity.color}">
                                        <i class="${activity.icon}"></i>
                                    </div>
                                    <div class="activity-content">
                                        <h6 class="mb-1">${activity.title}</h6>
                                        <p class="text-muted mb-1">${activity.description}</p>
                                        <small class="text-muted">${formatTimeAgo(activity.timestamp)}</small>
                                    </div>
                                `;
                                
                                activityFeed.insertBefore(activityItem, activityFeed.firstChild);
                                
                                // Remove oldest activity if more than 5
                                const items = activityFeed.querySelectorAll('.activity-item');
                                if (items.length > 5) {
                                    activityFeed.removeChild(items[items.length - 1]);
                                }
                            });
                        }
                        
                        // Update statistics
                        if (data.stats) {
                            updateStats(data.stats);
                        }
                        
                        // Update notification count
                        if (data.notification_count !== undefined) {
                            updateNotificationCount(data.notification_count);
                        }
                    }
                })
                .catch(error => {
                    console.error('Error fetching live updates:', error);
                });
        }
        
        function updateStats(stats) {
            const statElements = {
                'active_students': document.querySelector('.stats-card:nth-child(1) h3'),
                'active_tutors': document.querySelector('.stats-card:nth-child(2) h3'),
                'verified_tutors': document.querySelector('.stats-card:nth-child(3) h3'),
                'completed_sessions': document.querySelector('.stats-card:nth-child(4) h3'),
                'upcoming_sessions': document.querySelector('.stats-card:nth-child(5) h3'),
                'pending_requests': document.querySelector('.stats-card:nth-child(6) h3')
            };
            
            Object.keys(stats).forEach(key => {
                if (statElements[key]) {
                    const currentValue = parseInt(statElements[key].textContent);
                    const newValue = stats[key] || 0;
                    
                    if (newValue !== currentValue) {
                        statElements[key].textContent = newValue;
                        statElements[key].style.color = newValue > currentValue ? '#28a745' : newValue < currentValue ? '#dc3545' : '';
                        setTimeout(() => {
                            statElements[key].style.color = '';
                        }, 2000);
                    }
                }
            });
        }
        
        function updateNotificationCount(count) {
            const notificationBadge = document.querySelector('.badge.bg-danger');
            if (notificationBadge) {
                if (count > 0) {
                    notificationBadge.textContent = count;
                    notificationBadge.style.display = 'inline';
                } else {
                    notificationBadge.style.display = 'none';
                }
            }
        }
        
        function formatTimeAgo(timestamp) {
            const now = new Date();
            const time = new Date(timestamp);
            const diffInSeconds = Math.floor((now - time) / 1000);
            
            if (diffInSeconds < 60) {
                return 'Just now';
            } else if (diffInSeconds < 3600) {
                const minutes = Math.floor(diffInSeconds / 60);
                return `${minutes} minute${minutes > 1 ? 's' : ''} ago`;
            } else if (diffInSeconds < 86400) {
                const hours = Math.floor(diffInSeconds / 3600);
                return `${hours} hour${hours > 1 ? 's' : ''} ago`;
            } else {
                const days = Math.floor(diffInSeconds / 86400);
                return `${days} day${days > 1 ? 's' : ''} ago`;
            }
        }

        // Update activity feed every 10 seconds
        setInterval(updateActivityFeed, 10000);
        
        // Initial load
        updateActivityFeed();

        // Auto-refresh stats every 5 minutes (fallback)
        setInterval(updateActivityFeed, 300000);

        // Initialize tooltips
        var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
        var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl);
        });
        
        // Live Activity System
        let activityUpdateInterval;
        let isUpdating = false;
        
        // Load activities on page load
        document.addEventListener('DOMContentLoaded', function() {
            loadLiveActivities();
            startActivityUpdates();
            
            // Manual refresh button
            document.getElementById('refresh-activities').addEventListener('click', function() {
                loadLiveActivities(true);
            });
        });
        
        function loadLiveActivities(showLoading = false) {
            if (isUpdating) return;
            
            isUpdating = true;
            
            if (showLoading) {
                document.getElementById('activity-loading').style.display = 'block';
                document.getElementById('activity-content').style.display = 'none';
                document.getElementById('activity-empty').style.display = 'none';
            }
            
            fetch('api/get_live_activities.php', {
                method: 'GET',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                }
            })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        displayActivities(data.activities);
                        updateLastUpdated(data.last_updated);
                    } else {
                        console.error('Failed to load activities:', data.error);
                        showErrorState();
                    }
                })
                .catch(error => {
                    console.error('Error loading activities:', error);
                    showErrorState();
                })
                .finally(() => {
                    isUpdating = false;
                    document.getElementById('activity-loading').style.display = 'none';
                });
        }
        
        function displayActivities(activities) {
            const content = document.getElementById('activity-content');
            const empty = document.getElementById('activity-empty');
            
            if (activities.length === 0) {
                content.style.display = 'none';
                empty.style.display = 'block';
                return;
            }
            
            empty.style.display = 'none';
            content.style.display = 'block';
            
            content.innerHTML = activities.map(activity => `
                <div class="activity-item">
                    <div class="activity-icon ${activity.icon_bg}">
                        <i class="${activity.icon}"></i>
                    </div>
                    <div class="activity-content">
                        <h6>${activity.title}</h6>
                        <p>${activity.description}</p>
                        <small>${activity.time_ago}</small>
                    </div>
                </div>
            `).join('');
        }
        
        function updateLastUpdated(timestamp) {
            const lastUpdated = document.getElementById('last-updated');
            const now = new Date();
            lastUpdated.textContent = `Last updated: ${now.toLocaleTimeString()}`;
        }
        
        function showErrorState() {
            document.getElementById('activity-content').innerHTML = `
                <div class="text-center py-4">
                    <i class="fas fa-exclamation-triangle fa-2x text-warning mb-2"></i>
                    <p class="text-muted">Failed to load activities</p>
                    <button class="btn btn-sm btn-outline-primary mt-2" onclick="loadLiveActivities(true)">
                        <i class="fas fa-sync-alt me-1"></i>Retry
                    </button>
                </div>
            `;
            document.getElementById('activity-content').style.display = 'block';
            document.getElementById('activity-empty').style.display = 'none';
        }
        
        function startActivityUpdates() {
            // Update every 30 seconds
            activityUpdateInterval = setInterval(() => {
                loadLiveActivities();
            }, 30000);
        }
        
        function stopActivityUpdates() {
            if (activityUpdateInterval) {
                clearInterval(activityUpdateInterval);
            }
        }
        
        // Stop updates when page is hidden (browser tab not active)
        document.addEventListener('visibilitychange', function() {
            if (document.hidden) {
                stopActivityUpdates();
            } else {
                startActivityUpdates();
                loadLiveActivities(); // Refresh immediately when page becomes visible
            }
        });
        
        // Clean up on page unload
        window.addEventListener('beforeunload', function() {
            stopActivityUpdates();
        });

        // Enhanced functionality
        document.addEventListener('DOMContentLoaded', function() {
            // Add hover effects to dropdown items
            const dropdownItems = document.querySelectorAll('.dropdown-item');
            dropdownItems.forEach(item => {
                item.addEventListener('mouseenter', function() {
                    this.style.backgroundColor = 'rgba(255, 255, 255, 0.1)';
                });
                item.addEventListener('mouseleave', function() {
                    this.style.backgroundColor = '';
                });
            });
            
            // Add click effects
            dropdownItems.forEach(item => {
                item.addEventListener('click', function() {
                    this.style.backgroundColor = 'rgba(255, 255, 255, 0.2)';
                    setTimeout(() => {
                        this.style.backgroundColor = '';
                    }, 150);
                });
            });

            // Modern card hover effects
            const cards = document.querySelectorAll('.content-card-modern');
            cards.forEach(card => {
                card.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-5px)';
                });
                card.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0)';
                });
            });

            // Add modern button effects
            const modernButtons = document.querySelectorAll('.btn-modern-dashboard, .btn-outline-modern');
            modernButtons.forEach(button => {
                button.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-2px)';
                });
                button.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0)';
                });
            });

            // Set active navigation state
            const currentPage = window.location.pathname.split('/').pop();
            const navLinks = document.querySelectorAll('.nav-link-modern');
            
            navLinks.forEach(link => {
                const href = link.getAttribute('href');
                if (href && href.includes(currentPage)) {
                    link.classList.add('active');
                }
            });

            // Mobile navigation improvements
            const navbarToggler = document.querySelector('.navbar-toggler-modern');
            const navbarCollapse = document.querySelector('.navbar-collapse');
            
            if (navbarToggler && navbarCollapse) {
                // Close mobile menu when clicking outside
                document.addEventListener('click', function(e) {
                    if (!navbarCollapse.contains(e.target) && !navbarToggler.contains(e.target)) {
                        if (navbarCollapse.classList.contains('show')) {
                            navbarToggler.click();
                        }
                    }
                });

                // Close mobile menu when clicking on nav links
                navLinks.forEach(link => {
                    link.addEventListener('click', function() {
                        if (navbarCollapse.classList.contains('show')) {
                            navbarToggler.click();
                        }
                    });
                });
            }
        });

    </script>
</body>
</html>
