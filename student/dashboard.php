<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

// Check if user is logged in and is a student
if (!isLoggedIn() || !hasRole('student')) {
    redirect('../login.php');
}

$user_id = $_SESSION['user_id'];
$user_profile = getUserProfile($user_id, 'student');
$stats = getDashboardStats($user_id, 'student');
$recent_sessions = getUserSessions($user_id, 'student', null, 5);
// URGENT FIX: Direct database query for upcoming sessions
try {
    $db = new Database();
    $conn = $db->getConnection();
    
    $stmt = $conn->prepare("
        SELECT s.*, 
               u1.first_name as student_first_name, u1.last_name as student_last_name,
               u2.first_name as tutor_first_name, u2.last_name as tutor_last_name,
               sub.name as subject_name
        FROM sessions s
        INNER JOIN users u1 ON s.student_id = u1.id
        INNER JOIN users u2 ON s.tutor_id = u2.id
        INNER JOIN subjects sub ON s.subject_id = sub.id
        WHERE s.student_id = ? 
        AND s.scheduled_date >= CURDATE() 
        AND s.status IN ('confirmed', 'pending')
        ORDER BY s.scheduled_date ASC, s.start_time ASC
        LIMIT 3
    ");
    $stmt->execute([$user_id]);
    $upcoming_sessions = $stmt->fetchAll();
    
    // Get all sessions for debug
    $stmt2 = $conn->prepare("
        SELECT s.*, 
               u1.first_name as student_first_name, u1.last_name as student_last_name,
               u2.first_name as tutor_first_name, u2.last_name as tutor_last_name,
               sub.name as subject_name
        FROM sessions s
        INNER JOIN users u1 ON s.student_id = u1.id
        INNER JOIN users u2 ON s.tutor_id = u2.id
        INNER JOIN subjects sub ON s.subject_id = sub.id
        WHERE s.student_id = ?
        ORDER BY s.scheduled_date DESC, s.start_time DESC
        LIMIT 10
    ");
    $stmt2->execute([$user_id]);
    $all_sessions = $stmt2->fetchAll();
    
} catch (Exception $e) {
    $upcoming_sessions = [];
    $all_sessions = [];
    error_log("Dashboard query error: " . $e->getMessage());
}



// Get notifications
$notifications = getUserNotifications($user_id, 5);
$unread_count = getUnreadNotificationCount($user_id);

// Debug: Log notification data if there's a mismatch
if ($unread_count > 0 && empty($notifications)) {
    error_log("DEBUG: Unread count is $unread_count but notifications array is empty for user_id: $user_id");
    // Try to get notifications directly as fallback
    try {
        $db = new Database();
        $conn = $db->getConnection();
        $stmt = $conn->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 5");
        $stmt->execute([$user_id]);
        $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
        error_log("DEBUG: Direct query returned " . count($notifications) . " notifications");
    } catch (Exception $e) {
        error_log("DEBUG: Fallback query failed: " . $e->getMessage());
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard - CTU Tutoring Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
    <style>
        .avatar-circle {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 1.1rem;
        }

        /* Modern Dashboard Styles */
        .dashboard-welcome-modern {
            background: #000000 !important;
            backdrop-filter: blur(20px);
            border: 1px solid #333333 !important;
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

        .dashboard-stats .card {
            background: #000000 !important;
            backdrop-filter: blur(20px);
            border: 1px solid #333333 !important;
            border-radius: 20px;
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.4);
            transition: all 0.3s ease;
        }

        .dashboard-stats .card:hover {
            transform: translateY(-5px);
            border-color: rgba(255, 255, 255, 0.3);
            box-shadow: 0 35px 70px rgba(0, 0, 0, 0.5);
        }

        .dashboard-stats .card-body {
            padding: 2rem;
            text-align: center;
            background: #000000 !important;
            color: white !important;
        }

        .dashboard-stats .stat-number {
            font-size: 2.5rem;
            font-weight: 700;
            color: white;
            margin-bottom: 0.5rem;
        }

        .dashboard-stats .stat-label {
            color: rgba(255, 255, 255, 0.8);
            font-weight: 500;
            text-transform: uppercase;
            font-size: 0.875rem;
            letter-spacing: 0.5px;
        }

        .content-card-modern {
            background: #000000 !important;
            backdrop-filter: blur(20px);
            border: 1px solid #333333 !important;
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
            background: #1a1a1a !important;
            color: white;
            border-radius: 20px 20px 0 0;
            border: 1px solid #333333 !important;
            border-bottom: 1px solid #333333 !important;
            padding: 1.5rem;
            font-weight: 600;
        }

        .content-card-modern .card-body {
            padding: 2rem;
            background: #000000 !important;
            color: white !important;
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

        .list-group-modern .list-group-item {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            color: white;
            margin-bottom: 0.5rem;
            border-radius: 10px;
            transition: all 0.3s ease;
        }

        .list-group-modern .list-group-item:hover {
            background: rgba(255, 255, 255, 0.1);
            transform: translateX(5px);
        }

        .badge-modern {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 50px;
            font-weight: 500;
            font-size: 0.75rem;
        }

        .table-modern {
            color: white;
        }

        .table-modern th {
            background: #1a1a1a !important;
            color: white !important;
            border: 1px solid #333333 !important;
            font-weight: 600;
        }

        .table-modern td {
            background: #000000 !important;
            border: 1px solid #333333 !important;
            color: white !important;
        }

        .table-modern tbody tr:hover {
            background: #1a1a1a !important;
        }

        /* Override Bootstrap default table styling */
        .table {
            color: white !important;
            background: #000000 !important;
        }

        .table thead th {
            background: #1a1a1a !important;
            color: white !important;
            border: 1px solid #333333 !important;
        }

        .table tbody td {
            background: #000000 !important;
            color: white !important;
            border: 1px solid #333333 !important;
        }

        .table tbody tr:hover {
            background: #1a1a1a !important;
        }

        /* Table responsive container */
        .table-responsive {
            background: #000000 !important;
            border-radius: 15px !important;
            overflow: hidden !important;
            border: 1px solid #333333 !important;
        }

        /* Universal overrides for any remaining white elements */
        .bg-light, .bg-white {
            background: #000000 !important;
        }

        .text-dark, .text-black {
            color: white !important;
        }

        .border-light, .border-white {
            border-color: #333333 !important;
        }

        /* Enhanced Navigation Styles */
        .navbar-modern {
            backdrop-filter: blur(20px);
            background: #000000 !important;
            border-bottom: 1px solid #333333 !important;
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
            color: #000000 !important;
            font-weight: 600;
            border-radius: 15px 15px 0 0;
            margin: -1px -1px 0 -1px;
        }

        .dropdown-item {
            transition: all 0.3s ease;
            border-radius: 8px;
            margin: 2px 8px;
            padding: 0.75rem 1rem;
            color: #000000 !important;
        }

        .dropdown-item:hover {
            background: rgba(102, 126, 234, 0.1);
            transform: translateX(5px);
            color: #000000 !important;
        }

        .dropdown-item.text-danger:hover {
            background: rgba(239, 68, 68, 0.1);
            color: #dc2626 !important;
        }

        .dropdown-divider {
            border-color: #e5e7eb !important;
        }

        /* Notification Badge */
        .notification-badge {
            animation: pulse 2s infinite;
            font-size: 0.7rem;
            min-width: 18px;
            height: 18px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.1); }
            100% { transform: scale(1); }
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
                    <li class="nav-item">
                        <a class="nav-link-modern" href="../submit_report.php">
                            <i class="fas fa-flag me-1"></i>Report Issue
                        </a>
                    </li>
                    <!-- My Reports link removed -->
                    <!-- Notifications -->
                    <li class="nav-item dropdown me-3">
                        <a class="nav-link-modern dropdown-toggle position-relative" href="#" id="notificationsDropdown" role="button" data-bs-toggle="dropdown">
                            <i class="fas fa-bell"></i>
                            <?php if ($unread_count > 0): ?>
                                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                                    <?php echo $unread_count; ?>
                                </span>
                            <?php endif; ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end" style="width: 300px; padding: 0;">
                            <li><h6 class="dropdown-header">Notifications</h6></li>
                            <li>
                                <div class="notification-dropdown-container">
                                    <?php if (empty($notifications) || !is_array($notifications)): ?>
                                        <div class="px-3 py-2 text-muted text-center">No notifications</div>
                                    <?php else: ?>
                                        <?php foreach ($notifications as $notification): ?>
                                            <div class="dropdown-item notification-item <?php echo $notification['is_read'] ? 'read' : 'unread'; ?>" 
                                                 data-notification-id="<?php echo $notification['id']; ?>">
                                                <div class="d-flex align-items-start">
                                                    <div class="flex-shrink-0">
                                                        <i class="fas fa-circle text-<?php echo $notification['type']; ?>"></i>
                                                    </div>
                                                    <div class="flex-grow-1 ms-2 me-2">
                                                        <div class="fw-bold"><?php echo htmlspecialchars($notification['title']); ?></div>
                                                        <div class="small text-muted"><?php echo htmlspecialchars($notification['message']); ?></div>
                                                        <div class="small text-muted"><?php echo formatDate($notification['created_at'], 'M d, Y g:i A'); ?></div>
                                                    </div>
                                                    <button type="button" class="btn btn-sm btn-link text-danger delete-notification-btn" 
                                                            data-notification-id="<?php echo $notification['id']; ?>" title="Delete notification">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </div>
                            </li>
                            <li><hr class="dropdown-divider" style="margin: 0;"></li>
                            <li><a class="dropdown-item text-center" href="../notifications.php">View all notifications</a></li>
                        </ul>
                    </li>
                    <!-- User Profile -->
                    <li class="nav-item dropdown">
                        <a class="nav-link-modern dropdown-toggle" href="#" id="profileDropdown" role="button" data-bs-toggle="dropdown">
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
                    <h2 class="welcome-title-modern">Welcome back, <?php echo htmlspecialchars($user_profile['first_name']); ?>!</h2>
                    <p class="welcome-subtitle-modern">Ready to continue your learning journey? Find tutors, book sessions, and track your progress.</p>
                </div>
            </div>
        </div>

        <!-- Stats Cards -->
        <div class="row dashboard-stats">
            <div class="col-md-3 mb-3">
                <div class="card">
                    <div class="card-body">
                        <div class="stat-number"><?php echo $stats['total_sessions'] ?? 0; ?></div>
                        <div class="stat-label">Total Sessions</div>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card">
                    <div class="card-body">
                        <div class="stat-number"><?php echo $stats['completed_sessions'] ?? 0; ?></div>
                        <div class="stat-label">Completed</div>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card">
                    <div class="card-body">
                        <div class="stat-number"><?php echo $stats['upcoming_sessions'] ?? 0; ?></div>
                        <div class="stat-label">Upcoming</div>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card">
                    <div class="card-body">
                        <div class="stat-number"><?php echo $stats['pending_sessions'] ?? 0; ?></div>
                        <div class="stat-label">Pending</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Upcoming Sessions -->
            <div class="col-12 mb-4">
                <div class="content-card-modern">
                    <div class="card-header">
                        <h5>
                            <i class="fas fa-calendar-check me-2"></i>Upcoming Sessions
                        </h5>
                    </div>
                    <div class="card-body">
                        
                        <?php if (empty($upcoming_sessions)): ?>
                            <div class="text-center py-4">
                                <i class="fas fa-calendar-times fa-3x text-muted mb-3"></i>
                                <h6 class="text-muted">No upcoming sessions</h6>
                                <p class="text-muted">Book a session with a tutor to get started!</p>
                                <a href="search_tutors.php" class="btn-modern-dashboard">
                                    <i class="fas fa-search me-2"></i>Find a Tutor
                                </a>
                            </div>
                        <?php else: ?>
                            <div class="list-group list-group-modern">
                                <?php foreach ($upcoming_sessions as $session): ?>
                                    <div class="list-group-item d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6><?php echo htmlspecialchars($session['title']); ?></h6>
                                            <p>
                                                <i class="fas fa-user me-1"></i>
                                                <?php echo htmlspecialchars($session['tutor_first_name'] . ' ' . $session['tutor_last_name']); ?>
                                                <span class="mx-2">•</span>
                                                <i class="fas fa-book me-1"></i>
                                                <?php echo htmlspecialchars($session['subject_name']); ?>
                                            </p>
                                            <small>
                                                <i class="fas fa-calendar me-1"></i>
                                                <?php echo formatDate($session['scheduled_date']); ?>
                                                <span class="mx-2">•</span>
                                                <i class="fas fa-clock me-1"></i>
                                                <?php echo formatTime($session['start_time']); ?> - <?php echo formatTime($session['end_time']); ?>
                                            </small>
                                        </div>
                                        <div>
                                            <span class="badge-modern">
                                                <?php echo ucfirst($session['status']); ?>
                                            </span>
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

    <!-- Help & Support Modal -->
    <div class="modal fade" id="helpModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-question-circle me-2"></i>Help & Support
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <!-- Quick Help Section -->
                    <div class="row mb-4">
                        <div class="col-12">
                            <h6><i class="fas fa-lightbulb me-2 text-warning"></i>Quick Help</h6>
                            <div class="accordion" id="helpAccordion">
                                <div class="accordion-item">
                                    <h2 class="accordion-header">
                                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#help1">
                                            <i class="fas fa-search me-2"></i>How do I find and book a tutor?
                                        </button>
                                    </h2>
                                    <div id="help1" class="accordion-collapse collapse" data-bs-parent="#helpAccordion">
                                        <div class="accordion-body">
                                            <ol>
                                                <li>Go to <strong>Find Tutors</strong> in the navigation menu</li>
                                                <li>Use filters to search by subject, rating, or availability</li>
                                                <li>Click <strong>Details</strong> to view tutor information</li>
                                                <li>Click <strong>Book</strong> to request a session</li>
                                                <li>Fill out the session form and submit your request</li>
                                            </ol>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="accordion-item">
                                    <h2 class="accordion-header">
                                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#help2">
                                            <i class="fas fa-calendar me-2"></i>How do I manage my sessions?
                                        </button>
                                    </h2>
                                    <div id="help2" class="accordion-collapse collapse" data-bs-parent="#helpAccordion">
                                        <div class="accordion-body">
                                            <ol>
                                                <li>Go to <strong>My Sessions</strong> to view all your sessions</li>
                                                <li>See upcoming, completed, and cancelled sessions</li>
                                                <li>Cancel sessions if needed (with proper notice)</li>
                                                <li>Rate and review completed sessions</li>
                                            </ol>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="accordion-item">
                                    <h2 class="accordion-header">
                                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#help3">
                                            <i class="fas fa-user me-2"></i>How do I update my profile?
                                        </button>
                                    </h2>
                                    <div id="help3" class="accordion-collapse collapse" data-bs-parent="#helpAccordion">
                                        <div class="accordion-body">
                                            <ol>
                                                <li>Click on your name in the top-right corner</li>
                                                <li>Select <strong>Settings</strong> from the dropdown</li>
                                                <li>Update your profile information, password, or preferences</li>
                                                <li>Click <strong>Save</strong> to apply changes</li>
                                            </ol>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="accordion-item">
                                    <h2 class="accordion-header">
                                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#help4">
                                            <i class="fas fa-bell me-2"></i>How do I manage notifications?
                                        </button>
                                    </h2>
                                    <div id="help4" class="accordion-collapse collapse" data-bs-parent="#helpAccordion">
                                        <div class="accordion-body">
                                            <ol>
                                                <li>Go to <strong>Settings</strong> → <strong>Notifications</strong></li>
                                                <li>Choose your notification preferences</li>
                                                <li>Enable/disable email notifications, session reminders, etc.</li>
                                                <li>View all notifications in the <strong>Notifications</strong> page</li>
                                            </ol>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Support Options -->
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <div class="card h-100">
                                <div class="card-body text-center">
                                    <i class="fas fa-comments fa-3x text-info mb-3"></i>
                                    <h6>Live Chat Support</h6>
                                    <p class="text-muted small">Get instant help from our support team.</p>
                                    <button class="btn btn-info btn-sm" onclick="startLiveChat()">
                                        <i class="fas fa-comments me-1"></i>Start Chat
                                    </button>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <div class="card h-100">
                                <div class="card-body text-center">
                                    <i class="fas fa-envelope fa-3x text-primary mb-3"></i>
                                    <h6>Email Support</h6>
                                    <p class="text-muted small">Send us an email for detailed assistance.</p>
                                    <button class="btn btn-primary btn-sm" onclick="sendEmail()">
                                        <i class="fas fa-envelope me-1"></i>Send Email
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Contact Information -->
                    <div class="alert alert-light mt-3">
                        <h6><i class="fas fa-phone me-2"></i>Contact Information</h6>
                        <div class="row">
                            <div class="col-md-6">
                                <p class="mb-1"><strong>Email:</strong> support@ctu.edu.ph</p>
                                <p class="mb-1"><strong>Phone:</strong> +63 32 123 4567</p>
                            </div>
                            <div class="col-md-6">
                                <p class="mb-1"><strong>Hours:</strong> Monday - Friday</p>
                                <p class="mb-0"><strong>Time:</strong> 8:00 AM - 5:00 PM</p>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/main.js"></script>
    <script src="../assets/js/chat-polling.js"></script>
    <script>
        // Show help modal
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
        
        // Enhanced dropdown functionality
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
            const cards = document.querySelectorAll('.content-card-modern, .dashboard-stats .card');
            cards.forEach(card => {
                card.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-5px)';
                });
                card.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0)';
                });
            });

            // Smooth scrolling for any anchor links
            document.querySelectorAll('a[href^="#"]').forEach(anchor => {
                anchor.addEventListener('click', function (e) {
                    e.preventDefault();
                    const target = document.querySelector(this.getAttribute('href'));
                    if (target) {
                        const navbarHeight = document.querySelector('.navbar-modern').offsetHeight;
                        const targetPosition = target.offsetTop - navbarHeight - 20;
                        
                        if ('scrollBehavior' in document.documentElement.style) {
                            window.scrollTo({
                                top: targetPosition,
                                behavior: 'smooth'
                            });
                        } else {
                            window.scrollTo(0, targetPosition);
                        }
                    }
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

            // Enhanced notification functionality
            const notificationItems = document.querySelectorAll('.notification-item');
            notificationItems.forEach(item => {
                item.addEventListener('click', function(e) {
                    e.preventDefault();
                    const notificationId = this.getAttribute('data-notification-id');
                    if (notificationId) {
                        // Mark as read
                        this.classList.remove('unread');
                        this.classList.add('read');
                        
                        // Update badge count
                        const badge = document.querySelector('.badge');
                        if (badge) {
                            const currentCount = parseInt(badge.textContent);
                            if (currentCount > 1) {
                                badge.textContent = currentCount - 1;
                            } else {
                                badge.style.display = 'none';
                            }
                        }
                        
                        // Here you would typically make an AJAX call to mark as read
                        console.log('Marking notification as read:', notificationId);
                    }
                });
            });
        });
    </script>
</body>
</html>
