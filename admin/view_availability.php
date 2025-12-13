<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

// Check if user is logged in and is an admin
if (!isLoggedIn() || !hasRole('admin')) {
    redirect('../login.php');
}

$user_id = $_SESSION['user_id'];
$tutors = [];
$selected_tutor = null;
$tutor_availability = [];
$search = '';
$filter_status = 'all';

// Handle search and filters
if (isset($_GET['search'])) {
    $search = sanitizeInput($_GET['search']);
}
if (isset($_GET['status'])) {
    $filter_status = sanitizeInput($_GET['status']);
}

// Get all tutors with search and filter
try {
    $db = new Database();
    $conn = $db->getConnection();
    
    $where_conditions = ["u.role = 'tutor'", "u.is_active = TRUE"];
    $params = [];
    
    // Search filter
    if (!empty($search)) {
        $where_conditions[] = "(u.first_name LIKE ? OR u.last_name LIKE ? OR u.email LIKE ?)";
        $search_param = "%$search%";
        $params[] = $search_param;
        $params[] = $search_param;
        $params[] = $search_param;
    }
    
    // Status filter
    if ($filter_status === 'available') {
        $where_conditions[] = "tp.is_available = TRUE";
    } elseif ($filter_status === 'unavailable') {
        $where_conditions[] = "tp.is_available = FALSE";
    }
    
    $where_clause = implode(' AND ', $where_conditions);
    
    $stmt = $conn->prepare("
        SELECT u.id, u.first_name, u.last_name, u.email, u.created_at,
               tp.hourly_rate, tp.bio, tp.rating, tp.total_sessions, tp.is_available, tp.verification_status
        FROM users u
        LEFT JOIN tutor_profiles tp ON u.id = tp.user_id
        WHERE $where_clause
        ORDER BY u.first_name, u.last_name
    ");
    $stmt->execute($params);
    $tutors = $stmt->fetchAll();
    
} catch (Exception $e) {
    $error = 'Failed to load tutors.';
}

// Get selected tutor's availability
if (isset($_GET['tutor_id']) && !empty($_GET['tutor_id'])) {
    $tutor_id = (int)$_GET['tutor_id'];
    
    try {
        // Get tutor info
        $stmt = $conn->prepare("
            SELECT u.id, u.first_name, u.last_name, u.email, u.created_at,
                   tp.hourly_rate, tp.bio, tp.rating, tp.total_sessions, tp.is_available, tp.verification_status
            FROM users u
            LEFT JOIN tutor_profiles tp ON u.id = tp.user_id
            WHERE u.id = ? AND u.role = 'tutor'
        ");
        $stmt->execute([$tutor_id]);
        $selected_tutor = $stmt->fetch();
        
        if ($selected_tutor) {
            // Get tutor's availability slots
            $stmt = $conn->prepare("
                SELECT * FROM availability_slots 
                WHERE tutor_id = ?
                ORDER BY 
                    CASE day_of_week 
                        WHEN 'Monday' THEN 1 
                        WHEN 'Tuesday' THEN 2 
                        WHEN 'Wednesday' THEN 3 
                        WHEN 'Thursday' THEN 4 
                        WHEN 'Friday' THEN 5 
                        WHEN 'Saturday' THEN 6 
                        WHEN 'Sunday' THEN 7 
                    END, start_time
            ");
            $stmt->execute([$tutor_id]);
            $tutor_availability = $stmt->fetchAll();
        }
        
    } catch (Exception $e) {
        $error = 'Failed to load tutor availability.';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Tutor Availability - CoTE Tutoring Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
    <style>
        /* Modern Glassmorphism Design */
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #1a1a1a 0%, #2d2d2d 100%);
            min-height: 100vh;
            color: white;
        }

        .landing-body {
            background: linear-gradient(135deg, #1a1a1a 0%, #2d2d2d 100%);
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

        /* Modern Navigation */
        .navbar-modern {
            background: rgba(255, 255, 255, 0.05) !important;
            backdrop-filter: blur(20px);
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3);
        }

        .navbar-brand-modern {
            color: white !important;
            font-weight: 800;
            font-size: 1.3rem;
            text-decoration: none;
            display: flex;
            align-items: center;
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
            font-size: 1.2rem;
        }

        .navbar-toggler-modern {
            border: none;
            padding: 4px 8px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 8px;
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
            margin: 0 0.25rem;
            transition: all 0.3s ease;
            position: relative;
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
            background: rgba(255, 255, 255, 0.1) !important;
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 15px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.3);
        }

        .dropdown-header {
            background: rgba(255, 255, 255, 0.1);
            color: rgba(255, 255, 255, 0.8);
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .dropdown-item {
            color: rgba(255, 255, 255, 0.9) !important;
            padding: 0.75rem 1rem;
            transition: all 0.3s ease;
        }

        .dropdown-item:hover {
            background: rgba(255, 255, 255, 0.1);
            color: white !important;
            transform: translateX(5px);
        }

        /* Dashboard Container */
        .dashboard-container {
            padding-top: 100px;
            z-index: 1;
            position: relative;
        }

        /* Welcome Section */
        .dashboard-welcome-modern {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 20px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.3);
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
            font-size: 2rem;
            margin-bottom: 0.5rem;
        }

        .welcome-subtitle-modern {
            color: rgba(255, 255, 255, 0.8);
            font-weight: 500;
            font-size: 1.1rem;
        }

        /* Content Cards */
        .content-card-modern {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.3);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .content-card-modern::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.1) 0%, rgba(255, 255, 255, 0.05) 100%);
            z-index: -1;
        }

        .content-card-modern:hover {
            transform: translateY(-5px);
            box-shadow: 0 30px 60px rgba(0, 0, 0, 0.4);
            border-color: rgba(255, 255, 255, 0.2);
        }

        .content-card-modern .card-header {
            background: rgba(255, 255, 255, 0.1);
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 20px 20px 0 0;
            padding: 1.5rem;
        }

        .content-card-modern .card-header h5 {
            color: white;
            font-weight: 800;
            font-size: 1.3rem;
            margin: 0;
        }

        .content-card-modern .card-header h5 i {
            color: rgba(255, 255, 255, 0.9);
            margin-right: 0.75rem;
        }

        .content-card-modern .card-body {
            padding: 2rem;
            color: white;
        }

        /* Tutor Cards */
        .tutor-card {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 15px;
            padding: 1.5rem;
            margin-bottom: 1rem;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .tutor-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.1) 0%, rgba(255, 255, 255, 0.05) 100%);
            z-index: -1;
        }

        .tutor-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.4);
            border-color: rgba(255, 255, 255, 0.2);
        }

        .tutor-card.selected {
            border-color: rgba(255, 255, 255, 0.3);
            background: rgba(255, 255, 255, 0.08);
            transform: translateY(-3px);
        }

        .tutor-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            font-size: 1.2rem;
            margin-right: 15px;
        }

        /* Availability Slots */
        .availability-slot {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 12px;
            padding: 1rem;
            margin-bottom: 0.75rem;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .availability-slot::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.1) 0%, rgba(255, 255, 255, 0.05) 100%);
            z-index: -1;
        }

        .availability-slot:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.3);
            border-color: rgba(255, 255, 255, 0.2);
        }

        .availability-slot.active {
            border-left: 4px solid #10b981;
            background: rgba(16, 185, 129, 0.1);
        }

        .availability-slot.inactive {
            border-left: 4px solid #ef4444;
            background: rgba(239, 68, 68, 0.1);
            opacity: 0.8;
        }

        .day-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 1rem 1.25rem;
            border-radius: 12px;
            margin-bottom: 1rem;
            font-weight: 700;
            font-size: 1rem;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.3);
            position: relative;
            overflow: hidden;
        }

        .day-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
            transition: left 0.5s;
        }

        .day-header:hover::before {
            left: 100%;
        }

        .no-slots {
            text-align: center;
            padding: 2rem;
            color: rgba(255, 255, 255, 0.6);
            font-style: italic;
            font-size: 0.95rem;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 12px;
            border: 2px dashed rgba(255, 255, 255, 0.2);
        }

        .tutor-info {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 15px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.3);
        }

        .status-badge {
            font-size: 0.8rem;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .availability-time {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 0.5rem 0.75rem;
            border-radius: 8px;
            font-size: 0.85rem;
            font-weight: 600;
            display: inline-block;
            margin: 2px;
        }

        .slot-name {
            font-weight: 700;
            color: white;
            margin-bottom: 0.5rem;
        }

        .slot-notes {
            color: rgba(255, 255, 255, 0.8);
            font-size: 0.9rem;
            line-height: 1.4;
        }

        /* Search Card */
        .search-card {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.3);
        }

        /* Form Controls */
        .form-control, .form-select {
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            color: white;
            border-radius: 10px;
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
            font-weight: 600;
        }

        .input-group-text {
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            color: rgba(255, 255, 255, 0.8);
        }

        /* Buttons */
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            border-radius: 10px;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .btn-primary:hover {
            background: linear-gradient(135deg, #5a6fd8 0%, #6a4190 100%);
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.3);
        }

        .btn-primary, .btn {
            cursor: pointer !important;
            pointer-events: auto !important;
            position: relative;
            z-index: 10;
        }

        .btn:disabled {
            opacity: 0.6;
            cursor: not-allowed !important;
        }

        .btn-outline-secondary {
            border: 1px solid rgba(255, 255, 255, 0.3);
            color: rgba(255, 255, 255, 0.9);
            border-radius: 10px;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .btn-outline-secondary:hover {
            background: rgba(255, 255, 255, 0.1);
            border-color: rgba(255, 255, 255, 0.5);
            color: white;
            transform: translateY(-2px);
        }

        /* Badges */
        .badge {
            font-weight: 600;
        }

        .badge.bg-success {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%) !important;
        }

        .badge.bg-danger {
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%) !important;
        }

        .badge.bg-warning {
            background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%) !important;
        }

        .badge.bg-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%) !important;
        }

        /* Animations */
        .fade-in {
            animation: fadeIn 0.5s ease-in;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .pulse {
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }

        /* Text Colors */
        .text-muted {
            color: rgba(255, 255, 255, 0.7) !important;
        }

        .text-white {
            color: white !important;
        }

        /* Breadcrumb */
        .breadcrumb {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 15px;
            padding: 1rem 1.5rem;
        }

        .breadcrumb-item a {
            color: rgba(255, 255, 255, 0.8);
            text-decoration: none;
        }

        .breadcrumb-item a:hover {
            color: white;
        }

        .breadcrumb-item.active {
            color: white;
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

        /* Headers and Titles */
        h1, h2, h3, h4, h5, h6 {
            color: white !important;
            font-weight: 800 !important;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.3);
        }

        .welcome-title-modern {
            color: white !important;
            font-weight: 800 !important;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.3);
        }

        .welcome-subtitle-modern {
            color: rgba(255, 255, 255, 0.9) !important;
            font-weight: 600 !important;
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

        /* Tutor Information */
        .tutor-card h6 {
            color: white !important;
            font-weight: 800 !important;
            text-shadow: 0 1px 2px rgba(0, 0, 0, 0.3);
        }

        .tutor-card p {
            color: rgba(255, 255, 255, 0.9) !important;
            font-weight: 600 !important;
        }

        .tutor-card .small {
            color: rgba(255, 255, 255, 0.8) !important;
            font-weight: 600 !important;
        }

        .tutor-card .small i {
            color: rgba(255, 255, 255, 0.7) !important;
            margin-right: 0.25rem;
        }

        /* Tutor Info Section */
        .tutor-info h4 {
            color: white !important;
            font-weight: 800 !important;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.3);
        }

        .tutor-info h4 i {
            color: rgba(255, 255, 255, 0.9) !important;
            margin-right: 0.75rem;
        }

        .tutor-info p {
            color: rgba(255, 255, 255, 0.9) !important;
            font-weight: 600 !important;
        }

        .tutor-info .small {
            color: rgba(255, 255, 255, 0.8) !important;
            font-weight: 600 !important;
        }

        .tutor-info .small i {
            color: rgba(255, 255, 255, 0.7) !important;
            margin-right: 0.25rem;
        }

        .tutor-info .fw-bold {
            color: white !important;
            font-weight: 800 !important;
        }

        .tutor-info .h5 {
            color: white !important;
            font-weight: 800 !important;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.3);
        }

        /* Availability Slots */
        .slot-name {
            color: white !important;
            font-weight: 800 !important;
            text-shadow: 0 1px 2px rgba(0, 0, 0, 0.3);
        }

        .slot-name i {
            color: rgba(255, 255, 255, 0.8) !important;
            margin-right: 0.5rem;
        }

        .slot-notes {
            color: rgba(255, 255, 255, 0.9) !important;
            font-weight: 600 !important;
        }

        .slot-notes i {
            color: rgba(255, 255, 255, 0.8) !important;
            margin-right: 0.5rem;
        }

        /* Day Headers */
        .day-header {
            color: white !important;
            font-weight: 800 !important;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.3);
        }

        /* Availability Time */
        .availability-time {
            color: white !important;
            font-weight: 700 !important;
            text-shadow: 0 1px 2px rgba(0, 0, 0, 0.3);
        }

        .availability-time i {
            color: white !important;
            margin-right: 0.25rem;
        }

        /* Status Badges */
        .status-badge {
            color: white !important;
            font-weight: 700 !important;
            text-shadow: 0 1px 2px rgba(0, 0, 0, 0.3);
        }

        .status-badge i {
            color: white !important;
            margin-right: 0.25rem;
        }

        /* Form Labels */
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

        /* Input Group Text */
        .input-group-text {
            color: rgba(255, 255, 255, 0.9) !important;
            font-weight: 600 !important;
        }

        .input-group-text i {
            color: rgba(255, 255, 255, 0.8) !important;
        }

        /* Buttons */
        .btn {
            color: white !important;
            font-weight: 700 !important;
            text-shadow: 0 1px 2px rgba(0, 0, 0, 0.3);
        }

        .btn i {
            color: white !important;
            margin-right: 0.5rem;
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

        /* Alert Messages */
        .alert {
            color: white !important;
        }

        .alert i {
            color: rgba(255, 255, 255, 0.9) !important;
            margin-right: 0.5rem;
        }

        /* Empty States */
        .no-slots h6 {
            color: rgba(255, 255, 255, 0.8) !important;
            font-weight: 700 !important;
        }

        .no-slots p {
            color: rgba(255, 255, 255, 0.7) !important;
            font-weight: 600 !important;
        }

        .no-slots i {
            color: rgba(255, 255, 255, 0.6) !important;
        }

        /* Text Center Elements */
        .text-center h5 {
            color: rgba(255, 255, 255, 0.8) !important;
            font-weight: 700 !important;
        }

        .text-center p {
            color: rgba(255, 255, 255, 0.7) !important;
            font-weight: 600 !important;
        }

        .text-center i {
            color: rgba(255, 255, 255, 0.6) !important;
        }

        /* Badge Count */
        .badge {
            color: white !important;
            font-weight: 700 !important;
            text-shadow: 0 1px 2px rgba(0, 0, 0, 0.3);
        }

        /* Tutor Avatar */
        .tutor-avatar {
            color: white !important;
            font-weight: 800 !important;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.5);
        }

        /* Rating and Price Display */
        .fw-bold {
            color: white !important;
            font-weight: 800 !important;
        }

        .text-success {
            color: #10b981 !important;
            font-weight: 700 !important;
        }

        .text-warning {
            color: #f59e0b !important;
            font-weight: 700 !important;
        }

        /* Override any remaining white text issues */
        * {
            color: inherit !important;
        }

        .container-fluid,
        .dashboard-container,
        .content-card-modern,
        .tutor-card,
        .tutor-info,
        .availability-slot {
            color: white !important;
        }

        p, span, div, h1, h2, h3, h4, h5, h6, a, button, label, small {
            color: white !important;
        }

        .text-muted,
        .text-secondary,
        .text-light {
            color: rgba(255, 255, 255, 0.8) !important;
            font-weight: 600 !important;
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
                            <i class="fas fa-tachometer-alt me-2"></i>Dashboard
                        </a>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link-modern dropdown-toggle" href="#" id="usersDropdown" role="button" data-bs-toggle="dropdown">
                            <i class="fas fa-users me-2"></i>Users
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="users.php"><i class="fas fa-users me-2"></i>Manage Users</a></li>
                            <li><a class="dropdown-item active" href="view_availability.php"><i class="fas fa-calendar-alt me-2"></i>View Availability</a></li>
                        </ul>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link-modern" href="tutor_verification.php">
                            <i class="fas fa-user-check me-2"></i>Verification
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link-modern" href="sessions.php">
                            <i class="fas fa-calendar-check me-2"></i>Sessions
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link-modern" href="reports.php">
                            <i class="fas fa-chart-bar me-2"></i>Reports
                        </a>
                    </li>
                </ul>
                
                <ul class="navbar-nav">
                    <li class="nav-item dropdown">
                        <a class="nav-link-modern dropdown-toggle" href="#" id="profileDropdown" role="button" data-bs-toggle="dropdown">
                            <i class="fas fa-user-shield me-2"></i><?php echo htmlspecialchars($_SESSION['user_name']); ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li class="dropdown-header">
                                <div class="d-flex align-items-center">
                                    <i class="fas fa-user-shield me-2"></i>
                                    <div>
                                        <div class="fw-bold"><?php echo htmlspecialchars($_SESSION['user_name']); ?></div>
                                        <small class="text-muted">Administrator</small>
                                    </div>
                                </div>
                            </li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="settings.php"><i class="fas fa-cog me-2"></i>Settings</a></li>
                            <li><hr class="dropdown-divider">
                            <li><a class="dropdown-item text-danger" href="../logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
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
                            <li class="breadcrumb-item active"><i class="fas fa-calendar-alt me-1"></i>View Availability</li>
                        </ol>
                    </nav>
                    <h1 class="welcome-title-modern mb-3">
                        <i class="fas fa-calendar-alt me-3"></i>View Tutor Availability
                    </h1>
                    <p class="welcome-subtitle-modern mb-0">
                        Monitor tutor availability schedules and status
                    </p>
                </div>
            </div>
        </div>

        <!-- Error Alert -->
        <?php if (isset($error)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-triangle me-2"></i>
                <?php echo htmlspecialchars($error); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Search and Filters -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="content-card-modern search-card fade-in">
                    <div class="card-body">
                        <form method="GET" action="view_availability.php" class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label">
                                    <i class="fas fa-search me-1"></i>Search Tutors
                                </label>
                                <div class="input-group">
                                    <span class="input-group-text">
                                        <i class="fas fa-user"></i>
                                    </span>
                                    <input type="text" class="form-control" name="search" 
                                           value="<?php echo htmlspecialchars($search); ?>" 
                                           placeholder="Name or email...">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">
                                    <i class="fas fa-filter me-1"></i>Status Filter
                                </label>
                                <select class="form-select" name="status">
                                    <option value="all" <?php echo $filter_status === 'all' ? 'selected' : ''; ?>>All Tutors</option>
                                    <option value="available" <?php echo $filter_status === 'available' ? 'selected' : ''; ?>>Available Only</option>
                                    <option value="unavailable" <?php echo $filter_status === 'unavailable' ? 'selected' : ''; ?>>Unavailable Only</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">&nbsp;</label>
                                <div class="d-grid">
                                    <button type="submit" class="btn btn-primary btn-lg" id="searchTutors">
                                        <i class="fas fa-search me-1"></i>Search
                                    </button>
                                </div>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label">&nbsp;</label>
                                <div class="d-grid">
                                    <a href="view_availability.php" class="btn btn-outline-secondary btn-lg">
                                        <i class="fas fa-times me-1"></i>Clear
                                    </a>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Tutor List -->
            <div class="col-lg-4 mb-4">
                <div class="content-card-modern">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5>
                            <i class="fas fa-users"></i>Tutors
                        </h5>
                        <span class="badge bg-primary"><?php echo count($tutors); ?></span>
                    </div>
                    <div class="card-body" style="max-height: 600px; overflow-y: auto;">
                        <?php if (empty($tutors)): ?>
                            <div class="text-center py-4">
                                <i class="fas fa-user-times fa-3x text-muted mb-3"></i>
                                <h6 class="text-muted">No tutors found</h6>
                                <p class="text-muted small">Try adjusting your search criteria.</p>
                            </div>
                        <?php else: ?>
                            <?php foreach ($tutors as $tutor): ?>
                                <div class="tutor-card fade-in <?php echo ($selected_tutor && $selected_tutor['id'] == $tutor['id']) ? 'selected' : ''; ?>">
                                    <div class="d-flex align-items-start mb-3">
                                        <div class="tutor-avatar">
                                            <?php echo strtoupper(substr($tutor['first_name'], 0, 1) . substr($tutor['last_name'], 0, 1)); ?>
                                        </div>
                                        <div class="flex-grow-1">
                                            <div class="d-flex justify-content-between align-items-start mb-2">
                                                <div>
                                                    <h6 class="mb-1 fw-bold"><?php echo htmlspecialchars($tutor['first_name'] . ' ' . $tutor['last_name']); ?></h6>
                                                    <p class="text-muted small mb-1">
                                                        <i class="fas fa-envelope me-1"></i>
                                                        <?php echo htmlspecialchars($tutor['email']); ?>
                                                    </p>
                                                </div>
                                                <div class="text-end">
                                                    <?php if ($tutor['is_available']): ?>
                                                        <span class="badge bg-success status-badge pulse">
                                                            <i class="fas fa-check-circle me-1"></i>Available
                                                        </span>
                                                    <?php else: ?>
                                                        <span class="badge bg-danger status-badge">
                                                            <i class="fas fa-times-circle me-1"></i>Unavailable
                                                        </span>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                            
                                            <div class="row g-2 mb-3">
                                                <div class="col-6">
                                                    <div class="d-flex align-items-center">
                                                        <i class="fas fa-star text-warning me-1"></i>
                                                        <span class="small fw-bold"><?php echo number_format($tutor['rating'], 1); ?></span>
                                                        <span class="text-muted small ms-1">(<?php echo $tutor['total_sessions']; ?>)</span>
                                                    </div>
                                                </div>
                                                <div class="col-6">
                                                    <div class="small fw-bold text-success">
                                                        <i class="fas fa-dollar-sign me-1"></i>₱<?php echo number_format($tutor['hourly_rate']); ?>/hr
                                                    </div>
                                                </div>
                                            </div>
                                            
                                            <a href="?tutor_id=<?php echo $tutor['id']; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo urlencode($filter_status); ?>" 
                                               class="btn btn-primary btn-sm w-100">
                                                <i class="fas fa-calendar me-1"></i>View Schedule
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Availability Schedule -->
            <div class="col-lg-8">
                <?php if ($selected_tutor): ?>
                    <div class="tutor-info">
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <div>
                                <h4 class="mb-2">
                                    <i class="fas fa-user-circle me-2"></i>
                                    <?php echo htmlspecialchars($selected_tutor['first_name'] . ' ' . $selected_tutor['last_name']); ?>
                                </h4>
                                <p class="text-muted mb-2">
                                    <i class="fas fa-envelope me-1"></i>
                                    <?php echo htmlspecialchars($selected_tutor['email']); ?>
                                </p>
                            </div>
                            <div class="text-end">
                                <a href="view_availability.php" class="btn btn-outline-secondary btn-sm">
                                    <i class="fas fa-arrow-left me-1"></i>Back to List
                                </a>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-8">
                                <div class="d-flex gap-3 mb-3">
                                    <span class="badge bg-<?php echo $selected_tutor['is_available'] ? 'success' : 'danger'; ?> fs-6">
                                        <i class="fas fa-<?php echo $selected_tutor['is_available'] ? 'check-circle' : 'times-circle'; ?> me-1"></i>
                                        <?php echo $selected_tutor['is_available'] ? 'Available' : 'Unavailable'; ?>
                                    </span>
                                    <?php if ($selected_tutor['verification_status']): ?>
                                        <span class="badge bg-<?php echo $selected_tutor['verification_status'] === 'approved' ? 'success' : 'warning'; ?> fs-6">
                                            <i class="fas fa-<?php echo $selected_tutor['verification_status'] === 'approved' ? 'check-circle' : 'clock'; ?> me-1"></i>
                                            <?php echo ucfirst($selected_tutor['verification_status']); ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <?php if ($selected_tutor['bio']): ?>
                                    <p class="mb-0 small text-muted">
                                        <i class="fas fa-quote-left me-1"></i>
                                        <?php echo htmlspecialchars($selected_tutor['bio']); ?>
                                    </p>
                                <?php endif; ?>
                            </div>
                            <div class="col-md-4 text-md-end">
                                <div class="mb-2">
                                    <i class="fas fa-star text-warning"></i>
                                    <span class="fw-bold"><?php echo number_format($selected_tutor['rating'], 1); ?></span>
                                    <span class="text-muted small">(<?php echo $selected_tutor['total_sessions']; ?> sessions)</span>
                                </div>
                                <div class="mb-2">
                                    <i class="fas fa-dollar-sign text-success"></i>
                                    <span class="fw-bold h5">₱<?php echo number_format($selected_tutor['hourly_rate']); ?>/hour</span>
                                </div>
                                <div class="small text-muted">
                                    <i class="fas fa-calendar-plus me-1"></i>
                                    Joined: <?php echo date('M j, Y', strtotime($selected_tutor['created_at'])); ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="content-card-modern">
                        <div class="card-header">
                            <h5>
                                <i class="fas fa-calendar-week"></i>Weekly Availability Schedule
                            </h5>
                        </div>
                        <div class="card-body">
                            <?php if (empty($tutor_availability)): ?>
                                <div class="no-slots">
                                    <i class="fas fa-calendar-times fa-3x text-muted mb-3"></i>
                                    <h6 class="text-muted">No availability slots set</h6>
                                    <p class="text-muted">This tutor hasn't set their availability yet.</p>
                                </div>
                            <?php else: ?>
                                <div class="row">
                                    <?php
                                    $days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
                                    foreach ($days as $day):
                                        $day_slots = array_filter($tutor_availability, function($slot) use ($day) {
                                            return $slot['day_of_week'] === $day;
                                        });
                                    ?>
                                        <div class="col-md-6 col-lg-4 mb-4">
                                            <div class="day-header"><?php echo $day; ?></div>
                                            <?php if (empty($day_slots)): ?>
                                                <div class="no-slots">
                                                    <i class="fas fa-times-circle text-muted"></i>
                                                    <p class="small text-muted mb-0">No slots</p>
                                                </div>
                                            <?php else: ?>
                                                <?php foreach ($day_slots as $slot): ?>
                                                    <div class="availability-slot <?php echo $slot['slot_status']; ?> fade-in">
                                                        <div class="d-flex justify-content-between align-items-start mb-2">
                                                            <div class="availability-time">
                                                                <i class="fas fa-clock me-1"></i>
                                                                <?php echo date('g:i A', strtotime($slot['start_time'])); ?> - 
                                                                <?php echo date('g:i A', strtotime($slot['end_time'])); ?>
                                                            </div>
                                                            <span class="badge bg-<?php echo $slot['slot_status'] === 'active' ? 'success' : 'danger'; ?> status-badge">
                                                                <i class="fas fa-<?php echo $slot['slot_status'] === 'active' ? 'check-circle' : 'times-circle'; ?> me-1"></i>
                                                                <?php echo ucfirst($slot['slot_status']); ?>
                                                            </span>
                                                        </div>
                                                        <?php if ($slot['slot_name']): ?>
                                                            <div class="slot-name">
                                                                <i class="fas fa-tag me-1"></i>
                                                                <?php echo htmlspecialchars($slot['slot_name']); ?>
                                                            </div>
                                                        <?php endif; ?>
                                                        <?php if ($slot['notes']): ?>
                                                            <div class="slot-notes">
                                                                <i class="fas fa-sticky-note me-1"></i>
                                                                <?php echo htmlspecialchars($slot['notes']); ?>
                                                            </div>
                                                        <?php endif; ?>
                                                    </div>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="content-card-modern">
                        <div class="card-body text-center py-5">
                            <i class="fas fa-hand-pointer fa-3x text-muted mb-3"></i>
                            <h5 class="text-muted">Select a Tutor</h5>
                            <p class="text-muted">Choose a tutor from the list to view their availability schedule.</p>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/main.js"></script>
    <script src="../assets/js/chat-polling.js"></script>
    <script>
        // Prevent enhanced UI from interfering with search form
        document.addEventListener('DOMContentLoaded', function() {
            const searchForm = document.querySelector('form[action="view_availability.php"]');
            const searchButton = document.getElementById('searchTutors');
            
            if (searchForm && searchButton) {
                // Remove any click handlers that might interfere
                searchButton.addEventListener('click', function(e) {
                    // Allow the form to submit normally
                    searchForm.submit();
                }, true);
            }
        });

        // Modern UI Enhancements
        document.addEventListener('DOMContentLoaded', function() {
            // Add hover effects to tutor cards
            const tutorCards = document.querySelectorAll('.tutor-card');
            tutorCards.forEach(card => {
                card.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-5px)';
                });
                card.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0)';
                });
            });

            // Add hover effects to availability slots
            const availabilitySlots = document.querySelectorAll('.availability-slot');
            availabilitySlots.forEach(slot => {
                slot.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-3px)';
                });
                slot.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0)';
                });
            });

            // Add hover effects to day headers
            const dayHeaders = document.querySelectorAll('.day-header');
            dayHeaders.forEach(header => {
                header.addEventListener('mouseenter', function() {
                    this.style.transform = 'scale(1.02)';
                });
                header.addEventListener('mouseleave', function() {
                    this.style.transform = 'scale(1)';
                });
            });

            // Add active state to navigation
            const currentPage = window.location.pathname.split('/').pop();
            const navLinks = document.querySelectorAll('.nav-link-modern');
            navLinks.forEach(link => {
                if (link.getAttribute('href') === currentPage) {
                    link.classList.add('active');
                }
            });

            // Add smooth scrolling
            document.querySelectorAll('a[href^="#"]').forEach(anchor => {
                anchor.addEventListener('click', function (e) {
                    e.preventDefault();
                    const target = document.querySelector(this.getAttribute('href'));
                    if (target) {
                        target.scrollIntoView({
                            behavior: 'smooth',
                            block: 'start'
                        });
                    }
                });
            });
        });
    </script>
</body>
</html>
