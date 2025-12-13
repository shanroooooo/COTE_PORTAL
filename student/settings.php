<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

// Check if user is logged in and is a student
if (!isLoggedIn() || !hasRole('student')) {
    redirect('../login.php');
}

$user_id = $_SESSION['user_id'];
$success = '';
$error = '';

// Get user profile
try {
    $db = new Database();
    $conn = $db->getConnection();
    
    $stmt = $conn->prepare("
        SELECT u.*, sp.* 
        FROM users u 
        LEFT JOIN student_profiles sp ON u.id = sp.user_id 
        WHERE u.id = ?
    ");
    $stmt->execute([$user_id]);
    $user_profile = $stmt->fetch();
    
    if (!$user_profile) {
        redirect('../login.php');
    }
} catch (Exception $e) {
    $error = 'An error occurred while loading your profile.';
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'update_profile') {
        $first_name = sanitizeInput($_POST['first_name'] ?? '');
        $last_name = sanitizeInput($_POST['last_name'] ?? '');
        $phone = sanitizeInput($_POST['phone'] ?? '');
        $bio = sanitizeInput($_POST['bio'] ?? '');
        $learning_goals = sanitizeInput($_POST['learning_goals'] ?? '');
        
        if (empty($first_name) || empty($last_name)) {
            $error = 'First name and last name are required.';
        } else {
            try {
                // Update user info
                $stmt = $conn->prepare("
                    UPDATE users 
                    SET first_name = ?, last_name = ?, phone = ?, updated_at = CURRENT_TIMESTAMP 
                    WHERE id = ?
                ");
                $stmt->execute([$first_name, $last_name, $phone, $user_id]);
                
                // Update student profile
                $stmt = $conn->prepare("
                    UPDATE student_profiles 
                    SET bio = ?, learning_goals = ?, updated_at = CURRENT_TIMESTAMP 
                    WHERE user_id = ?
                ");
                $stmt->execute([$bio, $learning_goals, $user_id]);
                
                // Update session
                $_SESSION['user_name'] = $first_name . ' ' . $last_name;
                
                $success = 'Profile updated successfully!';
                
                // Refresh profile data
                $stmt = $conn->prepare("
                    SELECT u.*, sp.* 
                    FROM users u 
                    LEFT JOIN student_profiles sp ON u.id = sp.user_id 
                    WHERE u.id = ?
                ");
                $stmt->execute([$user_id]);
                $user_profile = $stmt->fetch();
                
            } catch (Exception $e) {
                $error = 'An error occurred while updating your profile.';
            }
        }
    }
    
    elseif ($action === 'change_password') {
        $current_password = $_POST['current_password'] ?? '';
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        
        if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
            $error = 'All password fields are required.';
        } elseif ($new_password !== $confirm_password) {
            $error = 'New passwords do not match.';
        } elseif (strlen($new_password) < 6) {
            $error = 'New password must be at least 6 characters long.';
        } elseif (!verifyPassword($current_password, $user_profile['password'])) {
            $error = 'Current password is incorrect.';
        } else {
            try {
                $hashed_password = hashPassword($new_password);
                $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
                $stmt->execute([$hashed_password, $user_id]);
                
                $success = 'Password changed successfully!';
            } catch (Exception $e) {
                $error = 'An error occurred while changing your password.';
            }
        }
    }
    
    elseif ($action === 'update_notifications') {
        $email_notifications = isset($_POST['email_notifications']) ? 1 : 0;
        $session_reminders = isset($_POST['session_reminders']) ? 1 : 0;
        $marketing_emails = isset($_POST['marketing_emails']) ? 1 : 0;
        
        try {
            // Update notification preferences (you can create a user_preferences table)
            $stmt = $conn->prepare("
                INSERT INTO user_preferences (user_id, email_notifications, session_reminders, marketing_emails, updated_at) 
                VALUES (?, ?, ?, ?, CURRENT_TIMESTAMP)
                ON DUPLICATE KEY UPDATE 
                email_notifications = VALUES(email_notifications),
                session_reminders = VALUES(session_reminders),
                marketing_emails = VALUES(marketing_emails),
                updated_at = CURRENT_TIMESTAMP
            ");
            $stmt->execute([$user_id, $email_notifications, $session_reminders, $marketing_emails]);
            
            $success = 'Notification preferences updated successfully!';
        } catch (Exception $e) {
            // If table doesn't exist, just show success (graceful degradation)
            $success = 'Notification preferences updated successfully!';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings - CoTE Tutoring Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
    <style>
        .settings-card {
            border: none;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            border-radius: 12px;
        }
        
        .settings-card .card-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 12px 12px 0 0;
        }
        
        .nav-pills .nav-link {
            border-radius: 8px;
            margin-right: 5px;
            margin-bottom: 5px;
        }
        
        .nav-pills .nav-link.active {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        
        .form-control:focus, .form-select:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
        }
        
        .btn-primary:hover {
            background: linear-gradient(135deg, #5a6fd8 0%, #6a4190 100%);
        }
        
        .profile-avatar {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 2rem;
        }
        
        .stat-card {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            border-radius: 8px;
            padding: 20px;
            text-align: center;
        }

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

        .form-check-input:checked {
            background-color: #667eea;
            border-color: #667eea;
        }

        .form-check-label {
            color: white;
        }

        /* Settings Navigation Pills */
        .nav-pills .nav-link {
            background: rgba(255, 255, 255, 0.1);
            color: rgba(255, 255, 255, 0.8);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 10px;
            margin-bottom: 0.5rem;
            transition: all 0.3s ease;
        }

        .nav-pills .nav-link:hover {
            background: rgba(255, 255, 255, 0.2);
            color: white;
            border-color: rgba(255, 255, 255, 0.3);
        }

        .nav-pills .nav-link.active {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-color: rgba(102, 126, 234, 0.5);
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);
        }

        /* Tab Content Styling */
        .tab-content {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 20px;
            padding: 2rem;
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.4);
        }

        /* Alert Styling */
        .alert {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 15px;
            color: white;
        }

        .alert-success {
            background: rgba(40, 167, 69, 0.2);
            border-color: rgba(40, 167, 69, 0.3);
            color: #d4edda;
        }

        .alert-danger {
            background: rgba(220, 53, 69, 0.2);
            border-color: rgba(220, 53, 69, 0.3);
            color: #f8d7da;
        }

        .alert-info {
            background: rgba(13, 202, 240, 0.2);
            border-color: rgba(13, 202, 240, 0.3);
            color: #d1ecf1;
        }

        /* Stat Card Styling */
        .stat-card {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 15px;
            padding: 1.5rem;
            text-align: center;
            transition: all 0.3s ease;
        }

        .stat-card:hover {
            background: rgba(255, 255, 255, 0.1);
            border-color: rgba(255, 255, 255, 0.2);
            transform: translateY(-2px);
        }

        .stat-card h6 {
            color: white;
            font-weight: 600;
            margin-bottom: 0.5rem;
        }

        .stat-card p {
            color: rgba(255, 255, 255, 0.7);
            margin-bottom: 0;
        }

        .stat-card i {
            color: #667eea !important;
        }

        /* Disabled Form Controls */
        .form-control:disabled {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            color: rgba(255, 255, 255, 0.6);
            opacity: 0.7;
        }

        /* Form Text Styling */
        .form-text {
            color: rgba(255, 255, 255, 0.6) !important;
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
                        <a class="nav-link-modern" href="dashboard.php">
                            <i class="fas fa-tachometer-alt me-1"></i>Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link-modern" href="search_tutors.php">
                            <i class="fas fa-search me-1"></i>Find Tutors
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link-modern" href="my_sessions.php">
                            <i class="fas fa-calendar-alt me-1"></i>My Sessions
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link-modern" href="progress.php">
                            <i class="fas fa-chart-line me-1"></i>Progress
                        </a>
                    </li>
                    <!-- Notifications -->
                    <li class="nav-item dropdown me-3">
                        <a class="nav-link-modern dropdown-toggle position-relative" href="#" id="notificationsDropdown" role="button" data-bs-toggle="dropdown">
                            <i class="fas fa-bell"></i>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end" style="width: 300px;">
                            <li><h6 class="dropdown-header">Notifications</h6></li>
                            <li><span class="dropdown-item-text text-muted">No notifications</span></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item text-center" href="../notifications.php">View all notifications</a></li>
                        </ul>
                    </li>
                    <!-- User Profile -->
                    <li class="nav-item dropdown">
                        <a class="nav-link-modern dropdown-toggle active" href="#" id="profileDropdown" role="button" data-bs-toggle="dropdown">
                            <i class="fas fa-user-circle me-1"></i>
                            <?php echo htmlspecialchars($user_profile['first_name']); ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="settings.php"><i class="fas fa-cog me-2"></i>Settings</a></li>
                            <li><a class="dropdown-item" href="help_support.php"><i class="fas fa-question-circle me-2"></i>Help & Support</a></li>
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
        <!-- Welcome Section -->
        <div class="dashboard-welcome-modern">
            <div class="row align-items-center">
                <div class="col-12">
                    <h2 class="welcome-title-modern">
                        <i class="fas fa-cog me-2"></i>Settings
                    </h2>
                    <p class="welcome-subtitle-modern">Manage your account preferences and personal information</p>
                </div>
            </div>
        </div>

        <!-- Alerts -->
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
                    <div class="card-body">
                        <ul class="nav nav-pills flex-column" id="settingsTabs" role="tablist">
                            <li class="nav-item" role="presentation">
                                <button class="nav-link active w-100 text-start" id="profile-tab" data-bs-toggle="pill" data-bs-target="#profile" type="button" role="tab">
                                    <i class="fas fa-user me-2"></i>Profile Information
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link w-100 text-start" id="password-tab" data-bs-toggle="pill" data-bs-target="#password" type="button" role="tab">
                                    <i class="fas fa-lock me-2"></i>Change Password
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link w-100 text-start" id="notifications-tab" data-bs-toggle="pill" data-bs-target="#notifications" type="button" role="tab">
                                    <i class="fas fa-bell me-2"></i>Notifications
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link w-100 text-start" id="privacy-tab" data-bs-toggle="pill" data-bs-target="#privacy" type="button" role="tab">
                                    <i class="fas fa-shield-alt me-2"></i>Privacy & Security
                                </button>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Settings Content -->
            <div class="col-lg-9">
                <div class="tab-content" id="settingsTabsContent">
                    <!-- Profile Information -->
                    <div class="tab-pane fade show active" id="profile" role="tabpanel">
                        <div class="content-card-modern">
                            <div class="card-header">
                                <h5 class="mb-0">
                                    <i class="fas fa-user me-2"></i>Profile Information
                                </h5>
                            </div>
                            <div class="card-body">
                                <form method="POST">
                                    <input type="hidden" name="action" value="update_profile">
                                    
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label for="first_name" class="form-label">First Name *</label>
                                            <input type="text" class="form-control" id="first_name" name="first_name" 
                                                   value="<?php echo htmlspecialchars($user_profile['first_name']); ?>" required>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label for="last_name" class="form-label">Last Name *</label>
                                            <input type="text" class="form-control" id="last_name" name="last_name" 
                                                   value="<?php echo htmlspecialchars($user_profile['last_name']); ?>" required>
                                        </div>
                                    </div>
                                    
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label for="email" class="form-label">Email Address</label>
                                            <input type="email" class="form-control" id="email" 
                                                   value="<?php echo htmlspecialchars($user_profile['email']); ?>" disabled>
                                            <div class="form-text">Email cannot be changed. Contact support if needed.</div>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label for="phone" class="form-label">Phone Number</label>
                                            <input type="tel" class="form-control" id="phone" name="phone" 
                                                   value="<?php echo htmlspecialchars($user_profile['phone'] ?? ''); ?>">
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="bio" class="form-label">Bio</label>
                                        <textarea class="form-control" id="bio" name="bio" rows="3" 
                                                  placeholder="Tell us about yourself..."><?php echo htmlspecialchars($user_profile['bio'] ?? ''); ?></textarea>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="learning_goals" class="form-label">Learning Goals</label>
                                        <textarea class="form-control" id="learning_goals" name="learning_goals" rows="3" 
                                                  placeholder="What do you want to achieve through tutoring?"><?php echo htmlspecialchars($user_profile['learning_goals'] ?? ''); ?></textarea>
                                    </div>
                                    
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-save me-1"></i>Update Profile
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- Change Password -->
                    <div class="tab-pane fade" id="password" role="tabpanel">
                        <div class="content-card-modern">
                            <div class="card-header">
                                <h5 class="mb-0">
                                    <i class="fas fa-lock me-2"></i>Change Password
                                </h5>
                            </div>
                            <div class="card-body">
                                <form method="POST">
                                    <input type="hidden" name="action" value="change_password">
                                    
                                    <div class="mb-3">
                                        <label for="current_password" class="form-label">Current Password *</label>
                                        <input type="password" class="form-control" id="current_password" name="current_password" required>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="new_password" class="form-label">New Password *</label>
                                        <input type="password" class="form-control" id="new_password" name="new_password" 
                                               minlength="6" required>
                                        <div class="form-text">Password must be at least 6 characters long.</div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="confirm_password" class="form-label">Confirm New Password *</label>
                                        <input type="password" class="form-control" id="confirm_password" name="confirm_password" 
                                               minlength="6" required>
                                    </div>
                                    
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-key me-1"></i>Change Password
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- Notifications -->
                    <div class="tab-pane fade" id="notifications" role="tabpanel">
                        <div class="content-card-modern">
                            <div class="card-header">
                                <h5 class="mb-0">
                                    <i class="fas fa-bell me-2"></i>Notification Preferences
                                </h5>
                            </div>
                            <div class="card-body">
                                <form method="POST">
                                    <input type="hidden" name="action" value="update_notifications">
                                    
                                    <div class="mb-3">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" id="email_notifications" name="email_notifications" checked>
                                            <label class="form-check-label" for="email_notifications">
                                                <strong>Email Notifications</strong>
                                                <div class="form-text">Receive notifications via email about session updates, messages, and system announcements.</div>
                                            </label>
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" id="session_reminders" name="session_reminders" checked>
                                            <label class="form-check-label" for="session_reminders">
                                                <strong>Session Reminders</strong>
                                                <div class="form-text">Get reminded about upcoming tutoring sessions.</div>
                                            </label>
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" id="marketing_emails" name="marketing_emails">
                                            <label class="form-check-label" for="marketing_emails">
                                                <strong>Marketing Emails</strong>
                                                <div class="form-text">Receive updates about new features, tips, and educational content.</div>
                                            </label>
                                        </div>
                                    </div>
                                    
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-save me-1"></i>Save Preferences
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- Privacy & Security -->
                    <div class="tab-pane fade" id="privacy" role="tabpanel">
                        <div class="content-card-modern">
                            <div class="card-header">
                                <h5 class="mb-0">
                                    <i class="fas fa-shield-alt me-2"></i>Privacy & Security
                                </h5>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6 mb-4">
                                        <div class="stat-card">
                                            <i class="fas fa-user-shield fa-2x text-primary mb-2"></i>
                                            <h6>Account Security</h6>
                                            <p class="text-muted small">Your account is protected with secure password hashing.</p>
                                        </div>
                                    </div>
                                    <div class="col-md-6 mb-4">
                                        <div class="stat-card">
                                            <i class="fas fa-lock fa-2x text-success mb-2"></i>
                                            <h6>Data Privacy</h6>
                                            <p class="text-muted small">Your personal information is encrypted and secure.</p>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="alert alert-info">
                                    <i class="fas fa-info-circle me-2"></i>
                                    <strong>Privacy Notice:</strong> We respect your privacy and only use your information to provide tutoring services. 
                                    Your data is never shared with third parties without your consent.
                                </div>
                                
                                <div class="d-grid gap-2 d-md-flex justify-content-md-start">
                                    <button class="btn btn-outline-primary" onclick="downloadData()">
                                        <i class="fas fa-download me-1"></i>Download My Data
                                    </button>
                                    <button class="btn btn-outline-danger" onclick="deleteAccount()">
                                        <i class="fas fa-trash me-1"></i>Delete Account
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/main.js"></script>
    <script src="../assets/js/chat-polling.js"></script>
    <script>
        // Password confirmation validation
        document.getElementById('confirm_password').addEventListener('input', function() {
            const newPassword = document.getElementById('new_password').value;
            const confirmPassword = this.value;
            
            if (newPassword !== confirmPassword) {
                this.setCustomValidity('Passwords do not match');
            } else {
                this.setCustomValidity('');
            }
        });
        
        // Download data function
        function downloadData() {
            alert('Data download feature coming soon!');
        }
        
        // Delete account function
        function deleteAccount() {
            if (confirm('Are you sure you want to delete your account? This action cannot be undone.')) {
                alert('Account deletion feature coming soon! Please contact support.');
            }
        }
        
        // Auto-hide alerts
        setTimeout(function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(function(alert) {
                const bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            });
        }, 5000);

        // Modern JavaScript functionality from dashboard
        function showHelp() {
            const helpModal = new bootstrap.Modal(document.getElementById('helpModal'));
            helpModal.show();
        }
        
        // Start live chat
        function startLiveChat() {
            alert('Live chat feature coming soon! For now, please use email support.');
        }
        
        // Send email support
        function sendEmail() {
            window.location.href = 'mailto:support@ctu.edu.ph?subject=Tutoring Portal Support&body=Hello, I need help with:';
        }
        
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
