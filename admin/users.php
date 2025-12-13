<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

// Check if user is logged in and is an admin
if (!isLoggedIn() || !hasRole('admin')) {
    redirect('../login.php');
}

$user_id = $_SESSION['user_id'];

// Get filter parameters
$role_filter = $_GET['role'] ?? '';
$status_filter = $_GET['status'] ?? '';
$search_query = $_GET['search'] ?? '';
$verification_filter = $_GET['verification'] ?? '';



// Build query
$sql = "
    SELECT u.*, 
           tp.verification_status, tp.is_available, tp.credential_file, tp.credential_verified,
           sp.student_id, sp.year_level, sp.course
    FROM users u
    LEFT JOIN tutor_profiles tp ON u.id = tp.user_id
    LEFT JOIN student_profiles sp ON u.id = sp.user_id
    WHERE 1=1
";

$params = [];

if ($role_filter) {
    $sql .= " AND u.role = ?";
    $params[] = $role_filter;
}

if ($status_filter) {
    if ($status_filter === 'active') {
        $sql .= " AND u.is_active = ?";
        $params[] = 1;
    } elseif ($status_filter === 'inactive') {
        $sql .= " AND u.is_active = ?";
        $params[] = 0;
    }
}

if ($search_query) {
    $sql .= " AND (u.first_name LIKE ? OR u.last_name LIKE ? OR u.email LIKE ?)";
    $search_term = "%$search_query%";
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
}

if ($verification_filter && $role_filter === 'tutor') {
    $sql .= " AND tp.verification_status = ?";
    $params[] = $verification_filter;
}

$sql .= " ORDER BY u.created_at DESC";


try {
    $db = new Database();
    $conn = $db->getConnection();
    
    error_log("DEBUG: Filter values - role: '$role_filter', status: '$status_filter', search: '$search_query', verification: '$verification_filter'");
    error_log("DEBUG: SQL Query: " . $sql);
    error_log("DEBUG: Params: " . json_encode($params));
    
    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    error_log("DEBUG: Results count: " . count($users));
    
} catch (Exception $e) {
    $error = 'Unable to load users: ' . $e->getMessage();
    $users = [];
    error_log("Filter Error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Management - CTU Tutoring Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
    <style>
        /* Modern Dashboard Styles */
        body, .landing-body {
            background: linear-gradient(135deg, #1a1a1a 0%, #2d2d2d 100%);
            min-height: 100vh;
            font-family: 'Inter', sans-serif;
            color: white;
            margin: 0;
            padding: 0;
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
            animation: gridMove 20s linear infinite;
        }

        @keyframes gridMove {
            0% { transform: translate(0, 0); }
            100% { transform: translate(50px, 50px); }
        }

        /* Navigation */
        .navbar-modern {
            background: rgba(255, 255, 255, 0.05) !important;
            backdrop-filter: blur(20px);
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3);
        }

        .navbar-brand-modern {
            font-weight: 700;
            font-size: 1.5rem;
            color: white !important;
            text-decoration: none;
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
            font-weight: 700;
        }

        .navbar-toggler-modern {
            border: none;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 10px;
            padding: 8px 12px;
        }

        .hamburger-line {
            display: block;
            width: 25px;
            height: 3px;
            background: white;
            margin: 5px 0;
            border-radius: 2px;
            transition: 0.3s;
        }

        .nav-link-modern {
            color: rgba(255, 255, 255, 0.8) !important;
            font-weight: 600;
            padding: 0.75rem 1rem !important;
            border-radius: 8px;
            margin: 0 0.25rem;
            transition: all 0.3s ease;
            text-decoration: none;
        }

        .nav-link-modern:hover {
            color: white !important;
            background: rgba(255, 255, 255, 0.1);
            transform: translateY(-2px);
        }

        .nav-link-modern.active {
            color: white !important;
            background: rgba(255, 255, 255, 0.2);
            border: 1px solid rgba(255, 255, 255, 0.3);
            font-weight: 600;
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
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 15px;
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.4);
            margin-top: 0.5rem;
        }

        .dropdown-header {
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.1), rgba(200, 200, 200, 0.1));
            color: rgba(255, 255, 255, 0.8);
            font-weight: 600;
            padding: 0.75rem 1rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .dropdown-item {
            color: rgba(255, 255, 255, 0.8);
            padding: 0.75rem 1rem;
            transition: all 0.3s ease;
            border-radius: 8px;
            margin: 0.25rem;
        }

        .dropdown-item:hover {
            background: rgba(255, 255, 255, 0.1);
            color: white;
            transform: translateX(5px);
        }

        .dropdown-item.active {
            background: rgba(255, 255, 255, 0.2);
            color: white;
        }

        /* Main Container */
        .dashboard-container {
            padding-top: 100px;
            z-index: 1;
            position: relative;
        }

        .dashboard-welcome-modern {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 20px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.4);
        }

        .welcome-title-modern {
            background: linear-gradient(135deg, #ffffff, #cccccc, #999999);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }

        .welcome-subtitle-modern {
            color: rgba(255, 255, 255, 0.8);
            font-size: 1.1rem;
            font-weight: 400;
            margin-bottom: 0;
        }

        /* Content Cards */
        .content-card-modern {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 20px;
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.4);
            transition: all 0.3s ease;
        }

        .content-card-modern:hover {
            transform: translateY(-5px);
            box-shadow: 0 35px 70px rgba(0, 0, 0, 0.5);
            border-color: rgba(255, 255, 255, 0.3);
        }

        .content-card-modern .card-header {
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.1), rgba(200, 200, 200, 0.1));
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            color: white;
            padding: 1.5rem;
            border-radius: 20px 20px 0 0;
        }

        .content-card-modern .card-body {
            padding: 1.5rem;
            color: rgba(255, 255, 255, 0.9);
        }

        /* Stats Cards */
        .stat-card-modern {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 15px;
            padding: 1.5rem;
            text-align: center;
            transition: all 0.3s ease;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.3);
        }
        
        .stat-card-modern:hover {
            transform: translateY(-5px);
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.4);
            border-color: rgba(255, 255, 255, 0.3);
        }
        
        .stat-card-modern .icon {
            width: 60px;
            height: 60px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1rem;
            font-size: 1.5rem;
        }
        
        .stat-card-modern h3 {
            font-size: 2rem;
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

        /* Form Controls */
        .form-control, .form-select {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.2);
            color: white;
            border-radius: 10px;
            padding: 0.75rem 1rem;
            transition: all 0.3s ease;
        }

        .form-control:focus, .form-select:focus {
            background: rgba(255, 255, 255, 0.1);
            border-color: rgba(255, 255, 255, 0.5);
            color: white;
            box-shadow: 0 0 0 0.2rem rgba(255, 255, 255, 0.25);
        }

        .form-control::placeholder {
            color: rgba(255, 255, 255, 0.6);
        }

        .form-select {
            background: rgba(255, 255, 255, 0.05) !important;
            color: white !important;
        }

        .form-select option {
            background: #2d2d2d;
            color: white;
        }

        .form-select option:checked {
            background: rgba(102, 126, 234, 0.8);
            color: white;
        }

        select {
            background-color: rgba(255, 255, 255, 0.05) !important;
            color: white !important;
        }

        select > option {
            background-color: #2d2d2d !important;
            color: white !important;
        }

        select > option:checked {
            background-color: rgba(102, 126, 234, 0.8) !important;
            color: white !important;
        }

        .form-label {
            color: rgba(255, 255, 255, 0.9);
            font-weight: 600;
            margin-bottom: 0.5rem;
        }

        /* Tables */
        .table {
            color: rgba(255, 255, 255, 0.9);
            background: transparent;
        }
        
        .table thead th {
            background: rgba(255, 255, 255, 0.1);
            border: none;
            color: white;
            font-weight: 600;
            padding: 1rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .table tbody tr {
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
        }

        .table tbody tr:hover {
            background: rgba(255, 255, 255, 0.05);
        }
        
        .table tbody td {
            padding: 1rem;
            vertical-align: middle;
            color: rgba(255, 255, 255, 0.9);
        }

        /* Badges */
        .badge {
            background: rgba(102, 126, 234, 0.3) !important;
            color: white !important;
            border: 1px solid rgba(102, 126, 234, 0.5);
            font-weight: 600;
        }

        /* Alerts */
        .alert {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            color: rgba(255, 255, 255, 0.9);
            border-radius: 15px;
        }

        .alert-success {
            background: rgba(40, 167, 69, 0.2);
            border-color: rgba(40, 167, 69, 0.5);
            color: #28a745;
        }

        .alert-danger {
            background: rgba(220, 53, 69, 0.2);
            border-color: rgba(220, 53, 69, 0.5);
            color: #dc3545;
        }

        .alert-info {
            background: rgba(23, 162, 184, 0.2);
            border-color: rgba(23, 162, 184, 0.5);
            color: #17a2b8;
        }

        /* Additional Dark Theme Fixes */
        .text-muted {
            color: rgba(255, 255, 255, 0.6) !important;
        }

        .text-info {
            color: rgba(255, 255, 255, 0.8) !important;
        }

        .text-primary {
            color: rgba(255, 255, 255, 0.9) !important;
        }

        .text-secondary {
            color: rgba(255, 255, 255, 0.7) !important;
        }

        .text-success {
            color: #28a745 !important;
        }

        .text-danger {
            color: #dc3545 !important;
        }

        .text-warning {
            color: #ffc107 !important;
        }

        /* Input Group Text */
        .input-group-text {
            background: rgba(255, 255, 255, 0.1) !important;
            border: 1px solid rgba(255, 255, 255, 0.2) !important;
            color: rgba(255, 255, 255, 0.8) !important;
        }

        /* Quick Filter Buttons */
        .quick-filter-btn {
            background: rgba(255, 255, 255, 0.05) !important;
            border: 2px solid rgba(255, 255, 255, 0.2) !important;
            color: rgba(255, 255, 255, 0.8) !important;
            border-radius: 10px;
            padding: 0.6rem 1.2rem;
            margin: 0.25rem;
            transition: all 0.3s ease;
            font-weight: 500;
            font-size: 0.9rem;
            line-height: 1.3;
        }

        .quick-filter-btn:hover {
            border-color: rgba(255, 255, 255, 0.5) !important;
            color: white !important;
            background: rgba(255, 255, 255, 0.1) !important;
            transform: translateY(-2px);
        }

        .quick-filter-btn.active {
            background: rgba(255, 255, 255, 0.2) !important;
            border-color: rgba(255, 255, 255, 0.4) !important;
            color: white !important;
        }

        /* Filter Badges */
        .filter-badge {
            background: rgba(255, 255, 255, 0.1) !important;
            color: white !important;
            padding: 0.6rem 1.2rem;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
            margin: 0.25rem;
            display: inline-block;
            line-height: 1.2;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        /* User Avatar */
        .user-avatar {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.1) !important;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white !important;
            font-size: 1.5rem;
            font-weight: 700;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        /* User Info */
        .user-info h6 {
            font-weight: 700;
            color: white !important;
            margin-bottom: 0.5rem;
            font-size: 1.1rem;
            line-height: 1.3;
        }

        .user-info small {
            color: rgba(255, 255, 255, 0.8) !important;
            font-weight: 500;
            font-size: 0.9rem;
            line-height: 1.4;
        }

        /* Action Buttons */
        .action-btn {
            width: 35px;
            height: 35px;
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin: 0 2px;
            transition: all 0.3s ease;
            background: rgba(255, 255, 255, 0.1) !important;
            border: 1px solid rgba(255, 255, 255, 0.2) !important;
            color: rgba(255, 255, 255, 0.8) !important;
        }
        
        .action-btn:hover {
            transform: scale(1.1);
            background: rgba(255, 255, 255, 0.2) !important;
            border-color: rgba(255, 255, 255, 0.4) !important;
            color: white !important;
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
            color: rgba(255, 255, 255, 0.8) !important;
        }
        
        .empty-state h5 {
            font-size: 1.3rem;
            font-weight: 600;
            margin-bottom: 1rem;
            color: rgba(255, 255, 255, 0.9) !important;
        }
        
        .empty-state p {
            font-size: 1rem;
            line-height: 1.5;
            margin-bottom: 1.5rem;
            color: rgba(255, 255, 255, 0.7) !important;
        }
        
        .empty-state i {
            font-size: 4rem;
            margin-bottom: 1rem;
            opacity: 0.6;
            color: rgba(255, 255, 255, 0.6) !important;
        }

        /* Profile Details Styling */
        .profile-detail-item {
            margin-bottom: 0.4rem;
            padding: 0.3rem 0.6rem;
            background: rgba(255, 255, 255, 0.05) !important;
            border-radius: 6px;
            border-left: 3px solid rgba(255, 255, 255, 0.3);
            color: rgba(255, 255, 255, 0.9) !important;
        }

        .profile-detail-item i {
            color: rgba(255, 255, 255, 0.8) !important;
        }

        .profile-detail-item strong {
            color: white !important;
        }

        /* Override White Backgrounds */
        .container-fluid {
            background: transparent !important;
        }

        .dashboard-container {
            background: transparent !important;
        }

        .content-card-modern .card-body {
            background: rgba(255, 255, 255, 0.05) !important;
        }

        .table-responsive {
            background: rgba(255, 255, 255, 0.05) !important;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.3);
        }

        /* Table Row Styling */
        .table tbody tr {
            background: rgba(255, 255, 255, 0.02) !important;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
        }

        .table tbody tr:hover {
            background: rgba(255, 255, 255, 0.08) !important;
        }

        .table tbody tr:nth-child(even) {
            background: rgba(255, 255, 255, 0.03) !important;
        }

        /* Remove White Backgrounds from Inline Styles */
        .table tbody td {
            background: transparent !important;
        }

        /* Fix any remaining white text on dark backgrounds */
        .table tbody td div {
            color: rgba(255, 255, 255, 0.9) !important;
        }

        .table tbody td span {
            color: rgba(255, 255, 255, 0.9) !important;
        }

        /* Improve Filter Section Readability */
        .form-label {
            color: white !important;
            font-weight: 700 !important;
            font-size: 0.95rem !important;
            text-transform: uppercase !important;
            letter-spacing: 0.5px !important;
            margin-bottom: 0.75rem !important;
        }

        .form-label i {
            color: rgba(255, 255, 255, 0.9) !important;
            margin-right: 0.5rem !important;
            font-size: 1rem !important;
        }

        /* Filter Header Text */
        .card-header h5 {
            color: white !important;
            font-weight: 700 !important;
            font-size: 1.3rem !important;
        }

        .card-header h5 i {
            color: rgba(255, 255, 255, 0.9) !important;
            margin-right: 0.5rem !important;
        }

        /* Filter Count Text */
        .card-header .text-muted {
            color: rgba(255, 255, 255, 0.8) !important;
            font-weight: 600 !important;
            font-size: 1rem !important;
        }

        .card-header .text-muted i {
            color: rgba(255, 255, 255, 0.9) !important;
            margin-right: 0.25rem !important;
        }

        .card-header .text-muted small {
            color: rgba(255, 255, 255, 0.7) !important;
            font-weight: 500 !important;
        }

        /* Filter Badge Text */
        .card-header .badge {
            color: white !important;
            font-weight: 700 !important;
            font-size: 0.8rem !important;
            background: rgba(255, 255, 255, 0.2) !important;
            border: 1px solid rgba(255, 255, 255, 0.3) !important;
        }

        /* Filter Form Text */
        .filter-body {
            color: rgba(255, 255, 255, 0.9) !important;
        }

        .filter-body h6 {
            color: white !important;
            font-weight: 700 !important;
            font-size: 1rem !important;
            margin-bottom: 1rem !important;
        }

        .filter-body h6 i {
            color: rgba(255, 255, 255, 0.9) !important;
            margin-right: 0.5rem !important;
        }

        /* Active Filters Text */
        .filter-body .text-muted {
            color: rgba(255, 255, 255, 0.8) !important;
            font-weight: 600 !important;
        }

        /* Filter Badge Text in Body */
        .filter-body .filter-badge {
            color: white !important;
            font-weight: 700 !important;
            background: rgba(255, 255, 255, 0.15) !important;
            border: 1px solid rgba(255, 255, 255, 0.3) !important;
        }

        .filter-body .filter-badge i {
            color: rgba(255, 255, 255, 0.9) !important;
            margin-right: 0.25rem !important;
        }

        /* Button Text */
        .btn-primary {
            color: white !important;
            font-weight: 600 !important;
        }

        .btn-outline-secondary {
            color: rgba(255, 255, 255, 0.8) !important;
            border-color: rgba(255, 255, 255, 0.3) !important;
            font-weight: 600 !important;
        }

        .btn-outline-secondary:hover {
            color: white !important;
            background: rgba(255, 255, 255, 0.1) !important;
            border-color: rgba(255, 255, 255, 0.5) !important;
        }

        .btn-outline-info {
            color: rgba(255, 255, 255, 0.8) !important;
            border-color: rgba(255, 255, 255, 0.3) !important;
            font-weight: 600 !important;
        }

        .btn-outline-info:hover {
            color: white !important;
            background: rgba(255, 255, 255, 0.1) !important;
            border-color: rgba(255, 255, 255, 0.5) !important;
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
                background: rgba(255, 255, 255, 0.1);
                border: 1px solid rgba(255, 255, 255, 0.2);
                margin: 0.5rem 0;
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
                    <li class="nav-item dropdown">
                        <a class="nav-link-modern dropdown-toggle active" href="#" id="usersDropdown" role="button" data-bs-toggle="dropdown">
                            <i class="fas fa-users me-1"></i>Users
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item active" href="users.php"><i class="fas fa-users me-2"></i>Manage Users</a></li>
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
                    <h1 class="welcome-title-modern mb-3">
                            <i class="fas fa-users me-3"></i>User Management
                        </h1>
                    <p class="welcome-subtitle-modern mb-0">
                            Manage all users in the tutoring platform with advanced filtering and search capabilities
                        </p>
                    </div>
                    <div class="col-md-4 text-md-end">
                        <!-- Buttons removed as requested -->
                    </div>
                </div>
                
                <!-- Quick Stats Overview -->
            <div class="row mt-4">
                        <div class="col-md-3">
                    <div class="stat-card-modern">
                        <div class="icon">
                            <i class="fas fa-users"></i>
                        </div>
                        <h3><?php echo count($users); ?></h3>
                        <p>Total Users</p>
                            </div>
                        </div>
                        <div class="col-md-3">
                    <div class="stat-card-modern">
                        <div class="icon">
                            <i class="fas fa-user-graduate"></i>
                        </div>
                        <h3><?php echo count(array_filter($users, fn($u) => $u['role'] === 'student')); ?></h3>
                        <p>Students</p>
                            </div>
                        </div>
                        <div class="col-md-3">
                    <div class="stat-card-modern">
                        <div class="icon">
                            <i class="fas fa-chalkboard-teacher"></i>
                        </div>
                        <h3><?php echo count(array_filter($users, fn($u) => $u['role'] === 'tutor')); ?></h3>
                        <p>Tutors</p>
                            </div>
                        </div>
                        <div class="col-md-3">
                    <div class="stat-card-modern">
                        <div class="icon">
                            <i class="fas fa-check-circle"></i>
                            </div>
                        <h3><?php echo count(array_filter($users, fn($u) => $u['is_active'])); ?></h3>
                        <p>Active Users</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="p-4">
            <?php if (isset($error)): ?>
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            <?php echo htmlspecialchars($error); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Quick Filter Buttons -->
            <div class="row mb-4">
                <div class="col-12">
                    <div class="d-flex flex-wrap gap-2">
                        <button type="button" class="quick-filter-btn <?php echo $role_filter === 'tutor' && $verification_filter === 'pending' ? 'active' : ''; ?>" onclick="applyQuickFilter('pending_tutors')">
                            <i class="fas fa-clock me-1"></i>Pending Tutors
                        </button>
                        <button type="button" class="quick-filter-btn <?php echo $status_filter === 'active' ? 'active' : ''; ?>" onclick="applyQuickFilter('active_users')">
                            <i class="fas fa-check-circle me-1"></i>Active Users
                        </button>
                        <button type="button" class="quick-filter-btn <?php echo $status_filter === 'inactive' ? 'active' : ''; ?>" onclick="applyQuickFilter('inactive_users')">
                            <i class="fas fa-ban me-1"></i>Inactive Users
                        </button>
                        <button type="button" class="quick-filter-btn" onclick="applyQuickFilter('recent_registrations')">
                            <i class="fas fa-user-plus me-1"></i>Recent Registrations
                        </button>
                        <button type="button" class="quick-filter-btn" onclick="clearAllFilters()">
                            <i class="fas fa-times me-1"></i>Clear All
                        </button>
                    </div>
                </div>
            </div>

            <!-- Advanced Filters -->
            <div class="content-card-modern">
                <div class="card-header">
                    <div class="d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">
                            <i class="fas fa-filter me-2"></i>Advanced Filters
                            <?php if ($role_filter || $status_filter || $search_query || $verification_filter): ?>
                                <span class="badge bg-primary ms-2">Active</span>
                            <?php endif; ?>
                        </h5>
                        <div class="d-flex align-items-center gap-3">
                            <span class="text-muted" id="filterCount">
                                <i class="fas fa-users me-1"></i><?php echo count($users); ?> user(s) found
                                <?php if ($role_filter || $status_filter || $search_query || $verification_filter): ?>
                                    <small class="text-info">(Filtered)</small>
                                <?php endif; ?>
                            </span>
                            <button class="btn btn-sm btn-outline-secondary" type="button" data-bs-toggle="collapse" data-bs-target="#filterCollapse">
                                <i class="fas fa-chevron-down"></i>
                            </button>
                        </div>
                    </div>
                </div>
                <div class="collapse show" id="filterCollapse">
                    <div class="filter-body">
                        <form method="GET" action="users.php" class="row g-3" id="filterForm">
                            <div class="col-md-3">
                                <label for="search" class="form-label fw-bold">
                                    <i class="fas fa-search me-1"></i>Search Users
                                </label>
                                <div class="input-group">
                                    <span class="input-group-text">
                                        <i class="fas fa-search"></i>
                                    </span>
                                    <input type="text" class="form-control" id="search" name="search" 
                                           value="<?php echo htmlspecialchars($search_query); ?>" 
                                           placeholder="Name, email, or ID..."
                                           autocomplete="off">
                                    <?php if ($search_query): ?>
                                        <button type="button" class="btn btn-outline-secondary" onclick="clearSearch()" title="Clear search">
                                            <i class="fas fa-times"></i>
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="col-md-2">
                                <label for="role" class="form-label fw-bold">
                                    <i class="fas fa-user-tag me-1"></i>User Role
                                </label>
                                <select class="form-select" id="role" name="role" onchange="updateVerificationOptions()">
                                    <option value="">All Roles</option>
                                    <option value="student" <?php echo $role_filter === 'student' ? 'selected' : ''; ?>>Student</option>
                                    <option value="tutor" <?php echo $role_filter === 'tutor' ? 'selected' : ''; ?>>Tutor</option>
                                    <option value="admin" <?php echo $role_filter === 'admin' ? 'selected' : ''; ?>>Admin</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label for="status" class="form-label fw-bold">
                                    <i class="fas fa-toggle-on me-1"></i>Account Status
                                </label>
                                <select class="form-select" id="status" name="status">
                                    <option value="">All Statuses</option>
                                    <option value="active" <?php echo $status_filter === 'active' ? 'selected' : ''; ?>>Active</option>
                                    <option value="inactive" <?php echo $status_filter === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label for="verification" class="form-label fw-bold">
                                    <i class="fas fa-shield-alt me-1"></i>Verification
                                    <small class="text-warning" style="font-size: 0.75rem;" title="Only applies to tutors">
                                        <i class="fas fa-info-circle"></i>
                                    </small>
                                </label>
                                <select class="form-select" id="verification" name="verification">
                                    <option value="">All</option>
                                    <option value="pending" <?php echo $verification_filter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                    <option value="approved" <?php echo $verification_filter === 'approved' ? 'selected' : ''; ?>>Approved</option>
                                    <option value="rejected" <?php echo $verification_filter === 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-bold">&nbsp;</label>
                                <div class="d-grid gap-2">
                                    <button type="submit" class="btn btn-primary" id="applyFilters">
                                        <i class="fas fa-filter me-1"></i>Apply Filters
                                    </button>
                                    <div class="btn-group" role="group">
                                        <a href="users.php" class="btn btn-outline-secondary">
                                            <i class="fas fa-times me-1"></i>Clear All
                                        </a>
                                        <button type="button" class="btn btn-outline-info" onclick="saveFilterPreset()" title="Save current filters">
                                            <i class="fas fa-save"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </form>
                            
                        
                        <?php if ($role_filter || $status_filter || $search_query || $verification_filter): ?>
                            <div class="mt-4 pt-3 border-top">
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <h6 class="text-muted mb-0 fw-bold">
                                        <i class="fas fa-filter me-2"></i>Active Filters:
                                    </h6>
                                    <div class="btn-group btn-group-sm">
                                        <button type="button" class="btn btn-outline-primary" onclick="exportFilteredUsers()" title="Export filtered results">
                                            <i class="fas fa-download me-1"></i>Export Results
                                        </button>
                                        <button type="button" class="btn btn-outline-info" onclick="copyFilterUrl()" title="Copy filter URL">
                                            <i class="fas fa-copy me-1"></i>Copy URL
                                        </button>
                                    </div>
                                </div>
                                <div class="d-flex flex-wrap gap-2">
                                    <?php if ($search_query): ?>
                                        <span class="filter-badge">
                                            <i class="fas fa-search me-1"></i>Search: "<?php echo htmlspecialchars($search_query); ?>"
                                            <button type="button" class="btn-close btn-close-white ms-2" onclick="clearSearch()" style="font-size: 0.7em;"></button>
                                        </span>
                                    <?php endif; ?>
                                    <?php if ($role_filter): 
                                        $role_names = ['student' => 'Student', 'tutor' => 'Tutor', 'admin' => 'Admin'];
                                        $role_display = $role_names[$role_filter] ?? ucfirst($role_filter);
                                    ?>
                                        <span class="filter-badge">
                                            <i class="fas fa-user-tag me-1"></i>Role: <?php echo $role_display; ?>
                                            <button type="button" class="btn-close btn-close-white ms-2" onclick="clearFilter('role')" style="font-size: 0.7em;"></button>
                                        </span>
                                    <?php endif; ?>
                                    <?php if ($status_filter): ?>
                                        <span class="filter-badge">
                                            <i class="fas fa-toggle-on me-1"></i>Status: <?php echo ucfirst($status_filter); ?>
                                            <button type="button" class="btn-close btn-close-white ms-2" onclick="clearFilter('status')" style="font-size: 0.7em;"></button>
                                        </span>
                                    <?php endif; ?>
                                    <?php if ($verification_filter): ?>
                                        <span class="filter-badge">
                                            <i class="fas fa-shield-alt me-1"></i>Verification: <?php echo ucfirst($verification_filter); ?>
                                            <button type="button" class="btn-close btn-close-white ms-2" onclick="clearFilter('verification')" style="font-size: 0.7em;"></button>
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>


            <!-- Users List -->
            <div class="content-card-modern">
                <div class="card-header">
                    <div class="d-flex justify-content-between align-items-center">
                        <h5 class="mb-0 fw-bold" style="font-size: 1.2rem;">
                            <i class="fas fa-users me-2"></i>Users List
                        </h5>
                        <div class="d-flex align-items-center gap-3">
                            <span class="badge bg-primary" style="font-size: 0.9rem; padding: 0.6rem 1rem;">
                                <i class="fas fa-users me-1"></i><?php echo count($users); ?> found
                            </span>
                            
                        </div>
                    </div>
                </div>  
                <div class="card-body p-0">
                    <?php if (empty($users)): ?>
                        <div class="empty-state">
                            <i class="fas fa-users"></i>
                            <h5 class="text-muted">No users found</h5>
                            <p class="text-muted">
                                <?php if ($role_filter || $status_filter || $search_query || $verification_filter): ?>
                                    No users match your current filters.
                                    <br><small class="text-info">Try adjusting your search criteria or <a href="users.php" class="text-primary">clear all filters</a>.</small>
                                <?php else: ?>
                                    No users have been registered yet.
                                <?php endif; ?>
                            </p>
                            <?php if ($role_filter || $status_filter || $search_query || $verification_filter): ?>
                                <div class="mt-3">
                                    <a href="users.php" class="btn btn-outline-primary">
                                        <i class="fas fa-times me-1"></i>Clear All Filters
                                    </a>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr style="background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);">
                                        <th style="font-size: 0.9rem; font-weight: 700; color: #2c3e50; padding: 1.2rem 1rem; border: none;">
                                            <i class="fas fa-user me-1"></i>User Information
                                        </th>
                                        <th style="font-size: 0.9rem; font-weight: 700; color: #2c3e50; padding: 1.2rem 1rem; border: none;">
                                            <i class="fas fa-user-tag me-1"></i>Role & Status
                                        </th>
                                        <th style="font-size: 0.9rem; font-weight: 700; color: #2c3e50; padding: 1.2rem 1rem; border: none;">
                                            <i class="fas fa-shield-alt me-1"></i>Verification
                                        </th>
                                        <th style="font-size: 0.9rem; font-weight: 700; color: #2c3e50; padding: 1.2rem 1rem; border: none;">
                                            <i class="fas fa-certificate me-1"></i>Credentials
                                        </th>
                                        <th style="font-size: 0.9rem; font-weight: 700; color: #2c3e50; padding: 1.2rem 1rem; border: none;">
                                            <i class="fas fa-info-circle me-1"></i>Profile Details
                                        </th>
                                        <th style="font-size: 0.9rem; font-weight: 700; color: #2c3e50; padding: 1.2rem 1rem; border: none;">
                                            <i class="fas fa-calendar me-1"></i>Joined Date
                                        </th>
                                        <th style="font-size: 0.9rem; font-weight: 700; color: #2c3e50; padding: 1.2rem 1rem; border: none;">
                                            <i class="fas fa-cogs me-1"></i>Actions
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($users as $user): ?>
                                        <tr>
                                            <td style="padding: 1.2rem 1rem;">
                                                <div class="d-flex align-items-center">
                                                    <div class="user-avatar me-3" style="width: 50px; height: 50px; font-size: 1.2rem;">
                                                        <?php echo strtoupper(substr($user['first_name'], 0, 1) . substr($user['last_name'], 0, 1)); ?>
                                                    </div>
                                                    <div class="user-info">
                                                        <h6 class="mb-1" style="font-size: 1rem; font-weight: 700; color: #2c3e50; line-height: 1.3;">
                                                            <?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?>
                                                        </h6>
                                                        <div style="font-size: 0.85rem; color: #6c757d; font-weight: 500; line-height: 1.4;">
                                                            <i class="fas fa-envelope me-1"></i><?php echo htmlspecialchars($user['email']); ?>
                                                        </div>
                                                        <div style="font-size: 0.8rem; color: #adb5bd; margin-top: 0.25rem;">
                                                            <i class="fas fa-id-badge me-1"></i>ID: <?php echo $user['id']; ?>
                                                        </div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td style="padding: 1.2rem 1rem;">
                                                <div class="d-flex flex-column gap-2">
                                                    <div class="d-flex align-items-center">
                                                        <span class="badge bg-<?php echo $user['role'] === 'admin' ? 'danger' : ($user['role'] === 'tutor' ? 'success' : 'info'); ?>" style="font-size: 0.8rem; padding: 0.5rem 0.8rem;">
                                                            <i class="fas fa-<?php echo $user['role'] === 'admin' ? 'crown' : ($user['role'] === 'tutor' ? 'chalkboard-teacher' : 'user-graduate'); ?> me-1"></i>
                                                            <strong><?php echo ucfirst($user['role'] ?? 'user'); ?></strong>
                                                        </span>
                                                    </div>
                                                    <div class="d-flex align-items-center">
                                                        <span class="badge bg-<?php echo $user['is_active'] ? 'success' : 'secondary'; ?>" style="font-size: 0.8rem; padding: 0.5rem 0.8rem;">
                                                            <i class="fas fa-<?php echo $user['is_active'] ? 'check-circle' : 'ban'; ?> me-1"></i>
                                                            <strong><?php echo $user['is_active'] ? 'Active' : 'Inactive'; ?></strong>
                                                        </span>
                                                    </div>
                                                </div>
                                            </td>
                                            <td style="padding: 1.2rem 1rem;">
                                                <?php if ($user['role'] === 'tutor'): ?>
                                                    <div class="d-flex justify-content-center">
                                                        <span class="badge bg-<?php echo $user['verification_status'] === 'approved' ? 'success' : ($user['verification_status'] === 'pending' ? 'warning' : 'danger'); ?>" style="font-size: 0.8rem; padding: 0.6rem 1rem;">
                                                            <i class="fas fa-<?php echo $user['verification_status'] === 'approved' ? 'check-circle' : ($user['verification_status'] === 'pending' ? 'clock' : 'times-circle'); ?> me-1"></i>
                                                            <strong><?php echo ucfirst($user['verification_status'] ?? 'pending'); ?></strong>
                                                        </span>
                                                    </div>
                                                <?php else: ?>
                                                    <div class="d-flex justify-content-center">
                                                        <span style="color: #adb5bd; font-size: 0.85rem; font-weight: 500;">
                                                            <i class="fas fa-minus me-1"></i>N/A
                                                        </span>
                                                    </div>
                                                <?php endif; ?>
                                            </td>
                                            <td style="padding: 1.2rem 1rem;">
                                                <?php if ($user['role'] === 'tutor'): ?>
                                                    <?php if ($user['credential_file']): ?>
                                                        <div class="d-flex flex-column align-items-center gap-2">
                                                            <button class="btn btn-outline-primary btn-sm" onclick="viewCredential('<?php echo htmlspecialchars($user['credential_file']); ?>')" style="font-size: 0.75rem; padding: 0.4rem 0.8rem;">
                                                                <i class="fas fa-eye me-1"></i>View Credential
                                                            </button>
                                                            <span class="badge bg-<?php echo $user['credential_verified'] ? 'success' : 'warning'; ?>" style="font-size: 0.7rem; padding: 0.3rem 0.6rem;">
                                                                <i class="fas fa-<?php echo $user['credential_verified'] ? 'check' : 'clock'; ?> me-1"></i>
                                                                <?php echo $user['credential_verified'] ? 'Verified' : 'Pending'; ?>
                                                            </span>
                                                        </div>
                                                    <?php else: ?>
                                                        <div class="d-flex justify-content-center">
                                                            <span style="color: #dc3545; font-size: 0.8rem; font-weight: 500;">
                                                                <i class="fas fa-exclamation-triangle me-1"></i>No Credential
                                                            </span>
                                                        </div>
                                                    <?php endif; ?>
                                                <?php else: ?>
                                                    <div class="d-flex justify-content-center">
                                                        <span style="color: #adb5bd; font-size: 0.85rem; font-weight: 500;">
                                                            <i class="fas fa-minus me-1"></i>N/A
                                                        </span>
                                                    </div>
                                                <?php endif; ?>
                                            </td>
                                            <td style="padding: 1.2rem 1rem;">
                                                <?php if ($user['role'] === 'student'): ?>
                                                    <div style="font-size: 0.85rem; color: #495057; line-height: 1.6;">
                                                        <?php if ($user['student_id']): ?>
                                                            <div class="profile-detail-item">
                                                                <i class="fas fa-id-card me-1"></i><strong>ID:</strong> <?php echo htmlspecialchars($user['student_id']); ?>
                                                            </div>
                                                        <?php endif; ?>
                                                        <?php if ($user['year_level']): ?>
                                                            <div class="profile-detail-item">
                                                                <i class="fas fa-graduation-cap me-1"></i><strong>Level:</strong> <?php echo htmlspecialchars($user['year_level']); ?>
                                                            </div>
                                                        <?php endif; ?>
                                                        <?php if ($user['course']): ?>
                                                            <div class="profile-detail-item">
                                                                <i class="fas fa-book me-1"></i><strong>Course:</strong> <?php echo htmlspecialchars($user['course']); ?>
                                                            </div>
                                                        <?php endif; ?>
                                                    </div>
                                                <?php elseif ($user['role'] === 'tutor'): ?>
                                                    <div style="font-size: 0.85rem; line-height: 1.6;">
                                                        <div class="profile-detail-item">
                                                            <i class="fas fa-<?php echo $user['is_available'] ? 'check-circle text-success' : 'times-circle text-danger'; ?> me-1"></i>
                                                            <strong>Status:</strong> <?php echo $user['is_available'] ? 'Available' : 'Unavailable'; ?>
                                                        </div>
                                                        <div class="profile-detail-item">
                                                            <i class="fas fa-dollar-sign me-1 text-warning"></i><strong>Rate:</strong> ₱<?php echo number_format($user['hourly_rate'] ?? 0, 2); ?>/hr
                                                        </div>
                                                    </div>
                                                <?php else: ?>
                                                    <div class="profile-detail-item" style="text-align: center;">
                                                        <span class="text-danger" style="font-weight: 600; font-size: 0.85rem;">
                                                            <i class="fas fa-crown me-1"></i>Administrator
                                                        </span>
                                                    </div>
                                                <?php endif; ?>
                                            </td>
                                            <td style="padding: 1.2rem 1rem;">
                                                <div style="text-align: center;">
                                                    <div style="font-size: 0.85rem; font-weight: 600; margin-bottom: 0.25rem;">
                                                        <i class="fas fa-calendar me-1 text-primary"></i>
                                                        <?php echo formatDate($user['created_at'], 'M d, Y'); ?>
                                                    </div>
                                                    <div style="font-size: 0.75rem;">
                                                        <i class="fas fa-clock me-1 text-muted"></i>
                                                        <?php echo date('g:i A', strtotime($user['created_at'])); ?>
                                                    </div>
                                                </div>
                                            </td>
                                            <td style="padding: 1.2rem 1rem;">
                                                <div class="d-flex flex-wrap gap-1 justify-content-center">
                                                    <button class="action-btn" onclick="viewUser(<?php echo $user['id']; ?>)" title="View Details">
                                                        <i class="fas fa-eye" style="font-size: 0.8rem;"></i>
                                                    </button>
                                                    <button class="action-btn" 
                                                            onclick="toggleUserStatus(<?php echo $user['id']; ?>, <?php echo $user['is_active'] ? 'false' : 'true'; ?>)" 
                                                            title="<?php echo $user['is_active'] ? 'Deactivate' : 'Activate'; ?> User">
                                                        <i class="fas fa-<?php echo $user['is_active'] ? 'ban' : 'check'; ?>" style="font-size: 0.8rem;"></i>
                                                    </button>
                                                    <?php if ($user['role'] === 'tutor' && $user['verification_status'] === 'pending'): ?>
                                                        <button class="action-btn" onclick="verifyTutor(<?php echo $user['id']; ?>, 'approved')" title="Approve Tutor">
                                                            <i class="fas fa-check" style="font-size: 0.8rem;"></i>
                                                        </button>
                                                        <button class="action-btn" onclick="verifyTutor(<?php echo $user['id']; ?>, 'rejected')" title="Reject Tutor">
                                                            <i class="fas fa-times" style="font-size: 0.8rem;"></i>
                                                        </button>
                                                    <?php endif; ?>
                                                    <?php if ($user['role'] === 'tutor' && $user['credential_file']): ?>
                                                        <?php if (!$user['credential_verified']): ?>
                                                            <button class="action-btn" onclick="verifyCredential(<?php echo $user['id']; ?>, true)" title="Verify Credential">
                                                                <i class="fas fa-certificate" style="font-size: 0.8rem;"></i>
                                                            </button>
                                                        <?php else: ?>
                                                            <button class="action-btn" onclick="verifyCredential(<?php echo $user['id']; ?>, false)" title="Unverify Credential">
                                                                <i class="fas fa-certificate" style="font-size: 0.8rem;"></i>
                                                            </button>
                                                        <?php endif; ?>
                                                    <?php endif; ?>
                                                    <?php if ($user['role'] !== 'admin'): ?>
                                                        <button class="action-btn" onclick="deleteUser(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?>')" title="Delete User">
                                                            <i class="fas fa-trash" style="font-size: 0.8rem;"></i>
                                                        </button>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/main.js"></script>
    <script src="../assets/js/chat-polling.js"></script>
    <script>
        function viewUser(userId) {
            // Open user details modal or redirect to user profile
            window.open(`user_details.php?id=${userId}`, '_blank');
        }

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
            const action = status === 'approved' ? 'approve' : 'reject';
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

        // Bulk actions functionality
        function toggleSelectAll() {
            const selectAll = document.getElementById('selectAll');
            const selectAllHeader = document.getElementById('selectAllHeader');
            const checkboxes = document.querySelectorAll('.user-checkbox');
            
            const isChecked = selectAll.checked || selectAllHeader.checked;
            
            checkboxes.forEach(checkbox => {
                checkbox.checked = isChecked;
            });
            
            selectAll.checked = isChecked;
            selectAllHeader.checked = isChecked;
            
            updateSelectedCount();
        }

        function updateSelectedCount() {
            const checkboxes = document.querySelectorAll('.user-checkbox:checked');
            const count = checkboxes.length;
            const selectedCount = document.getElementById('selectedCount');
            const bulkButtons = document.querySelectorAll('[id^="bulk"]');
            
            if (selectedCount) {
                selectedCount.textContent = `${count} selected`;
            }
            
            bulkButtons.forEach(button => {
                button.disabled = count === 0;
            });
            
            const totalCheckboxes = document.querySelectorAll('.user-checkbox').length;
            const selectAll = document.getElementById('selectAll');
            const selectAllHeader = document.getElementById('selectAllHeader');
            
            if (selectAll && selectAllHeader) {
                if (count === 0) {
                    selectAll.checked = false;
                    selectAllHeader.checked = false;
                } else if (count === totalCheckboxes) {
                    selectAll.checked = true;
                    selectAllHeader.checked = true;
                } else {
                    selectAll.indeterminate = true;
                    selectAllHeader.indeterminate = true;
                }
            }
        }

        function bulkAction(action) {
            const checkboxes = document.querySelectorAll('.user-checkbox:checked');
            const userIds = Array.from(checkboxes).map(cb => cb.value);
            
            if (userIds.length === 0) {
                showAlert('Please select at least one user', 'warning');
                return;
            }
            
            let confirmMessage = '';
            let apiEndpoint = '';
            let requestData = { user_ids: userIds };
            
            switch (action) {
                case 'activate':
                    confirmMessage = `Are you sure you want to activate ${userIds.length} user(s)?`;
                    apiEndpoint = 'api/bulk_toggle_status.php';
                    requestData.is_active = true;
                    break;
                case 'deactivate':
                    confirmMessage = `Are you sure you want to deactivate ${userIds.length} user(s)?`;
                    apiEndpoint = 'api/bulk_toggle_status.php';
                    requestData.is_active = false;
                    break;
                case 'export':
                    exportUsers(userIds);
                    return;
                case 'delete':
                    confirmMessage = `Are you sure you want to delete ${userIds.length} user(s)? This action cannot be undone.`;
                    apiEndpoint = 'api/bulk_delete_users.php';
                    break;
            }
            
            if (confirm(confirmMessage)) {
                fetch(apiEndpoint, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify(requestData)
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showAlert(data.message, 'success');
                        location.reload();
                    } else {
                        showAlert(data.message || 'Failed to perform bulk action', 'danger');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showAlert('An error occurred. Please try again.', 'danger');
                });
            }
        }

        function exportUsers(userIds) {
            const params = new URLSearchParams();
            userIds.forEach(id => params.append('user_ids[]', id));
            
            window.open(`api/export_users.php?${params.toString()}`, '_blank');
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
                        location.reload();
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



        // Quick filter functions
        function applyQuickFilter(filterType) {
            const form = document.getElementById('filterForm');
            const roleSelect = document.getElementById('role');
            const statusSelect = document.getElementById('status');
            const verificationSelect = document.getElementById('verification');
            const searchInput = document.getElementById('search');
            
            // Clear all filters first
            roleSelect.value = '';
            statusSelect.value = '';
            verificationSelect.value = '';
            searchInput.value = '';
            
            switch(filterType) {
                case 'pending_tutors':
                    roleSelect.value = 'tutor';
                    verificationSelect.value = 'pending';
                    break;
                case 'active_users':
                    statusSelect.value = 'active';
                    break;
                case 'inactive_users':
                    statusSelect.value = 'inactive';
                    break;
                case 'recent_registrations':
                    // This would need a date filter, for now just show all
                    break;
            }
            
            // Submit the form
            form.submit();
        }
        
        function clearSearch() {
            document.getElementById('search').value = '';
            document.getElementById('filterForm').submit();
        }
        
        function updateVerificationOptions() {
            const roleSelect = document.getElementById('role');
            const verificationSelect = document.getElementById('verification');
            
            if (roleSelect.value !== 'tutor') {
                verificationSelect.value = '';
                verificationSelect.disabled = true;
            } else {
                verificationSelect.disabled = false;
            }
        }
        
        function saveFilterPreset() {
            const form = document.getElementById('filterForm');
            const formData = new FormData(form);
            const presetName = prompt('Enter a name for this filter preset:');
            
            if (presetName) {
                const preset = {
                    name: presetName,
                    search: formData.get('search'),
                    role: formData.get('role'),
                    status: formData.get('status'),
                    verification: formData.get('verification')
                };
                
                // Save to localStorage
                const presets = JSON.parse(localStorage.getItem('userFilterPresets') || '[]');
                presets.push(preset);
                localStorage.setItem('userFilterPresets', JSON.stringify(presets));
                
                showAlert(`Filter preset "${presetName}" saved!`, 'success');
            }
        }
        
        function loadFilterPreset(preset) {
            document.getElementById('search').value = preset.search || '';
            document.getElementById('role').value = preset.role || '';
            document.getElementById('status').value = preset.status || '';
            document.getElementById('verification').value = preset.verification || '';
            
            updateVerificationOptions();
            document.getElementById('filterForm').submit();
        }
        
        function showFilterPresets() {
            const presets = JSON.parse(localStorage.getItem('userFilterPresets') || '[]');
            
            if (presets.length === 0) {
                showAlert('No saved filter presets found.', 'info');
                return;
            }
            
            let presetList = 'Saved Filter Presets:\n\n';
            presets.forEach((preset, index) => {
                presetList += `${index + 1}. ${preset.name}\n`;
            });
            
            const choice = prompt(presetList + '\nEnter the number of the preset to load:');
            const presetIndex = parseInt(choice) - 1;
            
            if (presetIndex >= 0 && presetIndex < presets.length) {
                loadFilterPreset(presets[presetIndex]);
            }
        }
        
        function clearFilter(filterType) {
            const form = document.getElementById('filterForm');
            
            switch(filterType) {
                case 'role':
                    document.getElementById('role').value = '';
                    document.getElementById('verification').value = '';
                    document.getElementById('verification').disabled = true;
                    break;
                case 'status':
                    document.getElementById('status').value = '';
                    break;
                case 'verification':
                    document.getElementById('verification').value = '';
                    break;
            }
            
            form.submit();
        }
        
        function clearAllFilters() {
            window.location.href = 'users.php';
        }
        
        
        function exportFilteredUsers() {
            const form = document.getElementById('filterForm');
            const formData = new FormData(form);
            const params = new URLSearchParams();
            
            // Get all form data
            for (let [key, value] of formData.entries()) {
                if (value) params.append(key, value);
            }
            
            // Add all user IDs from current filtered results
            const userIds = Array.from(document.querySelectorAll('.user-checkbox')).map(cb => cb.value);
            userIds.forEach(id => params.append('user_ids[]', id));
            
            window.open(`api/export_users.php?${params.toString()}`, '_blank');
        }
        
        function copyFilterUrl() {
            const url = new URL(window.location);
            navigator.clipboard.writeText(url.toString()).then(() => {
                showAlert('Filter URL copied to clipboard!', 'success');
            }).catch(() => {
                showAlert('Failed to copy URL. Please copy manually.', 'warning');
            });
        }

        // Initialize
        document.addEventListener('DOMContentLoaded', function() {
            console.log('=== Page Load Started ===');
            
            // Safely update selected count
            try {
                updateSelectedCount();
            } catch(e) {
                console.error('Error in updateSelectedCount:', e);
            }
            
            // Safely update verification options
            try {
                updateVerificationOptions();
            } catch(e) {
                console.error('Error in updateVerificationOptions:', e);
            }
            
            // Setup form submission
            const filterForm = document.getElementById('filterForm');
            console.log('Filter form found:', filterForm ? 'YES' : 'NO');
            
            if (filterForm) {
                console.log('Setting up form submit listener...');
                filterForm.addEventListener('submit', function(e) {
                    console.log('=== FORM SUBMIT EVENT FIRED ===');
                    const formData = new FormData(filterForm);
                    console.log('Form values:');
                    for (let [key, value] of formData.entries()) {
                        console.log(`  ${key}: "${value}"`);
                    }
                    const submitBtn = document.getElementById('applyFilters');
                    if (submitBtn) {
                        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Applying...';
                        submitBtn.disabled = true;
                    }
                    return true;
                });
            }
            
            // Setup button click listener
            const applyBtn = document.getElementById('applyFilters');
            console.log('Apply button found:', applyBtn ? 'YES' : 'NO');
            
            if (applyBtn) {
                applyBtn.addEventListener('click', function(e) {
                    console.log('=== APPLY BUTTON CLICKED ===');
                    console.log('Submitting form...');
                    const form = document.getElementById('filterForm');
                    if (form) {
                        console.log('Form found, submitting...');
                        form.submit();
                    }
                });
            }
            
            // Add keyboard shortcuts
            document.addEventListener('keydown', function(e) {
                if (e.ctrlKey && e.key === 'f') {
                    e.preventDefault();
                    const searchInput = document.getElementById('search');
                    if (searchInput) searchInput.focus();
                }
                if (e.ctrlKey && e.key === 'r') {
                    e.preventDefault();
                    window.location.href = 'users.php';
                }
            });
            
            console.log('=== Page Load Complete ===');
        });
        
        // Credential viewing function
        function viewCredential(credentialPath) {
            // Create modal for viewing credential
            const modal = document.createElement('div');
            modal.className = 'modal fade';
            modal.id = 'credentialModal';
            modal.setAttribute('tabindex', '-1');
            modal.innerHTML = `
                <div class="modal-dialog modal-lg modal-dialog-centered">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">
                                <i class="fas fa-certificate me-2"></i>Teaching Credential
                            </h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body text-center">
                            <img src="../${credentialPath}" alt="Teaching Credential" class="img-fluid" style="max-height: 70vh; border-radius: 8px; box-shadow: 0 4px 15px rgba(0,0,0,0.1);">
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                            <a href="../${credentialPath}" target="_blank" class="btn btn-primary">
                                <i class="fas fa-external-link-alt me-1"></i>Open in New Tab
                            </a>
                        </div>
                    </div>
                </div>
            `;
            
            document.body.appendChild(modal);
            const bsModal = new bootstrap.Modal(modal);
            bsModal.show();
            
            // Remove modal from DOM when hidden
            modal.addEventListener('hidden.bs.modal', function() {
                document.body.removeChild(modal);
            });
        }
        
        // Credential verification function
        function verifyCredential(tutorId, verified) {
            if (!confirm(verified ? 'Are you sure you want to verify this credential?' : 'Are you sure you want to unverify this credential?')) {
                return;
            }
            
            fetch('api/verify_credential.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    tutor_id: tutorId,
                    verified: verified
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showAlert(data.message, 'success');
                    // Reload the page to update the UI
                    setTimeout(() => {
                        window.location.reload();
                    }, 1500);
                } else {
                    showAlert(data.message, 'danger');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showAlert('An error occurred while verifying credential', 'danger');
            });
        }
    </script>
</body>
</html>

