<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

// Check if user is logged in and is an admin
if (!isLoggedIn() || !hasRole('admin')) {
    redirect('../login.php');
}

$user_id = $_SESSION['user_id'];
$success = '';
$error = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    try {
        $db = new Database();
        $conn = $db->getConnection();
        
        switch ($action) {
            case 'update_general_settings':
                $settings = [
                    'platform_name' => sanitizeInput($_POST['platform_name']),
                    'platform_description' => sanitizeInput($_POST['platform_description']),
                    'contact_email' => sanitizeInput($_POST['contact_email']),
                    'max_session_duration' => (int)$_POST['max_session_duration'],
                    'min_session_duration' => (int)$_POST['min_session_duration'],
                    'max_booking_advance_days' => (int)$_POST['max_booking_advance_days'],
                    'cancellation_hours_limit' => (int)$_POST['cancellation_hours_limit']
                ];
                
                foreach ($settings as $key => $value) {
                    $stmt = $conn->prepare("
                        INSERT INTO system_settings (setting_key, setting_value) 
                        VALUES (?, ?) 
                        ON DUPLICATE KEY UPDATE setting_value = ?
                    ");
                    $stmt->execute([$key, $value, $value]);
                }
                
                $success = 'General settings updated successfully';
                break;
                
            case 'update_tutor_settings':
                $settings = [
                    'tutor_verification_required' => isset($_POST['tutor_verification_required']) ? 1 : 0,
                    'tutor_auto_approval' => isset($_POST['tutor_auto_approval']) ? 1 : 0,
                    'tutor_hourly_rate_min' => (float)$_POST['tutor_hourly_rate_min'],
                    'tutor_hourly_rate_max' => (float)$_POST['tutor_hourly_rate_max'],
                    'tutor_commission_rate' => (float)$_POST['tutor_commission_rate']
                ];
                
                foreach ($settings as $key => $value) {
                    $stmt = $conn->prepare("
                        INSERT INTO system_settings (setting_key, setting_value) 
                        VALUES (?, ?) 
                        ON DUPLICATE KEY UPDATE setting_value = ?
                    ");
                    $stmt->execute([$key, $value, $value]);
                }
                
                $success = 'Tutor settings updated successfully';
                break;
                
            case 'update_notification_settings':
                $settings = [
                    'email_notifications' => isset($_POST['email_notifications']) ? 1 : 0,
                    'notification_frequency' => sanitizeInput($_POST['notification_frequency']),
                    'admin_notification_email' => sanitizeInput($_POST['admin_notification_email'])
                ];
                
                foreach ($settings as $key => $value) {
                    $stmt = $conn->prepare("
                        INSERT INTO system_settings (setting_key, setting_value) 
                        VALUES (?, ?) 
                        ON DUPLICATE KEY UPDATE setting_value = ?
                    ");
                    $stmt->execute([$key, $value, $value]);
                }
                
                $success = 'Notification settings updated successfully';
                break;
                
            case 'update_security_settings':
                $settings = [
                    'session_timeout' => (int)$_POST['session_timeout'],
                    'max_login_attempts' => (int)$_POST['max_login_attempts'],
                    'password_min_length' => (int)$_POST['password_min_length'],
                    'require_2fa' => isset($_POST['require_2fa']) ? 1 : 0,
                    'maintenance_mode' => isset($_POST['maintenance_mode']) ? 1 : 0
                ];
                
                foreach ($settings as $key => $value) {
                    $stmt = $conn->prepare("
                        INSERT INTO system_settings (setting_key, setting_value) 
                        VALUES (?, ?) 
                        ON DUPLICATE KEY UPDATE setting_value = ?
                    ");
                    $stmt->execute([$key, $value, $value]);
                }
                
                $success = 'Security settings updated successfully';
                break;
        }
        
    } catch (Exception $e) {
        $error = 'Failed to update settings. Please try again.';
    }
}

// Get current settings
try {
    $db = new Database();
    $conn = $db->getConnection();
    
    $stmt = $conn->prepare("SELECT setting_key, setting_value FROM system_settings");
    $stmt->execute();
    $settings_data = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    
    // Set default values if not exists
    $settings = array_merge([
        'platform_name' => 'CTU Tutoring Portal',
        'platform_description' => 'Connect students with verified tutors for personalized learning',
        'contact_email' => 'admin@ctu.edu.ph',
        'max_session_duration' => '120',
        'min_session_duration' => '30',
        'max_booking_advance_days' => '30',
        'cancellation_hours_limit' => '2',
        'tutor_verification_required' => '1',
        'tutor_auto_approval' => '0',
        'tutor_hourly_rate_min' => '200',
        'tutor_hourly_rate_max' => '2000',
        'tutor_commission_rate' => '10',
        'email_notifications' => '1',
        'notification_frequency' => 'immediate',
        'admin_notification_email' => 'admin@ctu.edu.ph',
        'session_timeout' => '60',
        'max_login_attempts' => '5',
        'password_min_length' => '8',
        'require_2fa' => '0',
        'maintenance_mode' => '0'
    ], $settings_data);
    
} catch (Exception $e) {
    $error = 'Unable to load settings.';
    $settings = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings - CTU Tutoring Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
    <!-- Load jQuery and Bootstrap JS in head to ensure they're available when needed -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js" integrity="sha384-geWF76RCwLtnZ8qwWowPQNguL3RmwHVBC9FhGdlKrxdiJJigb/j/68SIy3Te4Bkz" crossorigin="anonymous"></script>
    <style>
        /* Modal Styles */
        .modal {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: 1050;
            overflow: auto;
            background-color: rgba(0,0,0,0.5);
        }
        
        .modal-dialog {
            margin: 1.75rem auto;
            max-width: 500px;
            position: relative;
            z-index: 1060;
        }
        
        .modal-content {
            background-color: #1a1a1a;
            color: #fff;
            border: 1px solid rgba(255,255,255,0.1);
            border-radius: 0.3rem;
        }
        
        .modal-header {
            border-bottom: 1px solid #333;
            padding: 1rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            background-color: #1a1a1a;
        }

        .modal-header h5,
        .modal-header .modal-title {
            color: white !important;
            font-weight: 600;
        }
        
        .modal-body {
            padding: 1rem;
            background-color: #000000;
            color: white;
        }

        .modal-body label {
            color: rgba(255, 255, 255, 0.9);
        }
        
        .modal-footer {
            border-top: 1px solid #333;
            padding: 0.75rem;
            display: flex;
            justify-content: flex-end;
            gap: 0.5rem;
            background-color: #1a1a1a;
        }
        
        .btn-close {
            filter: invert(1);
        }
        .form-control {
            background-color: #2a2a2a;
            border: 1px solid #444;
            color: #fff;
        }

        .form-control::placeholder {
            color: rgba(255, 255, 255, 0.5);
        }

        .form-control:focus {
            background-color: #333;
            color: #fff;
            border-color: #0d6efd;
            box-shadow: 0 0 0 0.25rem rgba(13, 110, 253, 0.25);
        }

        .form-select {
            background-color: #2a2a2a;
            border: 1px solid #444;
            color: #fff;
        }

        .form-select option {
            background-color: #2a2a2a;
            color: #fff;
        }

        .form-select:focus {
            background-color: #333;
            color: #fff;
            border-color: #0d6efd;
            box-shadow: 0 0 0 0.25rem rgba(13, 110, 253, 0.25);
        }

        .form-text {
            color: rgba(255, 255, 255, 0.7) !important;
        }

        input[type="number"]::-webkit-outer-spin-button,
        input[type="number"]::-webkit-inner-spin-button {
            opacity: 1;
            height: auto;
        }

        /* Tab Navigation Styles */
        .nav-tabs {
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .nav-tabs .nav-link {
            color: rgba(255, 255, 255, 0.7);
            border: none;
            border-bottom: 2px solid transparent;
        }

        .nav-tabs .nav-link:hover {
            color: rgba(255, 255, 255, 0.9);
            border-color: rgba(255, 255, 255, 0.2);
        }

        .nav-tabs .nav-link.active {
            color: white;
            background-color: transparent;
            border-color: #20c997;
        }

        .tab-pane {
            color: rgba(255, 255, 255, 0.9);
        }

        .tab-pane h5,
        .tab-pane h6 {
            color: white;
        }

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
            color: rgba(255, 255, 255, 0.9) !important;
        }

        .dropdown-item i {
            color: rgba(255, 255, 255, 0.9) !important;
        }

        .dropdown-item:hover {
            background: #444444;
            transform: translateX(5px);
            color: white !important;
        }

        .dropdown-item:hover i {
            color: white !important;
        }

        .dropdown-item.text-danger:hover {
            background: rgba(239, 68, 68, 0.1);
            color: #dc2626 !important;
        }

        .dropdown-item.text-danger:hover i {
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

        /* Button Styles */
        .btn {
            font-weight: 600;
            cursor: pointer;
        }

        .btn-primary {
            background-color: #20c997 !important;
            border-color: #20c997 !important;
            color: white !important;
        }

        .btn-primary:hover {
            background-color: #1a9f7a !important;
            border-color: #1a9f7a !important;
            color: white !important;
        }

        .btn-secondary {
            background-color: #6c757d !important;
            border-color: #6c757d !important;
            color: white !important;
        }

        .btn-secondary:hover {
            background-color: #5a6268 !important;
            border-color: #5a6268 !important;
            color: white !important;
        }

        .btn-light {
            background-color: #f8f9fa !important;
            border-color: #f8f9fa !important;
            color: #000 !important;
        }

        .btn-light:hover {
            background-color: #e2e6ea !important;
            border-color: #e2e6ea !important;
            color: #000 !important;
        }

        .btn-outline-danger {
            color: #dc3545 !important;
            border-color: #dc3545 !important;
        }

        .btn-outline-danger:hover {
            background-color: #dc3545 !important;
            color: white !important;
            border-color: #dc3545 !important;
        }

        .btn-sm {
            font-size: 0.875rem;
            padding: 0.25rem 0.5rem;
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
            color: rgba(255, 255, 255, 0.9) !important;
        }

        .list-group-item:hover {
            background: rgba(255, 255, 255, 0.1);
            transform: translateX(5px);
            border-color: rgba(255, 255, 255, 0.2);
            color: white !important;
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

        .list-group-item i {
            color: rgba(255, 255, 255, 0.9) !important;
        }

        .list-group-item:hover i {
            color: white !important;
        }

        .list-group-item-action {
            color: rgba(255, 255, 255, 0.9) !important;
        }

        .list-group-item-action:hover {
            color: white !important;
        }

        .list-group-item-action.active {
            background: rgba(102, 126, 234, 0.3) !important;
            border-color: rgba(102, 126, 234, 0.5) !important;
            color: white !important;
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

        /* Form Check Styling */
        .form-check {
            padding-left: 0;
            margin-bottom: 0.5rem;
        }

        .form-check-input {
            width: 3em;
            height: 1.5em;
            margin-top: 0.25em;
            margin-left: 0;
            background-color: rgba(255, 255, 255, 0.2);
            border: 1px solid rgba(255, 255, 255, 0.3);
            cursor: pointer;
        }

        .form-check-input:checked {
            background-color: #667eea;
            border-color: #667eea;
        }

        .form-check-input:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }

        .form-check-label {
            color: rgba(255, 255, 255, 0.9);
            font-weight: 500;
            padding-left: 0.5rem;
            cursor: pointer;
            margin-bottom: 0;
        }

        .form-check-label:hover {
            color: white;
        }

        .form-switch .form-check-input {
            background-image: none;
        }

        .form-switch .form-check-input::before,
        .form-switch .form-check-input::after {
            content: none !important;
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
<body class="landing-body">
    <!-- Animated Background -->
    <div class="landing-background">
        <div class="grid-overlay"></div>
    </div>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-modern fixed-top">
        <div class="container-fluid px-4">
            <a class="navbar-brand-modern" href="../index.php">
                <img src="../assets/images/ctu-logo.png" alt="CTU Logo" class="ctu-logo-nav">
                <span class="brand-text">CTU Tutoring Portal</span>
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
                        <a class="nav-link-modern" href="reports.php">
                            <i class="fas fa-chart-bar me-1"></i>Reports
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link-modern active" href="settings.php">
                            <i class="fas fa-cog me-1"></i>Settings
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
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h2 class="welcome-title-modern">System Settings</h2>
                    <p class="welcome-subtitle-modern">
                        Configure platform settings and preferences for the tutoring system.
                    </p>
                </div>
                <div class="col-md-4 text-md-end">
                    <div class="d-flex gap-2 justify-content-md-end">
                        <a href="dashboard.php" class="btn-modern-dashboard">
                            <i class="fas fa-tachometer-alt me-2"></i>
                            Back to Dashboard
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <?php if ($success): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle me-2"></i>
                <?php echo htmlspecialchars($success); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-circle me-2"></i>
                <?php echo htmlspecialchars($error); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="row">
            <!-- Settings Navigation -->
            <div class="col-lg-3 mb-4">
                <div class="content-card-modern">
                    <div class="card-header">
                        <h6 class="mb-0">Settings Categories</h6>
                    </div>
                    <div class="list-group list-group-flush">
                        <a class="list-group-item list-group-item-action active" href="#general" data-bs-toggle="tab" onclick="window.location.hash='#general';">
                            <i class="fas fa-globe me-2"></i>General
                        </a>
                        <a class="list-group-item list-group-item-action" href="#tutor" data-bs-toggle="tab" onclick="window.location.hash='#tutor';">
                            <i class="fas fa-chalkboard-teacher me-2"></i>Tutor Settings
                        </a>
                        <a class="list-group-item list-group-item-action" href="#notifications" data-bs-toggle="tab" onclick="window.location.hash='#notifications';">
                            <i class="fas fa-bell me-2"></i>Notifications
                        </a>
                        <a class="list-group-item list-group-item-action" href="#security" data-bs-toggle="tab" onclick="window.location.hash='#security';">
                            <i class="fas fa-shield-alt me-2"></i>Security
                        </a>
                        <a class="list-group-item list-group-item-action" href="#academic" data-bs-toggle="tab" onclick="window.location.hash='#academic';">
                            <i class="fas fa-graduation-cap me-2"></i>Academic Settings
                        </a>
                    </div>
                </div>
            </div>

            <!-- Settings Content -->
            <div class="col-lg-9">
                <div class="tab-content">
                    <!-- General Settings -->
                    <div class="tab-pane fade show active" id="general">
                        <div class="content-card-modern">
                            <div class="card-header">
                                <h5 class="mb-0">
                                    <i class="fas fa-globe me-2"></i>General Settings
                                </h5>
                            </div>
                            <div class="card-body">
                                <form method="POST">
                                    <input type="hidden" name="action" value="update_general_settings">
                                    
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label for="platform_name" class="form-label">Platform Name</label>
                                            <input type="text" class="form-control" id="platform_name" name="platform_name" 
                                                   value="<?php echo htmlspecialchars($settings['platform_name']); ?>" required>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label for="contact_email" class="form-label">Contact Email</label>
                                            <input type="email" class="form-control" id="contact_email" name="contact_email" 
                                                   value="<?php echo htmlspecialchars($settings['contact_email']); ?>" required>
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="platform_description" class="form-label">Platform Description</label>
                                        <textarea class="form-control" id="platform_description" name="platform_description" rows="3"><?php echo htmlspecialchars($settings['platform_description']); ?></textarea>
                                    </div>
                                    
                                    <div class="row">
                                        <div class="col-md-3 mb-3">
                                            <label for="min_session_duration" class="form-label">Min Session Duration (minutes)</label>
                                            <input type="number" class="form-control" id="min_session_duration" name="min_session_duration" 
                                                   value="<?php echo $settings['min_session_duration']; ?>" min="15" max="60" required>
                                        </div>
                                        <div class="col-md-3 mb-3">
                                            <label for="max_session_duration" class="form-label">Max Session Duration (minutes)</label>
                                            <input type="number" class="form-control" id="max_session_duration" name="max_session_duration" 
                                                   value="<?php echo $settings['max_session_duration']; ?>" min="30" max="480" required>
                                        </div>
                                        <div class="col-md-3 mb-3">
                                            <label for="max_booking_advance_days" class="form-label">Max Booking Advance (days)</label>
                                            <input type="number" class="form-control" id="max_booking_advance_days" name="max_booking_advance_days" 
                                                   value="<?php echo $settings['max_booking_advance_days']; ?>" min="1" max="90" required>
                                        </div>
                                        <div class="col-md-3 mb-3">
                                            <label for="cancellation_hours_limit" class="form-label">Cancellation Limit (hours)</label>
                                            <input type="number" class="form-control" id="cancellation_hours_limit" name="cancellation_hours_limit" 
                                                   value="<?php echo $settings['cancellation_hours_limit']; ?>" min="0" max="24" required>
                                        </div>
                                    </div>
                                    
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-save me-1"></i>Save General Settings
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- Tutor Settings -->
                    <div class="tab-pane fade" id="tutor">
                        <div class="content-card-modern">
                            <div class="card-header">
                                <h5 class="mb-0">
                                    <i class="fas fa-chalkboard-teacher me-2"></i>Tutor Settings
                                </h5>
                            </div>
                            <div class="card-body">
                                <form method="POST">
                                    <input type="hidden" name="action" value="update_tutor_settings">
                                    
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <div class="form-check form-switch">
                                                <input class="form-check-input" type="checkbox" id="tutor_verification_required" name="tutor_verification_required" 
                                                       <?php echo $settings['tutor_verification_required'] ? 'checked' : ''; ?>>
                                                <label class="form-check-label" for="tutor_verification_required">
                                                    Require Tutor Verification
                                                </label>
                                            </div>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <div class="form-check form-switch">
                                                <input class="form-check-input" type="checkbox" id="tutor_auto_approval" name="tutor_auto_approval" 
                                                       <?php echo $settings['tutor_auto_approval'] ? 'checked' : ''; ?>>
                                                <label class="form-check-label" for="tutor_auto_approval">
                                                    Auto-approve Verified Tutors
                                                </label>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="row">
                                        <div class="col-md-4 mb-3">
                                            <label for="tutor_hourly_rate_min" class="form-label">Minimum Hourly Rate (₱)</label>
                                            <input type="number" class="form-control" id="tutor_hourly_rate_min" name="tutor_hourly_rate_min" 
                                                   value="<?php echo $settings['tutor_hourly_rate_min']; ?>" min="0" step="0.01" required>
                                        </div>
                                        <div class="col-md-4 mb-3">
                                            <label for="tutor_hourly_rate_max" class="form-label">Maximum Hourly Rate (₱)</label>
                                            <input type="number" class="form-control" id="tutor_hourly_rate_max" name="tutor_hourly_rate_max" 
                                                   value="<?php echo $settings['tutor_hourly_rate_max']; ?>" min="0" step="0.01" required>
                                        </div>
                                        <div class="col-md-4 mb-3">
                                            <label for="tutor_commission_rate" class="form-label">Platform Commission (%)</label>
                                            <input type="number" class="form-control" id="tutor_commission_rate" name="tutor_commission_rate" 
                                                   value="<?php echo $settings['tutor_commission_rate']; ?>" min="0" max="50" step="0.1" required>
                                        </div>
                                    </div>
                                    
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-save me-1"></i>Save Tutor Settings
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- Notification Settings -->
                    <div class="tab-pane fade" id="notifications">
                        <div class="content-card-modern">
                            <div class="card-header">
                                <h5 class="mb-0">
                                    <i class="fas fa-bell me-2"></i>Notification Settings
                                </h5>
                            </div>
                            <div class="card-body">
                                <form method="POST">
                                    <input type="hidden" name="action" value="update_notification_settings">
                                    
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <div class="form-check form-switch">
                                                <input class="form-check-input" type="checkbox" id="email_notifications" name="email_notifications" 
                                                       <?php echo $settings['email_notifications'] ? 'checked' : ''; ?>>
                                                <label class="form-check-label" for="email_notifications">
                                                    Enable Email Notifications
                                                </label>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label for="notification_frequency" class="form-label">Notification Frequency</label>
                                            <select class="form-select" id="notification_frequency" name="notification_frequency" required>
                                                <option value="immediate" <?php echo $settings['notification_frequency'] === 'immediate' ? 'selected' : ''; ?>>Immediate</option>
                                                <option value="hourly" <?php echo $settings['notification_frequency'] === 'hourly' ? 'selected' : ''; ?>>Hourly</option>
                                                <option value="daily" <?php echo $settings['notification_frequency'] === 'daily' ? 'selected' : ''; ?>>Daily</option>
                                            </select>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label for="admin_notification_email" class="form-label">Admin Notification Email</label>
                                            <input type="email" class="form-control" id="admin_notification_email" name="admin_notification_email" 
                                                   value="<?php echo htmlspecialchars($settings['admin_notification_email']); ?>" required>
                                        </div>
                                    </div>
                                    
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-save me-1"></i>Save Notification Settings
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- Security Settings -->
                    <div class="tab-pane fade" id="security">
                        <div class="content-card-modern">
                            <div class="card-header">
                                <h5 class="mb-0">
                                    <i class="fas fa-shield-alt me-2"></i>Security Settings
                                </h5>
                            </div>
                            <div class="card-body">
                                <form method="POST">
                                    <input type="hidden" name="action" value="update_security_settings">
                                    
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label for="session_timeout" class="form-label">Session Timeout (minutes)</label>
                                            <input type="number" class="form-control" id="session_timeout" name="session_timeout" 
                                                   value="<?php echo $settings['session_timeout']; ?>" min="15" max="480" required>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label for="max_login_attempts" class="form-label">Max Login Attempts</label>
                                            <input type="number" class="form-control" id="max_login_attempts" name="max_login_attempts" 
                                                   value="<?php echo $settings['max_login_attempts']; ?>" min="3" max="10" required>
                                        </div>
                                    </div>
                                    
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label for="password_min_length" class="form-label">Minimum Password Length</label>
                                            <input type="number" class="form-control" id="password_min_length" name="password_min_length" 
                                                   value="<?php echo $settings['password_min_length']; ?>" min="6" max="20" required>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <div class="form-check form-switch mt-4">
                                                <input class="form-check-input" type="checkbox" id="require_2fa" name="require_2fa" 
                                                       <?php echo $settings['require_2fa'] ? 'checked' : ''; ?>>
                                                <label class="form-check-label" for="require_2fa">
                                                    Require Two-Factor Authentication
                                                </label>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <div class="form-check form-switch">
                                            <input class="form-check-input" type="checkbox" id="maintenance_mode" name="maintenance_mode" 
                                                   <?php echo $settings['maintenance_mode'] ? 'checked' : ''; ?>>
                                            <label class="form-check-label" for="maintenance_mode">
                                                <strong>Maintenance Mode</strong> - Disable platform access for users
                                            </label>
                                        </div>
                                        <div class="form-text text-warning">
                                            <i class="fas fa-exclamation-triangle me-1"></i>
                                            When enabled, only admins can access the platform
                                        </div>
                                    </div>
                                    
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-save me-1"></i>Save Security Settings
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- Academic Settings -->
                    <div class="tab-pane fade" id="academic">
                        <div class="content-card-modern">
                            <div class="card-header">
                                <h5 class="mb-0">
                                    <i class="fas fa-graduation-cap me-2"></i>Academic Management
                                </h5>
                            </div>
                            <div class="card-body">
                                <?php
                                // Handle form submissions
                                if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                                    $db = new Database();
                                    $conn = $db->getConnection();
                                    
                                    // Handle program addition
                                    if (isset($_POST['add_program'])) {
                                        $code = trim($_POST['program_code']);
                                        $name = trim($_POST['program_name']);
                                        
                                        if (!empty($code) && !empty($name)) {
                                            $stmt = $conn->prepare("INSERT INTO programs (code, name) VALUES (?, ?)");
                                            if ($stmt->execute([$code, $name])) {
                                                $success = 'Program added successfully';
                                            } else {
                                                $error = 'Failed to add program';
                                            }
                                        }
                                    }
                                    
                                    // Handle program deletion
                                    if (isset($_POST['delete_program'])) {
                                        $program_id = (int)$_POST['program_id'];
                                        if ($program_id > 0) {
                                            $stmt = $conn->prepare("DELETE FROM programs WHERE id = ?");
                                            if ($stmt->execute([$program_id])) {
                                                $success = 'Program deleted successfully';
                                            } else {
                                                $error = 'Failed to delete program';
                                            }
                                        }
                                    }
                                    
                                    // Handle subject addition
                                    if (isset($_POST['add_subject'])) {
                                        $name = trim($_POST['subject_name']);
                                        $category = trim($_POST['subject_category']);
                                        
                                        if (!empty($name)) {
                                            // First, get or create the category
                                            $cat_stmt = $conn->prepare("SELECT id FROM categories WHERE name = ?");
                                            $cat_stmt->execute([$category]);
                                            $category_id = $cat_stmt->fetchColumn();
                                            
                                            if (!$category_id) {
                                                $cat_stmt = $conn->prepare("INSERT INTO categories (name) VALUES (?)");
                                                $cat_stmt->execute([$category]);
                                                $category_id = $conn->lastInsertId();
                                            }
                                            
                                            // Add the subject
                                            $stmt = $conn->prepare("INSERT INTO subjects (name, category_id) VALUES (?, ?)");
                                            if ($stmt->execute([$name, $category_id])) {
                                                $success = 'Subject added successfully';
                                            } else {
                                                $error = 'Failed to add subject';
                                            }
                                        }
                                    }
                                    
                                    // Handle subject deletion
                                    if (isset($_POST['delete_subject'])) {
                                        $subject_id = (int)$_POST['subject_id'];
                                        if ($subject_id > 0) {
                                            $stmt = $conn->prepare("DELETE FROM subjects WHERE id = ?");
                                            if ($stmt->execute([$subject_id])) {
                                                $success = 'Subject deleted successfully';
                                            } else {
                                                $error = 'Failed to delete subject';
                                            }
                                        }
                                    }
                                }
                                
                                // Get current programs and subjects
                                $db = new Database();
                                $conn = $db->getConnection();
                                $programs = $conn->query("SELECT * FROM programs ORDER BY name")->fetchAll();
                                $subjects = $conn->query("
                                    SELECT s.*, c.name as category_name 
                                    FROM subjects s 
                                    LEFT JOIN categories c ON s.category_id = c.id 
                                    ORDER BY s.name
                                ")->fetchAll();
                                ?>
                                
                                <?php if ($success): ?>
                                    <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
                                <?php endif; ?>
                                
                                <?php if ($error): ?>
                                    <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                                <?php endif; ?>
                                
                                <div class="row">
                                    <!-- Programs Section -->
                                    <div class="col-md-6 mb-4">
                                        <div class="card h-100 bg-dark text-light" style="background-color: rgba(30, 30, 30, 0.8) !important; border: 1px solid rgba(255, 255, 255, 0.1);">
                                            <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                                                <h6 class="mb-0">Programs</h6>
                                                <button type="button" class="btn btn-sm btn-light" onclick="showModal('addProgramModal')">
                                                    <i class="fas fa-plus"></i> Add Program
                                                </button>
                                            </div>
                                            <div class="card-body">
                                                <?php if (count($programs) > 0): ?>
                                                    <div class="list-group">
                                                        <?php foreach ($programs as $program): ?>
                                                            <div class="list-group-item d-flex justify-content-between align-items-center">
                                                                <div>
                                                                    <strong><?php echo htmlspecialchars($program['code']); ?></strong> - 
                                                                    <?php echo htmlspecialchars($program['name']); ?>
                                                                </div>
                                                                <form method="POST" style="display: inline;" onsubmit="if(confirm('Are you sure you want to delete this program?')) { this.submit(); window.location.reload(); } return false;">
                                                                    <input type="hidden" name="program_id" value="<?php echo $program['id']; ?>">
                                                                    <button type="submit" name="delete_program" class="btn btn-sm btn-outline-danger" onclick="return confirm('Are you sure you want to delete this program?')">
                                                                        <i class="fas fa-trash"></i>
                                                                    </button>
                                                                </form>
                                                            </div>
                                                        <?php endforeach; ?>
                                                    </div>
                                                <?php else: ?>
                                                    <div class="text-muted">No programs found</div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <!-- Subjects Section -->
                                    <div class="col-md-6 mb-4">
                                        <div class="card h-100 bg-dark text-light" style="background-color: rgba(30, 30, 30, 0.8) !important; border: 1px solid rgba(255, 255, 255, 0.1);">
                                            <div class="card-header bg-success text-white d-flex justify-content-between align-items-center">
                                                <h6 class="mb-0">Subjects</h6>
                                                <button type="button" class="btn btn-sm btn-light" onclick="showModal('addSubjectModal')">
                                                    <i class="fas fa-plus"></i> Add Subject
                                                </button>
                                            </div>
                                            <div class="card-body">
                                                <?php if (count($subjects) > 0): ?>
                                                    <div class="list-group">
                                                        <?php foreach ($subjects as $subject): ?>
                                                            <div class="list-group-item d-flex justify-content-between align-items-center">
                                                                <div>
                                                                    <?php echo htmlspecialchars($subject['name']); ?>
                                                                    <?php if (!empty($subject['category_name'])): ?>
                                                                        <span class="badge bg-secondary ms-2"><?php echo htmlspecialchars($subject['category_name']); ?></span>
                                                                    <?php endif; ?>
                                                                </div>
                                                                <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this subject?')">
                                                                    <input type="hidden" name="subject_id" value="<?php echo $subject['id']; ?>">
                                                                    <button type="submit" name="delete_subject" class="btn btn-sm btn-outline-danger">
                                                                        <i class="fas fa-trash"></i>
                                                                    </button>
                                                                </form>
                                                            </div>
                                                        <?php endforeach; ?>
                                                    </div>
                                                <?php else: ?>
                                                    <div class="text-muted">No subjects found</div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Add Program Modal -->
                                <div class="modal" id="addProgramModal" tabindex="-1" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.5); z-index: 1050; overflow: auto;">
                                    <div class="modal-dialog" style="margin: 1.75rem auto; max-width: 500px;">
                                        <div class="modal-content bg-dark text-light" style="border: 1px solid rgba(255,255,255,0.2);">
                                            <div class="modal-header" style="border-bottom: 1px solid rgba(255,255,255,0.1);">
                                                <h5 class="modal-title">Add New Program</h5>
                                                <button type="button" class="btn-close btn-close-white" onclick="closeModal('addProgramModal')" aria-label="Close"></button>
                                            </div>
                                            <form method="POST">
                                                <div class="modal-body" style="padding: 1rem;">
                                                    <div class="mb-3">
                                                        <label for="program_code" class="form-label">Program Code</label>
                                                        <input type="text" class="form-control bg-dark text-light border-secondary" id="program_code" name="program_code" required>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label for="program_name" class="form-label">Program Name</label>
                                                        <input type="text" class="form-control bg-dark text-light border-secondary" id="program_name" name="program_name" required>
                                                    </div>
                                                </div>
                                                <div class="modal-footer" style="border-top: 1px solid rgba(255,255,255,0.1);">
                                                    <button type="button" class="btn btn-secondary" onclick="closeModal('addProgramModal')">Close</button>
                                                    <button type="submit" name="add_program" class="btn btn-primary">Save Program</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Add Subject Modal -->
                                <div class="modal" id="addSubjectModal" tabindex="-1" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.5); z-index: 1050; overflow: auto;">
                                    <div class="modal-dialog" style="margin: 1.75rem auto; max-width: 500px;">
                                        <div class="modal-content bg-dark text-light" style="border: 1px solid rgba(255,255,255,0.2);">
                                            <div class="modal-header" style="border-bottom: 1px solid rgba(255,255,255,0.1);">
                                                <h5 class="modal-title">Add New Subject</h5>
                                                <button type="button" class="btn-close btn-close-white" onclick="closeModal('addSubjectModal')" aria-label="Close"></button>
                                            </div>
                                            <form method="POST">
                                                <div class="modal-body" style="padding: 1rem;">
                                                    <div class="mb-3">
                                                        <label for="subject_name" class="form-label">Subject Name</label>
                                                        <input type="text" class="form-control bg-dark text-light border-secondary" id="subject_name" name="subject_name" required>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label for="subject_code" class="form-label">Subject Code</label>
                                                        <input type="text" class="form-control bg-dark text-light border-secondary" id="subject_code" name="subject_code" required>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label for="category_id" class="form-label">Category</label>
                                                        <select class="form-select bg-dark text-light border-secondary" id="category_id" name="category_id" required>
                                                            <?php foreach ($categories as $category): ?>
                                                                <option value="<?php echo $category['id']; ?>"><?php echo htmlspecialchars($category['name']); ?></option>
                                                            <?php endforeach; ?>
                                                        </select>
                                                    </div>
                                                </div>
                                                <div class="modal-footer" style="border-top: 1px solid rgba(255,255,255,0.1);">
                                                    <button type="button" class="btn btn-secondary" onclick="closeModal('addSubjectModal')">Close</button>
                                                    <button type="submit" name="add_subject" class="btn btn-primary">Save Subject</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Categories Tab -->
                    <div class="tab-pane fade" id="categories">
                        <div class="content-card-modern">
                            <div class="card-header">
                                <h5 class="mb-0">
                                    <i class="fas fa-tags me-2"></i>Categories Management
                                </h5>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-12">
                                        <div class="alert alert-info">
                                            <i class="fas fa-info-circle me-2"></i>
                                            Manage your tutoring categories here. Add, edit, or remove categories to help organize tutoring sessions.
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-6 mb-4">
                                        <div class="card h-100">
                                            <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                                                <h6 class="mb-0">Categories</h6>
                                                <button type="button" class="btn btn-sm btn-light" data-bs-toggle="modal" data-bs-target="#addCategoryModal">
                                                    <i class="fas fa-plus me-1"></i> Add New
                                                </button>
                                            </div>
                                            <div class="card-body">
                                                <div class="table-responsive">
                                                    <table class="table table-hover">
                                                        <thead>
                                                            <tr>
                                                                <th>Name</th>
                                                                <th>Description</th>
                                                                <th>Actions</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody id="categoriesList">
                                                            <!-- Categories will be loaded here via JavaScript -->
                                                            <tr>
                                                                <td colspan="3" class="text-center">Loading categories...</td>
                                                            </tr>
                                                        </tbody>
                                                    </table>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="col-md-6">
                                        <div class="card h-100">
                                            <div class="card-header bg-info text-white">
                                                <h6 class="mb-0">Category Statistics</h6>
                                            </div>
                                            <div class="card-body">
                                                <div id="categoryStats">
                                                    <p class="text-muted">Select a category to view statistics</p>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Category Modal -->
    <div class="modal fade" id="addCategoryModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add New Category</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="addCategoryForm">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="categoryName" class="form-label">Category Name</label>
                            <input type="text" class="form-control" id="categoryName" required>
                        </div>
                        <div class="mb-3">
                            <label for="categoryDescription" class="form-label">Description</label>
                            <textarea class="form-control" id="categoryDescription" rows="3"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Save Category</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="../assets/js/main.js"></script>
    <script>
    // Wait for DOM to be fully loaded
    document.addEventListener('DOMContentLoaded', function() {
        // Initialize tooltips
        var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
        var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl);
        });
        
        // Initialize popovers
        var popoverTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="popover"]'));
        var popoverList = popoverTriggerList.map(function (popoverTriggerEl) {
            return new bootstrap.Popover(popoverTriggerEl);
        });
        
        // Activate tab on page load if hash is present
        var hash = window.location.hash;
        if (hash) {
            var tabElement = document.querySelector('a[href="' + hash + '"]');
            if (tabElement) {
                var tab = new bootstrap.Tab(tabElement);
                tab.show();
            }
        }
        
        // Enable tab switching
        var tabLinks = document.querySelectorAll('a[data-bs-toggle="tab"]');
        tabLinks.forEach(function(tabLink) {
            tabLink.addEventListener('click', function(e) {
                e.preventDefault();
                var target = this.getAttribute('href');
                if (target.startsWith('#')) {
                    var tabContent = document.querySelector(target);
                    if (tabContent) {
                        // Hide all tab panes
                        var allTabPanes = document.querySelectorAll('.tab-pane');
                        allTabPanes.forEach(function(pane) {
                            pane.classList.remove('show', 'active');
                        });
                        
                        // Show the selected tab pane
                        tabContent.classList.add('show', 'active');
                        
                        // Update active state on nav links
                        var allNavLinks = document.querySelectorAll('.nav-link');
                        allNavLinks.forEach(function(link) {
                            link.classList.remove('active');
                        });
                        this.classList.add('active');
                        
                        // Update URL hash
                        window.location.hash = target;
                    }
                }
            });
        });
    });
    </script>
    <script>
        // Simple modal control functions
        function showModal(modalId) {
            const modal = document.getElementById(modalId);
            if (modal) {
                modal.style.display = 'block';
                document.body.style.overflow = 'hidden';
                document.body.style.paddingRight = '15px';
            }
        }
        
        function closeModal(modalId) {
            const modal = document.getElementById(modalId);
            if (modal) {
                modal.style.display = 'none';
                document.body.style.overflow = 'auto';
                document.body.style.paddingRight = '0';
            }
        }
        
        // Close modal when clicking outside
        window.onclick = function(event) {
            if (event.target.classList.contains('modal')) {
                event.target.style.display = 'none';
                document.body.style.overflow = 'auto';
                document.body.style.paddingRight = '0';
            }
        };
        
        // Initialize tooltips and popovers
        document.addEventListener('DOMContentLoaded', function() {
            // Enable tooltips
            if (typeof bootstrap !== 'undefined' && bootstrap.Tooltip) {
                var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
                tooltipTriggerList.map(function (tooltipTriggerEl) {
                    return new bootstrap.Tooltip(tooltipTriggerEl);
                });
            }
            
            // Enable popovers
            if (typeof bootstrap !== 'undefined' && bootstrap.Popover) {
                var popoverTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="popover"]'));
                popoverTriggerList.map(function (popoverTriggerEl) {
                    return new bootstrap.Popover(popoverTriggerEl);
                });
            }
            
            // Validate session duration range
            const minDuration = document.getElementById('min_session_duration');
            const maxDuration = document.getElementById('max_session_duration');
            
            if (minDuration && maxDuration) {
                function validateDuration() {
                    if (parseInt(minDuration.value) >= parseInt(maxDuration.value)) {
                        maxDuration.setCustomValidity('Maximum duration must be greater than minimum duration');
                    } else {
                        maxDuration.setCustomValidity('');
                    }
                }
                
                minDuration.addEventListener('input', validateDuration);
                maxDuration.addEventListener('input', validateDuration);
            }
            
            // Validate hourly rate range
            const minRate = document.getElementById('tutor_hourly_rate_min');
            const maxRate = document.getElementById('tutor_hourly_rate_max');
            
            if (minRate && maxRate) {
                function validateRate() {
                    if (parseFloat(minRate.value) >= parseFloat(maxRate.value)) {
                        maxRate.setCustomValidity('Maximum rate must be greater than minimum rate');
                    } else {
                        maxRate.setCustomValidity('');
                    }
                }
                
                minRate.addEventListener('input', validateRate);
                maxRate.addEventListener('input', validateRate);
            }
        });
    </script>
</body>
</html>
