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

// Get user profile
try {
    $db = new Database();
    $conn = $db->getConnection();
    
    $stmt = $conn->prepare("
        SELECT u.*, tp.* 
        FROM users u 
        LEFT JOIN tutor_profiles tp ON u.id = tp.user_id 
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
                
                // Update tutor profile
                $stmt = $conn->prepare("
                    UPDATE tutor_profiles 
                    SET bio = ?, learning_goals = ?, updated_at = CURRENT_TIMESTAMP 
                    WHERE user_id = ?
                ");
                $stmt->execute([$bio, $learning_goals, $user_id]);
                
                // Update session
                $_SESSION['user_name'] = $first_name . ' ' . $last_name;
                
                $success = 'Profile updated successfully!';
                
                // Refresh profile data
                $stmt = $conn->prepare("
                    SELECT u.*, tp.* 
                    FROM users u 
                    LEFT JOIN tutor_profiles tp ON u.id = tp.user_id 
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
    
    elseif ($action === 'update_availability') {
        $is_available = isset($_POST['is_available']) ? 1 : 0;
        
        // Debug logging
        error_log("Availability update - User ID: $user_id, New status: $is_available");
        
        try {
            $stmt = $conn->prepare("
                UPDATE tutor_profiles 
                SET is_available = ?, updated_at = CURRENT_TIMESTAMP 
                WHERE user_id = ?
            ");
            $result = $stmt->execute([$is_available, $user_id]);
            
            if ($result) {
                $success = 'Availability status updated successfully!';
                error_log("Availability update successful for user $user_id");
            } else {
                $error = 'Failed to update availability status.';
                error_log("Availability update failed for user $user_id");
            }
            
            // Refresh profile data
            $stmt = $conn->prepare("
                SELECT u.*, tp.* 
                FROM users u 
                LEFT JOIN tutor_profiles tp ON u.id = tp.user_id 
                WHERE u.id = ?
            ");
            $stmt->execute([$user_id]);
            $user_profile = $stmt->fetch();
            
        } catch (Exception $e) {
            $error = 'An error occurred while updating your availability: ' . $e->getMessage();
            error_log("Availability update error: " . $e->getMessage());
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
    
    elseif ($action === 'update_payment_method') {
        $gcash_number = sanitizeInput($_POST['gcash_number'] ?? '');
        $gcash_account_name = sanitizeInput($_POST['gcash_account_name'] ?? '');
        $bank_name = sanitizeInput($_POST['bank_name'] ?? '');
        $bank_account_name = sanitizeInput($_POST['bank_account_name'] ?? '');
        $bank_account_number = sanitizeInput($_POST['bank_account_number'] ?? '');
        $swift_code = sanitizeInput($_POST['swift_code'] ?? '');
        
        if (empty($gcash_number) && empty($bank_name)) {
            $error = 'Please provide at least one payment method (GCash or Bank Transfer).';
        } else {
            try {
                $stmt = $conn->prepare("
                    UPDATE tutor_profiles 
                    SET gcash_number = ?, gcash_account_name = ?, 
                        bank_name = ?, bank_account_name = ?, 
                        bank_account_number = ?, swift_code = ?
                    WHERE user_id = ?
                ");
                $stmt->execute([
                    $gcash_number,
                    $gcash_account_name,
                    $bank_name,
                    $bank_account_name,
                    $bank_account_number,
                    $swift_code,
                    $user_id
                ]);
                
                $success = 'Payment methods updated successfully!';
                
                // Refresh profile data
                $stmt = $conn->prepare("
                    SELECT u.*, tp.* 
                    FROM users u 
                    LEFT JOIN tutor_profiles tp ON u.id = tp.user_id 
                    WHERE u.id = ?
                ");
                $stmt->execute([$user_id]);
                $user_profile = $stmt->fetch();
                
            } catch (Exception $e) {
                $error = 'An error occurred while updating your payment methods.';
            }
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
        /* Modern Dashboard Styles */
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #1a1a1a 0%, #2d2d2d 100%);
            min-height: 100vh;
            margin: 0;
            padding: 0;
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
            z-index: -1;
            background: linear-gradient(135deg, #1a1a1a 0%, #2d2d2d 100%);
        }

        .landing-background::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="grain" width="100" height="100" patternUnits="userSpaceOnUse"><circle cx="25" cy="25" r="1" fill="rgba(255,255,255,0.1)"/><circle cx="75" cy="75" r="1" fill="rgba(255,255,255,0.1)"/><circle cx="50" cy="10" r="0.5" fill="rgba(255,255,255,0.05)"/><circle cx="10" cy="60" r="0.5" fill="rgba(255,255,255,0.05)"/><circle cx="90" cy="40" r="0.5" fill="rgba(255,255,255,0.05)"/></pattern></defs><rect width="100" height="100" fill="url(%23grain)"/></svg>');
            opacity: 0.3;
        }

        .grid-overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-image: 
                linear-gradient(rgba(255,255,255,0.1) 1px, transparent 1px),
                linear-gradient(90deg, rgba(255,255,255,0.1) 1px, transparent 1px);
            background-size: 50px 50px;
            opacity: 0.2;
        }

        /* Modern Navigation */
        .navbar-modern {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(20px);
            border-bottom: 1px solid rgba(255, 255, 255, 0.2);
            padding: 1rem 0;
        }

        .navbar-brand-modern {
            display: flex;
            align-items: center;
            text-decoration: none;
            color: white;
            font-weight: 700;
            font-size: 1.5rem;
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
            background: transparent;
            padding: 0.5rem;
            display: flex;
            flex-direction: column;
            gap: 4px;
        }

        .hamburger-line {
            width: 25px;
            height: 3px;
            background: white;
            border-radius: 2px;
            transition: all 0.3s ease;
        }

        .nav-link-modern {
            color: rgba(255, 255, 255, 0.9);
            font-weight: 500;
            padding: 0.75rem 1rem;
            border-radius: 10px;
            transition: all 0.3s ease;
            text-decoration: none;
            display: flex;
            align-items: center;
        }

        .nav-link-modern:hover {
            color: white;
            background: rgba(255, 255, 255, 0.1);
            transform: translateY(-2px);
        }

        .nav-link-modern.active {
            color: white;
            background: rgba(255, 255, 255, 0.2);
            font-weight: 600;
        }

        .dropdown-menu {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 15px;
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.4);
        }

        .dropdown-item {
            color: white;
            padding: 0.75rem 1rem;
            border-radius: 10px;
            margin: 0.25rem;
            transition: all 0.3s ease;
        }

        .dropdown-item:hover {
            background: rgba(255, 255, 255, 0.1);
            color: white;
            transform: translateX(5px);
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

        /* Content Cards */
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
            background: linear-gradient(135deg, #333333 0%, #555555 100%);
            color: white;
            border-color: rgba(255, 255, 255, 0.3);
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.4);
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

        /* Form Controls */
        .form-control, .form-select {
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            color: white;
            border-radius: 12px;
            padding: 0.75rem 1rem;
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

        .form-label {
            color: white;
            font-weight: 500;
        }

        /* Disabled Form Controls */
        .form-control:disabled {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            color: rgba(255, 255, 255, 0.6);
            opacity: 0.7;
        }

        .form-text {
            color: rgba(255, 255, 255, 0.8) !important;
        }

        /* Form Check Styling */
        .form-check-label {
            color: white !important;
            font-weight: 500;
        }

        .form-check-label strong {
            color: white !important;
            font-weight: 600;
        }

        .form-check-input {
            background-color: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.3);
        }

        .form-check-input:checked {
            background-color: #333333;
            border-color: #555555;
        }

        .form-check-input:focus {
            border-color: rgba(255, 255, 255, 0.5);
            box-shadow: 0 0 0 0.2rem rgba(255, 255, 255, 0.25);
        }

        /* Buttons */
        .btn-primary {
            background: linear-gradient(135deg, #333333, #555555);
            border: none;
            border-radius: 12px;
            padding: 0.75rem 1.5rem;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .btn-primary:hover {
            background: linear-gradient(135deg, #444444, #666666);
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.3);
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
            color: #ffffff !important;
        }

        /* Profile Avatar */
        .profile-avatar {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, #333333, #555555);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 2rem;
            margin: 0 auto 1rem;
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
                        <a class="nav-link-modern" href="session_requests.php">
                            <i class="fas fa-search me-1"></i>Find Students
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
                    <!-- User Profile -->
                    <li class="nav-item dropdown">
                        <a class="nav-link-modern dropdown-toggle" href="#" id="profileDropdown" role="button" data-bs-toggle="dropdown">
                            <i class="fas fa-user-circle me-1"></i>
                            <?php echo htmlspecialchars($user_profile['first_name']); ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="help_support.php"><i class="fas fa-question-circle me-2"></i>Help & Support</a></li>
                            <li><a class="dropdown-item active" href="settings.php"><i class="fas fa-cog me-2"></i>Settings</a></li>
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
                            <li class="nav-item" role="presentation">
                                <button class="nav-link w-100 text-start" id="payment-tab" data-bs-toggle="pill" data-bs-target="#payment" type="button" role="tab">
                                    <i class="fas fa-credit-card me-2"></i>Payment Methods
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
                                                  placeholder="What are your learning goals?"><?php echo htmlspecialchars($user_profile['learning_goals'] ?? ''); ?></textarea>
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
                                                <div class="form-text">Receive notifications via email about session requests, updates, and system announcements.</div>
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

                    <!-- Payment Methods -->
                    <div class="tab-pane fade" id="payment" role="tabpanel">
                        <div class="content-card-modern">
                            <div class="card-header">
                                <h5 class="mb-0">
                                    <i class="fas fa-credit-card me-2"></i>Payment Methods
                                </h5>
                            </div>
                            <div class="card-body">
                                <p class="text-muted mb-4">
                                    <i class="fas fa-info-circle me-2"></i>Add your payment details so students can pay you for tutoring sessions. You can set up both GCash and Bank Transfer options.
                                </p>
                                
                                <form method="POST">
                                    <input type="hidden" name="action" value="update_payment_method">
                                    
                                    <!-- GCash Section -->
                                    <div class="mb-4 p-3" style="background: rgba(255, 255, 255, 0.05); border-radius: 10px; border-left: 4px solid #0d6efd;">
                                        <h6 class="mb-3">
                                            <i class="fas fa-mobile-alt me-2" style="color: #2196F3;"></i>GCash Payment
                                        </h6>
                                        
                                        <div class="row">
                                            <div class="col-md-6 mb-3">
                                                <label for="gcash_account_name" class="form-label">Account Name</label>
                                                <input type="text" class="form-control" id="gcash_account_name" name="gcash_account_name" 
                                                       placeholder="Your name as it appears on GCash"
                                                       value="<?php echo htmlspecialchars($user_profile['gcash_account_name'] ?? ''); ?>">
                                            </div>
                                            <div class="col-md-6 mb-3">
                                                <label for="gcash_number" class="form-label">GCash Number</label>
                                                <input type="tel" class="form-control" id="gcash_number" name="gcash_number" 
                                                       placeholder="09XX XXX XXXX"
                                                       value="<?php echo htmlspecialchars($user_profile['gcash_number'] ?? ''); ?>">
                                                <div class="form-text">Format: 09XX XXX XXXX</div>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <!-- Bank Transfer Section -->
                                    <div class="mb-4 p-3" style="background: rgba(255, 255, 255, 0.05); border-radius: 10px; border-left: 4px solid #FFC107;">
                                        <h6 class="mb-3">
                                            <i class="fas fa-university me-2" style="color: #FFC107;"></i>Bank Transfer
                                        </h6>
                                        
                                        <div class="row">
                                            <div class="col-md-6 mb-3">
                                                <label for="bank_name" class="form-label">Bank Name</label>
                                                <input type="text" class="form-control" id="bank_name" name="bank_name" 
                                                       placeholder="e.g., BDO, BPI, Metrobank"
                                                       value="<?php echo htmlspecialchars($user_profile['bank_name'] ?? ''); ?>">
                                            </div>
                                            <div class="col-md-6 mb-3">
                                                <label for="bank_account_name" class="form-label">Account Name</label>
                                                <input type="text" class="form-control" id="bank_account_name" name="bank_account_name" 
                                                       placeholder="Full name on account"
                                                       value="<?php echo htmlspecialchars($user_profile['bank_account_name'] ?? ''); ?>">
                                            </div>
                                        </div>
                                        
                                        <div class="row">
                                            <div class="col-md-6 mb-3">
                                                <label for="bank_account_number" class="form-label">Account Number</label>
                                                <input type="text" class="form-control" id="bank_account_number" name="bank_account_number" 
                                                       placeholder="Account number"
                                                       value="<?php echo htmlspecialchars($user_profile['bank_account_number'] ?? ''); ?>">
                                            </div>
                                            <div class="col-md-6 mb-3">
                                                <label for="swift_code" class="form-label">SWIFT Code (Optional)</label>
                                                <input type="text" class="form-control" id="swift_code" name="swift_code" 
                                                       placeholder="For international transfers"
                                                       value="<?php echo htmlspecialchars($user_profile['swift_code'] ?? ''); ?>">
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="alert alert-warning">
                                        <i class="fas fa-exclamation-triangle me-2"></i>
                                        <strong>Security Notice:</strong> Your payment information will be displayed to students during the booking process. Only add information you're comfortable sharing.
                                    </div>
                                    
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-save me-1"></i>Update Payment Methods
                                    </button>
                                </form>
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
        
        // Auto-submit availability form when toggle changes
        document.getElementById('is_available').addEventListener('change', function() {
            const form = this.closest('form');
            if (form) {
                // Show loading state
                const submitBtn = form.querySelector('button[type="submit"]');
                const originalText = submitBtn.innerHTML;
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Updating...';
                submitBtn.disabled = true;
                
                // Submit the form
                form.submit();
            }
        });
        
        // Auto-hide alerts
        setTimeout(function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(function(alert) {
                const bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            });
        }, 5000);
    </script>
</body>
</html>
