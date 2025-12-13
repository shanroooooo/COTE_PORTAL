<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

// Check if user is logged in and is a tutor
if (!isLoggedIn() || !hasRole('tutor')) {
    redirect('../login.php');
}

$user_id = $_SESSION['user_id'];
$user_profile = getUserProfile($user_id, 'tutor');

// Get filter parameters
$status_filter = $_GET['status'] ?? '';
$subject_filter = $_GET['subject'] ?? '';
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';

// Build query
$sql = "
    SELECT sr.*, 
           u.first_name, u.last_name, u.email, u.phone,
           s.name as subject_name
    FROM session_requests sr
    INNER JOIN users u ON sr.student_id = u.id
    INNER JOIN subjects s ON sr.subject_id = s.id
    WHERE sr.tutor_id = ?
";

$params = [$user_id];

if ($status_filter) {
    $sql .= " AND sr.status = ?";
    $params[] = $status_filter;
}

if ($subject_filter) {
    $sql .= " AND sr.subject_id = ?";
    $params[] = $subject_filter;
}

if ($date_from) {
    $sql .= " AND sr.preferred_date >= ?";
    $params[] = $date_from;
}

if ($date_to) {
    $sql .= " AND sr.preferred_date <= ?";
    $params[] = $date_to;
}

$sql .= " ORDER BY sr.created_at DESC";

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $requests = $stmt->fetchAll();
    
    // Get subjects for filter
    $subjects = getAllSubjects();
    
} catch (Exception $e) {
    $error = 'Unable to load session requests.';
    $requests = [];
    $subjects = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Session Requests - CoTE Tutoring Portal</title>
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
        /* Modern Stats Cards */
        .stats-card {
            background: white;
            border-radius: 16px;
            padding: 24px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            border: 1px solid rgba(0,0,0,0.05);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        
        .stats-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 30px rgba(0,0,0,0.12);
        }
        
        .stats-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--card-color), var(--card-color-light));
        }
        
        .stats-card-primary { --card-color: #6366f1; --card-color-light: #a5b4fc; }
        .stats-card-warning { --card-color: #f59e0b; --card-color-light: #fbbf24; }
        .stats-card-success { --card-color: #10b981; --card-color-light: #34d399; }
        .stats-card-danger { --card-color: #ef4444; --card-color-light: #f87171; }
        
        .stats-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            background: linear-gradient(135deg, var(--card-color), var(--card-color-light));
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 20px;
            margin-bottom: 16px;
        }
        
        .stats-content h3 {
            font-size: 2rem;
            font-weight: 700;
            margin: 0;
            color: white;
        }
        
        .stats-content p {
            color: rgba(255, 255, 255, 0.8);
            margin: 4px 0 0 0;
            font-weight: 500;
        }
        
        /* Modern Filter Bar */
        .modern-filter-bar {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(20px);
            border-radius: 16px;
            padding: 20px;
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.4);
            border: 1px solid rgba(255, 255, 255, 0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .filter-tabs {
            display: flex;
            gap: 8px;
        }
        
        .filter-tab {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 12px 20px;
            border-radius: 12px;
            text-decoration: none;
            color: rgba(255, 255, 255, 0.8);
            font-weight: 500;
            transition: all 0.3s ease;
            position: relative;
        }
        
        .filter-tab:hover {
            background: rgba(255, 255, 255, 0.1);
            color: white;
            transform: translateY(-1px);
        }
        
        .filter-tab.active {
            background: linear-gradient(135deg, #6366f1, #8b5cf6);
            color: white;
            box-shadow: 0 4px 12px rgba(99, 102, 241, 0.3);
        }
        
        .tab-badge {
            background: rgba(255,255,255,0.2);
            color: inherit;
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 600;
        }
        
        .filter-tab:not(.active) .tab-badge {
            background: rgba(255, 255, 255, 0.1);
            color: rgba(255, 255, 255, 0.8);
        }
        
        /* Modern Request Cards */
        .requests-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(400px, 1fr));
            gap: 24px;
        }
        
        .request-card {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.4);
            border: 1px solid rgba(255, 255, 255, 0.1);
            transition: all 0.3s ease;
            overflow: hidden;
        }
        
        .request-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 35px 70px rgba(0, 0, 0, 0.5);
            border-color: rgba(255, 255, 255, 0.3);
        }
        
        .card-header-modern {
            padding: 24px 24px 16px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .student-info {
            display: flex;
            align-items: center;
            gap: 16px;
        }
        
        .student-avatar {
            width: 48px;
            height: 48px;
            border-radius: 16px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 16px;
        }
        
        .student-name {
            margin: 0;
            font-weight: 600;
            color: white;
            font-size: 16px;
        }
        
        .student-email {
            margin: 4px 0 0 0;
            color: rgba(255, 255, 255, 0.8);
            font-size: 14px;
        }
        
        .status-badge {
            padding: 8px 16px;
            border-radius: 20px;
            font-weight: 600;
            font-size: 12px;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        
        .status-pending {
            background: #fef3c7;
            color: #d97706;
        }
        
        .status-accepted {
            background: #d1fae5;
            color: #059669;
        }
        
        .status-rejected {
            background: #fee2e2;
            color: #dc2626;
        }
        
        .card-body-modern {
            padding: 20px 24px;
        }
        
        .subject-section {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 20px;
        }
        
        .subject-icon {
            width: 40px;
            height: 40px;
            border-radius: 12px;
            background: linear-gradient(135deg, #3b82f6, #1d4ed8);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
        }
        
        .subject-name {
            margin: 0;
            font-weight: 600;
            color: white;
            font-size: 18px;
        }
        
        .session-details {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 12px;
            margin-bottom: 20px;
        }
        
        .detail-item {
            display: flex;
            align-items: center;
            gap: 8px;
            color: rgba(255, 255, 255, 0.8);
            font-size: 14px;
        }
        
        .detail-item i {
            width: 16px;
            color: rgba(255, 255, 255, 0.6);
        }
        
        .message-section {
            background: rgba(255, 255, 255, 0.05);
            border-radius: 12px;
            padding: 16px;
            margin-bottom: 16px;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .message-header {
            display: flex;
            align-items: center;
            gap: 8px;
            color: rgba(255, 255, 255, 0.8);
            font-size: 12px;
            font-weight: 600;
            margin-bottom: 8px;
        }
        
        .message-text {
            margin: 0;
            color: rgba(255, 255, 255, 0.9);
            font-style: italic;
        }
        
        .request-meta {
            text-align: center;
            padding-top: 16px;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .request-date {
            color: rgba(255, 255, 255, 0.6);
            font-size: 12px;
        }
        
        .card-footer-modern {
            padding: 20px 24px;
            background: rgba(255, 255, 255, 0.05);
            border-top: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .action-buttons {
            display: flex;
            gap: 12px;
        }
        
        .btn-accept, .btn-reject {
            flex: 1;
            padding: 12px 20px;
            border-radius: 12px;
            font-weight: 600;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: all 0.3s ease;
        }
        
        .btn-accept:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(16, 185, 129, 0.3);
        }
        
        .btn-reject:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(239, 68, 68, 0.3);
        }
        
        .status-info {
            text-align: center;
        }
        
        .status-message {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 12px 20px;
            border-radius: 12px;
            font-weight: 500;
            font-size: 14px;
            margin-bottom: 12px;
        }
        
        .status-message.status-accepted {
            background: #d1fae5;
            color: #059669;
        }
        
        .status-message.status-rejected {
            background: #fee2e2;
            color: #dc2626;
        }
        
        .delete-section {
            margin-top: 8px;
        }
        
        .btn-delete {
            padding: 8px 16px;
            border-radius: 8px;
            font-weight: 500;
            font-size: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            transition: all 0.3s ease;
            border: 1px solid #ef4444;
            color: #ef4444;
            background: transparent;
        }
        
        .btn-delete:hover {
            background: #ef4444;
            color: white;
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(239, 68, 68, 0.3);
        }
        
        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 80px 20px;
        }
        
        .empty-icon {
            width: 80px;
            height: 80px;
            border-radius: 20px;
            background: rgba(255, 255, 255, 0.1);
            color: rgba(255, 255, 255, 0.6);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 32px;
            margin: 0 auto 24px;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        
        .empty-state h3 {
            color: white;
            margin-bottom: 8px;
        }
        
        .empty-state p {
            color: rgba(255, 255, 255, 0.8);
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .requests-grid {
                grid-template-columns: 1fr;
            }
            
            .session-details {
                grid-template-columns: 1fr;
            }
            
            .filter-tabs {
                flex-wrap: wrap;
            }
            
            .modern-filter-bar {
                flex-direction: column;
                gap: 16px;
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
                        <a class="nav-link-modern active" href="session_requests.php">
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
                        <a class="nav-link-modern" href="availability.php">
                            <i class="fas fa-clock me-1"></i>Availability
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
        <!-- Temporary Warning -->
        
        <!-- Header -->
        <div class="dashboard-welcome-modern">
            <h2 class="welcome-title-modern">
                <i class="fas fa-inbox me-2"></i>Session Requests
            </h2>
            <p class="welcome-subtitle-modern">Manage incoming session requests from students</p>
        </div>


        <!-- Modern Filter Bar -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="modern-filter-bar">
                    <div class="filter-tabs">
                        <a href="?status=" class="filter-tab <?php echo empty($status_filter) ? 'active' : ''; ?>">
                            <i class="fas fa-th-large"></i>
                            <span>All</span>
                            <div class="tab-badge"><?php echo count($requests); ?></div>
                        </a>
                        <a href="?status=pending" class="filter-tab <?php echo $status_filter === 'pending' ? 'active' : ''; ?>">
                            <i class="fas fa-clock"></i>
                            <span>Pending</span>
                            <div class="tab-badge"><?php echo count(array_filter($requests, fn($r) => $r['status'] === 'pending')); ?></div>
                        </a>
                        <a href="?status=accepted" class="filter-tab <?php echo $status_filter === 'accepted' ? 'active' : ''; ?>">
                            <i class="fas fa-check-circle"></i>
                            <span>Accepted</span>
                            <div class="tab-badge"><?php echo count(array_filter($requests, fn($r) => $r['status'] === 'accepted')); ?></div>
                        </a>
                        <a href="?status=rejected" class="filter-tab <?php echo $status_filter === 'rejected' ? 'active' : ''; ?>">
                            <i class="fas fa-times-circle"></i>
                            <span>Rejected</span>
                            <div class="tab-badge"><?php echo count(array_filter($requests, fn($r) => $r['status'] === 'rejected')); ?></div>
                        </a>
                    </div>
                    <div class="filter-actions">
                        <button class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#advancedFiltersModal">
                            <i class="fas fa-sliders-h me-1"></i>Advanced
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modern Requests Grid -->
        <div class="row">
            <div class="col-12">
                <?php if (empty($requests)): ?>
                    <div class="empty-state">
                        <div class="empty-icon">
                            <i class="fas fa-inbox"></i>
                        </div>
                        <h3>No session requests found</h3>
                        <p>No session requests match your current filters.</p>
                    </div>
                <?php else: ?>
                    <div class="requests-grid">
                        <?php foreach ($requests as $request): ?>
                            <div class="request-card modern-card" data-status="<?php echo $request['status']; ?>" data-request-id="<?php echo $request['id']; ?>">
                                <div class="card-header-modern">
                                    <div class="student-info">
                                        <div class="student-avatar">
                                            <?php echo strtoupper(substr($request['first_name'], 0, 1) . substr($request['last_name'], 0, 1)); ?>
                                        </div>
                                        <div class="student-details">
                                            <h6 class="student-name"><?php echo htmlspecialchars($request['first_name'] . ' ' . $request['last_name']); ?></h6>
                                            <p class="student-email"><?php echo htmlspecialchars($request['email']); ?></p>
                                        </div>
                                    </div>
                                    <div class="status-badge status-<?php echo $request['status']; ?>">
                                        <i class="fas fa-<?php echo $request['status'] === 'pending' ? 'clock' : ($request['status'] === 'accepted' ? 'check' : 'times'); ?>"></i>
                                        <?php echo ucfirst($request['status']); ?>
                                    </div>
                                </div>
                                
                                <div class="card-body-modern">
                                    <div class="subject-section">
                                        <div class="subject-icon">
                                            <i class="fas fa-book"></i>
                                        </div>
                                        <h5 class="subject-name"><?php echo htmlspecialchars($request['subject_name']); ?></h5>
                                    </div>
                                    
                                    <div class="session-details">
                                        <div class="detail-item">
                                            <i class="fas fa-calendar-alt"></i>
                                            <span><?php echo formatDate($request['preferred_date']); ?></span>
                                        </div>
                                        <div class="detail-item">
                                            <i class="fas fa-clock"></i>
                                            <span><?php echo formatTime($request['preferred_time']); ?></span>
                                        </div>
                                        <div class="detail-item">
                                            <i class="fas fa-hourglass-half"></i>
                                            <span><?php echo formatDuration($request['duration_minutes']); ?></span>
                                        </div>
                                        <?php if ($request['phone']): ?>
                                        <div class="detail-item">
                                            <i class="fas fa-phone"></i>
                                            <span><?php echo htmlspecialchars($request['phone']); ?></span>
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <?php if ($request['message']): ?>
                                        <div class="message-section">
                                            <div class="message-header">
                                                <i class="fas fa-comment"></i>
                                                <span>Message</span>
                                            </div>
                                            <p class="message-text">"<?php echo htmlspecialchars($request['message']); ?>"</p>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <div class="request-meta">
                                        <small class="request-date">
                                            <i class="fas fa-calendar-plus"></i>
                                            Requested <?php echo formatDate($request['created_at'], 'M d, Y g:i A'); ?>
                                        </small>
                                    </div>
                                </div>
                                
                                <div class="card-footer-modern">
                                    <?php if ($request['status'] === 'pending'): ?>
                                        <div class="action-buttons">
                                            <button class="btn btn-success btn-accept" onclick="respondToRequest(<?php echo $request['id']; ?>, 'accepted')">
                                                <i class="fas fa-check"></i>
                                                <span>Accept</span>
                                            </button>
                                            <button class="btn btn-danger btn-reject" onclick="respondToRequest(<?php echo $request['id']; ?>, 'rejected')">
                                                <i class="fas fa-times"></i>
                                                <span>Decline</span>
                                            </button>
                                        </div>
                                    <?php else: ?>
                                        <div class="status-info">
                                            <div class="status-message status-<?php echo $request['status']; ?>">
                                                <i class="fas fa-<?php echo $request['status'] === 'accepted' ? 'check-circle' : 'times-circle'; ?>"></i>
                                                <span>Request <?php echo $request['status'] === 'accepted' ? 'accepted' : 'declined'; ?> on <?php echo formatDate($request['updated_at'], 'M d, Y g:i A'); ?></span>
                                            </div>
                                            <div class="delete-section">
                                                <button class="btn btn-outline-danger btn-delete" onclick="deleteRequest(<?php echo $request['id']; ?>)">
                                                    <i class="fas fa-trash"></i>
                                                    <span>Delete</span>
                                                </button>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Advanced Filters Modal -->
    <div class="modal fade" id="advancedFiltersModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-sliders-h me-2"></i>Advanced Filters
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form method="GET" class="row g-3">
                        <div class="col-12">
                            <label for="subject" class="form-label">Subject</label>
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
                        <div class="col-md-6">
                            <label for="date_from" class="form-label">From Date</label>
                            <input type="date" class="form-control" id="date_from" name="date_from" value="<?php echo htmlspecialchars($date_from); ?>">
                        </div>
                        <div class="col-md-6">
                            <label for="date_to" class="form-label">To Date</label>
                            <input type="date" class="form-control" id="date_to" name="date_to" value="<?php echo htmlspecialchars($date_to); ?>">
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <a href="session_requests.php" class="btn btn-outline-danger">
                        <i class="fas fa-times me-1"></i>Clear All
                    </a>
                    <button type="button" class="btn btn-primary" onclick="applyFilters()">
                        <i class="fas fa-filter me-1"></i>Apply Filters
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/main.js"></script>
    <script src="../assets/js/chat-polling.js"></script>
    <script>
        function respondToRequest(requestId, action) {
            const actionText = action === 'accepted' ? 'accept' : 'decline';
            if (confirm(`Are you sure you want to ${actionText} this request?`)) {
                fetch('api/respond_to_request.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        request_id: requestId,
                        action: action
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showAlert(data.message, 'success');
                        location.reload();
                    } else {
                        showAlert(data.message || 'Failed to respond to request', 'danger');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showAlert('An error occurred. Please try again.', 'danger');
                });
            }
        }

        // Apply advanced filters
        function applyFilters() {
            const form = document.querySelector('#advancedFiltersModal form');
            const formData = new FormData(form);
            const params = new URLSearchParams();
            
            for (let [key, value] of formData.entries()) {
                if (value) params.append(key, value);
            }
            
            window.location.href = 'session_requests.php?' + params.toString();
        }

        // Delete request
        function deleteRequest(requestId) {
            if (confirm('Are you sure you want to delete this request? This action cannot be undone.')) {
                fetch('api/delete_request.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        request_id: requestId
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showAlert(data.message, 'success');
                        // Remove the card from the DOM
                        const card = document.querySelector(`[data-request-id="${requestId}"]`);
                        if (card) {
                            card.style.transition = 'all 0.3s ease';
                            card.style.opacity = '0';
                            card.style.transform = 'translateY(-20px)';
                            setTimeout(() => {
                                card.remove();
                            }, 300);
                        }
                    } else {
                        showAlert(data.message || 'Failed to delete request', 'danger');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showAlert('An error occurred. Please try again.', 'danger');
                });
            }
        }

        // Add smooth animations to cards
        document.addEventListener('DOMContentLoaded', function() {
            const cards = document.querySelectorAll('.request-card');
            
            // Stagger animation for cards
            cards.forEach((card, index) => {
                card.style.opacity = '0';
                card.style.transform = 'translateY(20px)';
                
                setTimeout(() => {
                    card.style.transition = 'all 0.5s ease';
                    card.style.opacity = '1';
                    card.style.transform = 'translateY(0)';
                }, index * 100);
            });

            // Add hover effects to stats cards
            const statsCards = document.querySelectorAll('.stats-card');
            statsCards.forEach(card => {
                card.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-8px) scale(1.02)';
                });
                
                card.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0) scale(1)';
                });
            });

            // Enhanced functionality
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

