<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

// Check if user is logged in and is a tutor
if (!isLoggedIn() || !hasRole('tutor')) {
    redirect('../login.php');
}

$user_id = $_SESSION['user_id'];
$success = '';
$error = '';

// Check for success message from redirect
if (isset($_GET['success'])) {
    switch ($_GET['success']) {
        case 'slot_added':
            $success = 'Availability slot added successfully!';
            break;
        case 'slot_toggled':
            $success = 'Slot status updated successfully!';
            break;
        case 'slot_deleted':
            $success = 'Availability slot deleted successfully!';
            break;
    }
}

// Get tutor profile and availability data
try {
    $db = new Database();
    $conn = $db->getConnection();
    
    // Get tutor profile
    $stmt = $conn->prepare("
        SELECT u.*, tp.* 
        FROM users u 
        LEFT JOIN tutor_profiles tp ON u.id = tp.user_id 
        WHERE u.id = ?
    ");
    $stmt->execute([$user_id]);
    $user_profile = $stmt->fetch();
    
    
    // Get current availability slots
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
    $stmt->execute([$user_id]);
    $availability_slots = $stmt->fetchAll();
    
} catch (Exception $e) {
    $error = 'An error occurred while loading your availability data.';
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    
    if ($action === 'add_availability_slot') {
        $day_of_week = sanitizeInput($_POST['day_of_week'] ?? '');
        $start_time = sanitizeInput($_POST['start_time'] ?? '');
        $end_time = sanitizeInput($_POST['end_time'] ?? '');
        $slot_name = sanitizeInput($_POST['slot_name'] ?? '');
        $notes = sanitizeInput($_POST['notes'] ?? '');
        
        
        if (empty($day_of_week) || empty($start_time) || empty($end_time)) {
            $error = 'Please fill in all required fields.';
        } else {
            try {
                $stmt = $conn->prepare("
                    INSERT INTO availability_slots (tutor_id, day_of_week, start_time, end_time, slot_name, notes, slot_status)
                    VALUES (?, ?, ?, ?, ?, ?, ?)
                ");
                $result = $stmt->execute([$user_id, $day_of_week, $start_time, $end_time, $slot_name, $notes, 'active']);
                
                if ($result) {
                    $success = 'Availability slot added successfully!';
                    
                    // Redirect to refresh the page and show the new slot
                    header('Location: availability_enhanced.php?success=slot_added');
                    exit;
                } else {
                    $error = 'Failed to add availability slot.';
                }
                
            } catch (Exception $e) {
                $error = 'Failed to add availability slot: ' . $e->getMessage();
            }
        }
    }
    
    elseif ($action === 'toggle_slot_status') {
        $slot_id = (int)($_POST['slot_id'] ?? 0);
        
        
        try {
            // Get current status
            $stmt = $conn->prepare("SELECT slot_status FROM availability_slots WHERE id = ? AND tutor_id = ?");
            $stmt->execute([$slot_id, $user_id]);
            $slot = $stmt->fetch();
            
            if ($slot) {
                $new_status = $slot['slot_status'] === 'active' ? 'inactive' : 'active';
                
                $stmt = $conn->prepare("UPDATE availability_slots SET slot_status = ? WHERE id = ? AND tutor_id = ?");
                $result = $stmt->execute([$new_status, $slot_id, $user_id]);
                
                if ($result) {
                    // Redirect to show success message
                    header('Location: availability_enhanced.php?success=slot_toggled');
                    exit;
                } else {
                    $error = 'Failed to update slot status.';
                }
            } else {
                $error = 'Slot not found.';
            }
            
        } catch (Exception $e) {
            $error = 'Failed to toggle slot status: ' . $e->getMessage();
        }
    }
    
    elseif ($action === 'delete_availability_slot') {
        $slot_id = (int)($_POST['slot_id'] ?? 0);
        
        
        try {
            $stmt = $conn->prepare("DELETE FROM availability_slots WHERE id = ? AND tutor_id = ?");
            $result = $stmt->execute([$slot_id, $user_id]);
            
            if ($result && $stmt->rowCount() > 0) {
                // Redirect to show success message
                header('Location: availability_enhanced.php?success=slot_deleted');
                exit;
            } else {
                $error = 'Slot not found or already deleted.';
            }
            
        } catch (Exception $e) {
            $error = 'Failed to delete availability slot: ' . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Availability Management - CoTE Tutoring Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
    <style>
        /* Modern Dashboard Styles */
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
            background: linear-gradient(135deg, #667eea, #764ba2, #ffc107);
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
            background: linear-gradient(135deg, rgba(102, 126, 234, 0.2), rgba(118, 75, 162, 0.2));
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

        .btn-modern-dashboard {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 0.75rem 1.5rem;
            border-radius: 50px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
            border: none;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);
        }

        .btn-modern-dashboard:hover {
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(102, 126, 234, 0.6);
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

        /* Enhanced Navigation Styles */
        .navbar-modern {
            backdrop-filter: blur(20px);
            background: rgba(255, 255, 255, 0.1);
            border-bottom: 1px solid rgba(255, 255, 255, 0.2);
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3);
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
        }

        .navbar-modern .navbar-nav {
            display: flex;
            align-items: center;
            gap: 0.25rem;
            margin: 0;
        }

        .nav-link-modern {
            color: rgba(255, 255, 255, 0.9);
            font-weight: 500;
            padding: 0.5rem 0.75rem;
            border-radius: 25px;
            transition: all 0.3s ease;
            position: relative;
            margin: 0;
        }

        .nav-link-modern:hover {
            color: white;
            background: rgba(255, 255, 255, 0.1);
            transform: translateY(-2px);
        }

        .nav-link-modern.active {
            color: white !important;
            background: rgba(102, 126, 234, 0.3);
            border: 1px solid rgba(102, 126, 234, 0.5);
            font-weight: 600;
        }

        .navbar-brand-modern {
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
            background: linear-gradient(135deg, #667eea, #764ba2, #ffc107);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .navbar-toggler-modern {
            border: none;
            padding: 0.5rem;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 10px;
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

        /* Dropdown Styling */
        .dropdown-menu {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 15px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.3);
            margin-top: 0.5rem;
        }

        .dropdown-header {
            background: linear-gradient(135deg, rgba(102, 126, 234, 0.1), rgba(118, 75, 162, 0.1));
            color: #374151;
            font-weight: 600;
            border-radius: 15px 15px 0 0;
            margin: -1px -1px 0 -1px;
        }

        .dropdown-item {
            transition: all 0.3s ease;
            border-radius: 8px;
            margin: 2px 8px;
            padding: 0.75rem 1rem;
            color: #374151;
        }

        .dropdown-item:hover {
            background: rgba(102, 126, 234, 0.1);
            transform: translateX(5px);
            color: #1f2937;
        }

        .dropdown-item.text-danger:hover {
            background: rgba(239, 68, 68, 0.1);
            color: #dc2626 !important;
        }

        /* Form Styling */
        .form-control, .form-select {
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            color: white;
            border-radius: 10px;
        }

        .form-control:focus, .form-select:focus {
            background: rgba(255, 255, 255, 0.15);
            border-color: rgba(102, 126, 234, 0.5);
            color: white;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }

        .form-control::placeholder {
            color: rgba(255, 255, 255, 0.6);
        }

        .form-label {
            color: white;
            font-weight: 500;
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

        /* Modern Modal Styling */
        .modal-content {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 20px;
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.4);
        }

        .modal-header {
            background: linear-gradient(135deg, rgba(102, 126, 234, 0.2), rgba(118, 75, 162, 0.2));
            color: white;
            border-radius: 20px 20px 0 0;
            border: none;
            padding: 1.5rem;
        }

        .modal-title {
            color: white;
            font-weight: 700;
            margin: 0;
        }

        .modal-body {
            background: transparent;
            padding: 2rem;
            color: white;
        }

        .modal-footer {
            background: transparent;
            border: none;
            padding: 1.5rem 2rem 2rem 2rem;
        }

        .btn-close {
            filter: brightness(0) invert(1);
            opacity: 0.8;
        }

        .btn-close:hover {
            opacity: 1;
        }

        /* Modal Form Styling */
        .modal-body .form-label {
            color: white;
            font-weight: 500;
            margin-bottom: 0.5rem;
        }

        .modal-body .form-label i {
            color: rgba(102, 126, 234, 0.8);
            font-size: 0.9rem;
        }

        .modal-body .form-control,
        .modal-body .form-select {
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            color: white;
            border-radius: 10px;
        }

        .modal-body .form-control:focus,
        .modal-body .form-select:focus {
            background: rgba(255, 255, 255, 0.15);
            border-color: rgba(102, 126, 234, 0.5);
            color: white;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }

        .modal-body .form-control::placeholder {
            color: rgba(255, 255, 255, 0.6);
        }

        .modal-body .invalid-feedback {
            color: #ff6b6b;
            font-size: 0.875rem;
        }

        /* Modal Button Styling */
        .modal-footer .btn {
            border-radius: 50px;
            padding: 0.75rem 1.5rem;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .modal-footer .btn-secondary {
            background: rgba(255, 255, 255, 0.1);
            border: 2px solid rgba(255, 255, 255, 0.3);
            color: white;
        }

        .modal-footer .btn-secondary:hover {
            background: rgba(255, 255, 255, 0.2);
            border-color: rgba(255, 255, 255, 0.5);
            color: white;
        }

        .modal-footer .btn-success {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            color: white;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);
        }

        .modal-footer .btn-success:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(102, 126, 234, 0.6);
            color: white;
        }

        /* Dropdown Options Styling */
        .modal-body .form-select option {
            background: rgba(30, 30, 30, 0.95);
            color: white;
            padding: 0.5rem;
        }

        .modal-body .form-select option:hover {
            background: rgba(102, 126, 234, 0.3);
            color: white;
        }

        .modal-body .form-select option:checked {
            background: rgba(102, 126, 234, 0.5);
            color: white;
        }

        /* Time Input Styling */
        .modal-body input[type="time"] {
            color-scheme: dark;
        }

        .modal-body input[type="time"]::-webkit-calendar-picker-indicator {
            filter: invert(1);
        }

        /* Textarea Styling */
        .modal-body textarea {
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            color: white;
            border-radius: 10px;
            resize: vertical;
        }

        .modal-body textarea:focus {
            background: rgba(255, 255, 255, 0.15);
            border-color: rgba(102, 126, 234, 0.5);
            color: white;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }

        .modal-body textarea::placeholder {
            color: rgba(255, 255, 255, 0.6);
        }

        /* Additional Form Element Fixes */
        .modal-body .form-control:not(:focus) {
            background: rgba(255, 255, 255, 0.1) !important;
            color: white !important;
        }

        .modal-body .form-select:not(:focus) {
            background: rgba(255, 255, 255, 0.1) !important;
            color: white !important;
        }

        /* Additional Dropdown Styling */
        .modal-body .form-select {
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16'%3e%3cpath fill='none' stroke='%23ffffff' stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='m1 6 7 7 7-7'/%3e%3c/svg%3e");
            background-repeat: no-repeat;
            background-position: right 0.75rem center;
            background-size: 16px 12px;
        }

        /* Ensure dropdown options are dark */
        .modal-body select.form-select option {
            background-color: rgba(30, 30, 30, 0.95) !important;
            color: white !important;
        }

        /* Fix for webkit browsers */
        .modal-body .form-select option {
            background: rgba(30, 30, 30, 0.95) !important;
            color: white !important;
        }

        /* Additional input styling */
        .modal-body input[type="text"],
        .modal-body input[type="time"] {
            background: rgba(255, 255, 255, 0.1) !important;
            border: 1px solid rgba(255, 255, 255, 0.2) !important;
            color: white !important;
        }

        .modal-body input[type="text"]:focus,
        .modal-body input[type="time"]:focus {
            background: rgba(255, 255, 255, 0.15) !important;
            border-color: rgba(102, 126, 234, 0.5) !important;
            color: white !important;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25) !important;
        }
        .availability-card {
            border-left: 4px solid #007bff;
        }
        .slot-card {
            border: 1px solid #dee2e6;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 10px;
            background: #f8f9fa;
            word-wrap: break-word;
            overflow-wrap: break-word;
            max-width: 100%;
            overflow: hidden;
        }
        .slot-card.active {
            border-left: 4px solid #28a745;
        }
        .slot-card.inactive {
            border-left: 4px solid #dc3545;
            opacity: 0.7;
        }
        .slot-card.break {
            border-left: 4px solid #ffc107;
        }
        .status-badge {
            font-size: 0.8rem;
        }
        .slot-actions {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .delete-btn {
            width: 32px;
            height: 32px;
            padding: 0;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .status-badge {
            min-width: 80px;
            text-align: center;
        }
        .slot-name {
            font-size: 0.9rem;
            font-weight: 500;
            color: #495057;
            word-wrap: break-word;
            overflow-wrap: break-word;
            max-width: 100%;
        }
        .slot-notes {
            font-size: 0.8rem;
            color: #6c757d;
            word-wrap: break-word;
            overflow-wrap: break-word;
            max-width: 100%;
            line-height: 1.3;
            white-space: pre-wrap;
            word-break: break-word;
            overflow: hidden;
        }
        .read-more-btn {
            font-size: 0.75rem;
            padding: 2px 6px;
            margin-left: 5px;
            background: #e9ecef;
            border: 1px solid #ced4da;
            border-radius: 3px;
            cursor: pointer;
            color: #495057;
        }
        .read-more-btn:hover {
            background: #dee2e6;
        }
        .full-text {
            display: none;
        }
        .truncated-text {
            display: inline;
        }
        .slot-card .d-flex {
            flex-wrap: wrap;
            max-width: 100%;
        }
        .slot-card .slot-actions {
            flex-shrink: 0;
            margin-top: 8px;
        }
        .slot-card > div {
            max-width: 100%;
            overflow: hidden;
        }
        .slot-card .slot-name,
        .slot-card .slot-notes {
            max-width: calc(100% - 20px);
            display: block;
        }
        @media (max-width: 768px) {
            .slot-card .d-flex {
                flex-direction: column;
            }
            .slot-card .slot-actions {
                margin-top: 10px;
                align-self: flex-start;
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
                    <li class="nav-item">
                        <a class="nav-link-modern" href="session_requests.php">
                            <i class="fas fa-inbox me-1"></i>Session Requests
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link-modern" href="my_sessions.php">
                            <i class="fas fa-calendar-alt me-1"></i>My Sessions
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link-modern" href="earnings.php">
                            <i class="fas fa-dollar-sign me-1"></i>Earnings
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link-modern active" href="availability.php">
                            <i class="fas fa-clock me-1"></i>Availability
                        </a>
                    </li>
                    <!-- User Profile -->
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

    <!-- Main Content -->
    <div class="container-fluid dashboard-container" style="padding-top: 100px; position: relative; z-index: 2;">
        <!-- Alerts -->
        <?php if (!empty($success)): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle me-2"></i>
                <?php echo htmlspecialchars($success); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($error)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-triangle me-2"></i>
                <?php echo htmlspecialchars($error); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        

        <!-- Header -->
        <div class="dashboard-welcome-modern">
            <h2 class="welcome-title-modern">
                <i class="fas fa-clock me-2"></i>Availability Schedule
            </h2>
            <p class="welcome-subtitle-modern">
                Manage your weekly availability schedule
            </p>
        </div>


        <!-- Availability Slots -->
        <div class="row">
            <div class="col-12">
                <div class="content-card-modern">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">
                            <i class="fas fa-calendar-alt me-2"></i>Weekly Availability Schedule
                        </h5>
                        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addSlotModal">
                            <i class="fas fa-plus me-1"></i>Add Time Slot
                        </button>
                    </div>
                    <div class="card-body">
                        <?php if (empty($availability_slots)): ?>
                            <div class="text-center py-4">
                                <i class="fas fa-calendar-times fa-3x text-muted mb-3"></i>
                                <h5 class="text-muted">No availability slots set</h5>
                                <p class="text-muted">Add your available time slots to start receiving session requests.</p>
                            </div>
                        <?php else: ?>
                            <div class="row">
                                <?php
                                $days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
                                foreach ($days as $day):
                                    $day_slots = array_filter($availability_slots, function($slot) use ($day) {
                                        return $slot['day_of_week'] === $day;
                                    });
                                ?>
                                    <div class="col-md-6 col-lg-4 mb-4">
                                        <div class="content-card-modern">
                                            <div class="card-header">
                                                <h6 class="mb-0"><?php echo $day; ?></h6>
                                            </div>
                                            <div class="card-body">
                                                <?php if (empty($day_slots)): ?>
                                                    <p class="text-muted small">No slots available</p>
                                                <?php else: ?>
                                                    <?php foreach ($day_slots as $slot): ?>
                                                        <div class="slot-card <?php echo $slot['slot_status']; ?>">
                                                            <div class="d-flex justify-content-between align-items-start">
                                                                <div>
                                                                    <div class="fw-bold">
                                                                        <?php echo date('g:i A', strtotime($slot['start_time'])); ?> - 
                                                                        <?php echo date('g:i A', strtotime($slot['end_time'])); ?>
                                                                    </div>
                                                                    <?php if ($slot['slot_name']): ?>
                                                                        <div class="slot-name">
                                                                            <?php 
                                                                            $slot_name = htmlspecialchars($slot['slot_name']);
                                                                            if (strlen($slot_name) > 50): 
                                                                            ?>
                                                                                <span class="truncated-text"><?php echo substr($slot_name, 0, 50); ?>...</span>
                                                                                <span class="full-text"><?php echo $slot_name; ?></span>
                                                                                <button class="read-more-btn" onclick="toggleText(this)">Read More</button>
                                                                            <?php else: ?>
                                                                                <?php echo $slot_name; ?>
                                                                            <?php endif; ?>
                                                                        </div>
                                                                    <?php endif; ?>
                                                                    <?php if ($slot['notes']): ?>
                                                                        <div class="slot-notes">
                                                                            <?php 
                                                                            $notes = htmlspecialchars($slot['notes']);
                                                                            if (strlen($notes) > 80): 
                                                                            ?>
                                                                                <span class="truncated-text"><?php echo substr($notes, 0, 80); ?>...</span>
                                                                                <span class="full-text"><?php echo $notes; ?></span>
                                                                                <button class="read-more-btn" onclick="toggleText(this)">Read More</button>
                                                                            <?php else: ?>
                                                                                <?php echo $notes; ?>
                                                                            <?php endif; ?>
                                                                        </div>
                                                                    <?php endif; ?>
                                                                </div>
                                                                <div class="slot-actions">
                                                                    <form method="POST" action="" class="d-inline" onsubmit="return confirm('Toggle this slot status?')">
                                                                        <input type="hidden" name="action" value="toggle_slot_status">
                                                                        <input type="hidden" name="slot_id" value="<?php echo $slot['id']; ?>">
                                                                        <button type="submit" class="btn badge status-badge rounded-pill px-3 py-2 fw-bold border-0 bg-<?php 
                                                                            echo $slot['slot_status'] === 'active' ? 'success' : 
                                                                            ($slot['slot_status'] === 'inactive' ? 'danger' : 'warning'); 
                                                                        ?>" title="Click to toggle status">
                                                                            <i class="fas fa-<?php echo $slot['slot_status'] === 'active' ? 'check-circle' : 'times-circle'; ?> me-1"></i>
                                                                            <?php echo ucfirst($slot['slot_status']); ?>
                                                                        </button>
                                                                    </form>
                                                                    <form method="POST" action="" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this slot?')">
                                                                        <input type="hidden" name="action" value="delete_availability_slot">
                                                                        <input type="hidden" name="slot_id" value="<?php echo $slot['id']; ?>">
                                                                        <button type="submit" class="btn btn-sm btn-danger delete-btn rounded-circle" title="Delete this slot">
                                                                            <i class="fas fa-trash"></i>
                                                                        </button>
                                                                    </form>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    <?php endforeach; ?>
                                                <?php endif; ?>
                                            </div>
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

    <!-- Add Slot Modal -->
    <div class="modal fade" id="addSlotModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-plus me-2"></i>Add Availability Slot
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="availability_enhanced.php">
                    <input type="hidden" name="action" value="add_availability_slot">
                    
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">
                                    <i class="fas fa-calendar-day me-2"></i>Day of Week *
                                </label>
                                <select class="form-select" name="day_of_week" required>
                                    <option value="">Select Day</option>
                                    <option value="Monday">Monday</option>
                                    <option value="Tuesday">Tuesday</option>
                                    <option value="Wednesday">Wednesday</option>
                                    <option value="Thursday">Thursday</option>
                                    <option value="Friday">Friday</option>
                                    <option value="Saturday">Saturday</option>
                                    <option value="Sunday">Sunday</option>
                                </select>
                                <div class="invalid-feedback">Please select a day of the week.</div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">
                                    <i class="fas fa-tag me-2"></i>Slot Name
                                </label>
                                <input type="text" class="form-control" name="slot_name" 
                                       placeholder="e.g., Morning Session">
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">
                                    <i class="fas fa-clock me-2"></i>Start Time *
                                </label>
                                <input type="time" class="form-control" name="start_time" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">
                                    <i class="fas fa-clock me-2"></i>End Time *
                                </label>
                                <input type="time" class="form-control" name="end_time" required>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">
                                <i class="fas fa-sticky-note me-2"></i>Notes
                            </label>
                            <textarea class="form-control" name="notes" rows="2" 
                                      placeholder="Any additional notes about this time slot..."></textarea>
                        </div>
                    </div>
                    
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-success">
                            <i class="fas fa-plus me-1"></i>Add Slot
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- <script src="../assets/js/main.js"></script> --> <!-- Disabled to prevent form submission interference -->
    <script src="../assets/js/chat-polling.js"></script>
    <script>
        // Auto-hide alerts after 3 seconds
        setTimeout(function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(function(alert) {
                const bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            });
        }, 3000);
        
        
        
        // Form validation
        document.getElementById('addSlotModal').addEventListener('shown.bs.modal', function() {
            const form = this.querySelector('form');
            const startTimeInput = form.querySelector('input[name="start_time"]');
            const endTimeInput = form.querySelector('input[name="end_time"]');
            const slotNameInput = form.querySelector('input[name="slot_name"]');
            const notesInput = form.querySelector('textarea[name="notes"]');
            
            // Add validation for time range
            function validateTimeRange() {
                const startTime = startTimeInput.value;
                const endTime = endTimeInput.value;
                
                if (startTime && endTime) {
                    const start = new Date('2000-01-01T' + startTime);
                    const end = new Date('2000-01-01T' + endTime);
                    
                    if (start >= end) {
                        endTimeInput.setCustomValidity('End time must be after start time');
                        endTimeInput.reportValidity();
                        return false;
                    } else {
                        endTimeInput.setCustomValidity('');
                    }
                }
                return true;
            }
            
            // Add validation for text length
            function validateTextLength(input, maxLength, fieldName) {
                if (input.value.length > maxLength) {
                    input.setCustomValidity(`${fieldName} must be ${maxLength} characters or less`);
                    input.reportValidity();
                    return false;
                } else {
                    input.setCustomValidity('');
                    return true;
                }
            }
            
            // Add event listeners
            startTimeInput.addEventListener('change', validateTimeRange);
            endTimeInput.addEventListener('change', validateTimeRange);
            slotNameInput.addEventListener('input', function() {
                validateTextLength(this, 100, 'Slot name');
            });
            notesInput.addEventListener('input', function() {
                validateTextLength(this, 500, 'Notes');
            });
            
            // Form submission validation
            form.addEventListener('submit', function(e) {
                if (!validateTimeRange()) {
                    e.preventDefault();
                    return false;
                }
                
                if (!validateTextLength(slotNameInput, 100, 'Slot name')) {
                    e.preventDefault();
                    return false;
                }
                
                if (!validateTextLength(notesInput, 500, 'Notes')) {
                    e.preventDefault();
                    return false;
                }
            });
        });
        
        // Toggle text function for Read More/Read Less
        window.toggleText = function(button) {
            const container = button.parentElement;
            const truncatedText = container.querySelector('.truncated-text');
            const fullText = container.querySelector('.full-text');
            
            if (truncatedText.style.display === 'none') {
                // Show truncated, hide full
                truncatedText.style.display = 'inline';
                fullText.style.display = 'none';
                button.textContent = 'Read More';
            } else {
                // Show full, hide truncated
                truncatedText.style.display = 'none';
                fullText.style.display = 'inline';
                button.textContent = 'Read Less';
            }
        };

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
        
        // Simple modal reset when closed
        document.getElementById('addSlotModal').addEventListener('hidden.bs.modal', function() {
            const form = this.querySelector('form');
            if (form) {
                form.reset();
                // Clear any custom validity messages
                const inputs = form.querySelectorAll('input, textarea');
                inputs.forEach(input => input.setCustomValidity(''));
            }
        });
    </script>
</body>
</html>
