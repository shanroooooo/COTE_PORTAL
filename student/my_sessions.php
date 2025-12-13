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

// Get filter parameters
$status_filter = $_GET['status'] ?? '';
$subject_filter = $_GET['subject'] ?? '';
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';

// Build query
$sql = "
    SELECT s.*, 
           u.first_name as tutor_first_name, u.last_name as tutor_last_name,
           sub.name as subject_name,
           tp.hourly_rate
    FROM sessions s
    INNER JOIN users u ON s.tutor_id = u.id
    INNER JOIN subjects sub ON s.subject_id = sub.id
    INNER JOIN tutor_profiles tp ON s.tutor_id = tp.user_id
    WHERE s.student_id = ?
";

$params = [$user_id];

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
    <title>My Sessions - CTU Tutoring Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">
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
            border: 1px solid #333333 !important;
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

        .content-card-modern table .text-muted {
            color: #666 !important;
        }

        .content-card-modern table {
            color: black !important;
            background: white !important;
        }

        .content-card-modern table * {
            color: black !important;
        }

        .content-card-modern table thead {
            background: #f8f9fa !important;
        }

        .content-card-modern table thead th {
            color: black !important;
            font-weight: 600;
            border-color: #dee2e6 !important;
            background: #f8f9fa !important;
        }

        .content-card-modern table tbody tr {
            background: white !important;
        }

        .content-card-modern table tbody td {
            color: black !important;
            border-color: #dee2e6 !important;
            background: white !important;
        }

        .content-card-modern table tbody tr:hover {
            background: #f3f4f6 !important;
        }

        .content-card-modern table h6,
        .content-card-modern table strong,
        .content-card-modern table div,
        .content-card-modern table small,
        .content-card-modern table span:not(.badge) {
            color: black !important;
        }

        .content-card-modern table i {
            color: #666 !important;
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
            display: inline-block;
            cursor: pointer;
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
            background: white !important;
            backdrop-filter: blur(20px);
            border: 1px solid #dee2e6;
            border-radius: 15px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.3);
            margin-top: 0.5rem;
        }

        .dropdown-header {
            background: #f8f9fa;
            color: #1f2937 !important;
            font-weight: 600;
            border-radius: 15px 15px 0 0;
            margin: -1px -1px 0 -1px;
        }

        .dropdown-item {
            transition: all 0.3s ease;
            border-radius: 8px;
            margin: 2px 8px;
            padding: 0.75rem 1rem;
            color: #1f2937 !important;
            background: white !important;
        }

        .dropdown-item:hover {
            background: #f3f4f6 !important;
            transform: translateX(5px);
            color: #000 !important;
        }

        .dropdown-item.text-danger:hover {
            background: rgba(239, 68, 68, 0.1) !important;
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

        /* Select Dropdown Styling */
        .form-select option {
            background-color: #1a1a1a;
            color: white;
        }

        .form-select option:checked {
            background-color: #667eea;
            color: white;
        }

        .form-select option:hover {
            background-color: #333333;
            color: white;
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

        /* Badge Styling */
        .badge-modern {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 50px;
            font-weight: 500;
            font-size: 0.75rem;
        }

        /* Table Styling - SOLID BLACK THEME */
        .table-modern {
            color: white !important;
            background: #000000 !important;
        }

        .table-modern th {
            background: #1a1a1a !important;
            color: white !important;
            border: 1px solid #333333 !important;
            font-weight: 600;
            padding: 1rem !important;
        }

        .table-modern td {
            background: #000000 !important;
            border: 1px solid #333333 !important;
            color: white !important;
            padding: 1rem !important;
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

        /* Ensure all text in table is white */
        .table-modern h6,
        .table-modern strong,
        .table-modern small,
        .table-modern .text-muted {
            color: rgba(255, 255, 255, 0.9) !important;
        }

        .table-modern .text-muted {
            color: rgba(255, 255, 255, 0.6) !important;
        }

        /* Badge styling for dark theme */
        .clean-badge {
            background: rgba(102, 126, 234, 0.3) !important;
            color: white !important;
            border: 1px solid rgba(102, 126, 234, 0.5) !important;
            padding: 0.25rem 0.75rem !important;
            border-radius: 50px !important;
            font-size: 0.75rem !important;
            font-weight: 600 !important;
        }

        .clean-badge.confirmed {
            background: rgba(40, 167, 69, 0.3) !important;
            border-color: rgba(40, 167, 69, 0.5) !important;
            color: white !important;
        }

        .clean-badge.pending {
            background: rgba(255, 193, 7, 0.3) !important;
            border-color: rgba(255, 193, 7, 0.5) !important;
            color: white !important;
        }

        .clean-badge.completed {
            background: rgba(23, 162, 184, 0.3) !important;
            border-color: rgba(23, 162, 184, 0.5) !important;
            color: white !important;
        }

        .clean-badge.cancelled {
            background: rgba(220, 53, 69, 0.3) !important;
            border-color: rgba(220, 53, 69, 0.5) !important;
            color: white !important;
        }

        /* Session Card Styling */
        .session-card {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 20px;
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.4);
            transition: all 0.3s ease;
            margin-bottom: 1rem;
        }

        .session-card:hover {
            transform: translateY(-5px);
            border-color: rgba(255, 255, 255, 0.3);
            box-shadow: 0 35px 70px rgba(0, 0, 0, 0.5);
        }

        .session-card .card-body {
            padding: 1.5rem;
        }

        .session-card h6 {
            color: white;
            font-weight: 600;
        }

        .session-card p {
            color: rgba(255, 255, 255, 0.8);
            margin-bottom: 0.5rem;
        }

        .session-card .text-muted {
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
                        <a class="nav-link-modern active" href="my_sessions.php">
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
                        <i class="fas fa-calendar-alt me-2"></i>My Sessions
                    </h2>
                    <p class="welcome-subtitle-modern">View and manage all your tutoring sessions</p>
                </div>
            </div>
        </div>

        <!-- Filters -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="content-card-modern">
                    <div class="card-header">
                        <h5>
                            <i class="fas fa-filter me-2"></i>Filter Sessions
                        </h5>
                    </div>
                    <div class="card-body">
                        <form method="GET" action="my_sessions.php" class="row g-3" id="filterForm">
                            <div class="col-md-3">
                                <label for="status" class="form-label">Status</label>
                                <select class="form-select" id="status" name="status">
                                    <option value="">All Statuses</option>
                                    <option value="pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                    <option value="confirmed" <?php echo $status_filter === 'confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                                    <option value="in_progress" <?php echo $status_filter === 'in_progress' ? 'selected' : ''; ?>>In Progress</option>
                                    <option value="completed" <?php echo $status_filter === 'completed' ? 'selected' : ''; ?>>Completed</option>
                                    <option value="cancelled" <?php echo $status_filter === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                </select>
                            </div>
                            <div class="col-md-3">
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
                            <div class="col-md-2">
                                <label for="date_from" class="form-label">From Date</label>
                                <input type="date" class="form-control" id="date_from" name="date_from" value="<?php echo htmlspecialchars($date_from); ?>">
                            </div>
                            <div class="col-md-2">
                                <label for="date_to" class="form-label">To Date</label>
                                <input type="date" class="form-control" id="date_to" name="date_to" value="<?php echo htmlspecialchars($date_to); ?>">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label">&nbsp;</label>
                                <div class="d-grid">
                                    <button type="submit" class="btn btn-modern-dashboard">
                                        <i class="fas fa-filter me-1"></i>Filter
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- Sessions List -->
        <div class="row">
            <div class="col-12">
                <div class="content-card-modern">
                    <div class="card-header">
                        <h5>
                            <i class="fas fa-list me-2"></i>Sessions
                            <span class="badge-modern ms-2"><?php echo count($sessions); ?> found</span>
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($sessions)): ?>
                            <div class="text-center py-5">
                                <i class="fas fa-calendar-times fa-3x text-muted mb-3"></i>
                                <h5 class="text-muted">No sessions found</h5>
                                <p class="text-muted">You haven't booked any sessions yet or no sessions match your filters.</p>
                                <a href="search_tutors.php" class="btn-modern-dashboard">
                                    <i class="fas fa-search me-2"></i>Find a Tutor
                                </a>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover table-modern">
                                    <thead>
                                        <tr>
                                            <th>Session</th>
                                            <th>Tutor</th>
                                            <th>Subject</th>
                                            <th>Date & Time</th>
                                            <th>Duration</th>
                                            <th>Status</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($sessions as $session): ?>
                                            <tr>
                                                <td>
                                                    <div>
                                                        <h6 class="mb-1"><?php echo htmlspecialchars($session['title']); ?></h6>
                                                        <?php if ($session['description']): ?>
                                                            <small class="text-muted"><?php echo htmlspecialchars($session['description']); ?></small>
                                                        <?php endif; ?>
                                                    </div>
                                                </td>
                                                <td>
                                                    <div>
                                                        <strong><?php echo htmlspecialchars($session['tutor_first_name'] . ' ' . $session['tutor_last_name']); ?></strong>
                                                        <br>
                                                        <small class="text-muted">₱<?php echo number_format($session['hourly_rate'], 2); ?>/hour</small>
                                                    </div>
                                                </td>
                                                <td>
                                                    <span class="clean-badge info"><?php echo htmlspecialchars($session['subject_name']); ?></span>
                                                </td>
                                                <td>
                                                    <div>
                                                        <i class="fas fa-calendar me-1"></i>
                                                        <?php echo formatDate($session['scheduled_date']); ?>
                                                        <br>
                                                        <i class="fas fa-clock me-1"></i>
                                                        <?php echo formatTime($session['start_time']); ?> - <?php echo formatTime($session['end_time']); ?>
                                                    </div>
                                                </td>
                                                <td>
                                                    <?php echo formatDuration($session['duration_minutes']); ?>
                                                </td>
                                                <td>
                                                    <span class="clean-badge <?php echo $session['status']; ?>">
                                                        <?php echo ucfirst($session['status']); ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <div class="btn-group btn-group-sm">
                                                        <?php if ($session['status'] === 'confirmed'): ?>
                                                            <a href="../realtime/jitsi_meeting.php?session_id=<?php echo $session['id']; ?>" 
                                                               class="btn btn-success" target="_blank" rel="noopener">
                                                                <i class="fas fa-video me-1"></i>Join Live
                                                            </a>
                                                        <?php endif; ?>
                                                        
                                                        <?php if (!in_array($session['status'], ['cancelled'])): ?>
                                                            <button class="btn btn-outline-info" onclick="openSessionChat(<?php echo $session['id']; ?>)">
                                                                <i class="fas fa-comments me-1"></i>Chat
                                                            </button>
                                                        <?php endif; ?>
                                                        
                                                        <?php if ($session['status'] === 'completed'): ?>
                                                            <button class="btn btn-outline-primary" onclick="rateSession(<?php echo $session['id']; ?>)">
                                                                <i class="fas fa-star me-1"></i>Rate
                                                            </button>
                                                        <?php endif; ?>
                                                        
                                                        <?php if (in_array($session['status'], ['pending', 'confirmed'])): ?>
                                                            <button class="btn btn-outline-warning" onclick="selectPaymentMethod(<?php echo $session['id']; ?>, <?php echo $session['tutor_id']; ?>)">
                                                                <i class="fas fa-credit-card me-1"></i>Payment
                                                            </button>
                                                            <button class="btn btn-outline-danger" onclick="cancelSession(<?php echo $session['id']; ?>)">
                                                                <i class="fas fa-times me-1"></i>Cancel
                                                            </button>
                                                        <?php endif; ?>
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
        </div>
    </div>

    <!-- Payment Method Modal -->
    <div class="modal fade" id="paymentModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-light">
                    <h5 class="modal-title fw-bold">Select Payment Method</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="paymentForm">
                        <input type="hidden" id="payment-session-id" name="session_id">
                        
                        <div class="row mb-4">
                            <div class="col-md-6">
                                <div class="card payment-option-card" onclick="selectPaymentOption('gcash')" style="cursor: pointer; border: 2px solid #e0e0e0; transition: all 0.3s;">
                                    <div class="card-body text-center">
                                        <div class="mb-3">
                                            <img src="../assets/images/gcash-icon.jpg" alt="GCash" style="max-width: 80px; height: auto;">
                                        </div>
                                        <h6 class="card-title fw-bold">GCash</h6>
                                        <p class="card-text text-muted small">Mobile payment service</p>
                                        <input class="form-check-input" type="radio" name="paymentMethod" 
                                               id="paymentGCash" value="gcash" checked>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="card payment-option-card" onclick="selectPaymentOption('bank')" style="cursor: pointer; border: 2px solid #e0e0e0; transition: all 0.3s;">
                                    <div class="card-body text-center">
                                        <div class="mb-3">
                                            <img src="../assets/images/bank-icon.jpg" alt="Bank Transfer" style="max-width: 80px; height: auto;">
                                        </div>
                                        <h6 class="card-title fw-bold">Bank Transfer</h6>
                                        <p class="card-text text-muted small">Direct bank transfer</p>
                                        <input class="form-check-input" type="radio" name="paymentMethod" 
                                               id="paymentBank" value="bank">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div id="paymentDetailsContainer"></div>
                    </form>
                </div>
                <div class="modal-footer bg-light">
                </div>
            </div>
        </div>
    </div>

    <!-- Cancel Session Modal -->
    <div class="modal fade" id="cancelModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Cancel Session</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="cancelForm">
                        <input type="hidden" id="cancel-session-id" name="session_id">
                        <div class="mb-3">
                            <label for="cancel-reason" class="form-label fw-bold text-dark">Reason for Cancellation</label>
                            <textarea class="form-control bg-light text-dark" id="cancel-reason" name="reason" rows="4" required 
                                placeholder="Please explain why you need to cancel this session"
                                style="border: 1px solid #ced4da; padding: 10px;"></textarea>
                            <div class="form-text text-dark">Your reason helps us improve our service.</div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="button" class="btn btn-danger" onclick="submitCancellation()">Confirm Cancellation</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Rating Modal -->
    <div class="modal fade" id="ratingModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Rate Session</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="ratingForm">
                        <input type="hidden" id="session-id" name="session_id">
                        <div class="mb-3">
                            <label class="form-label">Rating</label>
                            <div class="rating-input">
                                <i class="fas fa-star" data-rating="1"></i>
                                <i class="fas fa-star" data-rating="2"></i>
                                <i class="fas fa-star" data-rating="3"></i>
                                <i class="fas fa-star" data-rating="4"></i>
                                <i class="fas fa-star" data-rating="5"></i>
                            </div>
                            <input type="hidden" id="rating-value" name="rating" value="5">
                        </div>
                        <div class="mb-3">
                            <label for="feedback" class="form-label">Feedback (Optional)</label>
                            <textarea class="form-control" id="feedback" name="feedback" rows="3"></textarea>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" onclick="submitRating()">Submit Rating</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.all.min.js"></script>
    <script src="../assets/js/main.js"></script>
    <script src="../assets/js/chat-polling.js"></script>
    <script>
        // Show alert function
        function showAlert(message, type) {
            // Check if Swal (SweetAlert2) is available
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    text: message,
                    icon: type === 'danger' ? 'error' : type,
                    confirmButtonText: 'OK',
                    confirmButtonColor: '#0d6efd',
                    customClass: {
                        confirmButton: 'btn btn-primary'
                    },
                    buttonsStyling: false
                });
            } else {
                // Fallback to basic alert if SweetAlert2 is not available
                alert(message);
            }
        }

        // Rating functionality
        document.querySelectorAll('.rating-input i').forEach(star => {
            star.addEventListener('click', function() {
                const rating = this.dataset.rating;
                document.getElementById('rating-value').value = rating;
                
                document.querySelectorAll('.rating-input i').forEach((s, index) => {
                    if (index < rating) {
                        s.classList.add('text-warning');
                        s.classList.remove('text-muted');
                    } else {
                        s.classList.remove('text-warning');
                        s.classList.add('text-muted');
                    }
                });
            });
        });

        function rateSession(sessionId) {
            document.getElementById('session-id').value = sessionId;
            const modal = new bootstrap.Modal(document.getElementById('ratingModal'));
            modal.show();
        }

        function submitRating() {
            const form = document.getElementById('ratingForm');
            const formData = new FormData(form);
            
            fetch('api/rate_session.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showAlert('Rating submitted successfully!', 'success');
                    bootstrap.Modal.getInstance(document.getElementById('ratingModal')).hide();
                    location.reload();
                } else {
                    showAlert(data.message || 'Failed to submit rating', 'danger');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showAlert('An error occurred. Please try again.', 'danger');
            });
        }

        let paymentDetails = {};

        function selectPaymentMethod(sessionId, tutorId) {
            document.getElementById('payment-session-id').value = sessionId;
            document.getElementById('paymentGCash').checked = true;
            
          const apiUrl = `../api/get_payment_details.php?tutor_id=${tutorId}`;

            console.log('Fetching payment details from:', apiUrl);
            
            fetch(apiUrl)
                .then(response => {
                    if (!response.ok) {
                        throw new Error(`HTTP error! status: ${response.status}`);
                    }
                    return response.json();
                })
                .then(data => {
                    console.log('Payment details received:', data);
                    console.log('Data keys:', Object.keys(data));
                    console.log('GCash data:', data.gcash);
                    console.log('Bank data:', data.bank);
                    
                    paymentDetails = data;
                    
                    if (Object.keys(paymentDetails).length === 0) {
                        console.warn('No payment methods found for tutor', tutorId);
                        showAlert('Tutor has not set up payment methods yet', 'warning');
                    }
                    
                    displayPaymentDetails('gcash');
                    const modal = new bootstrap.Modal(document.getElementById('paymentModal'));
                    modal.show();
                })
                .catch(error => {
                    console.error('Error fetching payment details:', error);
                    showAlert('Failed to load payment details. Please try again.', 'danger');
                });
        }

        function selectPaymentOption(method) {
            document.getElementById('payment' + (method === 'gcash' ? 'GCash' : 'Bank')).checked = true;
            displayPaymentDetails(method);
            
            document.querySelectorAll('.payment-option-card').forEach(card => {
                card.style.borderColor = '#e0e0e0';
                card.style.backgroundColor = '#fff';
            });
            
            event.currentTarget.style.borderColor = method === 'gcash' ? '#0d6efd' : '#ffc107';
            event.currentTarget.style.backgroundColor = method === 'gcash' ? '#e7f1ff' : '#fff8e1';
        }

        function displayPaymentDetails(method) {
            const container = document.getElementById('paymentDetailsContainer');
            const details = paymentDetails[method];
            
            console.log('=== DISPLAY PAYMENT DETAILS ===');
            console.log('Method:', method);
            console.log('Details:', details);
            
            if (!details) {
                console.log('No details found for method:', method);
                container.innerHTML = '<div class="alert alert-warning"><i class="fas fa-exclamation-triangle me-2"></i>Payment method not configured</div>';
                return;
            }

            let html = '';
            
            if (method === 'gcash') {
                const accountName = details.account_name || 'Not provided';
                const gcashNumber = details.number || 'Not provided';
                
                console.log('Rendering GCash - Account:', accountName, 'Number:', gcashNumber);
                
                html = `
                    <div class="alert alert-info border-0 bg-light">
                        <h6 class="fw-bold mb-3"><i class="fas fa-info-circle me-2"></i>GCash Payment Instructions</h6>
                        <div class="bg-white p-3 rounded mb-3">
                            <p class="mb-2"><strong>Recipient:</strong></p>
                            <div class="input-group mb-3">
                                <input type="text" id="gcashRecipient" class="form-control" readonly style="color: #000; background-color: #f8f9fa;">
                                <button class="btn btn-outline-secondary" type="button" onclick="copyToClipboard(document.getElementById('gcashRecipient').value)">
                                    <i class="fas fa-copy"></i> Copy
                                </button>
                            </div>
                            
                            <p class="mb-2"><strong>GCash Number:</strong></p>
                            <div class="input-group">
                                <input type="text" id="gcashNumber" class="form-control" readonly style="letter-spacing: 2px; color: #000; background-color: #f8f9fa;">
                                <button class="btn btn-outline-secondary" type="button" onclick="copyToClipboard(document.getElementById('gcashNumber').value)">
                                    <i class="fas fa-copy"></i> Copy
                                </button>
                            </div>
                        </div>
                        
                        <p class="fw-bold mb-2">Steps:</p>
                        <ol class="ps-3">
                            <li class="text-dark">1. Open your GCash app</li>
                            <li class="text-dark">2. Go to "Send Money"</li>
                            <li class="text-dark">3. Enter the GCash number above</li>
                            <li class="text-dark">4. Enter the amount</li>
                            <li class="text-dark">5. Confirm and send</li>
                        </ol>
                    </div>
                `;
                
                container.innerHTML = html;
                document.getElementById('gcashRecipient').value = accountName;
                document.getElementById('gcashNumber').value = gcashNumber;
                
            } else if (method === 'bank') {
                const bankName = details.bank_name || 'Not provided';
                const accountName = details.account_name || 'Not provided';
                const accountNumber = details.account_number || 'Not provided';
                const swiftCode = details.swift_code || 'Not provided';
                
                console.log('Rendering Bank - Bank:', bankName, 'Account:', accountName);
                
                html = `
                    <div class="alert alert-warning border-0 bg-light">
                        <h6 class="fw-bold mb-3"><i class="fas fa-info-circle me-2"></i>Bank Transfer Details</h6>
                        <div class="bg-white p-3 rounded mb-3">
                            <p class="mb-2"><strong>Bank Name:</strong></p>
                            <div class="input-group mb-3">
                                <input type="text" id="bankName" class="form-control" readonly style="color: #000; background-color: #f8f9fa;">
                                <button class="btn btn-outline-secondary" type="button" onclick="copyToClipboard(document.getElementById('bankName').value)">
                                    <i class="fas fa-copy"></i> Copy
                                </button>
                            </div>
                            
                            <p class="mb-2"><strong>Account Name:</strong></p>
                            <div class="input-group mb-3">
                                <input type="text" id="bankAccountName" class="form-control" readonly style="color: #000; background-color: #f8f9fa;">
                                <button class="btn btn-outline-secondary" type="button" onclick="copyToClipboard(document.getElementById('bankAccountName').value)">
                                    <i class="fas fa-copy"></i> Copy
                                </button>
                            </div>
                            
                            <p class="mb-2"><strong>Account Number:</strong></p>
                            <div class="input-group mb-3">
                                <input type="text" id="bankAccountNumber" class="form-control" readonly style="letter-spacing: 2px; color: #000; background-color: #f8f9fa;">
                                <button class="btn btn-outline-secondary" type="button" onclick="copyToClipboard(document.getElementById('bankAccountNumber').value)">
                                    <i class="fas fa-copy"></i> Copy
                                </button>
                            </div>
                            
                            <p class="mb-2"><strong>SWIFT Code:</strong></p>
                            <div class="input-group">
                                <input type="text" id="bankSwiftCode" class="form-control" readonly style="color: #000; background-color: #f8f9fa;">
                                <button class="btn btn-outline-secondary" type="button" onclick="copyToClipboard(document.getElementById('bankSwiftCode').value)">
                                    <i class="fas fa-copy"></i> Copy
                                </button>
                            </div>
                        </div>
                        
                        <p class="fw-bold mb-2">Steps:</p>
                        <ol class="ps-3">
                            <li class="text-dark">1. Login to your bank app</li>
                            <li class="text-dark">2. Select "Fund Transfer"</li>
                            <li class="text-dark">3. Add payee using account details</li>
                            <li class="text-dark">4. Enter the amount</li>
                            <li class="text-dark">5. Review and confirm transfer</li>
                        </ol>
                    </div>
                `;
                
                container.innerHTML = html;
                document.getElementById('bankName').value = bankName;
                document.getElementById('bankAccountName').value = accountName;
                document.getElementById('bankAccountNumber').value = accountNumber;
                document.getElementById('bankSwiftCode').value = swiftCode;
            }
        }

        function copyToClipboard(text) {
            navigator.clipboard.writeText(text).then(() => {
                showAlert('Copied to clipboard!', 'success');
            }).catch(err => {
                console.error('Failed to copy:', err);
            });
        }

        function submitPaymentMethod() {
            const sessionId = document.getElementById('payment-session-id').value;
            const paymentMethod = document.querySelector('input[name="paymentMethod"]:checked')?.value || 'gcash';

            fetch('api/update_session_payment.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    session_id: sessionId,
                    payment_method: paymentMethod
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showAlert('Payment method updated successfully!', 'success');
                    bootstrap.Modal.getInstance(document.getElementById('paymentModal')).hide();
                    location.reload();
                } else {
                    showAlert(data.message || 'Failed to update payment method', 'danger');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showAlert('An error occurred. Please try again.', 'danger');
            });
        }

        let currentSessionId = null;

        function cancelSession(sessionId) {
            currentSessionId = sessionId;
            document.getElementById('cancel-session-id').value = sessionId;
            document.getElementById('cancel-reason').value = '';
            const modal = new bootstrap.Modal(document.getElementById('cancelModal'));
            modal.show();
        }

        function submitCancellation() {
            const reason = document.getElementById('cancel-reason').value.trim();
            if (!reason) {
                showAlert('Please provide a reason for cancellation', 'warning');
                return;
            }

            fetch('api/cancel_session.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ 
                    session_id: currentSessionId,
                    reason: reason
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showAlert('Session cancelled successfully', 'success');
                    document.getElementById('cancelModal').querySelector('.btn-close').click();
                    location.reload();
                } else if (data.message === 'cancellation_not_allowed') {
                    // Close the modal first
                    const modal = bootstrap.Modal.getInstance(document.getElementById('cancelModal'));
                    if (modal) modal.hide();
                    
                    // Show custom error message with support options
                    Swal.fire({
                        title: 'Cancellation Not Allowed',
                        html: `
                            <div class="text-start">
                                <p>We're sorry, but sessions cannot be cancelled within 2 hours of their scheduled start time.</p>
                                <p class="mb-3">Your session is scheduled for: <strong>${data.session_time}</strong></p>
                                <p class="mb-0">For urgent cancellations, please contact our support team immediately:</p>
                                <div class="mt-3 text-center">
                                    <a href="mailto:support@ctu.edu.ph" class="btn btn-primary me-2 mb-2">
                                        <i class="fas fa-envelope me-1"></i> Email Support
                                    </a>
                                    <a href="tel:+1234567890" class="btn btn-outline-primary mb-2">
                                        <i class="fas fa-phone me-1"></i> Call Support
                                    </a>
                                </div>
                            </div>
                        `,
                        icon: 'warning',
                        confirmButtonText: 'I understand',
                        confirmButtonColor: '#0d6efd',
                        customClass: {
                            htmlContainer: 'text-start'
                        }
                    });
                } else {
                    showAlert(data.message || 'Failed to cancel session', 'danger');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showAlert('An error occurred. Please try again.', 'danger');
            });
        }

        // Modern JavaScript functionality from dashboard
        function showHelp() {
            const helpModal = new bootstrap.Modal(document.getElementById('helpModal'));
            helpModal.show();
        }
        
        function openSessionChat(sessionId) {
            const chatUrl = `../realtime/chat_interface.php?session_id=${sessionId}`;
            const chatWindow = window.open(chatUrl, `session_chat_${sessionId}`, 'width=1100,height=720,resizable=yes');
            
            if (chatWindow) {
                chatWindow.focus();
            } else {
                alert('Please allow pop-ups for this site to open the session chat.');
            }
        }
        
        // Send email support
        function sendEmail() {
            window.location.href = 'mailto:support@ctu.edu.ph?subject=Tutoring Portal Support&body=Hello, I need help with:';
        }
        
        // Enhanced functionality
        document.addEventListener('DOMContentLoaded', function() {
            // Filter form submission
            const filterForm = document.getElementById('filterForm');
            if (filterForm) {
                filterForm.addEventListener('submit', function(e) {
                    e.preventDefault();
                    this.submit();
                });
                
                const filterButton = filterForm.querySelector('button[type="submit"]');
                if (filterButton) {
                    filterButton.addEventListener('click', function(e) {
                        e.preventDefault();
                        filterForm.submit();
                    });
                }
            }
            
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
            const cards = document.querySelectorAll('.content-card-modern, .session-card');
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

