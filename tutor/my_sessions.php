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
    SELECT s.*, 
           u.first_name as student_first_name, u.last_name as student_last_name,
           sub.name as subject_name
    FROM sessions s
    INNER JOIN users u ON s.student_id = u.id
    INNER JOIN subjects sub ON s.subject_id = sub.id
    WHERE s.tutor_id = ?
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
    <title>My Sessions - CoTE Tutoring Portal</title>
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
        .badge-in_progress {
            background: linear-gradient(135deg, #6f42c1 0%, #5a32a3 100%);
            color: white;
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
                            <i class="fas fa-inbox me-1"></i>Session Requests
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link-modern active" href="my_sessions.php">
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
        <!-- Header -->
        <div class="dashboard-welcome-modern">
            <h2 class="welcome-title-modern">
                <i class="fas fa-calendar-alt me-2"></i>My Sessions
            </h2>
            <p class="welcome-subtitle-modern">View and manage all your tutoring sessions</p>
        </div>

        <!-- Filters -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="content-card-modern">
                    <div class="card-body">
                        <form method="GET" class="row g-3">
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
                                    <button type="submit" class="btn btn-primary">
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
                        <h5 class="mb-0">
                            <i class="fas fa-list me-2"></i>Sessions
                            <span class="badge bg-primary ms-2"><?php echo count($sessions); ?> found</span>
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($sessions)): ?>
                            <div class="text-center py-5">
                                <i class="fas fa-calendar-times fa-3x text-muted mb-3"></i>
                                <h5 class="text-muted">No sessions found</h5>
                                <p class="text-muted">No sessions match your current filters.</p>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Session</th>
                                            <th>Student</th>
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
                                                        <strong><?php echo htmlspecialchars($session['student_first_name'] . ' ' . $session['student_last_name']); ?></strong>
                                                    </div>
                                                </td>
                                                <td>
                                                    <span class="badge bg-info"><?php echo htmlspecialchars($session['subject_name']); ?></span>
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
                                                    <span class="badge badge-<?php echo $session['status']; ?>">
                                                        <?php 
                                                        if ($session['status'] === 'in_progress') {
                                                            echo 'IN PROGRESS';
                                                        } else {
                                                            echo ucfirst($session['status']);
                                                        }
                                                        ?>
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
                                                        
                                                        <?php if ($session['status'] === 'confirmed'): ?>
                                                            <?php
                                                            // Check if session can be started (within 15 minutes of start time)
                                                            // Create session datetime - assume it's in Asia/Manila timezone
                                                            $session_datetime = new DateTime($session['scheduled_date'] . ' ' . $session['start_time'], new DateTimeZone('Asia/Manila'));
                                                            $now = new DateTime('now', new DateTimeZone('Asia/Manila'));
                                                            
                                                            $minutes_until_start = ($session_datetime->getTimestamp() - $now->getTimestamp()) / 60;
                                                            $can_start = ($minutes_until_start <= 15 && $minutes_until_start >= -60);
                                                            
                                                            // Debug output
                                                            echo "<!-- DEBUG: Session time: " . $session_datetime->format('Y-m-d H:i:s T') . " -->";
                                                            echo "<!-- DEBUG: Current time: " . $now->format('Y-m-d H:i:s T') . " -->";
                                                            echo "<!-- DEBUG: Minutes until start: " . round($minutes_until_start, 2) . " -->";
                                                            echo "<!-- DEBUG: Can start: " . ($can_start ? 'YES' : 'NO') . " -->";
                                                            ?>
                                                            <button class="btn btn-outline-primary <?php echo $can_start ? '' : 'disabled'; ?>" 
                                                                    <?php echo $can_start ? 'onclick="startSession(' . $session['id'] . ')"' : 'disabled title="Session can only be started within 15 minutes of scheduled time"'; ?>>
                                                                <i class="fas fa-play me-1"></i>Start
                                                                <?php if (!$can_start): ?>
                                                                    <small class="d-block text-warning fw-bold"><?php echo $minutes_until_start > 15 ? 'Too early' : 'Too late'; ?></small>
                                                                <?php endif; ?>
                                                            </button>
                                                        <?php endif; ?>
                                                        
                                                        <?php if ($session['status'] === 'in_progress'): ?>
                                                            <button class="btn btn-outline-success" onclick="completeSession(<?php echo $session['id']; ?>)">
                                                                <i class="fas fa-check me-1"></i>Complete
                                                            </button>
                                                        <?php endif; ?>
                                                        
                                                        <?php if (in_array($session['status'], ['pending', 'confirmed'])): ?>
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

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/main.js"></script>
    <script>
    function startSession(sessionId) {
        if (confirm('Are you sure you want to start this session?')) {
            const button = event.target;
            const originalText = button.innerHTML;
            button.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Starting...';
            button.disabled = true;
            
            fetch('api/start_session.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ session_id: sessionId })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showAlert('Session started successfully! Status changed to IN PROGRESS', 'success');
                    // Reload the page to show updated status
                    setTimeout(() => {
                        location.reload();
                    }, 1500);
                } else {
                        showAlert(data.message || 'Failed to start session', 'danger');
                        button.innerHTML = originalText;
                        button.disabled = false;
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showAlert('An error occurred. Please try again.', 'danger');
                    button.innerHTML = originalText;
                    button.disabled = false;
                });
            }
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
        
        
        function completeSession(sessionId) {
            if (confirm('Are you sure you want to mark this session as completed?')) {
                fetch('api/complete_session.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({ session_id: sessionId })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showAlert('Session completed successfully', 'success');
                        location.reload();
                    } else {
                        showAlert(data.message || 'Failed to complete session', 'danger');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showAlert('An error occurred. Please try again.', 'danger');
                });
            }
        }

        function cancelSession(sessionId) {
            if (confirm('Are you sure you want to cancel this session?')) {
                fetch('api/cancel_session.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({ session_id: sessionId })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showAlert('Session cancelled successfully', 'success');
                        location.reload();
                    } else {
                        showAlert(data.message || 'Failed to cancel session', 'danger');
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

