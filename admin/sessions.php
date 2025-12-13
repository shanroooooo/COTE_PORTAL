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
$status_filter = $_GET['status'] ?? '';
$subject_filter = $_GET['subject'] ?? '';
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';
$search_query = $_GET['search'] ?? '';

// Build query
$sql = "
    SELECT s.*, 
           u1.first_name as student_first_name, u1.last_name as student_last_name,
           u2.first_name as tutor_first_name, u2.last_name as tutor_last_name,
           sub.name as subject_name
    FROM sessions s
    INNER JOIN users u1 ON s.student_id = u1.id
    INNER JOIN users u2 ON s.tutor_id = u2.id
    INNER JOIN subjects sub ON s.subject_id = sub.id
    WHERE 1=1
";

$params = [];

if ($status_filter) {
    $sql .= " AND s.status = ?";
    $params[] = $status_filter;
}

if ($subject_filter) {
    $sql .= " AND s.subject_id = ?";
    $params[] = $subject_filter;
}

if ($date_from) {
    $sql .= " AND s.scheduled_date >= ?";
    $params[] = $date_from;
}

if ($date_to) {
    $sql .= " AND s.scheduled_date <= ?";
    $params[] = $date_to;
}

if ($search_query) {
    $sql .= " AND (s.title LIKE ? OR u1.first_name LIKE ? OR u1.last_name LIKE ? OR u2.first_name LIKE ? OR u2.last_name LIKE ?)";
    $search_term = "%$search_query%";
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
}

$sql .= " ORDER BY s.scheduled_date DESC, s.start_time DESC";

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $sessions = $stmt->fetchAll();
    
    // Get subjects for filter
    $subjects = getAllSubjects();
    
} catch (Exception $e) {
    $error = 'Unable to load sessions.';
    $sessions = [];
    $subjects = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Session Management - CoTE Tutoring Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
    <style>
        /* Modern Dashboard Styles */
        body {
            background: #000000;
            min-height: 100vh;
            font-family: 'Inter', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            color: white;
        }
        
        /* Table Styles */
        .table {
            color: #f8f9fa;
            background: #1a1a1a;
            border-radius: 10px;
            overflow: hidden;
            border-collapse: separate;
            border-spacing: 0;
        }
        
        .table th {
            background: #2a2a2a;
            color: #ffffff;
            font-weight: 700;
            text-transform: uppercase;
            font-size: 0.75rem;
            letter-spacing: 0.5px;
            padding: 1rem 1.5rem;
            border-bottom: 2px solid #444;
            position: sticky;
            top: 0;
            z-index: 10;
        }
        
        .table td {
            padding: 1.25rem 1.5rem;
            vertical-align: middle;
            border-color: #333;
            color: #f8f9fa;
            background-color: #1e1e1e;
        }
        
        .table tbody tr:nth-child(even) td {
            background-color: #252525;
        }
        
        .table tbody tr {
            transition: all 0.2s ease;
        }
        
        .table tbody tr:hover td {
            background-color: #2d2d2d;
        }
        
        .table .form-check-input {
            background-color: #333;
            border-color: #555;
        }
        
        .table .form-check-input:checked {
            background-color: #0d6efd;
            border-color: #0d6efd;
        }

        .btn-outline-primary {
            color: #0d6efd;
            border-color: #0d6efd;
            border-radius: 8px;
            padding: 0.35rem 0.75rem;
        }
        
        .btn-outline-primary:hover {
            background-color: #0d6efd;
            border-color: #0d6efd;
            color: white;
        }
        
        .btn-outline-success {
            color: #198754;
            border-color: #198754;
            border-radius: 8px;
            padding: 0.35rem 0.75rem;
        }
        
        .btn-outline-success:hover {
            background-color: #198754;
            border-color: #198754;
            color: white;
        }
        
        .btn-outline-danger {
            color: #dc3545;
            border-color: #dc3545;
            border-radius: 8px;
            padding: 0.35rem 0.75rem;
        }
        
        .btn-outline-danger:hover {
            background-color: #dc3545;
            border-color: #dc3545;
            color: white;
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
            background: #000000;
            z-index: -2;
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
            width: 100%;
            height: 100%;
            background: 
                radial-gradient(circle at 20% 50%, rgba(255, 255, 255, 0.1) 0%, transparent 50%),
                radial-gradient(circle at 80% 20%, rgba(255, 255, 255, 0.05) 0%, transparent 50%),
                radial-gradient(circle at 40% 80%, rgba(255, 255, 255, 0.08) 0%, transparent 50%);
           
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

        @keyframes backgroundShift {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.8; }
        }

        @keyframes gridMove {
            0% { transform: translate(0, 0); }
            100% { transform: translate(50px, 50px); }
        }

        /* Navigation */
        .navbar-modern {
            background: #000000 !important;
            border-bottom: 1px solid #333333 !important;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.5) !important;
            padding: 1rem 0;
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

        .navbar-brand-modern {
            color: white !important;
            font-weight: 800;
            font-size: 1.5rem;
            text-decoration: none;
            display: flex;
            align-items: center;
            transition: all 0.3s ease;
        }

        .navbar-brand-modern:hover {
            color: rgba(255, 255, 255, 0.8) !important;
            transform: translateY(-2px);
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
        }

        .navbar-toggler-modern {
            border: none;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 8px;
            padding: 0.5rem;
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
            transition: all 0.3s ease;
            border-radius: 2px;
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
            font-weight: 700;
        }

        .dropdown-menu {
            background: #2d2d2d;
            border: 1px solid #444444;
            border-radius: 8px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.6);
            padding: 0.5rem;
        }

        .dropdown-header {
            color: rgba(255, 255, 255, 0.8) !important;
            font-weight: 700;
            font-size: 0.8rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 0.5rem 1rem;
            background: #333333;
            border-radius: 8px;
            margin-bottom: 0.25rem;
        }

        .dropdown-item {
            color: rgba(255, 255, 255, 0.9) !important;
            padding: 0.75rem 1rem;
            border-radius: 8px;
            transition: all 0.3s ease;
            font-weight: 500;
        }

        .dropdown-item:hover {
            background: #444444 !important;
            color: white !important;
            transform: translateX(5px);
        }

        .dropdown-item.active {
            background: rgba(255, 255, 255, 0.2) !important;
            color: white !important;
        }

        /* Dashboard Container */
        .dashboard-container {
            padding-top: 100px;
            min-height: 100vh;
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
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.3);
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
            text-shadow: 0 4px 8px rgba(0, 0, 0, 0.3);
        }

        .welcome-subtitle-modern {
            color: rgba(255, 255, 255, 0.8);
            font-weight: 600;
            font-size: 1.1rem;
            margin-bottom: 0;
        }

        /* Content Cards */
        .content-card-modern {
            background: rgba(30, 30, 30, 0.8);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 16px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3);
            transition: all 0.3s ease;
            overflow: hidden;
        }

        .content-card-modern:hover {
            background: rgba(255, 255, 255, 0.08);
            border-color: rgba(255, 255, 255, 0.2);
            transform: translateY(-5px);
            box-shadow: 0 35px 70px rgba(0, 0, 0, 0.4);
        }

        .content-card-modern .card-header {
            background: rgba(0, 0, 0, 0.3);
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            padding: 1.25rem 1.5rem;
        }

        .content-card-modern .card-header h5 {
            color: white;
            font-weight: 800;
            margin: 0;
            font-size: 1.3rem;
        }

        .content-card-modern .card-header h5 i {
            color: rgba(255, 255, 255, 0.9);
            margin-right: 0.75rem;
        }

        .content-card-modern .card-body {
            padding: 2rem;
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
            background: rgba(255, 255, 255, 0.08);
            border-color: rgba(255, 255, 255, 0.2);
            transform: translateY(-5px);
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.3);
        }

        .stat-card-modern::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.1) 0%, rgba(255, 255, 255, 0.05) 100%);
            z-index: -1;
        }

        .stat-card-modern i {
            font-size: 2.5rem;
            color: rgba(255, 255, 255, 0.9);
            margin-bottom: 1rem;
            display: block;
        }

        .stat-card-modern h3 {
            color: white;
            font-weight: 800;
            font-size: 2.5rem;
            margin-bottom: 0.5rem;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.3);
        }

        .stat-card-modern small {
            color: rgba(255, 255, 255, 0.8);
            font-weight: 600;
            font-size: 1rem;
        }

        /* Buttons */
        .btn-modern-dashboard {
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.2), rgba(255, 255, 255, 0.1));
            border: 1px solid rgba(255, 255, 255, 0.3);
            color: white;
            font-weight: 700;
            padding: 0.875rem 1.5rem;
            border-radius: 12px;
            transition: all 0.3s ease;
            backdrop-filter: blur(10px);
        }

        .btn-modern-dashboard:hover {
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.3), rgba(255, 255, 255, 0.2));
            border-color: rgba(255, 255, 255, 0.5);
            color: white;
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.3);
        }

        .btn-outline-modern {
            background: transparent;
            border: 2px solid rgba(255, 255, 255, 0.3);
            color: rgba(255, 255, 255, 0.9);
            font-weight: 600;
            padding: 0.75rem 1.5rem;
            border-radius: 12px;
            transition: all 0.3s ease;
        }

        .btn-outline-modern:hover {
            background: rgba(255, 255, 255, 0.1);
            border-color: rgba(255, 255, 255, 0.5);
            color: white;
            transform: translateY(-2px);
        }

        /* Form Controls */
        .form-control, .form-select {
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            color: white;
            border-radius: 12px;
            padding: 0.75rem 1rem;
            transition: all 0.3s ease;
        }

        .form-control:focus, .form-select:focus {
            background: rgba(255, 255, 255, 0.15);
            border-color: rgba(255, 255, 255, 0.5);
            color: white;
            box-shadow: 0 0 0 0.2rem rgba(255, 255, 255, 0.25);
        }

        .form-control::placeholder {
            color: rgba(255, 255, 255, 0.6);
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
            background-color: rgba(255, 255, 255, 0.1) !important;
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
            color: white;
            font-weight: 700;
            font-size: 0.95rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 0.75rem;
        }

        .form-label i {
            color: rgba(255, 255, 255, 0.9);
            margin-right: 0.5rem;
        }

        /* Breadcrumb */
        .breadcrumb {
            background: rgba(255, 255, 255, 0.1);
            border-radius: 10px;
            padding: 0.75rem 1rem;
            backdrop-filter: blur(10px);
        }

        .breadcrumb-item a {
            color: rgba(255, 255, 255, 0.8);
            text-decoration: none;
            font-weight: 600;
        }

        .breadcrumb-item.active {
            color: white;
            font-weight: 700;
        }

        .breadcrumb-item i {
            color: rgba(255, 255, 255, 0.8);
            margin-right: 0.25rem;
        }

        /* Table Styling */
        .table-responsive {
            background: rgba(255, 255, 255, 0.05);
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.3);
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .table {
            margin-bottom: 0;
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

        /* Badge Styling */
        .badge {
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-weight: 600;
            font-size: 0.8rem;
            text-transform: capitalize;
            letter-spacing: 0.3px;
            color: white !important;
            text-shadow: 0 1px 2px rgba(0, 0, 0, 0.3);
        }

        .badge-pending {
            background: linear-gradient(135deg, #f59e0b 0%, #d97706 50%, #b45309 100%) !important;
            color: white !important;
            border: 1px solid rgba(245, 158, 11, 0.3);
            box-shadow: 0 4px 15px rgba(245, 158, 11, 0.3);
        }

        .badge-confirmed {
            background: linear-gradient(135deg, #3b82f6 0%, #2563eb 50%, #1d4ed8 100%) !important;
            color: white !important;
            border: 1px solid rgba(59, 130, 246, 0.3);
            box-shadow: 0 4px 15px rgba(59, 130, 246, 0.3);
        }

        .badge-in_progress {
            background: linear-gradient(135deg, #8b5cf6 0%, #7c3aed 50%, #6d28d9 100%) !important;
            color: white !important;
            border: 1px solid rgba(139, 92, 246, 0.3);
            box-shadow: 0 4px 15px rgba(139, 92, 246, 0.3);
        }

        .badge-completed {
            background: linear-gradient(135deg, #10b981 0%, #059669 50%, #047857 100%) !important;
            color: white !important;
            border: 1px solid rgba(16, 185, 129, 0.3);
            box-shadow: 0 4px 15px rgba(16, 185, 129, 0.3);
        }

        .badge-cancelled {
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 50%, #b91c1c 100%) !important;
            color: white !important;
            border: 1px solid rgba(239, 68, 68, 0.3);
            box-shadow: 0 4px 15px rgba(239, 68, 68, 0.3);
        }

        .badge.bg-primary {
            background: linear-gradient(135deg, #3b82f6 0%, #2563eb 50%, #1d4ed8 100%) !important;
            color: white !important;
            border: 1px solid rgba(59, 130, 246, 0.3);
            box-shadow: 0 4px 15px rgba(59, 130, 246, 0.3);
        }

        .badge.bg-info {
            background: linear-gradient(135deg, #06b6d4 0%, #0891b2 50%, #0e7490 100%) !important;
            color: white !important;
            border: 1px solid rgba(6, 182, 212, 0.3);
            box-shadow: 0 4px 15px rgba(6, 182, 212, 0.3);
        }

        /* Button Groups */
        .btn-group-sm .btn {
            border-radius: 8px;
            margin: 0 2px;
            transition: all 0.3s ease;
        }

        .btn-outline-primary {
            border: 2px solid rgba(59, 130, 246, 0.5);
            color: rgba(59, 130, 246, 0.9);
            background: transparent;
            border-radius: 8px;
        }

        .btn-outline-primary:hover {
            background: rgba(59, 130, 246, 0.2);
            border-color: rgba(59, 130, 246, 0.8);
            color: white;
            transform: translateY(-2px);
        }

        .btn-outline-success {
            border: 2px solid rgba(16, 185, 129, 0.5);
            color: rgba(16, 185, 129, 0.9);
            background: transparent;
            border-radius: 8px;
        }

        .btn-outline-success:hover {
            background: rgba(16, 185, 129, 0.2);
            border-color: rgba(16, 185, 129, 0.8);
            color: white;
            transform: translateY(-2px);
        }

        .btn-outline-danger {
            border: 2px solid rgba(239, 68, 68, 0.5);
            color: rgba(239, 68, 68, 0.9);
            background: transparent;
            border-radius: 8px;
        }

        .btn-outline-danger:hover {
            background: rgba(239, 68, 68, 0.2);
            border-color: rgba(239, 68, 68, 0.8);
            color: white;
            transform: translateY(-2px);
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 3rem 2rem;
        }

        .empty-state i {
            color: rgba(255, 255, 255, 0.6);
            margin-bottom: 1rem;
        }

        .empty-state h5 {
            color: rgba(255, 255, 255, 0.8);
            margin-bottom: 1rem;
            font-weight: 700;
        }

        .empty-state p {
            color: rgba(255, 255, 255, 0.7);
            margin-bottom: 0;
            font-weight: 600;
        }

        /* Enhanced Text Readability */
        body {
            color: white !important;
        }

        .dashboard-container {
            color: white !important;
        }

        .dashboard-container * {
            color: inherit;
        }

        h1, h2, h3, h4, h5, h6 {
            color: white !important;
            font-weight: 800 !important;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.3);
        }

        p, span, div, a, button, label, small {
            color: white !important;
        }

        .text-muted, .text-secondary, .text-light {
            color: rgba(255, 255, 255, 0.8) !important;
            font-weight: 600 !important;
        }

        .text-primary {
            color: rgba(255, 255, 255, 0.9) !important;
            font-weight: 700 !important;
        }

        strong {
            color: white !important;
            font-weight: 800 !important;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .dashboard-container {
                padding-top: 80px;
            }
            
            .welcome-title-modern {
                font-size: 1.5rem;
            }
            
            .content-card-modern .card-body {
                padding: 1.5rem;
            }

            .table thead th,
            .table tbody td {
                padding: 0.75rem;
                font-size: 0.85rem;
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
                        <a class="nav-link-modern active" href="sessions.php">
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
            <!-- Breadcrumb -->
            <nav aria-label="breadcrumb" class="mb-3">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="dashboard.php"><i class="fas fa-tachometer-alt me-1"></i>Dashboard</a></li>
                    <li class="breadcrumb-item active">Session Management</li>
                </ol>
            </nav>
            
            <!-- Page Title -->
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="welcome-title-modern mb-2">
                        <i class="fas fa-calendar-alt me-3"></i>Session Management
                    </h1>
                    <p class="welcome-subtitle-modern mb-0">Monitor and manage all tutoring sessions</p>
                </div>
                <div class="text-end">
                    <div class="stat-card-modern d-inline-block" style="width: auto; padding: 1.5rem;">
                        <h3 class="mb-1"><?php echo count($sessions); ?></h3>
                        <small>Sessions Found</small>
                    </div>
                </div>
            </div>
        </div>
        <!-- Filters -->
        <div class="content-card-modern mb-4">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-filter me-2"></i>Filter & Search Sessions
                </h5>
            </div>
            <div class="card-body">
                <form method="GET" class="row g-3">
                    <div class="col-md-3">
                        <label for="search" class="form-label"><i class="fas fa-search me-1"></i>Search</label>
                        <input type="text" class="form-control" id="search" name="search" 
                               value="<?php echo htmlspecialchars($search_query); ?>" 
                               placeholder="Title, student, or tutor...">
                    </div>
                    <div class="col-md-2">
                        <label for="status" class="form-label"><i class="fas fa-info-circle me-1"></i>Status</label>
                        <select class="form-select" id="status" name="status">
                            <option value="">All Statuses</option>
                            <option value="pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="confirmed" <?php echo $status_filter === 'confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                            <option value="in_progress" <?php echo $status_filter === 'in_progress' ? 'selected' : ''; ?>>In Progress</option>
                            <option value="completed" <?php echo $status_filter === 'completed' ? 'selected' : ''; ?>>Completed</option>
                            <option value="cancelled" <?php echo $status_filter === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label for="subject" class="form-label"><i class="fas fa-graduation-cap me-1"></i>Subject</label>
                        <select class="form-select" id="subject" name="subject">
                            <option value="">All Subjects</option>
                            <?php foreach ($subjects as $subject): ?>
                                <option value="<?php echo $subject['id']; ?>" 
                                        <?php echo $subject_filter == $subject['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($subject['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label for="date_from" class="form-label"><i class="fas fa-calendar me-1"></i>From Date</label>
                        <input type="date" class="form-control" id="date_from" name="date_from" value="<?php echo htmlspecialchars($date_from); ?>">
                    </div>
                    <div class="col-md-2">
                        <label for="date_to" class="form-label"><i class="fas fa-calendar me-1"></i>To Date</label>
                        <input type="date" class="form-control" id="date_to" name="date_to" value="<?php echo htmlspecialchars($date_to); ?>">
                    </div>
                    <div class="col-md-1">
                        <label class="form-label">&nbsp;</label>
                        <div class="d-grid">
                            <button type="submit" class="btn btn-modern-dashboard">
                                <i class="fas fa-search"></i>
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Sessions List -->
        <div class="content-card-modern">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-list me-2"></i>Sessions
                    <span class="badge bg-primary ms-2"><?php echo count($sessions); ?> found</span>
                </h5>
            </div>
            <div class="card-body">
                    <?php if (empty($sessions)): ?>
                        <div class="empty-state">
                            <i class="fas fa-calendar-times fa-3x"></i>
                            <h5>No sessions found</h5>
                            <p>No sessions match your current filters.</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>SESSION</th>
                                        <th>STUDENT</th>
                                        <th>TUTOR</th>
                                        <th>SUBJECT</th>
                                        <th>DATE & TIME</th>
                                        <th>DURATION</th>
                                        <th>STATUS</th>
                                        <th>ACTIONS</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($sessions as $session): 
                                        // Determine status class based on session status
                                        $status_class = 'bg-secondary'; // Default
                                        switch(strtolower($session['status'])) {
                                            case 'confirmed':
                                            case 'active':
                                                $status_class = 'bg-primary';
                                                break;
                                            case 'completed':
                                                $status_class = 'bg-success';
                                                break;
                                            case 'cancelled':
                                                $status_class = 'bg-danger';
                                                break;
                                            case 'pending':
                                                $status_class = 'bg-warning';
                                                break;
                                        }
                                    ?>
                                        <tr>
                                            <td>
                                                <div>
                                                    <strong>Session #<?php echo $session['id']; ?></strong>
                                                </div>
                                            </td>
                                            <td>
                                                <div>
                                                    <strong><?php echo htmlspecialchars($session['student_first_name'] . ' ' . $session['student_last_name']); ?></strong>
                                                </div>
                                            </td>
                                            <td>
                                                <div>
                                                    <strong><?php echo htmlspecialchars($session['tutor_first_name'] . ' ' . $session['tutor_last_name']); ?></strong>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="badge bg-info"><?php echo htmlspecialchars($session['subject_name']); ?></span>
                                            </td>
                                            <td>
                                                <div>
                                                    <?php echo date('M j, Y h:i A', strtotime($session['scheduled_date'] . ' ' . $session['start_time'])); ?>
                                                </div>
                                            </td>
                                            <td>
                                                <span><?php echo formatDuration($session['duration_minutes']); ?></span>
                                            </td>
                                            <td>
                                                <span class="badge <?php echo $status_class; ?> rounded-pill status-badge">
                                                    <?php echo ucfirst($session['status']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <div class="d-flex">
                                                    <div class="form-check form-switch me-2">
                                                        <input class="form-check-input session-toggle" type="checkbox" role="switch" id="sessionToggle<?php echo $session['id']; ?>" 
                                                           data-session-id="<?php echo $session['id']; ?>"
                                                           <?php echo ($session['status'] === 'active' || $session['status'] === 'confirmed') ? 'checked' : ''; ?>>
                                                    </div>
                                                    <div class="action-buttons" data-session-id="<?php echo $session['id']; ?>">
                                                        <?php if (strtolower($session['status']) === 'confirmed' || strtolower($session['status']) === 'active'): ?>
                                                            <button type="button" class="btn btn-sm btn-outline-success me-1 start-session" title="Start Session">
                                                                <i class="fas fa-play"></i>
                                                            </button>
                                                        <?php endif; ?>
                                                        <button type="button" class="btn btn-sm btn-outline-danger cancel-session" title="Cancel Session">
                                                            <i class="fas fa-times"></i>
                                                        </button>
                                                    </div>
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

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="../assets/js/main.js"></script>
    <script src="../assets/js/chat-polling.js"></script>
    <script>
    // Handle session status toggle
    document.addEventListener('DOMContentLoaded', function() {
        // Add event delegation for all toggle switches
        document.addEventListener('change', function(e) {
            if (e.target && e.target.matches('.session-toggle')) {
                const sessionId = e.target.dataset.sessionId;
                const isActive = e.target.checked;
                const actionButtons = e.target.closest('td').querySelector('.action-buttons');
                const startButton = actionButtons ? actionButtons.querySelector('.start-session') : null;
                
                // Show loading state
                e.target.disabled = true;
                
                // Update UI immediately for better UX
                if (actionButtons) {
                    if (!isActive) {
                        // Hide start session button immediately when toggling off
                        if (startButton) startButton.style.display = 'none';
                    }
                }
                
                // Send AJAX request to update session status
                fetch('update_session_status.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `session_id=${sessionId}&is_active=${isActive ? 1 : 0}`
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Update the UI based on the new status
                        const statusBadge = e.target.closest('tr').querySelector('.status-badge');
                        if (statusBadge) {
                            const newStatus = isActive ? 'confirmed' : 'cancelled';
                            statusBadge.textContent = newStatus.charAt(0).toUpperCase() + newStatus.slice(1);
                            statusBadge.className = `badge ${isActive ? 'bg-primary' : 'bg-secondary'} rounded-pill status-badge`;
                        }
                        
                        // Show/hide buttons based on new status
                        if (actionButtons) {
                            if (isActive) {
                                // Show start session button if not exists
                                if (!startButton) {
                                    const newButton = document.createElement('button');
                                    newButton.type = 'button';
                                    newButton.className = 'btn btn-sm btn-outline-success me-1 start-session';
                                    newButton.title = 'Start Session';
                                    newButton.innerHTML = '<i class="fas fa-play"></i>';
                                    actionButtons.insertBefore(newButton, actionButtons.firstChild);
                                } else {
                                    startButton.style.display = 'inline-block';
                                }
                            } else if (startButton) {
                                startButton.style.display = 'none';
                            }
                        }
                        
                        showToast(`Session ${isActive ? 'activated' : 'deactivated'} successfully`, 'success');
                    } else {
                        // Revert the toggle if update failed
                        e.target.checked = !isActive;
                        if (actionButtons && startButton) {
                            startButton.style.display = isActive ? 'none' : 'inline-block';
                        }
                        showToast('Failed to update session status: ' + (data.message || 'Unknown error'), 'error');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    e.target.checked = !isActive;
                    if (actionButtons && startButton) {
                        startButton.style.display = isActive ? 'none' : 'inline-block';
                    }
                    showToast('An error occurred while updating the session status', 'error');
                })
                .finally(() => {
                    e.target.disabled = false;
                });
            }
        });
        
        // Handle start session button click
        document.addEventListener('click', function(e) {
            if (e.target && (e.target.matches('.start-session') || e.target.closest('.start-session'))) {
                const button = e.target.matches('.start-session') ? e.target : e.target.closest('.start-session');
                const sessionId = button.closest('.action-buttons').dataset.sessionId;
                alert(`Starting session ${sessionId}...`);
                // Add your session start logic here
            }
            
// Handle cancel session button click
            if (e.target && (e.target.matches('.cancel-session') || e.target.closest('.cancel-session'))) {
                if (confirm('Are you sure you want to cancel this session?')) {
                    const button = e.target.matches('.cancel-session') ? e.target : e.target.closest('.cancel-session');
                    const actionButtons = button.closest('.action-buttons');
                    const sessionId = actionButtons.dataset.sessionId;
                    const toggle = document.querySelector(`#sessionToggle${sessionId}`);
                    
                    // Toggle off and trigger change event
                    if (toggle) {
                        toggle.checked = false;
                        toggle.dispatchEvent(new Event('change'));
                    }
                }
            }
        });
        
        // Function to show toast notifications
        function showToast(message, type = 'info') {
            // You can implement a toast notification system here
            // For now, we'll use a simple alert
            alert(`[${type.toUpperCase()}] ${message}`);
        }
    });
    </script>
    <script>
        // Modern UI Enhancements
        document.addEventListener('DOMContentLoaded', function() {
            // Add hover effects to cards
            const cards = document.querySelectorAll('.content-card-modern, .stat-card-modern');
            cards.forEach(card => {
                card.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-5px)';
                });
                card.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0)';
                });
            });

            // Add hover effects to buttons
            const buttons = document.querySelectorAll('.btn-modern-dashboard, .btn-outline-modern');
            buttons.forEach(button => {
                button.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-3px)';
                });
                button.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0)';
                });
            });

            // Add active navigation state
            const currentPage = window.location.pathname.split('/').pop();
            const navLinks = document.querySelectorAll('.nav-link-modern');
            navLinks.forEach(link => {
                if (link.getAttribute('href') === currentPage) {
                    link.classList.add('active');
                }
            });

            // Mobile navigation improvements
            const navbarToggler = document.querySelector('.navbar-toggler-modern');
            const navbarCollapse = document.querySelector('.navbar-collapse');
            
            if (navbarToggler && navbarCollapse) {
                navbarToggler.addEventListener('click', function() {
                    navbarCollapse.classList.toggle('show');
                });
            }
        });

        function viewSession(sessionId) {
            // Open session details modal or redirect to session details
            window.open(`session_details.php?id=${sessionId}`, '_blank');
        }

        function cancelSession(sessionId) {
            if (confirm('Are you sure you want to cancel this session?')) {
                fetch('api/cancel_session.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({ session_id: sessionId })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showAlert('Session cancelled successfully', 'success');
                        location.reload();
                    } else {
                        showAlert(data.message || 'Failed to cancel session', 'danger');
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

