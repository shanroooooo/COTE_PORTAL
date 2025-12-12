<?php
/**
 * Real-time Dashboard Updates
 * Handles live dashboard data updates
 */

session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';
require_once '../realtime/notification_service.php';

// Check if user is logged in
if (!isLoggedIn()) {
    die('Unauthorized');
}

$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['user_role'];
$notificationService = new RealtimeNotificationService();

// Get real-time dashboard data
try {
    $db = new Database();
    $conn = $db->getConnection();
    
    $dashboardData = [];
    
    switch ($user_role) {
        case 'student':
            $dashboardData = getStudentDashboardData($conn, $user_id);
            break;
        case 'tutor':
            $dashboardData = getTutorDashboardData($conn, $user_id);
            break;
        case 'admin':
            $dashboardData = getAdminDashboardData($conn);
            break;
    }
    
    // Add real-time features
    $dashboardData['realtime'] = [
        'websocket_url' => 'ws://' . $_SERVER['HTTP_HOST'] . ':8080/ws',
        'user_id' => $user_id,
        'user_role' => $user_role,
        'session_token' => session_id()
    ];
    
    echo json_encode([
        'success' => true,
        'data' => $dashboardData,
        'timestamp' => time()
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Failed to load dashboard data',
        'error' => $e->getMessage()
    ]);
}

function getStudentDashboardData($conn, $user_id) {
    // Get session statistics
    $stmt = $conn->prepare("
        SELECT 
            COUNT(*) as total_sessions,
            COUNT(CASE WHEN status = 'completed' THEN 1 END) as completed_sessions,
            COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending_sessions,
            COUNT(CASE WHEN scheduled_date >= CURDATE() AND status IN ('confirmed', 'pending') THEN 1 END) as upcoming_sessions
        FROM sessions 
        WHERE student_id = ?
    ");
    $stmt->execute([$user_id]);
    $stats = $stmt->fetch();
    
    // Get recent sessions
    $stmt = $conn->prepare("
        SELECT s.*, 
               u.first_name as tutor_first_name, u.last_name as tutor_last_name,
               sub.name as subject_name
        FROM sessions s
        INNER JOIN users u ON s.tutor_id = u.id
        INNER JOIN subjects sub ON s.subject_id = sub.id
        WHERE s.student_id = ?
        ORDER BY s.scheduled_date DESC, s.start_time DESC
        LIMIT 5
    ");
    $stmt->execute([$user_id]);
    $recent_sessions = $stmt->fetchAll();
    
    // Get upcoming sessions
    $stmt = $conn->prepare("
        SELECT s.*, 
               u.first_name as tutor_first_name, u.last_name as tutor_last_name,
               sub.name as subject_name
        FROM sessions s
        INNER JOIN users u ON s.tutor_id = u.id
        INNER JOIN subjects sub ON s.subject_id = sub.id
        WHERE s.student_id = ? AND s.scheduled_date >= CURDATE() AND s.status IN ('confirmed', 'pending')
        ORDER BY s.scheduled_date ASC, s.start_time ASC
        LIMIT 3
    ");
    $stmt->execute([$user_id]);
    $upcoming_sessions = $stmt->fetchAll();
    
    // Get notifications
    $stmt = $conn->prepare("
        SELECT * FROM notifications 
        WHERE user_id = ? 
        ORDER BY created_at DESC 
        LIMIT 5
    ");
    $stmt->execute([$user_id]);
    $notifications = $stmt->fetchAll();
    
    // Get unread notification count
    $stmt = $conn->prepare("
        SELECT COUNT(*) as count 
        FROM notifications 
        WHERE user_id = ? AND (is_read = 0 OR is_read IS NULL)
    ");
    $stmt->execute([$user_id]);
    $unread_count = (int)$stmt->fetch()['count'];
    
    return [
        'stats' => $stats,
        'recent_sessions' => $recent_sessions,
        'upcoming_sessions' => $upcoming_sessions,
        'notifications' => $notifications,
        'unread_count' => $unread_count
    ];
}

function getTutorDashboardData($conn, $user_id) {
    // Get session statistics
    $stmt = $conn->prepare("
        SELECT 
            COUNT(*) as total_sessions,
            COUNT(CASE WHEN status = 'completed' THEN 1 END) as completed_sessions,
            COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending_sessions,
            COUNT(CASE WHEN scheduled_date >= CURDATE() AND status IN ('confirmed', 'pending') THEN 1 END) as upcoming_sessions
        FROM sessions 
        WHERE tutor_id = ?
    ");
    $stmt->execute([$user_id]);
    $stats = $stmt->fetch();
    
    // Get pending session requests
    $stmt = $conn->prepare("
        SELECT sr.*, u.first_name, u.last_name, s.name as subject_name
        FROM session_requests sr
        INNER JOIN users u ON sr.student_id = u.id
        INNER JOIN subjects s ON sr.subject_id = s.id
        WHERE sr.tutor_id = ? AND sr.status = 'pending'
        ORDER BY sr.created_at DESC
        LIMIT 5
    ");
    $stmt->execute([$user_id]);
    $pending_requests = $stmt->fetchAll();
    
    // Get upcoming sessions
    $stmt = $conn->prepare("
        SELECT s.*, 
               u.first_name as student_first_name, u.last_name as student_last_name,
               sub.name as subject_name
        FROM sessions s
        INNER JOIN users u ON s.student_id = u.id
        INNER JOIN subjects sub ON s.subject_id = sub.id
        WHERE s.tutor_id = ? AND s.scheduled_date >= CURDATE() AND s.status IN ('confirmed', 'pending')
        ORDER BY s.scheduled_date ASC, s.start_time ASC
        LIMIT 3
    ");
    $stmt->execute([$user_id]);
    $upcoming_sessions = $stmt->fetchAll();
    
    // Get earnings data
    $stmt = $conn->prepare("
        SELECT 
            COUNT(*) as total_sessions,
            SUM(s.duration_minutes) as total_minutes,
            SUM(s.duration_minutes * tp.hourly_rate / 60) as total_earnings
        FROM sessions s
        INNER JOIN tutor_profiles tp ON s.tutor_id = tp.user_id
        WHERE s.tutor_id = ? AND s.status = 'completed'
    ");
    $stmt->execute([$user_id]);
    $earnings = $stmt->fetch();
    
    // Get monthly earnings
    $stmt = $conn->prepare("
        SELECT 
            COUNT(*) as total_sessions,
            SUM(s.duration_minutes) as total_minutes,
            SUM(s.duration_minutes * tp.hourly_rate / 60) as total_earnings
        FROM sessions s
        INNER JOIN tutor_profiles tp ON s.tutor_id = tp.user_id
        WHERE s.tutor_id = ? AND s.status = 'completed' 
        AND s.scheduled_date >= DATE_SUB(CURDATE(), INTERVAL 1 MONTH)
    ");
    $stmt->execute([$user_id]);
    $monthly_earnings = $stmt->fetch();
    
    // Get notifications
    $stmt = $conn->prepare("
        SELECT * FROM notifications 
        WHERE user_id = ? 
        ORDER BY created_at DESC 
        LIMIT 5
    ");
    $stmt->execute([$user_id]);
    $notifications = $stmt->fetchAll();
    
    // Get unread notification count
    $stmt = $conn->prepare("
        SELECT COUNT(*) as count 
        FROM notifications 
        WHERE user_id = ? AND (is_read = 0 OR is_read IS NULL)
    ");
    $stmt->execute([$user_id]);
    $unread_count = (int)$stmt->fetch()['count'];
    
    return [
        'stats' => $stats,
        'pending_requests' => $pending_requests,
        'upcoming_sessions' => $upcoming_sessions,
        'earnings' => $earnings,
        'monthly_earnings' => $monthly_earnings,
        'notifications' => $notifications,
        'unread_count' => $unread_count
    ];
}

function getAdminDashboardData($conn) {
    // Get system statistics
    $stmt = $conn->prepare("
        SELECT 
            (SELECT COUNT(*) FROM users WHERE role = 'student' AND is_active = TRUE) as active_students,
            (SELECT COUNT(*) FROM users WHERE role = 'tutor' AND is_active = TRUE) as active_tutors,
            (SELECT COUNT(*) FROM users WHERE role = 'tutor' AND is_active = TRUE AND id IN (SELECT user_id FROM tutor_profiles WHERE verification_status = 'approved')) as verified_tutors,
            (SELECT COUNT(*) FROM sessions WHERE status = 'completed') as completed_sessions,
            (SELECT COUNT(*) FROM sessions WHERE scheduled_date >= CURDATE()) as upcoming_sessions,
            (SELECT COUNT(*) FROM session_requests WHERE status = 'pending') as pending_requests
    ");
    $stmt->execute();
    $system_stats = $stmt->fetch();
    
    // Get recent registrations
    $stmt = $conn->prepare("
        SELECT u.*, tp.verification_status 
        FROM users u 
        LEFT JOIN tutor_profiles tp ON u.id = tp.user_id 
        WHERE u.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) 
        ORDER BY u.created_at DESC 
        LIMIT 10
    ");
    $stmt->execute();
    $recent_registrations = $stmt->fetchAll();
    
    // Get recent sessions
    $stmt = $conn->prepare("
        SELECT s.*, 
               u1.first_name as student_first_name, u1.last_name as student_last_name,
               u2.first_name as tutor_first_name, u2.last_name as tutor_last_name,
               sub.name as subject_name
        FROM sessions s
        INNER JOIN users u1 ON s.student_id = u1.id
        INNER JOIN users u2 ON s.tutor_id = u2.id
        INNER JOIN subjects sub ON s.subject_id = sub.id
        ORDER BY s.created_at DESC
        LIMIT 10
    ");
    $stmt->execute();
    $recent_sessions = $stmt->fetchAll();
    
    // Get pending tutor verifications
    $stmt = $conn->prepare("
        SELECT COUNT(*) as count 
        FROM tutor_profiles 
        WHERE verification_status = 'pending'
    ");
    $stmt->execute();
    $pending_verifications = $stmt->fetch()['count'];
    
    return [
        'system_stats' => $system_stats,
        'recent_registrations' => $recent_registrations,
        'recent_sessions' => $recent_sessions,
        'pending_verifications' => $pending_verifications
    ];
}
?>























