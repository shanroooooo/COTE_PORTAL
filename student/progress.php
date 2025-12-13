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

// Get progress data
try {
    $db = new Database();
    $conn = $db->getConnection();
    
    // Get session statistics
    $stmt = $conn->prepare("
        SELECT 
            COUNT(*) as total_sessions,
            COUNT(CASE WHEN status = 'completed' THEN 1 END) as completed_sessions,
            COUNT(CASE WHEN status = 'cancelled' THEN 1 END) as cancelled_sessions,
            AVG(CASE WHEN status = 'completed' THEN student_rating END) as avg_rating_given,
            SUM(CASE WHEN status = 'completed' THEN duration_minutes END) as total_study_time
        FROM sessions 
        WHERE student_id = ?
    ");
    $stmt->execute([$user_id]);
    $stats = $stmt->fetch();
    
    // Get subject-wise progress
    $stmt = $conn->prepare("
        SELECT 
            s.name as subject_name,
            COUNT(*) as total_sessions,
            COUNT(CASE WHEN se.status = 'completed' THEN 1 END) as completed_sessions,
            AVG(CASE WHEN se.status = 'completed' THEN se.student_rating END) as avg_rating,
            SUM(CASE WHEN se.status = 'completed' THEN se.duration_minutes END) as total_time
        FROM subjects s
        INNER JOIN sessions se ON s.id = se.subject_id
        WHERE se.student_id = ?
        GROUP BY s.id, s.name
        ORDER BY total_sessions DESC
    ");
    $stmt->execute([$user_id]);
    $subject_progress = $stmt->fetchAll();
    
    // Get recent sessions for timeline
    $stmt = $conn->prepare("
        SELECT se.*, 
               u.first_name as tutor_first_name, u.last_name as tutor_last_name,
               s.name as subject_name
        FROM sessions se
        INNER JOIN users u ON se.tutor_id = u.id
        INNER JOIN subjects s ON se.subject_id = s.id
        WHERE se.student_id = ?
        ORDER BY se.scheduled_date DESC, se.start_time DESC
        LIMIT 10
    ");
    $stmt->execute([$user_id]);
    $recent_sessions = $stmt->fetchAll();
    
    // Get monthly progress (last 6 months)
    $stmt = $conn->prepare("
        SELECT 
            DATE_FORMAT(scheduled_date, '%Y-%m') as month,
            COUNT(*) as sessions_count,
            COUNT(CASE WHEN status = 'completed' THEN 1 END) as completed_count,
            SUM(CASE WHEN status = 'completed' THEN duration_minutes END) as study_time
        FROM sessions 
        WHERE student_id = ? 
        AND scheduled_date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
        GROUP BY DATE_FORMAT(scheduled_date, '%Y-%m')
        ORDER BY month DESC
    ");
    $stmt->execute([$user_id]);
    $monthly_progress = $stmt->fetchAll();
    
} catch (Exception $e) {
    $error = 'Unable to load progress data.';
    $stats = [];
    $subject_progress = [];
    $recent_sessions = [];
    $monthly_progress = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Learning Progress - CoTE Tutoring Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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

        /* Enhanced Navigation Styles */
        .navbar-modern {
            backdrop-filter: blur(20px);
            background:rgb(27, 26, 26) !important;
            border-bottom: 1px solid #333333 !important;
            box-shadow: 0 8px 32px rgba(34, 32, 32, 0.3);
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
            background:rgb(30, 29, 29) !important;
            backdrop-filter: blur(20px);
            border: 1px solid #333333 !important;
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

        /* Badge Styling */
        .badge-modern {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 50px;
            font-weight: 500;
            font-size: 0.75rem;
        }

        /* Table Styling */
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
            background:rgb(39, 36, 36) !important;
            border: 1px solid #333333 !important;
            color: white !important;
        }

        .table-modern tbody tr:hover {
            background:rgb(40, 38, 38) !important;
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
            background:rgb(27, 26, 26) !important;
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

        /* Progress Card Styling */
        .progress-card {
            background: #000000 !important;
            backdrop-filter: blur(20px);
            border: 1px solid #333333 !important;
            border-radius: 20px;
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.4);
            transition: all 0.3s ease;
            margin-bottom: 1rem;
        }

        .progress-card:hover {
            transform: translateY(-5px);
            border-color: rgba(255, 255, 255, 0.3);
            box-shadow: 0 35px 70px rgba(0, 0, 0, 0.5);
        }

        .progress-card .card-body {
            padding: 1.5rem;
            background: #000000 !important;
            color: white !important;
        }

        .progress-card h6 {
            color: white;
            font-weight: 600;
        }

        .progress-card p {
            color: rgba(255, 255, 255, 0.8);
            margin-bottom: 0.5rem;
        }

        .progress-card .text-muted {
            color: rgba(255, 255, 255, 0.6) !important;
        }

        /* Chart Container Styling */
        .chart-container {
            background: #000000 !important;
            backdrop-filter: blur(20px);
            border: 1px solid #333333 !important;
            border-radius: 20px;
            padding: 2rem;
            margin-bottom: 2rem;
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
                        <a class="nav-link-modern active" href="progress.php">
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
                        <i class="fas fa-chart-line me-2"></i>Learning Progress
                    </h2>
                    <p class="welcome-subtitle-modern">Track your learning journey and academic growth</p>
                </div>
            </div>
        </div>

        <!-- Stats Overview -->
        <div class="row mb-4">
            <div class="col-md-3 mb-3">
                <div class="content-card-modern">
                    <div class="card-body text-center">
                        <div class="display-4 text-white mb-2">
                            <i class="fas fa-graduation-cap"></i>
                        </div>
                        <h3 class="text-white"><?php echo $stats['total_sessions'] ?? 0; ?></h3>
                        <p class="text-muted mb-0">Total Sessions</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="content-card-modern">
                    <div class="card-body text-center">
                        <div class="display-4 text-white mb-2">
                            <i class="fas fa-check-circle"></i>
                        </div>
                        <h3 class="text-white"><?php echo $stats['completed_sessions'] ?? 0; ?></h3>
                        <p class="text-muted mb-0">Completed</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="content-card-modern">
                    <div class="card-body text-center">
                        <div class="display-4 text-white mb-2">
                            <i class="fas fa-star"></i>
                        </div>
                        <h3 class="text-white"><?php echo number_format($stats['avg_rating_given'] ?? 0, 1); ?></h3>
                        <p class="text-muted mb-0">Avg Rating Given</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="content-card-modern">
                    <div class="card-body text-center">
                        <div class="display-4 text-white mb-2">
                            <i class="fas fa-clock"></i>
                        </div>
                        <h3 class="text-white"><?php echo formatDuration($stats['total_study_time'] ?? 0); ?></h3>
                        <p class="text-muted mb-0">Study Time</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Subject Progress -->
            <div class="col-lg-6 mb-4">
                <div class="content-card-modern h-100">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="fas fa-book me-2"></i>Subject Progress
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($subject_progress)): ?>
                            <div class="text-center py-4">
                                <i class="fas fa-book fa-3x text-muted mb-3"></i>
                                <h6 class="text-muted">No subject data available</h6>
                                <p class="text-muted">Complete some sessions to see your progress</p>
                            </div>
                        <?php else: ?>
                            <?php foreach ($subject_progress as $subject): ?>
                                <div class="mb-4">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <h6 class="mb-0"><?php echo htmlspecialchars($subject['subject_name']); ?></h6>
                                        <span class="badge-modern"><?php echo $subject['total_sessions']; ?> sessions</span>
                                    </div>
                                    
                                    <div class="progress mb-2" style="height: 8px;">
                                        <?php 
                                        $completion_rate = $subject['total_sessions'] > 0 
                                            ? ($subject['completed_sessions'] / $subject['total_sessions']) * 100 
                                            : 0;
                                        ?>
                                        <div class="progress-bar bg-success" role="progressbar" 
                                             style="width: <?php echo $completion_rate; ?>%">
                                        </div>
                                    </div>
                                    
                                    <div class="row text-center">
                                        <div class="col-4">
                                            <small class="text-muted">Completed</small>
                                            <div class="fw-bold"><?php echo $subject['completed_sessions']; ?></div>
                                        </div>
                                        <div class="col-4">
                                            <small class="text-muted">Avg Rating</small>
                                            <div class="fw-bold">
                                                <?php echo $subject['avg_rating'] ? number_format($subject['avg_rating'], 1) : 'N/A'; ?>
                                            </div>
                                        </div>
                                        <div class="col-4">
                                            <small class="text-muted">Study Time</small>
                                            <div class="fw-bold"><?php echo formatDuration($subject['total_time'] ?? 0); ?></div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Recent Sessions Timeline -->
            <div class="col-lg-6 mb-4">
                <div class="content-card-modern h-100">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="fas fa-history me-2"></i>Recent Sessions Timeline
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($recent_sessions)): ?>
                            <div class="text-center py-4">
                                <i class="fas fa-calendar-times fa-3x text-muted mb-3"></i>
                                <h6 class="text-muted">No recent sessions</h6>
                                <p class="text-muted">Your recent sessions will appear here</p>
                            </div>
                        <?php else: ?>
                            <div class="timeline">
                                <?php foreach ($recent_sessions as $session): ?>
                                    <div class="timeline-item">
                                        <div class="timeline-marker bg-<?php echo $session['status'] === 'completed' ? 'success' : ($session['status'] === 'cancelled' ? 'danger' : 'warning'); ?>"></div>
                                        <div class="timeline-content">
                                            <div class="d-flex justify-content-between align-items-start">
                                                <div>
                                                    <h6 class="mb-1"><?php echo htmlspecialchars($session['title']); ?></h6>
                                                    <p class="mb-1 text-muted">
                                                        <i class="fas fa-chalkboard-teacher me-1"></i>
                                                        <?php echo htmlspecialchars($session['tutor_first_name'] . ' ' . $session['tutor_last_name']); ?>
                                                        <span class="mx-2">•</span>
                                                        <i class="fas fa-book me-1"></i>
                                                        <?php echo htmlspecialchars($session['subject_name']); ?>
                                                    </p>
                                                    <small class="text-muted">
                                                        <i class="fas fa-calendar me-1"></i>
                                                        <?php echo formatDate($session['scheduled_date']); ?>
                                                        <span class="mx-2">•</span>
                                                        <i class="fas fa-clock me-1"></i>
                                                        <?php echo formatTime($session['start_time']); ?> - <?php echo formatTime($session['end_time']); ?>
                                                    </small>
                                                </div>
                                                <div class="text-end">
                                                    <span class="badge badge-<?php echo $session['status']; ?>">
                                                        <?php echo ucfirst($session['status']); ?>
                                                    </span>
                                                    <?php if ($session['student_rating']): ?>
                                                        <div class="mt-1">
                                                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                                                <i class="fas fa-star text-<?php echo $i <= $session['student_rating'] ? 'warning' : 'muted'; ?>"></i>
                                                            <?php endfor; ?>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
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

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/main.js"></script>
    <script src="../assets/js/chat-polling.js"></script>
    <script>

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
            const cards = document.querySelectorAll('.content-card-modern, .progress-card');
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

    <style>
        .timeline {
            position: relative;
            padding-left: 30px;
        }
        
        .timeline::before {
            content: '';
            position: absolute;
            left: 15px;
            top: 0;
            bottom: 0;
            width: 2px;
            background: rgba(255, 255, 255, 0.2);
        }
        
        .timeline-item {
            position: relative;
            margin-bottom: 30px;
        }
        
        .timeline-marker {
            position: absolute;
            left: -22px;
            top: 5px;
            width: 12px;
            height: 12px;
            border-radius: 50%;
            border: 2px solid rgba(255, 255, 255, 0.1);
            box-shadow: 0 0 0 2px rgba(255, 255, 255, 0.2);
            background: linear-gradient(135deg, #667eea, #764ba2);
        }
        
        .timeline-content {
            background: #000000 !important;
            backdrop-filter: blur(20px);
            padding: 15px;
            border-radius: 8px;
            border-left: 3px solid rgba(102, 126, 234, 0.5);
            color: white;
            border: 1px solid #333333 !important;
        }
    </style>
</body>
</html>

