<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

// Check if user is logged in and is an admin
if (!isLoggedIn() || !hasRole('admin')) {
    redirect('../login.php');
}

$user_id = $_GET['id'] ?? null;

if (!$user_id) {
    redirect('users.php');
}

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    // Get user details
    $stmt = $conn->prepare("
        SELECT u.*, 
               tp.*, 
               sp.*,
               GROUP_CONCAT(s.name) as subjects
        FROM users u
        LEFT JOIN tutor_profiles tp ON u.id = tp.user_id
        LEFT JOIN student_profiles sp ON u.id = sp.user_id
        LEFT JOIN tutor_subjects ts ON u.id = ts.tutor_id
        LEFT JOIN subjects s ON ts.subject_id = s.id
        WHERE u.id = ?
        GROUP BY u.id
    ");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
    
    if (!$user) {
        redirect('users.php');
    }
    
    // Get user's sessions if they're a tutor or student
    $sessions = [];
    if ($user['role'] === 'tutor') {
        $stmt = $conn->prepare("
            SELECT s.*, 
                   u1.first_name as student_first_name, u1.last_name as student_last_name,
                   sub.name as subject_name
            FROM sessions s
            INNER JOIN users u1 ON s.student_id = u1.id
            INNER JOIN subjects sub ON s.subject_id = sub.id
            WHERE s.tutor_id = ?
            ORDER BY s.scheduled_date DESC
            LIMIT 10
        ");
        $stmt->execute([$user_id]);
        $sessions = $stmt->fetchAll();
    } elseif ($user['role'] === 'student') {
        $stmt = $conn->prepare("
            SELECT s.*, 
                   u2.first_name as tutor_first_name, u2.last_name as tutor_last_name,
                   sub.name as subject_name
            FROM sessions s
            INNER JOIN users u2 ON s.tutor_id = u2.id
            INNER JOIN subjects sub ON s.subject_id = sub.id
            WHERE s.student_id = ?
            ORDER BY s.scheduled_date DESC
            LIMIT 10
        ");
        $stmt->execute([$user_id]);
        $sessions = $stmt->fetchAll();
    }
    
} catch (Exception $e) {
    $error = 'Unable to load user details.';
    $user = null;
    $sessions = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Details - CoTE Tutoring Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        /* Modern Dashboard Styles */
        body {
            background: linear-gradient(135deg, #1a1a1a 0%, #2d2d2d 100%);
            min-height: 100vh;
            font-family: 'Inter', sans-serif;
            color: white;
        }

        .landing-body {
            background: linear-gradient(135deg, #1a1a1a 0%, #2d2d2d 100%);
            min-height: 100vh;
            font-family: 'Inter', sans-serif;
            color: white;
            position: relative;
            overflow-x: hidden;
        }

        .landing-background {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, #1a1a1a 0%, #2d2d2d 100%);
            z-index: -2;
        }

        .grid-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-image: 
                linear-gradient(rgba(255, 255, 255, 0.03) 1px, transparent 1px),
                linear-gradient(90deg, rgba(255, 255, 255, 0.03) 1px, transparent 1px);
            background-size: 50px 50px;
            z-index: -1;
            animation: grid-move 20s linear infinite;
        }

        @keyframes grid-move {
            0% { transform: translate(0, 0); }
            100% { transform: translate(50px, 50px); }
        }

        /* Navigation Styles */
        .navbar-modern {
            background: rgba(255, 255, 255, 0.05) !important;
            backdrop-filter: blur(20px);
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3);
            padding: 1rem 0;
        }

        .navbar-brand-modern {
            font-weight: 800;
            font-size: 1.5rem;
            color: white !important;
            text-decoration: none;
            display: flex;
            align-items: center;
            transition: all 0.3s ease;
        }

        .navbar-brand-modern:hover {
            color: rgba(255, 255, 255, 0.8) !important;
            transform: scale(1.05);
        }

        .ctu-logo-nav {
            height: 40px;
            width: auto;
            margin-right: 12px;
        }

        .brand-text {
            background: linear-gradient(135deg, #ffffff, #cccccc, #999999);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            font-weight: 800;
            font-size: 1.5rem;
        }

        .navbar-toggler-modern {
            border: none;
            padding: 0.25rem 0.5rem;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 8px;
            transition: all 0.3s ease;
        }

        .navbar-toggler-modern:hover {
            background: rgba(255, 255, 255, 0.2);
        }

        .hamburger-line {
            display: block;
            width: 25px;
            height: 3px;
            background: white;
            margin: 5px 0;
            border-radius: 2px;
            transition: all 0.3s ease;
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

        .nav-link-modern:hover {
            color: white !important;
            background: rgba(255, 255, 255, 0.1);
            transform: translateY(-2px);
        }

        .nav-link-modern.active {
            color: white !important;
            background: rgba(255, 255, 255, 0.15);
            font-weight: 600;
        }

        .nav-link-modern.active::after {
            content: '';
            position: absolute;
            bottom: -8px;
            left: 50%;
            transform: translateX(-50%);
            width: 6px;
            height: 6px;
            background: white;
            border-radius: 50%;
        }

        .dropdown-menu {
            background: rgba(255, 255, 255, 0.1) !important;
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 15px;
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.4);
            padding: 0.5rem;
        }

        .dropdown-header {
            color: rgba(255, 255, 255, 0.8) !important;
            font-weight: 600;
            font-size: 0.8rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 0.5rem 1rem;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 8px;
            margin-bottom: 0.25rem;
        }

        .dropdown-item {
            color: rgba(255, 255, 255, 0.8) !important;
            padding: 0.75rem 1rem;
            border-radius: 8px;
            transition: all 0.3s ease;
            font-weight: 500;
        }

        .dropdown-item:hover {
            background: rgba(255, 255, 255, 0.1) !important;
            color: white !important;
            transform: translateX(5px);
        }

        .dropdown-item i {
            margin-right: 0.5rem;
            width: 16px;
            text-align: center;
        }

        /* Dashboard Container */
        .dashboard-container {
            padding-top: 2rem;
            position: relative;
            z-index: 1;
        }

        /* Welcome Section */
        .dashboard-welcome-modern {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 20px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.4);
            position: relative;
            overflow: hidden;
        }
        
        .dashboard-welcome-modern::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.1) 0%, rgba(255, 255, 255, 0.05) 100%);
            z-index: -1;
        }

        .welcome-title-modern {
            background: linear-gradient(135deg, #ffffff, #cccccc, #999999);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            font-weight: 800;
            font-size: 2.5rem;
            margin-bottom: 0.5rem;
            line-height: 1.2;
        }

        .welcome-subtitle-modern {
            color: rgba(255, 255, 255, 0.8);
            font-size: 1.1rem;
            font-weight: 400;
            margin-bottom: 0;
            line-height: 1.5;
        }

        /* Content Cards */
        .content-card-modern {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 20px;
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.4);
            transition: all 0.3s ease;
            overflow: hidden;
            position: relative;
        }

        .content-card-modern:hover {
            transform: translateY(-5px);
            box-shadow: 0 35px 70px rgba(0, 0, 0, 0.5);
            border-color: rgba(255, 255, 255, 0.2);
        }

        .content-card-modern .card-header {
            background: rgba(255, 255, 255, 0.1);
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            padding: 1.5rem;
        }
        
        .content-card-modern .card-header h5 {
            color: white;
            font-weight: 700;
            margin: 0;
            font-size: 1.2rem;
        }
        
        .content-card-modern .card-body {
            padding: 2rem;
            background: rgba(255, 255, 255, 0.02);
        }

        /* Stats Cards */
        .stat-card-modern {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 20px;
            padding: 2rem;
            text-align: center;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .stat-card-modern:hover {
            transform: translateY(-5px);
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.4);
            border-color: rgba(255, 255, 255, 0.2);
        }

        .stat-card-modern i {
            font-size: 2.5rem;
            margin-bottom: 1rem;
            color: rgba(255, 255, 255, 0.8);
        }

        .stat-card-modern h3 {
            color: white;
            font-weight: 800;
            font-size: 2.5rem;
            margin-bottom: 0.5rem;
        }

        .stat-card-modern p {
            color: rgba(255, 255, 255, 0.7);
            font-weight: 500;
            margin: 0;
        }

        /* Buttons */
        .btn-modern-dashboard {
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.1), rgba(255, 255, 255, 0.05));
            border: 1px solid rgba(255, 255, 255, 0.2);
            color: white;
            padding: 0.75rem 1.5rem;
            border-radius: 12px;
            font-weight: 600;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .btn-modern-dashboard:hover {
            background: rgba(255, 255, 255, 0.15);
            border-color: rgba(255, 255, 255, 0.3);
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.3);
        }

        .btn-outline-modern {
            background: transparent;
            border: 2px solid rgba(255, 255, 255, 0.3);
            color: rgba(255, 255, 255, 0.8);
            padding: 0.75rem 1.5rem;
            border-radius: 12px;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .btn-outline-modern:hover {
            background: rgba(255, 255, 255, 0.1);
            border-color: rgba(255, 255, 255, 0.5);
            color: white;
            transform: translateY(-2px);
        }

        /* User Avatar */
        .user-avatar {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.1), rgba(255, 255, 255, 0.05));
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 3rem;
            font-weight: 700;
            margin: 0 auto 1rem;
            border: 2px solid rgba(255, 255, 255, 0.2);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
        }

        /* Badge Styles */
        .badge {
            background: rgba(255, 255, 255, 0.1) !important;
            color: white !important;
            border: 1px solid rgba(255, 255, 255, 0.2);
            font-weight: 600;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-size: 0.8rem;
        }

        .badge.bg-success {
            background: rgba(40, 167, 69, 0.3) !important;
            border-color: rgba(40, 167, 69, 0.5) !important;
        }

        .badge.bg-warning {
            background: rgba(255, 193, 7, 0.3) !important;
            border-color: rgba(255, 193, 7, 0.5) !important;
        }

        .badge.bg-danger {
            background: rgba(220, 53, 69, 0.3) !important;
            border-color: rgba(220, 53, 69, 0.5) !important;
        }

        .badge.bg-info {
            background: rgba(23, 162, 184, 0.3) !important;
            border-color: rgba(23, 162, 184, 0.5) !important;
        }

        .badge.bg-primary {
            background: rgba(0, 123, 255, 0.3) !important;
            border-color: rgba(0, 123, 255, 0.5) !important;
        }

        .badge.bg-secondary {
            background: rgba(108, 117, 125, 0.3) !important;
            border-color: rgba(108, 117, 125, 0.5) !important;
        }

        /* Table Styles */
        .table {
            color: white;
            margin-bottom: 0;
        }
        
        .table thead th {
            background: rgba(255, 255, 255, 0.1);
            border: none;
            font-weight: 700;
            color: white;
            padding: 1rem;
            text-transform: uppercase;
            font-size: 0.85rem;
            letter-spacing: 0.5px;
        }

        .table tbody tr {
            background: rgba(255, 255, 255, 0.02);
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
        }

        .table tbody tr:hover {
            background: rgba(255, 255, 255, 0.08);
        }
        
        .table tbody td {
            padding: 1rem;
            vertical-align: middle;
            border-top: 1px solid rgba(255, 255, 255, 0.05);
            font-size: 0.9rem;
            color: rgba(255, 255, 255, 0.9);
        }

        .table tbody td strong {
            color: white;
            font-weight: 700;
        }

        .table tbody td .text-success {
            color: #28a745 !important;
        }

        .table tbody td .text-warning {
            color: #ffc107 !important;
        }

        .table tbody td .text-muted {
            color: rgba(255, 255, 255, 0.6) !important;
        }

        /* Subject Badge */
        .subject-badge {
            background: rgba(255, 255, 255, 0.1);
            color: white;
            padding: 0.4rem 0.8rem;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: 500;
            margin: 0.2rem;
            display: inline-block;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        /* Profile Sections */
        .profile-section {
            background: rgba(255, 255, 255, 0.05);
            border-radius: 15px;
            padding: 1.5rem;
            margin-bottom: 1rem;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .profile-section h6 {
            color: white;
            font-weight: 700;
            margin-bottom: 1rem;
            font-size: 1rem;
        }

        .profile-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.75rem 0;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .profile-item:last-child {
            border-bottom: none;
        }

        .profile-label {
            font-weight: 600;
            color: rgba(255, 255, 255, 0.8);
            font-size: 0.9rem;
        }

        .profile-value {
            color: white;
            font-size: 0.85rem;
            text-align: right;
            font-weight: 600;
        }

        /* Info Items */
        .info-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem 0;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .info-item:last-child {
            border-bottom: none;
        }

        .info-label {
            font-weight: 600;
            color: rgba(255, 255, 255, 0.8);
            font-size: 0.95rem;
        }

        .info-value {
            color: white;
            font-size: 0.9rem;
            text-align: right;
            font-weight: 600;
        }

        /* Bio Text */
        .bio-text {
            background: rgba(255, 255, 255, 0.05);
            border-radius: 12px;
            padding: 1rem;
            border-left: 4px solid rgba(255, 255, 255, 0.3);
            font-style: italic;
            line-height: 1.6;
            color: rgba(255, 255, 255, 0.9);
        }
        
        /* Timeline */
        .timeline {
            position: relative;
            padding-left: 2rem;
        }
        
        .timeline::before {
            content: '';
            position: absolute;
            left: 0.75rem;
            top: 0;
            bottom: 0;
            width: 2px;
            background: rgba(255, 255, 255, 0.2);
        }
        
        .timeline-item {
            position: relative;
            margin-bottom: 1.5rem;
        }
        
        .timeline-marker {
            position: absolute;
            left: -2rem;
            top: 0.25rem;
            width: 12px;
            height: 12px;
            border-radius: 50%;
            border: 3px solid rgba(255, 255, 255, 0.1);
            box-shadow: 0 0 0 2px rgba(255, 255, 255, 0.2);
        }
        
        .timeline-content h6 {
            color: white;
            font-weight: 600;
            margin-bottom: 0.25rem;
        }
        
        .timeline-content small {
            color: rgba(255, 255, 255, 0.6);
            font-size: 0.8rem;
        }
        
        /* Stats List */
        .stats-list {
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
        }
        
        .stat-item {
            display: flex;
            align-items: center;
            padding: 0.75rem;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 12px;
            border-left: 4px solid transparent;
            transition: all 0.3s ease;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .stat-item:hover {
            background: rgba(255, 255, 255, 0.08);
            transform: translateX(5px);
        }
        
        .stat-icon {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1rem;
            margin-right: 1rem;
            flex-shrink: 0;
        }
        
        .stat-content {
            flex: 1;
        }
        
        .stat-value {
            font-size: 1.1rem;
            font-weight: 700;
            color: white;
            line-height: 1.2;
        }
        
        .stat-label {
            font-size: 0.8rem;
            color: rgba(255, 255, 255, 0.7);
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        /* Action Buttons */
        .action-btn {
            border-radius: 10px;
            padding: 0.75rem 1.5rem;
            font-weight: 600;
            transition: all 0.3s ease;
            border: none;
        }

        .action-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.3);
        }

        .action-buttons .action-btn {
            border-radius: 8px;
            padding: 0.75rem 1rem;
            font-weight: 600;
            font-size: 0.9rem;
            transition: all 0.3s ease;
            border: none;
        }

        .action-buttons .action-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.3);
        }

        /* Breadcrumb */
        .breadcrumb {
            background: rgba(255, 255, 255, 0.1);
            border-radius: 10px;
            padding: 0.75rem 1rem;
        }

        .breadcrumb-item a {
            color: rgba(255, 255, 255, 0.8);
            text-decoration: none;
        }

        .breadcrumb-item.active {
            color: white;
            font-weight: 600;
        }

        /* Rating Stars */
        .rating-stars {
            color: #ffc107;
            font-size: 1.1rem;
        }

        /* Alert Styles */
        .alert {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            color: white;
            border-radius: 15px;
        }

        .alert-danger {
            background: rgba(220, 53, 69, 0.1);
            border-color: rgba(220, 53, 69, 0.3);
            color: #ff6b6b;
        }

        /* Recent Activity Section Fixes */
        .timeline-marker.bg-primary {
            background: rgba(0, 123, 255, 0.8) !important;
            border-color: rgba(0, 123, 255, 0.3) !important;
        }

        .timeline-marker.bg-info {
            background: rgba(23, 162, 184, 0.8) !important;
            border-color: rgba(23, 162, 184, 0.3) !important;
        }

        .timeline-marker.bg-success {
            background: rgba(40, 167, 69, 0.8) !important;
            border-color: rgba(40, 167, 69, 0.3) !important;
        }

        /* Enhanced Timeline Styling */
        .timeline::before {
            background: linear-gradient(180deg, rgba(255, 255, 255, 0.3) 0%, rgba(255, 255, 255, 0.1) 50%, rgba(255, 255, 255, 0.3) 100%);
            width: 3px;
            border-radius: 2px;
        }

        .timeline-item {
            margin-bottom: 2rem;
            padding-left: 1rem;
        }

        .timeline-marker {
            width: 16px;
            height: 16px;
            border: 3px solid rgba(255, 255, 255, 0.1);
            box-shadow: 0 0 0 3px rgba(255, 255, 255, 0.1), 0 4px 12px rgba(0, 0, 0, 0.3);
            left: -2.5rem;
            top: 0.2rem;
        }

        .timeline-content {
            background: rgba(255, 255, 255, 0.03);
            border-radius: 12px;
            padding: 1rem 1.5rem;
            border: 1px solid rgba(255, 255, 255, 0.1);
            transition: all 0.3s ease;
        }

        .timeline-content:hover {
            background: rgba(255, 255, 255, 0.06);
            border-color: rgba(255, 255, 255, 0.2);
            transform: translateX(5px);
        }

        .timeline-content h6 {
            color: white;
            font-weight: 700;
            margin-bottom: 0.5rem;
            font-size: 1rem;
        }

        .timeline-content small {
            color: rgba(255, 255, 255, 0.7);
            font-size: 0.85rem;
            font-weight: 500;
        }

        /* Enhanced Profile Sections */
        .profile-section {
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.15);
            border-radius: 20px;
            padding: 2rem;
            margin-bottom: 1.5rem;
            transition: all 0.3s ease;
        }

        .profile-section:hover {
            background: rgba(255, 255, 255, 0.12);
            border-color: rgba(255, 255, 255, 0.25);
            transform: translateY(-2px);
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.3);
        }

        .profile-section h6 {
            color: white;
            font-weight: 800;
            margin-bottom: 1.5rem;
            font-size: 1.1rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .profile-section h6 i {
            color: rgba(255, 255, 255, 0.8);
            margin-right: 0.75rem;
        }

        /* Enhanced Bio Text */
        .bio-text {
            background: rgba(255, 255, 255, 0.08);
            border-radius: 15px;
            padding: 1.5rem;
            border-left: 5px solid rgba(255, 255, 255, 0.4);
            font-style: italic;
            line-height: 1.7;
            color: rgba(255, 255, 255, 0.95);
            font-size: 1rem;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.2);
        }

        /* Enhanced Info Items */
        .info-item {
            background: rgba(255, 255, 255, 0.03);
            border-radius: 10px;
            padding: 1rem 1.5rem;
            margin-bottom: 0.75rem;
            border: 1px solid rgba(255, 255, 255, 0.08);
            transition: all 0.3s ease;
        }

        .info-item:hover {
            background: rgba(255, 255, 255, 0.06);
            border-color: rgba(255, 255, 255, 0.15);
            transform: translateX(5px);
        }

        .info-item:last-child {
            margin-bottom: 0;
        }

        .info-label {
            font-weight: 700;
            color: rgba(255, 255, 255, 0.9);
            font-size: 1rem;
        }

        .info-value {
            color: white;
            font-size: 1rem;
            text-align: right;
            font-weight: 600;
        }

        /* Enhanced Profile Items */
        .profile-item {
            background: rgba(255, 255, 255, 0.03);
            border-radius: 8px;
            padding: 1rem 1.25rem;
            margin-bottom: 0.75rem;
            border: 1px solid rgba(255, 255, 255, 0.08);
            transition: all 0.3s ease;
        }

        .profile-item:hover {
            background: rgba(255, 255, 255, 0.06);
            border-color: rgba(255, 255, 255, 0.15);
            transform: translateX(5px);
        }

        .profile-item:last-child {
            margin-bottom: 0;
        }

        .profile-label {
            font-weight: 700;
            color: rgba(255, 255, 255, 0.9);
            font-size: 0.95rem;
        }

        .profile-value {
            color: white;
            font-size: 0.95rem;
            text-align: right;
            font-weight: 600;
        }

        /* Enhanced Stats List */
        .stat-item {
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.15);
            border-radius: 15px;
            padding: 1rem;
            margin-bottom: 1rem;
            transition: all 0.3s ease;
        }

        .stat-item:hover {
            background: rgba(255, 255, 255, 0.12);
            border-color: rgba(255, 255, 255, 0.25);
            transform: translateX(8px) translateY(-2px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.3);
        }

        .stat-item:last-child {
            margin-bottom: 0;
        }

        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.2rem;
            margin-right: 1.25rem;
            flex-shrink: 0;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.3);
        }

        .stat-value {
            font-size: 1.25rem;
            font-weight: 800;
            color: white;
            line-height: 1.2;
        }

        .stat-label {
            font-size: 0.85rem;
            color: rgba(255, 255, 255, 0.8);
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        /* Enhanced User Management Actions Section */
        .user-management-section {
            background: rgba(255, 255, 255, 0.08);
            border-radius: 25px;
            padding: 2rem;
            margin-bottom: 2rem;
            border: 1px solid rgba(255, 255, 255, 0.15);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.3);
            position: relative;
            overflow: hidden;
        }

        /* Main Content Layout Adjustments */
        .user-management-section .action-buttons .row {
            margin: 0 -0.5rem;
        }

        .user-management-section .action-buttons .col-md-6 {
            padding: 0 0.5rem;
        }

        .user-management-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.1) 0%, rgba(255, 255, 255, 0.05) 100%);
            z-index: -1;
        }

        .user-management-section .card-header {
            background: transparent !important;
            border: none !important;
            padding: 0 0 1.5rem 0;
            margin-bottom: 1.5rem;
        }

        .user-management-section .card-header h5 {
            color: white !important;
            font-weight: 800 !important;
            font-size: 1.4rem !important;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.3);
            margin: 0;
            display: flex;
            align-items: center;
        }

        .user-management-section .card-header h5 i {
            color: rgba(255, 255, 255, 0.9) !important;
            margin-right: 0.75rem;
            font-size: 1.2rem;
        }

        .user-management-section .card-body {
            background: transparent !important;
            padding: 0;
        }

        /* Enhanced Action Buttons */
        .action-buttons {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }

        .action-buttons .action-btn {
            border-radius: 15px;
            padding: 1rem 1.5rem;
            font-weight: 700;
            font-size: 1rem;
            transition: all 0.3s ease;
            border: none;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            position: relative;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 50px;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.2);
        }

        .action-buttons .action-btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: left 0.5s ease;
        }

        .action-buttons .action-btn:hover::before {
            left: 100%;
        }
        
        .action-buttons .action-btn:hover {
            transform: translateY(-5px) scale(1.02);
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.4);
        }

        .action-buttons .action-btn:active {
            transform: translateY(-2px) scale(0.98);
        }

        .action-buttons .action-btn i {
            font-size: 1.1rem;
            margin-right: 0.75rem;
            transition: all 0.3s ease;
        }

        .action-buttons .action-btn:hover i {
            transform: scale(1.2);
        }

        /* Specific Button Styles */
        .action-buttons .btn-success {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
            border: 2px solid rgba(255, 255, 255, 0.2);
        }

        .action-buttons .btn-success:hover {
            background: linear-gradient(135deg, #218838 0%, #1ea085 100%);
            border-color: rgba(255, 255, 255, 0.3);
        }
        
        .action-buttons .btn-warning {
            background: linear-gradient(135deg, #ffc107 0%, #ff8f00 100%);
            color: white;
            border: 2px solid rgba(255, 255, 255, 0.2);
        }

        .action-buttons .btn-warning:hover {
            background: linear-gradient(135deg, #e0a800 0%, #e67e00 100%);
            border-color: rgba(255, 255, 255, 0.3);
        }
        
        .action-buttons .btn-info {
            background: linear-gradient(135deg, #17a2b8 0%, #138496 100%);
            color: white;
            border: 2px solid rgba(255, 255, 255, 0.2);
        }

        .action-buttons .btn-info:hover {
            background: linear-gradient(135deg, #138496 0%, #0f6674 100%);
            border-color: rgba(255, 255, 255, 0.3);
        }
        
        .action-buttons .btn-danger {
            background: linear-gradient(135deg, #dc3545 0%, #c82333 100%);
            color: white;
            border: 2px solid rgba(255, 255, 255, 0.2);
        }

        .action-buttons .btn-danger:hover {
            background: linear-gradient(135deg, #c82333 0%, #bd2130 100%);
            border-color: rgba(255, 255, 255, 0.3);
        }
        
        .action-buttons .btn-outline-danger {
            background: transparent;
            border: 2px solid #dc3545;
            color: #dc3545;
            position: relative;
            overflow: hidden;
        }

        .action-buttons .btn-outline-danger::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 0;
            height: 100%;
            background: linear-gradient(135deg, #dc3545 0%, #c82333 100%);
            transition: width 0.3s ease;
            z-index: -1;
        }

        .action-buttons .btn-outline-danger:hover::before {
            width: 100%;
        }
        
        .action-buttons .btn-outline-danger:hover {
            color: white;
            border-color: #dc3545;
        }

        /* Action Button Grid Layout */
        .action-buttons .row {
            margin: 0;
        }

        .action-buttons .col-6,
        .action-buttons .col-12 {
            padding: 0.5rem;
        }

        /* Action Button Descriptions */
        .action-description {
            font-size: 0.85rem;
            color: rgba(255, 255, 255, 0.7);
            font-weight: 500;
            margin-top: 0.5rem;
            text-align: center;
            font-style: italic;
        }

        /* Enhanced Button Groups */
        .action-group {
            background: rgba(255, 255, 255, 0.05);
            border-radius: 15px;
            padding: 1rem;
            margin-bottom: 1rem;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .action-group-title {
            color: rgba(255, 255, 255, 0.8);
            font-weight: 600;
            font-size: 0.9rem;
            margin-bottom: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            text-align: center;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .action-buttons .action-btn {
                padding: 0.875rem 1.25rem;
                font-size: 0.9rem;
            }
            
            .user-management-section {
                padding: 1.5rem;
            }
        }

        /* Enhanced Table Styling */
        .table-responsive {
            background: rgba(255, 255, 255, 0.05);
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.3);
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .table thead th {
            background: rgba(255, 255, 255, 0.15);
            border: none;
            font-weight: 800;
            color: white;
            padding: 1.25rem;
            text-transform: uppercase;
            font-size: 0.9rem;
            letter-spacing: 0.5px;
        }

        .table tbody tr {
            background: rgba(255, 255, 255, 0.03);
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
            transition: all 0.3s ease;
        }

        .table tbody tr:hover {
            background: rgba(255, 255, 255, 0.08);
            transform: scale(1.01);
        }

        .table tbody tr:nth-child(even) {
            background: rgba(255, 255, 255, 0.05);
        }

        .table tbody td {
            padding: 1.25rem;
            vertical-align: middle;
            border-top: 1px solid rgba(255, 255, 255, 0.08);
            font-size: 0.95rem;
            color: rgba(255, 255, 255, 0.95);
        }

        /* Enhanced Subject Badge */
        .subject-badge {
            background: rgba(255, 255, 255, 0.15);
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
            margin: 0.25rem;
            display: inline-block;
            border: 1px solid rgba(255, 255, 255, 0.25);
            transition: all 0.3s ease;
        }

        .subject-badge:hover {
            background: rgba(255, 255, 255, 0.25);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.3);
        }

        /* Enhanced Text Visibility */
        body {
            color: white !important;
        }

        /* Main Content Text */
        .dashboard-container {
            color: white !important;
        }

        .dashboard-container * {
            color: inherit;
        }

        /* Card Headers */
        .content-card-modern .card-header h5 {
            color: white !important;
            font-weight: 800 !important;
            font-size: 1.3rem !important;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.3);
        }

        .content-card-modern .card-header h5 i {
            color: rgba(255, 255, 255, 0.9) !important;
            margin-right: 0.75rem;
        }

        /* User Overview Text */
        .user-avatar {
            color: white !important;
            font-weight: 800 !important;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.5);
        }

        /* User Name */
        h2 {
            color: white !important;
            font-weight: 800 !important;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.3);
        }

        /* Email Text */
        .text-muted {
            color: rgba(255, 255, 255, 0.9) !important;
            font-weight: 600 !important;
            font-size: 1.1rem !important;
        }

        .text-muted i {
            color: rgba(255, 255, 255, 0.8) !important;
            margin-right: 0.5rem;
        }

        /* Badge Text */
        .badge {
            color: white !important;
            font-weight: 700 !important;
            text-shadow: 0 1px 2px rgba(0, 0, 0, 0.3);
        }

        /* Small Text */
        small {
            color: rgba(255, 255, 255, 0.8) !important;
            font-weight: 600 !important;
        }

        small i {
            color: rgba(255, 255, 255, 0.7) !important;
            margin-right: 0.25rem;
        }

        /* Tutor Profile Section */
        .tutor-type-badge {
            color: white !important;
            font-weight: 700 !important;
            text-shadow: 0 1px 2px rgba(0, 0, 0, 0.3);
        }

        .tutor-type-badge i {
            color: white !important;
            margin-right: 0.5rem;
        }

        /* Employee ID */
        h6 {
            color: white !important;
            font-weight: 800 !important;
            text-shadow: 0 1px 2px rgba(0, 0, 0, 0.3);
        }

        /* Rate Display */
        .rate-display h4 {
            color: white !important;
            font-weight: 800 !important;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.3);
        }

        .rate-display small {
            color: rgba(255, 255, 255, 0.9) !important;
            font-weight: 600 !important;
        }

        .rate-display i {
            color: white !important;
        }

        /* Experience Display */
        .experience-display h4 {
            color: white !important;
            font-weight: 800 !important;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.3);
        }

        .experience-display i {
            color: rgba(255, 255, 255, 0.9) !important;
        }

        /* Bio Section */
        .bio-section h6 {
            color: white !important;
            font-weight: 800 !important;
            text-shadow: 0 1px 2px rgba(0, 0, 0, 0.3);
        }

        .bio-section h6 i {
            color: rgba(255, 255, 255, 0.8) !important;
            margin-right: 0.5rem;
        }

        .bio-section p {
            color: rgba(255, 255, 255, 0.95) !important;
            font-weight: 500 !important;
            line-height: 1.6 !important;
        }

        /* Subjects Section */
        .subjects-section h6 {
            color: white !important;
            font-weight: 800 !important;
            text-shadow: 0 1px 2px rgba(0, 0, 0, 0.3);
        }

        .subjects-section h6 i {
            color: rgba(255, 255, 255, 0.8) !important;
            margin-right: 0.5rem;
        }

        /* Performance Metrics */
        .performance-section h6 {
            color: white !important;
            font-weight: 800 !important;
            text-shadow: 0 1px 2px rgba(0, 0, 0, 0.3);
        }

        .performance-section h6 i {
            color: rgba(255, 255, 255, 0.8) !important;
            margin-right: 0.5rem;
        }

        /* Metric Cards */
        .metric-card h5 {
            color: white !important;
            font-weight: 800 !important;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.3);
        }

        .metric-card small {
            color: rgba(255, 255, 255, 0.8) !important;
            font-weight: 600 !important;
        }

        .metric-card i {
            color: rgba(255, 255, 255, 0.9) !important;
        }

        /* Status Section */
        .status-section h6 {
            color: white !important;
            font-weight: 800 !important;
            text-shadow: 0 1px 2px rgba(0, 0, 0, 0.3);
        }

        .status-section h6 i {
            color: rgba(255, 255, 255, 0.8) !important;
            margin-right: 0.5rem;
        }

        .status-card h6 {
            color: white !important;
            font-weight: 800 !important;
            text-shadow: 0 1px 2px rgba(0, 0, 0, 0.3);
        }

        .status-card i {
            color: rgba(255, 255, 255, 0.9) !important;
        }

        /* Student Profile */
        .profile-section h6 {
            color: white !important;
            font-weight: 800 !important;
            text-shadow: 0 1px 2px rgba(0, 0, 0, 0.3);
        }

        .profile-section h6 i {
            color: rgba(255, 255, 255, 0.8) !important;
            margin-right: 0.75rem;
        }

        /* Profile Items */
        .profile-label {
            color: white !important;
            font-weight: 700 !important;
        }

        .profile-value {
            color: white !important;
            font-weight: 700 !important;
        }

        .profile-value i {
            color: rgba(255, 255, 255, 0.8) !important;
            margin-right: 0.25rem;
        }

        /* Bio Text */
        .bio-text {
            color: rgba(255, 255, 255, 0.95) !important;
            font-weight: 500 !important;
        }

        /* Table Text */
        .table tbody td {
            color: white !important;
            font-weight: 600 !important;
        }

        .table tbody td strong {
            color: white !important;
            font-weight: 800 !important;
        }

        .table tbody td i {
            color: rgba(255, 255, 255, 0.8) !important;
            margin-right: 0.25rem;
        }

        /* Additional Information */
        .info-section h6 {
            color: white !important;
            font-weight: 800 !important;
            text-shadow: 0 1px 2px rgba(0, 0, 0, 0.3);
        }

        .info-section h6 i {
            color: rgba(255, 255, 255, 0.8) !important;
            margin-right: 0.5rem;
        }

        /* Quick Stats */
        .stat-content .stat-value {
            color: white !important;
            font-weight: 800 !important;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.3);
        }

        .stat-content .stat-label {
            color: rgba(255, 255, 255, 0.9) !important;
            font-weight: 600 !important;
        }

        /* User Management Actions */
        .action-buttons .action-btn {
            color: white !important;
            font-weight: 700 !important;
            text-shadow: 0 1px 2px rgba(0, 0, 0, 0.3);
        }

        .action-buttons .action-btn i {
            color: white !important;
            margin-right: 0.5rem;
        }

        /* Timeline Content */
        .timeline-content h6 {
            color: white !important;
            font-weight: 800 !important;
            text-shadow: 0 1px 2px rgba(0, 0, 0, 0.3);
        }

        .timeline-content small {
            color: rgba(255, 255, 255, 0.9) !important;
            font-weight: 600 !important;
        }

        /* Breadcrumb */
        .breadcrumb-item a {
            color: rgba(255, 255, 255, 0.9) !important;
            font-weight: 600 !important;
        }

        .breadcrumb-item.active {
            color: white !important;
            font-weight: 700 !important;
        }

        .breadcrumb-item i {
            color: rgba(255, 255, 255, 0.8) !important;
            margin-right: 0.25rem;
        }

        /* Alert Text */
        .alert {
            color: white !important;
        }

        .alert i {
            color: rgba(255, 255, 255, 0.9) !important;
            margin-right: 0.5rem;
        }

        /* Rating Stars */
        .rating-stars {
            color: #ffc107 !important;
            text-shadow: 0 1px 2px rgba(0, 0, 0, 0.3);
        }

        /* Override any remaining low contrast text */
        * {
            color: inherit !important;
        }

        /* Ensure all text has proper contrast */
        .container-fluid,
        .dashboard-container,
        .content-card-modern,
        .profile-section,
        .info-item,
        .profile-item,
        .stat-item,
        .timeline-content {
            color: white !important;
        }

        /* Force visibility for all text elements */
        p, span, div, h1, h2, h3, h4, h5, h6, a, button, label, small {
            color: white !important;
        }

        /* Specific overrides for muted text */
        .text-muted,
        .text-secondary,
        .text-light {
            color: rgba(255, 255, 255, 0.8) !important;
            font-weight: 600 !important;
        }

        /* Mobile Navigation */
        @media (max-width: 768px) {
            .navbar-nav {
                padding: 0.5rem 0;
            }
            
            .nav-link-modern {
                margin: 0.25rem 0;
            }
            
            .dashboard-welcome-modern {
                padding: 1.5rem;
            }
            
            .welcome-title-modern {
                font-size: 2rem;
            }
            
            .content-card-modern .card-body {
                padding: 1.5rem;
            }
        }
    </style>
</head>
<body class="landing-body">
    <!-- Animated Background -->
    <div class="landing-background"></div>
    <div class="grid-overlay"></div>

    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-modern fixed-top">
        <div class="container-fluid">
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
                    <li class="nav-item">
                        <a class="nav-link-modern" href="dashboard.php">
                            <i class="fas fa-tachometer-alt me-1"></i>Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link-modern active" href="users.php">
                            <i class="fas fa-users me-1"></i>Users
                        </a>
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
                        <a class="nav-link-modern" href="reports.php">
                            <i class="fas fa-chart-bar me-1"></i>Reports
                        </a>
                    </li>
                </ul>
                
                <ul class="navbar-nav">
                    <li class="nav-item dropdown">
                        <a class="nav-link-modern dropdown-toggle" href="#" id="profileDropdown" role="button" data-bs-toggle="dropdown">
                            <i class="fas fa-user-circle me-1"></i>
                            <?php echo htmlspecialchars($_SESSION['user_name']); ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="help_support.php"><i class="fas fa-question-circle me-2"></i>Help & Support</a></li>
                            <li><a class="dropdown-item" href="settings.php"><i class="fas fa-cog me-2"></i>Settings</a></li>
                            <li><hr class="dropdown-divider"></li>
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
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <nav aria-label="breadcrumb">
                            <ol class="breadcrumb">
                                <li class="breadcrumb-item"><a href="dashboard.php"><i class="fas fa-tachometer-alt me-1"></i>Dashboard</a></li>
                                <li class="breadcrumb-item"><a href="users.php"><i class="fas fa-users me-1"></i>Users</a></li>
                                <li class="breadcrumb-item active"><i class="fas fa-user me-1"></i>User Details</li>
                            </ol>
                        </nav>
                    <h1 class="welcome-title-modern mb-3">
                            <i class="fas fa-user me-3"></i>User Details
                        </h1>
                    <p class="welcome-subtitle-modern mb-0">
                            View and manage detailed information about this user account
                        </p>
                    </div>
                    <div>
                    <a href="users.php" class="btn-modern-dashboard">
                            <i class="fas fa-arrow-left me-2"></i>Back to Users
                        </a>
                </div>
            </div>
        </div>

        <?php if ($user): ?>
                <!-- User Overview Section -->
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="content-card-modern">
                            <div class="card-body">
                                <div class="row align-items-center">
                                    <div class="col-md-3 text-center">
                                        <div class="user-avatar" style="width: 100px; height: 100px; font-size: 2.5rem; margin: 0 auto 1rem;">
                                            <?php echo strtoupper(substr($user['first_name'], 0, 1) . substr($user['last_name'], 0, 1)); ?>
                        </div>
                                </div>
                                    <div class="col-md-6">
                                        <h2 class="mb-2" style="color: #2c3e50; font-weight: 700; font-size: 1.8rem;">
                                            <?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?>
                                        </h2>
                                        <p class="text-muted mb-3" style="font-size: 1.1rem;">
                                            <i class="fas fa-envelope me-2"></i><?php echo htmlspecialchars($user['email']); ?>
                                        </p>
                                        <div class="d-flex flex-wrap gap-2">
                                            <span class="badge bg-<?php echo $user['role'] === 'admin' ? 'danger' : ($user['role'] === 'tutor' ? 'success' : 'info'); ?>" style="font-size: 0.9rem; padding: 0.6rem 1.2rem;">
                                                <i class="fas fa-<?php echo $user['role'] === 'admin' ? 'crown' : ($user['role'] === 'tutor' ? 'chalkboard-teacher' : 'user-graduate'); ?> me-1"></i>
                                    <?php echo ucfirst($user['role']); ?>
                                </span>
                                            <span class="badge bg-<?php echo $user['is_active'] ? 'success' : 'secondary'; ?>" style="font-size: 0.9rem; padding: 0.6rem 1.2rem;">
                                                <i class="fas fa-<?php echo $user['is_active'] ? 'check-circle' : 'ban'; ?> me-1"></i>
                                                <?php echo $user['is_active'] ? 'Active' : 'Inactive'; ?>
                                            </span>
                                            <span class="badge bg-<?php echo $user['is_verified'] ? 'success' : 'warning'; ?>" style="font-size: 0.9rem; padding: 0.6rem 1.2rem;">
                                                <i class="fas fa-<?php echo $user['is_verified'] ? 'check-circle' : 'clock'; ?> me-1"></i>
                                                <?php echo $user['is_verified'] ? 'Verified' : 'Pending'; ?>
                                            </span>
                            </div>
                            </div>
                                    <div class="col-md-3 text-end">
                                        <div class="d-flex flex-column gap-2">
                                            <small class="text-muted">
                                                <i class="fas fa-calendar-plus me-1"></i>
                                                Joined: <?php echo formatDate($user['created_at']); ?>
                                            </small>
                                            <small class="text-muted">
                                                <i class="fas fa-clock me-1"></i>
                                                Updated: <?php echo formatDate($user['updated_at']); ?>
                                            </small>
                            <?php if ($user['phone']): ?>
                                            <small class="text-muted">
                                                <i class="fas fa-phone me-1"></i>
                                                <?php echo htmlspecialchars($user['phone']); ?>
                                            </small>
                            <?php endif; ?>
                                </div>
                            </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Main Content Row -->
                <div class="row">
                <!-- Profile Details -->
                <div class="col-lg-8 mb-4">
                    <?php if ($user['role'] === 'tutor' && $user['user_id']): ?>
                        <!-- Tutor Profile - Enhanced -->
                        <div class="content-card-modern mb-4">
                            <div class="card-header" style="background: linear-gradient(135deg, #28a745 0%, #20c997 100%); color: white;">
                                <h5 class="mb-0">
                                    <i class="fas fa-chalkboard-teacher me-2"></i>Tutor Profile
                                </h5>
                            </div>
                            <div class="card-body">
                                <!-- Professional Summary -->
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <div class="d-flex align-items-center mb-2">
                                            <div class="me-3">
                                                <div class="tutor-type-badge" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 0.4rem 0.8rem; border-radius: 15px; font-weight: 600; font-size: 0.9rem;">
                                                    <i class="fas fa-<?php echo $user['is_peer_tutor'] ? 'user-graduate' : 'chalkboard-teacher'; ?> me-1"></i>
                                                    <?php echo $user['is_peer_tutor'] ? 'Peer Tutor' : 'Faculty'; ?>
                                                </div>
                                    </div>
                                            <div>
                                                <h6 class="mb-1" style="color: #2c3e50; font-weight: 700; font-size: 0.95rem;">Employee ID</h6>
                                                <span style="color: #667eea; font-weight: 600; font-size: 1rem;"><?php echo htmlspecialchars($user['employee_id'] ?? 'N/A'); ?></span>
                                    </div>
                                </div>
                                
                                        <?php if ($user['bio']): ?>
                                        <div class="bio-section" style="background: #f8f9fa; border-radius: 8px; padding: 1rem; border-left: 3px solid #28a745;">
                                            <h6 class="mb-2" style="color: #2c3e50; font-weight: 700; font-size: 0.9rem;">
                                                <i class="fas fa-quote-left me-1"></i>Professional Summary
                                            </h6>
                                            <p class="mb-0" style="font-style: italic; line-height: 1.5; color: #495057; font-size: 0.9rem;">
                                                "<?php echo htmlspecialchars($user['bio']); ?>"
                                            </p>
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <div class="col-md-6">
                                        <div class="row">
                                            <div class="col-6">
                                                <div class="rate-display" style="background: linear-gradient(135deg, #28a745 0%, #20c997 100%); color: white; padding: 1.2rem; border-radius: 10px; text-align: center;">
                                                    <i class="fas fa-dollar-sign fa-2x mb-2"></i>
                                                    <h4 class="mb-1" style="font-weight: 700; font-size: 1.3rem;">₱<?php echo number_format($user['hourly_rate'] ?? 0, 2); ?></h4>
                                                    <small style="font-size: 0.8rem;">Per Hour</small>
                                                </div>
                                            </div>
                                            <div class="col-6">
                                                <div class="experience-display" style="background: #f8f9fa; padding: 1.2rem; border-radius: 10px; text-align: center;">
                                                    <i class="fas fa-calendar-alt fa-2x mb-2" style="color: #667eea;"></i>
                                                    <h4 class="mb-1" style="color: #2c3e50; font-weight: 700; font-size: 1.3rem;"><?php echo $user['experience_years'] ?? 0; ?></h4>
                                                    <small class="text-muted" style="font-size: 0.8rem;">Years Experience</small>
                                    </div>
                                </div>
                                    </div>
                                    </div>
                                </div>
                                
                                <!-- Teaching Subjects -->
                                <?php if ($user['subjects']): ?>
                                <div class="subjects-section mb-3">
                                    <h6 class="mb-2" style="color: #2c3e50; font-weight: 700; font-size: 0.95rem;">
                                        <i class="fas fa-book me-1"></i>Teaching Specializations
                                    </h6>
                                    <div class="d-flex flex-wrap gap-2">
                                        <?php foreach (explode(',', $user['subjects']) as $subject): ?>
                                        <span class="subject-badge" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 0.4rem 0.8rem; border-radius: 15px; font-weight: 600; font-size: 0.85rem;">
                                            <i class="fas fa-graduation-cap me-1"></i>
                                            <?php echo htmlspecialchars(trim($subject)); ?>
                                        </span>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                                <?php endif; ?>
                                
                                <!-- Performance Metrics -->
                                <div class="performance-section mb-3">
                                    <h6 class="mb-2" style="color: #2c3e50; font-weight: 700; font-size: 0.95rem;">
                                        <i class="fas fa-chart-line me-1"></i>Performance Metrics
                                    </h6>
                                <div class="row">
                                        <div class="col-md-4 mb-2">
                                            <div class="metric-card" style="background: #f8f9fa; padding: 1rem; border-radius: 8px; text-align: center; border-left: 3px solid #ffc107;">
                                                <i class="fas fa-star fa-lg mb-1" style="color: #ffc107;"></i>
                                                <h5 class="mb-1" style="color: #2c3e50; font-weight: 700; font-size: 1.1rem;">
                                                    <?php echo $user['rating'] ? number_format($user['rating'], 1) : 'N/A'; ?>
                                                </h5>
                                                <small class="text-muted" style="font-size: 0.8rem;">Average Rating</small>
                                        <?php if ($user['rating']): ?>
                                                <div class="rating-stars mt-1" style="font-size: 0.8rem;">
                                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                                        <i class="fas fa-star <?php echo $i <= $user['rating'] ? 'text-warning' : 'text-muted'; ?>"></i>
                                            <?php endfor; ?>
                                                </div>
                                        <?php endif; ?>
                                            </div>
                                        </div>
                                        
                                        <div class="col-md-4 mb-2">
                                            <div class="metric-card" style="background: #f8f9fa; padding: 1rem; border-radius: 8px; text-align: center; border-left: 3px solid #28a745;">
                                                <i class="fas fa-calendar-check fa-lg mb-1" style="color: #28a745;"></i>
                                                <h5 class="mb-1" style="color: #2c3e50; font-weight: 700; font-size: 1.1rem;"><?php echo $user['total_sessions'] ?? 0; ?></h5>
                                                <small class="text-muted" style="font-size: 0.8rem;">Total Sessions</small>
                                            </div>
                                        </div>
                                        
                                        <div class="col-md-4 mb-2">
                                            <div class="metric-card" style="background: #f8f9fa; padding: 1rem; border-radius: 8px; text-align: center; border-left: 3px solid #667eea;">
                                                <i class="fas fa-clock fa-lg mb-1" style="color: #667eea;"></i>
                                                <h5 class="mb-1" style="color: #2c3e50; font-weight: 700; font-size: 1.1rem;">
                                                    <?php echo ($user['total_sessions'] ?? 0) * 2; ?>+
                                                </h5>
                                                <small class="text-muted" style="font-size: 0.8rem;">Hours Taught</small>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Status & Verification -->
                                <div class="status-section">
                                    <h6 class="mb-2" style="color: #2c3e50; font-weight: 700; font-size: 0.95rem;">
                                        <i class="fas fa-shield-alt me-1"></i>Account Status & Verification
                                    </h6>
                                    <div class="row">
                                        <div class="col-md-6 mb-2">
                                            <div class="status-card" style="background: #f8f9fa; padding: 1rem; border-radius: 8px;">
                                                <div class="d-flex align-items-center">
                                                    <div class="me-3">
                                                        <i class="fas fa-<?php echo $user['verification_status'] === 'approved' ? 'check-circle' : ($user['verification_status'] === 'pending' ? 'clock' : 'times-circle'); ?> fa-lg" style="color: <?php echo $user['verification_status'] === 'approved' ? '#28a745' : ($user['verification_status'] === 'pending' ? '#ffc107' : '#dc3545'); ?>;"></i>
                                                    </div>
                                                    <div>
                                                        <h6 class="mb-1" style="color: #2c3e50; font-weight: 700; font-size: 0.9rem;">Verification Status</h6>
                                                        <span class="badge bg-<?php echo $user['verification_status'] === 'approved' ? 'success' : ($user['verification_status'] === 'pending' ? 'warning' : 'danger'); ?>" style="font-size: 0.8rem; padding: 0.4rem 0.8rem;">
                                                            <?php echo ucfirst($user['verification_status'] ?? 'pending'); ?>
                                                        </span>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <div class="col-md-6 mb-2">
                                            <div class="status-card" style="background: #f8f9fa; padding: 1rem; border-radius: 8px;">
                                                <div class="d-flex align-items-center">
                                                    <div class="me-3">
                                                        <i class="fas fa-<?php echo $user['is_available'] ? 'check-circle' : 'ban'; ?> fa-lg" style="color: <?php echo $user['is_available'] ? '#28a745' : '#6c757d'; ?>;"></i>
                                                    </div>
                                                    <div>
                                                        <h6 class="mb-1" style="color: #2c3e50; font-weight: 700; font-size: 0.9rem;">Availability</h6>
                                                        <span class="badge bg-<?php echo $user['is_available'] ? 'success' : 'secondary'; ?>" style="font-size: 0.8rem; padding: 0.4rem 0.8rem;">
                                                            <?php echo $user['is_available'] ? 'Available' : 'Unavailable'; ?>
                                                        </span>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php elseif ($user['role'] === 'student' && $user['user_id']): ?>
                        <!-- Student Profile -->
                        <div class="content-card-modern mb-4">
                            <div class="card-header">
                                <h5 class="mb-0">
                                    <i class="fas fa-user-graduate me-2"></i>Student Profile
                                </h5>
                            </div>
                            <div class="card-body">
                                <div class="profile-section">
                                    <h6><i class="fas fa-id-card me-2"></i>Academic Information</h6>
                                    <div class="profile-item">
                                        <div class="profile-label">Student ID</div>
                                        <div class="profile-value" style="font-weight: 700; color: #667eea;">
                                        <?php echo htmlspecialchars($user['student_id'] ?? 'N/A'); ?>
                                        </div>
                                    </div>
                                    <div class="profile-item">
                                        <div class="profile-label">Year Level</div>
                                        <div class="profile-value">
                                            <i class="fas fa-graduation-cap me-1" style="color: #667eea;"></i>
                                        <?php echo htmlspecialchars($user['year_level'] ?? 'N/A'); ?>
                                    </div>
                                </div>
                                    <div class="profile-item">
                                        <div class="profile-label">Course Program</div>
                                        <div class="profile-value">
                                            <i class="fas fa-book me-1" style="color: #667eea;"></i>
                                        <?php echo htmlspecialchars($user['course'] ?? 'N/A'); ?>
                                        </div>
                                    </div>
                                </div>
                                
                                <?php if ($user['bio']): ?>
                                <div class="profile-section">
                                    <h6><i class="fas fa-user-circle me-2"></i>Biography</h6>
                                    <div class="bio-text">
                                        <?php echo htmlspecialchars($user['bio']); ?>
                                    </div>
                                </div>
                                <?php endif; ?>
                                
                                <?php if ($user['learning_goals']): ?>
                                <div class="profile-section">
                                    <h6><i class="fas fa-target me-2"></i>Learning Goals</h6>
                                    <div class="bio-text" style="border-left-color: #28a745;">
                                        <?php echo htmlspecialchars($user['learning_goals']); ?>
                                    </div>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Recent Sessions -->
                    <?php if (!empty($sessions)): ?>
                        <div class="content-card-modern">
                            <div class="card-header">
                                <h5 class="mb-0">
                                    <i class="fas fa-calendar-alt me-2"></i>Recent Sessions
                                </h5>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table">
                                        <thead>
                                            <tr>
                                                <th><i class="fas fa-book me-1"></i>Session Title</th>
                                                <th><i class="fas fa-graduation-cap me-1"></i>Subject</th>
                                                <th><i class="fas fa-calendar me-1"></i>Date</th>
                                                <th><i class="fas fa-info-circle me-1"></i>Status</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($sessions as $session): ?>
                                                <tr>
                                                    <td style="font-weight: 600; color: #2c3e50;">
                                                        <?php echo htmlspecialchars($session['title']); ?>
                                                    </td>
                                                    <td>
                                                        <span class="subject-badge" style="font-size: 0.75rem; padding: 0.3rem 0.6rem;">
                                                            <?php echo htmlspecialchars($session['subject_name']); ?>
                                                        </span>
                                                    </td>
                                                    <td style="color: #495057; font-size: 0.9rem;">
                                                        <i class="fas fa-calendar me-1" style="color: #667eea;"></i>
                                                        <?php echo formatDate($session['scheduled_date']); ?>
                                                    </td>
                                                    <td>
                                                        <span class="badge bg-<?php echo $session['status'] === 'completed' ? 'success' : ($session['status'] === 'confirmed' ? 'primary' : ($session['status'] === 'cancelled' ? 'danger' : 'warning')); ?>" style="font-size: 0.8rem; padding: 0.4rem 0.8rem;">
                                                            <i class="fas fa-<?php echo $session['status'] === 'completed' ? 'check-circle' : ($session['status'] === 'confirmed' ? 'calendar-check' : ($session['status'] === 'cancelled' ? 'times-circle' : 'clock')); ?> me-1"></i>
                                                            <?php echo ucfirst($session['status']); ?>
                                                        </span>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if ($user['role'] !== 'student' && $user['role'] !== 'admin'): ?>
                    <!-- Additional User Information -->
                    <div class="user-card">
                        <div class="card-header">
                            <h5 class="mb-0">
                                <i class="fas fa-info-circle me-2"></i>Additional Information
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="info-section">
                                        <h6 class="mb-3" style="color: #2c3e50; font-weight: 700;">
                                            <i class="fas fa-user-cog me-2"></i>Account Details
                                        </h6>
                                        <div class="info-item">
                                            <span class="info-label">User ID:</span>
                                            <span class="info-value">#<?php echo $user['id']; ?></span>
                                        </div>
                                        <div class="info-item">
                                            <span class="info-label">Registration Date:</span>
                                            <span class="info-value"><?php echo formatDate($user['created_at']); ?></span>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="info-section">
                                        <h6 class="mb-3" style="color: #2c3e50; font-weight: 700;">
                                            <i class="fas fa-chart-bar me-2"></i>Activity Summary
                                        </h6>
                                        <div class="info-item">
                                            <span class="info-label">Total Sessions:</span>
                                            <span class="info-value"><?php echo $user['total_sessions'] ?? 0; ?></span>
                                        </div>
                                        <div class="info-item">
                                            <span class="info-label">Average Rating:</span>
                                            <span class="info-value"><?php echo $user['rating'] ? number_format($user['rating'], 1) . '/5.0' : 'N/A'; ?></span>
                                        </div>
                                        <div class="info-item">
                                            <span class="info-label">Hours Taught:</span>
                                            <span class="info-value"><?php echo ($user['total_sessions'] ?? 0) * 2; ?>+ hours</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>

                     <!-- User Management Actions -->
                     <div class="content-card-modern user-management-section mb-4">
                         <div class="card-header">
                             <h5>
                                 <i class="fas fa-cogs"></i>User Management Actions
                             </h5>
                         </div>
                         <div class="card-body">
                             <div class="action-buttons">
                                 <!-- Account Management Group -->
                                 <div class="action-group">
                                     <div class="action-group-title">Account Management</div>
                                     <div class="row">
                                         <div class="col-md-6 mb-3">
                                             <button class="btn btn-<?php echo $user['is_active'] ? 'warning' : 'success'; ?> action-btn w-100" 
                                             onclick="toggleUserStatus(<?php echo $user['id']; ?>, <?php echo $user['is_active'] ? 'false' : 'true'; ?>)">
                                                 <i class="fas fa-<?php echo $user['is_active'] ? 'ban' : 'check'; ?>"></i>
                                                 <?php echo $user['is_active'] ? 'Deactivate' : 'Activate'; ?>
                                             </button>
                                             <div class="action-description">
                                                 <?php echo $user['is_active'] ? 'Disable user access' : 'Enable user access'; ?>
                                             </div>
                                         </div>
                                         <div class="col-md-6 mb-3">
                                             <a href="mailto:<?php echo htmlspecialchars($user['email']); ?>" class="btn btn-info action-btn w-100">
                                                 <i class="fas fa-envelope"></i>Send Email
                                             </a>
                                             <div class="action-description">
                                                 Contact user directly
                                             </div>
                                         </div>
                                     </div>
                                 </div>
                             
                                 <?php if ($user['role'] === 'tutor' && $user['verification_status'] === 'pending'): ?>
                                 <!-- Verification Group -->
                                 <div class="action-group">
                                     <div class="action-group-title">Tutor Verification</div>
                                     <div class="row">
                                         <div class="col-md-6 mb-3">
                                             <button class="btn btn-success action-btn w-100" onclick="verifyTutor(<?php echo $user['id']; ?>, 'verified')">
                                                 <i class="fas fa-check"></i>Verify Tutor
                                             </button>
                                             <div class="action-description">
                                                 Approve tutor application
                                             </div>
                                         </div>
                                         <div class="col-md-6 mb-3">
                                             <button class="btn btn-danger action-btn w-100" onclick="verifyTutor(<?php echo $user['id']; ?>, 'rejected')">
                                                 <i class="fas fa-times"></i>Reject Tutor
                                             </button>
                                             <div class="action-description">
                                                 Decline tutor application
                                             </div>
                                         </div>
                                     </div>
                                 </div>
                                 <?php endif; ?>
                                 
                                 <?php if ($user['role'] !== 'admin'): ?>
                                 <!-- Danger Zone Group -->
                                 <div class="action-group">
                                     <div class="action-group-title">Danger Zone</div>
                                     <div class="row">
                                         <div class="col-md-6 mb-3">
                                             <button class="btn btn-outline-danger action-btn w-100" onclick="deleteUser(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?>')">
                                                 <i class="fas fa-trash"></i>Delete User Account
                                             </button>
                                             <div class="action-description">
                                                 Permanently remove user and all data
                                             </div>
                                         </div>
                                     </div>
                                 </div>
                                 <?php endif; ?>
                             </div>
                         </div>
                     </div>
                </div>

                    <!-- Sidebar -->
                    <div class="col-lg-4 mb-4">
                        <!-- Quick Stats -->
                         <div class="content-card-modern mb-4">
                            <div class="card-header">
                                <h5 class="mb-0">
                                    <i class="fas fa-chart-line me-2"></i>Quick Stats
                                </h5>
                            </div>
                            <div class="card-body">
                                <!-- Stats List -->
                                <div class="stats-list">
                                    <!-- Sessions -->
                                    <div class="stat-item">
                                        <div class="stat-icon" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                                            <i class="fas fa-calendar-check"></i>
                                        </div>
                                        <div class="stat-content">
                                            <div class="stat-value"><?php echo $user['total_sessions'] ?? 0; ?></div>
                                            <div class="stat-label">Sessions</div>
                                        </div>
                                    </div>
                                    
                                    <!-- Rating -->
                                    <div class="stat-item">
                                        <div class="stat-icon" style="background: linear-gradient(135deg, #28a745 0%, #20c997 100%);">
                                            <i class="fas fa-star"></i>
                                        </div>
                                        <div class="stat-content">
                                            <div class="stat-value"><?php echo $user['rating'] ? number_format($user['rating'], 1) : 'N/A'; ?></div>
                                            <div class="stat-label">Rating</div>
                                        </div>
                                    </div>
                                    
                                    <?php if ($user['role'] === 'tutor'): ?>
                                    <!-- Hourly Rate -->
                                    <div class="stat-item">
                                        <div class="stat-icon" style="background: linear-gradient(135deg, #ff6b6b 0%, #ee5a24 100%);">
                                            <i class="fas fa-dollar-sign"></i>
                                        </div>
                                        <div class="stat-content">
                                            <div class="stat-value">₱<?php echo number_format($user['hourly_rate'] ?? 0, 2); ?></div>
                                            <div class="stat-label">Per Hour</div>
                                        </div>
                                    </div>
                                    <?php endif; ?>
                                    
                                    <!-- Hours Taught -->
                                    <div class="stat-item">
                                        <div class="stat-icon" style="background: linear-gradient(135deg, #2196f3 0%, #1976d2 100%);">
                                            <i class="fas fa-clock"></i>
                                        </div>
                                        <div class="stat-content">
                                            <div class="stat-value"><?php echo ($user['total_sessions'] ?? 0) * 2; ?>+</div>
                                            <div class="stat-label">Hours</div>
                                        </div>
                                    </div>
                                    
                                    <!-- Status -->
                                    <div class="stat-item">
                                        <div class="stat-icon" style="background: linear-gradient(135deg, <?php echo $user['is_available'] ? '#4caf50 0%, #2e7d32 100%' : '#9e9e9e 0%, #616161 100%'; ?>);">
                                            <i class="fas fa-<?php echo $user['is_available'] ? 'check-circle' : 'ban'; ?>"></i>
                                        </div>
                                        <div class="stat-content">
                                            <div class="stat-value"><?php echo $user['is_available'] ? 'Active' : 'Offline'; ?></div>
                                            <div class="stat-label">Status</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Recent Activity -->
                         <div class="content-card-modern mb-4">
                            <div class="card-header">
                                <h5 class="mb-0">
                                    <i class="fas fa-history me-2"></i>Recent Activity
                                </h5>
                            </div>
                            <div class="card-body">
                                <div class="timeline">
                                    <div class="timeline-item">
                                        <div class="timeline-marker bg-primary"></div>
                                        <div class="timeline-content">
                                            <h6 class="mb-1">Account Created</h6>
                                            <small class="text-muted"><?php echo formatDate($user['created_at']); ?></small>
                                        </div>
                                    </div>
                                    
                                    <?php if ($user['updated_at'] !== $user['created_at']): ?>
                                    <div class="timeline-item">
                                        <div class="timeline-marker bg-info"></div>
                                        <div class="timeline-content">
                                            <h6 class="mb-1">Profile Updated</h6>
                                            <small class="text-muted"><?php echo formatDate($user['updated_at']); ?></small>
                                        </div>
                                    </div>
                                    <?php endif; ?>
                                    
                                    <?php if ($user['is_verified']): ?>
                                    <div class="timeline-item">
                                        <div class="timeline-marker bg-success"></div>
                                        <div class="timeline-content">
                                            <h6 class="mb-1">Account Verified</h6>
                                            <small class="text-muted">Recently verified</small>
                                        </div>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                    </div>
            </div>

        <?php else: ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-triangle me-2"></i>
                User not found or unable to load user details.
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/main.js"></script>
    <script src="../assets/js/chat-polling.js"></script>
    <script>
        function toggleUserStatus(userId, newStatus) {
            const action = newStatus ? 'activate' : 'deactivate';
            if (confirm(`Are you sure you want to ${action} this user?`)) {
                fetch('api/toggle_user_status.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        user_id: userId,
                        is_active: newStatus
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showAlert(data.message, 'success');
                        location.reload();
                    } else {
                        showAlert(data.message || 'Failed to update user status', 'danger');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showAlert('An error occurred. Please try again.', 'danger');
                });
            }
        }

        function verifyTutor(userId, status) {
            const action = status === 'verified' ? 'verify' : 'reject';
            if (confirm(`Are you sure you want to ${action} this tutor?`)) {
                fetch('api/verify_tutor.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        user_id: userId,
                        status: status
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showAlert(data.message, 'success');
                        location.reload();
                    } else {
                        showAlert(data.message || 'Failed to verify tutor', 'danger');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showAlert('An error occurred. Please try again.', 'danger');
                });
            }
        }

        function deleteUser(userId, userName) {
            if (confirm(`Are you sure you want to delete user "${userName}"? This action cannot be undone and will permanently remove all their data.`)) {
                fetch('api/bulk_delete_users.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        user_ids: [userId]
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showAlert(data.message, 'success');
                        // Redirect back to users list after successful deletion
                        setTimeout(() => {
                            window.location.href = 'users.php';
                        }, 1500);
                    } else {
                        showAlert(data.error || 'Failed to delete user', 'danger');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showAlert('An error occurred. Please try again.', 'danger');
                });
            }
        }
    </script>
</body>
</html>
