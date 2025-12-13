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
$status_filter = $_GET['status'] ?? 'pending';
$search_query = $_GET['search'] ?? '';


// Build query
$sql = "
    SELECT u.id as user_id, u.first_name, u.last_name, u.email, u.phone, u.created_at, u.updated_at,
           tp.id as profile_id, tp.verification_status, tp.hourly_rate, tp.experience_years, 
           tp.bio, tp.employee_id, tp.is_available, tp.is_peer_tutor, tp.credential_file, tp.credential_verified,
           GROUP_CONCAT(s.name) as subjects
    FROM users u
    INNER JOIN tutor_profiles tp ON u.id = tp.user_id
    LEFT JOIN tutor_subjects ts ON u.id = ts.tutor_id
    LEFT JOIN subjects s ON ts.subject_id = s.id
    WHERE u.role = 'tutor'
";

$params = [];

if ($status_filter) {
    if ($status_filter === 'pending') {
        $sql .= " AND (tp.verification_status = 'pending' OR tp.verification_status IS NULL)";
    } else {
        $sql .= " AND tp.verification_status = ?";
        $params[] = $status_filter;
    }
}

if ($search_query) {
    $sql .= " AND (u.first_name LIKE ? OR u.last_name LIKE ? OR u.email LIKE ? OR CONCAT(u.first_name, ' ', u.last_name) LIKE ?)";
    $search_term = "%$search_query%";
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
}

$sql .= " GROUP BY u.id ORDER BY u.created_at DESC";

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $tutors = $stmt->fetchAll();
    
} catch (Exception $e) {
    $error = 'Unable to load tutors: ' . $e->getMessage();
    $tutors = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tutor Verification - CoTE Tutoring Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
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
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 20px;
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.3);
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
            background: rgba(255, 255, 255, 0.1);
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            padding: 1.5rem;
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

        /* Tutor Cards */
        .verification-card {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 20px;
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.3);
            transition: all 0.3s ease;
            overflow: hidden;
        }

        .verification-card:hover {
            background: rgba(255, 255, 255, 0.08);
            border-color: rgba(255, 255, 255, 0.2);
            transform: translateY(-5px);
            box-shadow: 0 35px 70px rgba(0, 0, 0, 0.4);
        }
        
        .tutor-avatar {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.2), rgba(255, 255, 255, 0.1));
            border: 2px solid rgba(255, 255, 255, 0.3);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.5rem;
            font-weight: 800;
            margin-right: 1rem;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.3);
        }
        
        .tutor-info h6 {
            color: white;
            font-weight: 800;
            margin-bottom: 0.5rem;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.3);
        }
        
        .tutor-info p {
            color: rgba(255, 255, 255, 0.8);
            margin-bottom: 0.25rem;
            font-size: 0.9rem;
            font-weight: 600;
        }

        .tutor-info p i {
            color: rgba(255, 255, 255, 0.7);
            margin-right: 0.5rem;
        }
        
        .subject-badge {
            background: rgba(255, 255, 255, 0.15);
            color: white;
            padding: 0.4rem 0.8rem;
            border-radius: 15px;
            font-weight: 600;
            font-size: 0.8rem;
            margin: 0.2rem;
            border: 1px solid rgba(255, 255, 255, 0.25);
            transition: all 0.3s ease;
        }

        .subject-badge:hover {
            background: rgba(255, 255, 255, 0.25);
            transform: translateY(-2px);
        }
        
        .status-badge {
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-weight: 700;
            font-size: 0.8rem;
            text-shadow: 0 1px 2px rgba(0, 0, 0, 0.3);
            position: relative;
            overflow: hidden;
            transition: all 0.3s ease;
        }

        .status-badge::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: left 0.5s ease;
        }

        .status-badge:hover::before {
            left: 100%;
        }

        /* Enhanced Pending Badge */
        .status-badge.bg-warning {
            background: linear-gradient(135deg, #f59e0b 0%, #d97706 50%, #b45309 100%) !important;
            border: 1px solid rgba(245, 158, 11, 0.3);
            box-shadow: 0 4px 15px rgba(245, 158, 11, 0.3), 
                        0 0 0 1px rgba(255, 255, 255, 0.1) inset;
            color: white !important;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            animation: pulse-warning 2s infinite;
        }

        .status-badge.bg-warning:hover {
            background: linear-gradient(135deg, #fbbf24 0%, #f59e0b 50%, #d97706 100%) !important;
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(245, 158, 11, 0.4), 
                        0 0 0 1px rgba(255, 255, 255, 0.2) inset;
        }

        @keyframes pulse-warning {
            0% {
                box-shadow: 0 4px 15px rgba(245, 158, 11, 0.3), 
                            0 0 0 1px rgba(255, 255, 255, 0.1) inset;
            }
            50% {
                box-shadow: 0 4px 15px rgba(245, 158, 11, 0.5), 
                            0 0 0 1px rgba(255, 255, 255, 0.2) inset;
            }
            100% {
                box-shadow: 0 4px 15px rgba(245, 158, 11, 0.3), 
                            0 0 0 1px rgba(255, 255, 255, 0.1) inset;
            }
        }

        /* Enhanced Success Badge */
        .status-badge.bg-success {
            background: linear-gradient(135deg, #10b981 0%, #059669 50%, #047857 100%) !important;
            border: 1px solid rgba(16, 185, 129, 0.3);
            box-shadow: 0 4px 15px rgba(16, 185, 129, 0.3), 
                        0 0 0 1px rgba(255, 255, 255, 0.1) inset;
            color: white !important;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .status-badge.bg-success:hover {
            background: linear-gradient(135deg, #34d399 0%, #10b981 50%, #059669 100%) !important;
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(16, 185, 129, 0.4), 
                        0 0 0 1px rgba(255, 255, 255, 0.2) inset;
        }

        /* Enhanced Danger Badge */
        .status-badge.bg-danger {
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 50%, #b91c1c 100%) !important;
            border: 1px solid rgba(239, 68, 68, 0.3);
            box-shadow: 0 4px 15px rgba(239, 68, 68, 0.3), 
                        0 0 0 1px rgba(255, 255, 255, 0.1) inset;
            color: white !important;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .status-badge.bg-danger:hover {
            background: linear-gradient(135deg, #f87171 0%, #ef4444 50%, #dc2626 100%) !important;
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(239, 68, 68, 0.4), 
                        0 0 0 1px rgba(255, 255, 255, 0.2) inset;
        }
        
        .action-btn {
            border-radius: 12px;
            padding: 0.75rem 1.5rem;
            font-weight: 700;
            transition: all 0.3s ease;
            border: none;
        }
        
        .action-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.3);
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

        /* Input Group */
        .input-group-text {
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            color: rgba(255, 255, 255, 0.9);
            font-weight: 600;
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

        /* Alert Messages */
        .alert {
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            color: white;
            border-radius: 12px;
            backdrop-filter: blur(10px);
        }

        .alert i {
            color: rgba(255, 255, 255, 0.9);
            margin-right: 0.5rem;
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
        
        .empty-state h4 {
            color: rgba(255, 255, 255, 0.8);
            margin-bottom: 1rem;
            font-weight: 700;
        }
        
        .empty-state p {
            color: rgba(255, 255, 255, 0.7);
            margin-bottom: 2rem;
            font-weight: 600;
        }

        /* Credential Section */
        .credential-section {
            background: rgba(255, 255, 255, 0.05);
            border-radius: 12px;
            padding: 1rem;
            border-left: 4px solid rgba(40, 167, 69, 0.8);
            backdrop-filter: blur(10px);
        }

        .credential-actions {
            display: flex;
            gap: 0.5rem;
            align-items: center;
        }

        .credential-status {
            font-size: 0.8rem;
            padding: 0.25rem 0.5rem;
            font-weight: 700;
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

        .text-success {
            color: #10b981 !important;
            font-weight: 700 !important;
        }

        .text-warning {
            color: #f59e0b !important;
            font-weight: 700 !important;
        }

        .text-danger {
            color: #ef4444 !important;
            font-weight: 700 !important;
        }

        strong {
            color: white !important;
            font-weight: 800 !important;
        }

        /* Enhanced Layout Styles */
        .info-item {
            background: rgba(255, 255, 255, 0.03);
            border-radius: 8px;
            padding: 0.75rem;
            margin-bottom: 0.5rem;
            border: 1px solid rgba(255, 255, 255, 0.08);
            transition: all 0.3s ease;
        }

        .info-item:hover {
            background: rgba(255, 255, 255, 0.06);
            border-color: rgba(255, 255, 255, 0.15);
            transform: translateX(3px);
        }

        .info-item:last-child {
            margin-bottom: 0;
        }

        .subject-badge {
            background: rgba(255, 255, 255, 0.15);
            color: white;
            padding: 0.25rem 0.5rem;
            border-radius: 12px;
            font-weight: 600;
            font-size: 0.75rem;
            border: 1px solid rgba(255, 255, 255, 0.25);
            transition: all 0.3s ease;
        }

        .subject-badge:hover {
            background: rgba(255, 255, 255, 0.25);
            transform: translateY(-1px);
        }

        .credential-status {
            font-size: 0.7rem;
            padding: 0.2rem 0.4rem;
            font-weight: 700;
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            text-align: center;
        }

        /* Enhanced Stats Cards */
        .stat-card-modern i.text-warning {
            color: #f59e0b !important;
        }

        .stat-card-modern i.text-success {
            color: #10b981 !important;
        }

        .stat-card-modern i.text-danger {
            color: #ef4444 !important;
        }

        .stat-card-modern i.text-info {
            color: #3b82f6 !important;
        }

        /* Enhanced Form Layout */
        .input-group-text {
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            color: rgba(255, 255, 255, 0.9);
            font-weight: 600;
        }

        /* Card Layout Improvements */
        .verification-card .card-body {
            padding: 1.5rem;
        }

        .verification-card .card-header {
            padding: 1.25rem 1.5rem;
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

            .stat-card-modern {
                margin-bottom: 1rem;
            }

            .verification-card .card-body {
                padding: 1rem;
            }

            .info-item {
                padding: 0.5rem;
            }
        }

        @media (max-width: 576px) {
            .verification-card .card-header {
                padding: 1rem;
            }

            .tutor-avatar {
                width: 50px;
                height: 50px;
                font-size: 1.2rem;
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
                        <a class="nav-link-modern active" href="tutor_verification.php">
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
                    <li class="breadcrumb-item"><a href="dashboard.php"><i class="fas fa-tachometer-alt"></i>Dashboard</a></li>
                    <li class="breadcrumb-item active">Tutor Verification</li>
                </ol>
            </nav>
            
            <!-- Page Title -->
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="welcome-title-modern mb-2">
                        <i class="fas fa-user-check me-3"></i>Tutor Verification
                    </h1>
                    <p class="welcome-subtitle-modern mb-0">Review and verify tutor applications</p>
                </div>
                <div class="text-end">
                    <div class="stat-card-modern d-inline-block">
                        <i class="fas fa-users"></i>
                        <h3 class="mb-1"><?php echo count($tutors); ?></h3>
                        <small>Tutors Found</small>
                    </div>
                </div>
            </div>
        </div>


        <!-- Filters -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="content-card-modern">
                    <div class="card-header">
                        <div class="d-flex justify-content-between align-items-center">
                            <h5 class="mb-0">
                                <i class="fas fa-filter me-2"></i>Filter & Search Tutors
                            </h5>
                            <div class="text-muted">
                                <i class="fas fa-info-circle me-1"></i>
                                <?php echo count($tutors); ?> tutor(s) found
                                <?php if ($search_query): ?>
                                    for "<?php echo htmlspecialchars($search_query); ?>"
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <div class="card-body">
                        <form method="GET" class="row g-3">
                            <div class="col-lg-5 col-md-6">
                                <label for="search" class="form-label">
                                    <i class="fas fa-search"></i>Search Tutors
                                </label>
                                <div class="input-group">
                                    <span class="input-group-text">
                                        <i class="fas fa-search"></i>
                                    </span>
                                    <input type="text" class="form-control" id="search" name="search" 
                                           value="<?php echo htmlspecialchars($search_query); ?>" 
                                           placeholder="Search by name or email...">
                                    <?php if ($search_query): ?>
                                    <button type="button" class="btn btn-outline-modern" onclick="clearSearch()">
                                        <i class="fas fa-times"></i>
                                    </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="col-lg-3 col-md-6">
                                <label for="status" class="form-label">
                                    <i class="fas fa-filter"></i>Verification Status
                                </label>
                                <div class="input-group">
                                    <span class="input-group-text">
                                        <i class="fas fa-filter"></i>
                                    </span>
                                    <select class="form-select" id="status" name="status">
                                        <option value="pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>Pending Review</option>
                                        <option value="approved" <?php echo $status_filter === 'approved' ? 'selected' : ''; ?>>Approved</option>
                                        <option value="rejected" <?php echo $status_filter === 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-lg-2 col-md-6">
                                <label class="form-label">&nbsp;</label>
                                <div class="d-grid">
                                    <button type="submit" class="btn btn-modern-dashboard">
                                        <i class="fas fa-search me-2"></i>Search
                                    </button>
                                </div>
                            </div>
                            <div class="col-lg-2 col-md-6">
                                <label class="form-label">&nbsp;</label>
                                <div class="d-grid">
                                    <a href="tutor_verification.php" class="btn btn-outline-modern">
                                        <i class="fas fa-refresh me-2"></i>Reset
                                    </a>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tutors List -->
        <div class="row">

            <!-- Tutors List -->
            <?php if (empty($tutors)): ?>
                <div class="col-12">
                    <div class="content-card-modern">
                        <div class="card-body">
                            <div class="empty-state">
                                <i class="fas fa-user-check fa-4x"></i>
                                <h4>No Tutors Found</h4>
                                <p>
                                    <?php if ($status_filter === 'pending'): ?>
                                        There are currently no tutors awaiting verification.
                                    <?php elseif ($status_filter === 'approved'): ?>
                                        No approved tutors found with the current filters.
                                    <?php elseif ($status_filter === 'rejected'): ?>
                                        No rejected tutors found with the current filters.
                                    <?php else: ?>
                                        No tutors match your current filters.
                                    <?php endif; ?>
                                </p>
                                
                                <?php if (isset($error)): ?>
                                    <div class="alert alert-danger mb-4">
                                        <i class="fas fa-exclamation-triangle me-2"></i>
                                        <strong>Error:</strong> <?php echo htmlspecialchars($error); ?>
                                    </div>
                                <?php endif; ?>
                                
                                <div class="d-flex flex-column flex-md-row gap-3 justify-content-center">
                                    <a href="?status=" class="btn btn-outline-modern">
                                        <i class="fas fa-list me-2"></i>View All Tutors
                                    </a>
                                    <a href="?status=pending" class="btn btn-modern-dashboard">
                                        <i class="fas fa-clock me-2"></i>View Pending
                                    </a>
                                    <a href="?status=approved" class="btn btn-success">
                                        <i class="fas fa-check me-2"></i>View Approved
                                    </a>
                                </div>
                                
                                <div class="mt-4">
                                    <small class="text-muted">
                                        <i class="fas fa-info-circle me-1"></i>
                                        Tutors will appear here once they register and complete their profiles.
                                    </small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <?php foreach ($tutors as $tutor): ?>
                    <div class="col-xl-4 col-lg-6 mb-4">
                        <div class="verification-card">
                            <!-- Tutor Header -->
                            <div class="card-header">
                                <div class="d-flex align-items-center">
                                    <div class="tutor-avatar">
                                        <?php echo strtoupper(substr($tutor['first_name'], 0, 1) . substr($tutor['last_name'], 0, 1)); ?>
                                    </div>
                                    <div class="tutor-info flex-grow-1">
                                        <h6 class="mb-1">
                                            <?php echo htmlspecialchars($tutor['first_name'] . ' ' . $tutor['last_name']); ?>
                                        </h6>
                                        <p class="mb-0">
                                            <i class="fas fa-envelope me-1"></i>
                                            <?php echo htmlspecialchars($tutor['email']); ?>
                                        </p>
                                    </div>
                                    <span class="status-badge bg-<?php 
                                        $status = $tutor['verification_status'] ?? 'pending';
                                        echo $status === 'approved' ? 'success' : ($status === 'pending' ? 'warning' : 'danger'); 
                                    ?>">
                                        <?php echo ucfirst($status); ?>
                                    </span>
                                </div>
                            </div>
                            <div class="card-body">
                                <!-- Quick Info Grid -->
                                <div class="row mb-4">
                                    <div class="col-6">
                                        <div class="info-item">
                                            <div class="d-flex align-items-center">
                                                <i class="fas fa-user-graduate text-primary me-2"></i>
                                                <div>
                                                    <small class="text-muted">Type</small>
                                                    <div class="fw-bold">
                                                        <?php echo isset($tutor['is_peer_tutor']) && $tutor['is_peer_tutor'] ? 'Peer Tutor' : 'Faculty'; ?>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="info-item">
                                            <div class="d-flex align-items-center">
                                                <i class="fas fa-dollar-sign text-success me-2"></i>
                                                <div>
                                                    <small class="text-muted">Rate</small>
                                                    <div class="fw-bold text-success">₱<?php echo number_format($tutor['hourly_rate'], 0); ?>/hr</div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="info-item">
                                            <div class="d-flex align-items-center">
                                                <i class="fas fa-clock text-info me-2"></i>
                                                <div>
                                                    <small class="text-muted">Experience</small>
                                                    <div class="fw-bold"><?php echo $tutor['experience_years']; ?> years</div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="info-item">
                                            <div class="d-flex align-items-center">
                                                <i class="fas fa-calendar text-warning me-2"></i>
                                                <div>
                                                    <small class="text-muted">Applied</small>
                                                    <div class="fw-bold"><?php echo formatDate($tutor['created_at'], 'M d, Y'); ?></div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Contact Info -->
                                <?php if ($tutor['phone']): ?>
                                <div class="mb-3">
                                    <div class="d-flex align-items-center">
                                        <i class="fas fa-phone text-primary me-2"></i>
                                        <span class="fw-bold"><?php echo htmlspecialchars($tutor['phone']); ?></span>
                                    </div>
                                </div>
                                <?php endif; ?>
                                
                                <?php if ($tutor['employee_id']): ?>
                                <div class="mb-3">
                                    <div class="d-flex align-items-center">
                                        <i class="fas fa-id-card text-info me-2"></i>
                                        <span class="fw-bold"><?php echo htmlspecialchars($tutor['employee_id']); ?></span>
                                    </div>
                                </div>
                                <?php endif; ?>
                                
                                <!-- Bio -->
                                <?php if ($tutor['bio']): ?>
                                <div class="mb-3">
                                    <div class="d-flex align-items-start">
                                        <i class="fas fa-user-circle text-primary me-2 mt-1"></i>
                                        <div class="flex-grow-1">
                                            <small class="text-muted">Biography</small>
                                            <p class="mb-0 text-truncate" style="max-height: 3.6em; overflow: hidden;">
                                                <?php echo htmlspecialchars($tutor['bio']); ?>
                                            </p>
                                        </div>
                                    </div>
                                </div>
                                <?php endif; ?>
                                
                                <!-- Subjects -->
                                <?php if ($tutor['subjects']): ?>
                                <div class="mb-3">
                                    <div class="d-flex align-items-start">
                                        <i class="fas fa-book text-info me-2 mt-1"></i>
                                        <div class="flex-grow-1">
                                            <small class="text-muted">Subjects</small>
                                            <div class="d-flex flex-wrap gap-1 mt-1">
                                                <?php 
                                                $subjects = array_slice(explode(',', $tutor['subjects']), 0, 3);
                                                foreach ($subjects as $subject): ?>
                                                    <span class="subject-badge"><?php echo htmlspecialchars(trim($subject)); ?></span>
                                                <?php endforeach; ?>
                                                <?php if (count(explode(',', $tutor['subjects'])) > 3): ?>
                                                    <span class="subject-badge">+<?php echo count(explode(',', $tutor['subjects'])) - 3; ?> more</span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <?php endif; ?>
                                
                                <!-- Credentials -->
                                <div class="mb-3">
                                    <div class="d-flex align-items-center justify-content-between">
                                        <div class="d-flex align-items-center">
                                            <i class="fas fa-certificate text-warning me-2"></i>
                                            <div>
                                                <small class="text-muted">Credentials</small>
                                                <div class="fw-bold">
                                                    <?php if ($tutor['credential_file']): ?>
                                                        <span class="text-success">Uploaded</span>
                                                    <?php else: ?>
                                                        <span class="text-warning">Missing</span>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                        <?php if ($tutor['credential_file']): ?>
                                        <div class="d-flex gap-1">
                                            <button class="btn btn-outline-modern btn-sm" onclick="viewCredential('<?php echo htmlspecialchars($tutor['credential_file']); ?>')">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                            <span class="badge credential-status bg-<?php echo $tutor['credential_verified'] ? 'success' : 'warning'; ?>">
                                                <?php echo $tutor['credential_verified'] ? 'Verified' : 'Pending'; ?>
                                            </span>
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                
                                <!-- Action Buttons -->
                                <?php 
                                $current_status = $tutor['verification_status'] ?? 'pending';
                                ?>
                                <div class="mt-3 pt-3 border-top border-secondary border-opacity-25">
                                    <?php if ($current_status === 'pending'): ?>
                                        <div class="d-flex gap-2">
                                            <?php if ($tutor['credential_file'] && !$tutor['credential_verified']): ?>
                                                <button class="btn btn-warning btn-sm flex-fill" onclick="verifyCredential(<?php echo $tutor['user_id']; ?>, true)">
                                                    <i class="fas fa-certificate me-1"></i>Verify Credential
                                                </button>
                                            <?php endif; ?>
                                            <button class="btn btn-success btn-sm flex-fill" onclick="verifyTutor(<?php echo $tutor['user_id']; ?>, 'approved')">
                                                <i class="fas fa-check me-1"></i>Approve
                                            </button>
                                            <button class="btn btn-danger btn-sm flex-fill" onclick="verifyTutor(<?php echo $tutor['user_id']; ?>, 'rejected')">
                                                <i class="fas fa-times me-1"></i>Reject
                                            </button>
                                        </div>
                                    <?php elseif ($current_status === 'approved'): ?>
                                        <div class="d-flex align-items-center justify-content-between">
                                            <div class="d-flex align-items-center">
                                                <i class="fas fa-check-circle text-success me-2"></i>
                                                <div>
                                                    <div class="fw-bold text-success">Approved</div>
                                                    <small class="text-muted">Can accept sessions</small>
                                                </div>
                                            </div>
                                            <button class="btn btn-warning btn-sm" onclick="verifyTutor(<?php echo $tutor['user_id']; ?>, 'rejected')">
                                                <i class="fas fa-times me-1"></i>Revoke
                                            </button>
                                        </div>
                                    <?php elseif ($current_status === 'rejected'): ?>
                                        <div class="d-flex align-items-center justify-content-between">
                                            <div class="d-flex align-items-center">
                                                <i class="fas fa-times-circle text-danger me-2"></i>
                                                <div>
                                                    <div class="fw-bold text-danger">Rejected</div>
                                                    <small class="text-muted">Cannot accept sessions</small>
                                                </div>
                                            </div>
                                            <button class="btn btn-success btn-sm" onclick="verifyTutor(<?php echo $tutor['user_id']; ?>, 'approved')">
                                                <i class="fas fa-check me-1"></i>Approve
                                            </button>
                                        </div>
                                    <?php else: ?>
                                        <div class="d-flex align-items-center">
                                            <i class="fas fa-question-circle text-warning me-2"></i>
                                            <div>
                                                <div class="fw-bold text-warning">Unknown Status</div>
                                                <small class="text-muted">Status: <?php echo htmlspecialchars($current_status); ?></small>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/main.js"></script>
    <script src="../assets/js/chat-polling.js"></script>
    <script>
        // Modern UI Enhancements
        document.addEventListener('DOMContentLoaded', function() {
            // Real-time search functionality
            const searchInput = document.getElementById('search');
            const statusSelect = document.getElementById('status');
            const form = document.querySelector('form[method="GET"]');
            
            // Auto-submit form when status changes
            statusSelect.addEventListener('change', function() {
                window.location.href = 'tutor_verification.php?search=' + encodeURIComponent(searchInput.value) + '&status=' + encodeURIComponent(this.value);
            });
            
            // Auto-submit form when search input changes (with debounce)
            let searchTimeout;
            searchInput.addEventListener('input', function() {
                clearTimeout(searchTimeout);
                
                searchTimeout = setTimeout(() => {
                    window.location.href = 'tutor_verification.php?search=' + encodeURIComponent(this.value) + '&status=' + encodeURIComponent(statusSelect.value);
                }, 500); // Wait 500ms after user stops typing
            });
            
            // Clear search when clicking reset
            const resetBtn = document.querySelector('a[href="tutor_verification.php"]');
            if (resetBtn) {
                resetBtn.addEventListener('click', function(e) {
                    e.preventDefault();
                    window.location.href = 'tutor_verification.php';
                });
            }

            // Enhanced hover effects for cards
            const cards = document.querySelectorAll('.verification-card, .content-card-modern, .stat-card-modern');
            cards.forEach(card => {
                card.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-5px)';
                });
                
                card.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0)';
                });
            });

            // Enhanced button effects
            const buttons = document.querySelectorAll('.btn-modern-dashboard, .btn-outline-modern, .action-btn');
            buttons.forEach(button => {
                button.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-3px)';
                });
                
                button.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0)';
                });
            });

            // Active navigation state
            const currentPage = window.location.pathname;
            const navLinks = document.querySelectorAll('.nav-link-modern');
            navLinks.forEach(link => {
                if (link.getAttribute('href') === 'tutor_verification.php') {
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
        
        function clearSearch() {
            const statusSelect = document.getElementById('status');
            window.location.href = 'tutor_verification.php?search=&status=' + encodeURIComponent(statusSelect.value);
        }
        
        function verifyTutor(tutorId, status) {
            const action = status === 'approved' ? 'approve' : 'reject';
            const actionText = status === 'approved' ? 'approve' : 'reject';
            
            if (confirm(`Are you sure you want to ${actionText} this tutor?`)) {
                // Show loading state
                const buttons = document.querySelectorAll(`button[onclick*="${tutorId}"]`);
                buttons.forEach(btn => {
                    btn.disabled = true;
                    btn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Processing...';
                });
                
                fetch('api/verify_tutor.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        user_id: tutorId,
                        status: status
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showAlert(data.message + (data.tutor_name ? ` (${data.tutor_name})` : ''), 'success');
                        setTimeout(() => {
                            location.reload();
                        }, 1500);
                    } else {
                        showAlert(data.message || 'Failed to verify tutor', 'danger');
                        // Re-enable buttons
                        buttons.forEach(btn => {
                            btn.disabled = false;
                            btn.innerHTML = btn.innerHTML.replace('fa-spinner fa-spin', 'fa-check').replace('Processing...', 'Approve Tutor');
                        });
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showAlert('An error occurred. Please try again.', 'danger');
                    // Re-enable buttons
                    buttons.forEach(btn => {
                        btn.disabled = false;
                        btn.innerHTML = btn.innerHTML.replace('fa-spinner fa-spin', 'fa-check').replace('Processing...', 'Approve Tutor');
                    });
                });
            }
        }
        
        function showAlert(message, type) {
            // Create alert element
            const alertDiv = document.createElement('div');
            alertDiv.className = `alert alert-${type} alert-dismissible fade show position-fixed`;
            alertDiv.style.cssText = 'top: 20px; right: 20px; z-index: 9999; min-width: 300px;';
            alertDiv.innerHTML = `
                ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            `;
            
            document.body.appendChild(alertDiv);
            
            // Auto remove after 5 seconds
            setTimeout(() => {
                if (alertDiv.parentNode) {
                    alertDiv.parentNode.removeChild(alertDiv);
                }
            }, 5000);
        }
        
        function viewCredential(credentialPath) {
            // Fix the path to be relative to the admin directory
            const fixedPath = credentialPath.startsWith('../') ? credentialPath : '../' + credentialPath;
            
            // First, test if the image can be loaded
            const testImg = new Image();
            testImg.onload = function() {
                showCredentialModal(fixedPath);
            };
            testImg.onerror = function() {
                showCredentialError(credentialPath, fixedPath);
            };
            testImg.src = fixedPath;
        }
        
        function showCredentialModal(credentialPath) {
            // Create modal for viewing credential
            const modalHtml = `
                <div class="modal fade" id="credentialModal" tabindex="-1" aria-labelledby="credentialModalLabel" aria-hidden="true">
                    <div class="modal-dialog modal-lg modal-dialog-centered">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title" id="credentialModalLabel">
                                    <i class="fas fa-certificate me-2"></i>Teaching Credential
                                </h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>
                            <div class="modal-body text-center">
                                <img src="${credentialPath}" class="img-fluid" alt="Teaching Credential" style="max-height: 500px; border-radius: 10px; box-shadow: 0 5px 15px rgba(0,0,0,0.1);">
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                <a href="${credentialPath}" target="_blank" class="btn btn-primary">
                                    <i class="fas fa-external-link-alt me-1"></i>Open in New Tab
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            `;
            
            // Remove existing modal if any
            const existingModal = document.getElementById('credentialModal');
            if (existingModal) {
                existingModal.remove();
            }
            
            // Add modal to body
            document.body.insertAdjacentHTML('beforeend', modalHtml);
            
            // Show modal
            const modal = new bootstrap.Modal(document.getElementById('credentialModal'));
            modal.show();
        }
        
        function showCredentialError(originalPath, fixedPath) {
            // Create error modal
            const modalHtml = `
                <div class="modal fade" id="credentialModal" tabindex="-1" aria-labelledby="credentialModalLabel" aria-hidden="true">
                    <div class="modal-dialog modal-lg modal-dialog-centered">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title" id="credentialModalLabel">
                                    <i class="fas fa-exclamation-triangle me-2"></i>Credential Error
                                </h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>
                            <div class="modal-body text-center">
                                <div class="alert alert-danger">
                                    <i class="fas fa-exclamation-triangle me-2"></i>
                                    Unable to load credential image.
                                    <br><br>
                                    <strong>Original path:</strong> ${originalPath}<br>
                                    <strong>Fixed path:</strong> ${fixedPath}
                                    <br><br>
                                    <a href="${fixedPath}" target="_blank" class="btn btn-outline-danger me-2">
                                        <i class="fas fa-external-link-alt me-1"></i>Try Fixed Path
                                    </a>
                                    <a href="${originalPath}" target="_blank" class="btn btn-outline-secondary">
                                        <i class="fas fa-external-link-alt me-1"></i>Try Original Path
                                    </a>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                            </div>
                        </div>
                    </div>
                </div>
            `;
            
            // Remove existing modal if any
            const existingModal = document.getElementById('credentialModal');
            if (existingModal) {
                existingModal.remove();
            }
            
            // Add modal to body
            document.body.insertAdjacentHTML('beforeend', modalHtml);
            
            // Show modal
            const modal = new bootstrap.Modal(document.getElementById('credentialModal'));
            modal.show();
        }
        
        function verifyCredential(tutorId, verified) {
            const action = verified ? 'verify' : 'unverify';
            const actionText = verified ? 'verify' : 'unverify';
            
            if (confirm(`Are you sure you want to ${actionText} this credential?`)) {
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
                        setTimeout(() => {
                            location.reload();
                        }, 1500);
                    } else {
                        showAlert(data.message || 'Failed to update credential verification', 'danger');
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

