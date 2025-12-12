<?php
session_start();
require_once '../../config/database.php';
require_once '../../includes/functions.php';

// Check if user is logged in and is an admin
if (!isLoggedIn() || !hasRole('admin')) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

header('Content-Type: application/json');
header('Cache-Control: no-cache, must-revalidate');

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    // Get the last update timestamp from the request
    $lastUpdate = $_GET['last_update'] ?? date('Y-m-d H:i:s', strtotime('-1 hour'));
    
    // Get recent activities
    $activities = [];
    
    // Recent user registrations
    $stmt = $conn->prepare("
        SELECT 
            'user_registration' as type,
            CONCAT('New ', u.role, ' registered') as title,
            CONCAT(u.first_name, ' ', u.last_name, ' registered as a ', u.role) as description,
            u.created_at,
            u.id as user_id,
            u.role
        FROM users u
        WHERE u.created_at > ? AND u.created_at <= NOW()
        ORDER BY u.created_at DESC
        LIMIT 10
    ");
    $stmt->execute([$lastUpdate]);
    $registrations = $stmt->fetchAll();
    
    foreach ($registrations as $reg) {
        $activities[] = [
            'type' => $reg['type'],
            'title' => $reg['title'],
            'description' => $reg['description'],
            'timestamp' => $reg['created_at'],
            'user_id' => $reg['user_id'],
            'role' => $reg['role'],
            'icon' => 'fas fa-user-plus',
            'color' => 'primary'
        ];
    }
    
    // Recent session activities
    $stmt = $conn->prepare("
        SELECT 
            'session_activity' as type,
            CASE 
                WHEN s.status = 'completed' THEN 'Session Completed'
                WHEN s.status = 'cancelled' THEN 'Session Cancelled'
                WHEN s.status = 'confirmed' THEN 'Session Confirmed'
                ELSE 'Session Updated'
            END as title,
            CONCAT(s.title, ' - ', u1.first_name, ' ', u1.last_name, ' & ', u2.first_name, ' ', u2.last_name) as description,
            s.updated_at,
            s.id as session_id,
            s.status
        FROM sessions s
        INNER JOIN users u1 ON s.student_id = u1.id
        INNER JOIN users u2 ON s.tutor_id = u2.id
        WHERE s.updated_at > ? AND s.updated_at <= NOW()
        ORDER BY s.updated_at DESC
        LIMIT 10
    ");
    $stmt->execute([$lastUpdate]);
    $sessions = $stmt->fetchAll();
    
    foreach ($sessions as $session) {
        $color = 'info';
        $icon = 'fas fa-calendar-alt';
        
        switch ($session['status']) {
            case 'completed':
                $color = 'success';
                $icon = 'fas fa-check-circle';
                break;
            case 'cancelled':
                $color = 'danger';
                $icon = 'fas fa-times-circle';
                break;
            case 'confirmed':
                $color = 'info';
                $icon = 'fas fa-calendar-check';
                break;
        }
        
        $activities[] = [
            'type' => $session['type'],
            'title' => $session['title'],
            'description' => $session['description'],
            'timestamp' => $session['updated_at'],
            'session_id' => $session['session_id'],
            'status' => $session['status'],
            'icon' => $icon,
            'color' => $color
        ];
    }
    
    // Recent tutor verifications
    $stmt = $conn->prepare("
        SELECT 
            'tutor_verification' as type,
            CASE 
                WHEN tp.verification_status = 'approved' THEN 'Tutor Approved'
                WHEN tp.verification_status = 'rejected' THEN 'Tutor Rejected'
                ELSE 'Tutor Verification Pending'
            END as title,
            CONCAT(u.first_name, ' ', u.last_name, ' - ', tp.verification_status) as description,
            tp.updated_at,
            u.id as user_id,
            tp.verification_status
        FROM tutor_profiles tp
        INNER JOIN users u ON tp.user_id = u.id
        WHERE tp.updated_at > ? AND tp.updated_at <= NOW()
        ORDER BY tp.updated_at DESC
        LIMIT 10
    ");
    $stmt->execute([$lastUpdate]);
    $verifications = $stmt->fetchAll();
    
    foreach ($verifications as $verification) {
        $color = 'warning';
        $icon = 'fas fa-user-check';
        
        switch ($verification['verification_status']) {
            case 'approved':
                $color = 'success';
                $icon = 'fas fa-user-check';
                break;
            case 'rejected':
                $color = 'danger';
                $icon = 'fas fa-user-times';
                break;
            case 'pending':
                $color = 'warning';
                $icon = 'fas fa-user-clock';
                break;
        }
        
        $activities[] = [
            'type' => $verification['type'],
            'title' => $verification['title'],
            'description' => $verification['description'],
            'timestamp' => $verification['updated_at'],
            'user_id' => $verification['user_id'],
            'verification_status' => $verification['verification_status'],
            'icon' => $icon,
            'color' => $color
        ];
    }
    
    // Sort activities by timestamp
    usort($activities, function($a, $b) {
        return strtotime($b['timestamp']) - strtotime($a['timestamp']);
    });
    
    // Get updated statistics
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
    $stats = $stmt->fetch();
    
    // Get notification count
    $notificationCount = getUnreadNotificationCount($_SESSION['user_id']);
    
    echo json_encode([
        'success' => true,
        'activities' => array_slice($activities, 0, 5), // Limit to 5 most recent
        'stats' => $stats,
        'notification_count' => $notificationCount,
        'last_update' => date('Y-m-d H:i:s'),
        'timestamp' => time()
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Unable to fetch live updates: ' . $e->getMessage()
    ]);
}
?>


