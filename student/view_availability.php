<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

// Check if user is logged in and is a student
if (!isLoggedIn() || !hasRole('student')) {
    redirect('../login.php');
}

$user_id = $_SESSION['user_id'];
$tutors = [];
$selected_tutor = null;
$tutor_availability = [];

// Get all tutors
try {
    $db = new Database();
    $conn = $db->getConnection();
    
    $stmt = $conn->prepare("
        SELECT u.id, u.first_name, u.last_name, u.email, tp.hourly_rate, tp.bio, tp.rating, tp.total_sessions
        FROM users u
        INNER JOIN tutor_profiles tp ON u.id = tp.user_id
        WHERE u.role = 'tutor' AND u.is_active = TRUE AND tp.is_available = TRUE
        ORDER BY u.first_name, u.last_name
    ");
    $stmt->execute();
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
            SELECT u.id, u.first_name, u.last_name, u.email, tp.hourly_rate, tp.bio, tp.rating, tp.total_sessions
            FROM users u
            INNER JOIN tutor_profiles tp ON u.id = tp.user_id
            WHERE u.id = ? AND u.role = 'tutor' AND u.is_active = TRUE
        ");
        $stmt->execute([$tutor_id]);
        $selected_tutor = $stmt->fetch();
        
        if ($selected_tutor) {
            // Get tutor's availability slots
            $stmt = $conn->prepare("
                SELECT * FROM availability_slots 
                WHERE tutor_id = ? AND slot_status = 'active'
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
    <title>View Tutor Availability - CTU Tutoring Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
    <style>
        :root {
            --primary-gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            --success-gradient: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
            --danger-gradient: linear-gradient(135deg, #ff416c 0%, #ff4b2b 100%);
            --warning-gradient: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            --info-gradient: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
            --card-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            --card-shadow-hover: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
        }

        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
        }

        .tutor-card {
            border: none;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 15px;
            background: #fff;
            box-shadow: var(--card-shadow);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            overflow: hidden;
        }

        .tutor-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: var(--primary-gradient);
            transform: scaleX(0);
            transition: transform 0.3s ease;
        }

        .tutor-card:hover {
            box-shadow: var(--card-shadow-hover);
            transform: translateY(-2px);
        }

        .tutor-card:hover::before {
            transform: scaleX(1);
        }

        .tutor-card.selected {
            border: 2px solid #667eea;
            background: linear-gradient(135deg, #f8f9ff 0%, #e8f2ff 100%);
            transform: translateY(-2px);
        }

        .tutor-card.selected::before {
            transform: scaleX(1);
        }

        .availability-slot {
            border: none;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 12px;
            background: #fff;
            border-left: 4px solid #28a745;
            box-shadow: var(--card-shadow);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            overflow: hidden;
        }

        .availability-slot::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 4px;
            height: 100%;
            background: var(--success-gradient);
            transition: all 0.3s ease;
        }

        .availability-slot:hover {
            box-shadow: var(--card-shadow-hover);
            transform: translateY(-1px);
        }

        .day-header {
            background: var(--primary-gradient);
            color: white;
            padding: 12px 16px;
            border-radius: 10px;
            margin-bottom: 12px;
            font-weight: 600;
            font-size: 0.95rem;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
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
            padding: 30px;
            color: #6b7280;
            font-style: italic;
            font-size: 0.95rem;
            background: linear-gradient(135deg, #f9fafb 0%, #f3f4f6 100%);
            border-radius: 10px;
            border: 2px dashed #d1d5db;
        }

        .tutor-info {
            background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%);
            border-radius: 12px;
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: var(--card-shadow);
            border: 1px solid #e2e8f0;
        }

        .header-gradient {
            background: var(--primary-gradient);
            position: relative;
            overflow: hidden;
        }

        .header-gradient::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="grain" width="100" height="100" patternUnits="userSpaceOnUse"><circle cx="25" cy="25" r="1" fill="white" opacity="0.1"/><circle cx="75" cy="75" r="1" fill="white" opacity="0.1"/><circle cx="50" cy="10" r="0.5" fill="white" opacity="0.1"/><circle cx="10" cy="60" r="0.5" fill="white" opacity="0.1"/><circle cx="90" cy="40" r="0.5" fill="white" opacity="0.1"/></pattern></defs><rect width="100" height="100" fill="url(%23grain)"/></svg>');
            opacity: 0.3;
        }

        .search-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
        }

        .tutor-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: var(--primary-gradient);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            font-size: 1.2rem;
            margin-right: 15px;
        }

        .availability-time {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 4px 8px;
            border-radius: 6px;
            font-size: 0.8rem;
            font-weight: 600;
            display: inline-block;
            margin: 2px;
        }

        .slot-name {
            font-weight: 600;
            color: #374151;
            margin-bottom: 4px;
        }

        .slot-notes {
            color: #6b7280;
            font-size: 0.9rem;
            line-height: 1.4;
        }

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

        /* Enhanced Navigation Styles */
        .navbar {
            backdrop-filter: blur(10px);
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .brand-icon {
            width: 40px;
            height: 40px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            transition: all 0.3s ease;
        }

        .brand-title {
            font-size: 1.1rem;
            font-weight: 700;
            line-height: 1;
        }

        .brand-subtitle {
            font-size: 0.75rem;
            opacity: 0.8;
            line-height: 1;
        }

        .nav-link {
            padding: 0.75rem 1rem;
            border-radius: 8px;
            margin: 0 0.25rem;
            transition: all 0.3s ease;
            position: relative;
        }

        .nav-link:hover {
            background: rgba(255, 255, 255, 0.1);
            transform: translateY(-1px);
        }

        .nav-link.active {
            background: rgba(255, 255, 255, 0.2);
            font-weight: 600;
        }

        .nav-link.active::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 20px;
            height: 2px;
            background: white;
            border-radius: 1px;
        }

        .profile-avatar {
            width: 35px;
            height: 35px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.9rem;
            transition: all 0.3s ease;
        }

        .profile-name {
            font-weight: 600;
            font-size: 0.9rem;
            line-height: 1;
        }

        .profile-role {
            font-size: 0.75rem;
            opacity: 0.8;
            line-height: 1;
        }

        .dropdown-menu {
            border-radius: 12px;
            padding: 0.5rem 0;
            min-width: 200px;
        }

        .dropdown-item {
            padding: 0.75rem 1rem;
            transition: all 0.3s ease;
            border-radius: 0;
        }

        .dropdown-item:hover {
            background: var(--primary-gradient);
            color: white;
            transform: translateX(5px);
        }

        .dropdown-header {
            padding: 1rem;
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            border-radius: 12px 12px 0 0;
        }

        .navbar-toggler:focus {
            box-shadow: none;
        }

        .navbar-toggler-icon {
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 30 30'%3e%3cpath stroke='rgba%28255, 255, 255, 0.85%29' stroke-linecap='round' stroke-miterlimit='10' stroke-width='2' d='M4 7h22M4 15h22M4 23h22'/%3e%3c/svg%3e");
        }
    </style>
</head>
<body class="bg-light">
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark" style="background: var(--primary-gradient); box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
        <div class="container-fluid">
            <a class="navbar-brand fw-bold d-flex align-items-center" href="../index.php">
                <div class="brand-icon me-2">
                    <i class="fas fa-graduation-cap"></i>
                </div>
                <div>
                    <div class="brand-title">CTU Tutoring Portal</div>
                    <div class="brand-subtitle">Student Portal</div>
                </div>
            </a>
            
            <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link d-flex align-items-center" href="dashboard.php">
                            <i class="fas fa-tachometer-alt me-2"></i>
                            <span>Dashboard</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link d-flex align-items-center" href="search_tutors.php">
                            <i class="fas fa-search me-2"></i>
                            <span>Find Tutors</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active d-flex align-items-center" href="view_availability.php">
                            <i class="fas fa-calendar-alt me-2"></i>
                            <span>View Availability</span>
                            <span class="badge bg-light text-primary ms-2">Current</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link d-flex align-items-center" href="my_sessions.php">
                            <i class="fas fa-book me-2"></i>
                            <span>My Sessions</span>
                        </a>
                    </li>
                </ul>
                
                <ul class="navbar-nav">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle d-flex align-items-center" href="#" id="profileDropdown" role="button" data-bs-toggle="dropdown">
                            <div class="profile-avatar me-2">
                                <i class="fas fa-user-circle"></i>
                            </div>
                            <div class="profile-info">
                                <div class="profile-name"><?php echo htmlspecialchars($_SESSION['user_name']); ?></div>
                                <div class="profile-role">Student</div>
                            </div>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end shadow-lg border-0">
                            <li class="dropdown-header">
                                <div class="d-flex align-items-center">
                                    <div class="profile-avatar me-2">
                                        <i class="fas fa-user-circle"></i>
                                    </div>
                                    <div>
                                        <div class="fw-bold"><?php echo htmlspecialchars($_SESSION['user_name']); ?></div>
                                        <small class="text-muted">Student</small>
                                    </div>
                                </div>
                            </li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="profile.php"><i class="fas fa-user me-2"></i>My Profile</a></li>
                            <li><a class="dropdown-item" href="settings.php"><i class="fas fa-cog me-2"></i>Settings</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item text-danger" href="../logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container-fluid py-4">
        <!-- Breadcrumb -->
        <nav aria-label="breadcrumb" class="mb-3">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
                <li class="breadcrumb-item active" aria-current="page">View Availability</li>
            </ol>
        </nav>

        <!-- Header -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="header-gradient text-white rounded-3 p-4 fade-in">
                    <h2 class="mb-3">
                        <i class="fas fa-calendar-alt me-2"></i>View Tutor Availability
                    </h2>
                    <p class="mb-0 opacity-90">
                        Select a tutor to view their weekly availability schedule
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

        <div class="row">
            <!-- Tutor Selection -->
            <div class="col-lg-4 mb-4">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="fas fa-users me-2"></i>Available Tutors
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($tutors)): ?>
                            <div class="text-center py-4">
                                <i class="fas fa-user-times fa-3x text-muted mb-3"></i>
                                <h6 class="text-muted">No tutors available</h6>
                                <p class="text-muted small">Check back later for available tutors.</p>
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
                                                    <span class="badge bg-success status-badge pulse">
                                                        <i class="fas fa-check-circle me-1"></i>Available
                                                    </span>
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
                                            
                                            <?php if ($tutor['bio']): ?>
                                                <p class="small text-muted mb-3">
                                                    <i class="fas fa-quote-left me-1"></i>
                                                    <?php echo htmlspecialchars(substr($tutor['bio'], 0, 100)) . (strlen($tutor['bio']) > 100 ? '...' : ''); ?>
                                                </p>
                                            <?php endif; ?>
                                            
                                            <a href="?tutor_id=<?php echo $tutor['id']; ?>" class="btn btn-primary btn-sm w-100">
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
                                <div>
                                    <i class="fas fa-dollar-sign text-success"></i>
                                    <span class="fw-bold h5">₱<?php echo number_format($selected_tutor['hourly_rate']); ?>/hour</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">
                                <i class="fas fa-calendar-week me-2"></i>Weekly Availability Schedule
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
                                                    <div class="availability-slot fade-in">
                                                        <div class="d-flex justify-content-between align-items-start mb-2">
                                                            <div class="availability-time">
                                                                <i class="fas fa-clock me-1"></i>
                                                                <?php echo date('g:i A', strtotime($slot['start_time'])); ?> - 
                                                                <?php echo date('g:i A', strtotime($slot['end_time'])); ?>
                                                            </div>
                                                            <span class="badge bg-success status-badge">
                                                                <i class="fas fa-check-circle me-1"></i>
                                                                Available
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
                    <div class="card">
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
</body>
</html>
