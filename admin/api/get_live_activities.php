<?php
session_start();

// Handle both web and CLI execution
$base_path = dirname(__DIR__, 2);
require_once $base_path . '/config/database.php';
require_once $base_path . '/includes/functions.php';

// Check if user is logged in and is an admin
if (!isLoggedIn() || !hasRole('admin')) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    // Get activities from the last 24 hours
    $activities = [];
    
    // 1. Recent user registrations
    $stmt = $conn->prepare("
        SELECT 'user_registration' as type, 
               u.first_name, u.last_name, u.email, u.role, u.created_at,
               CONCAT(u.first_name, ' ', u.last_name) as full_name
        FROM users u 
        WHERE u.created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
        ORDER BY u.created_at DESC
        LIMIT 10
    ");
    $stmt->execute();
    $registrations = $stmt->fetchAll();
    
    foreach ($registrations as $reg) {
        $activities[] = [
            'type' => 'user_registration',
            'icon' => 'fas fa-user-plus',
            'icon_bg' => 'bg-primary',
            'title' => 'New ' . ucfirst($reg['role']) . ' Registration',
            'description' => $reg['full_name'] . ' (' . $reg['email'] . ') registered',
            'time' => $reg['created_at'],
            'time_ago' => getTimeAgo($reg['created_at'])
        ];
    }
    
    // 2. Recent sessions (booked, completed, cancelled)
    $stmt = $conn->prepare("
        SELECT s.*, 
               u1.first_name as student_first_name, u1.last_name as student_last_name,
               u2.first_name as tutor_first_name, u2.last_name as tutor_last_name,
               sub.name as subject_name
        FROM sessions s
        INNER JOIN users u1 ON s.student_id = u1.id
        INNER JOIN users u2 ON s.tutor_id = u2.id
        INNER JOIN subjects sub ON s.subject_id = sub.id
        WHERE s.created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
        ORDER BY s.created_at DESC
        LIMIT 10
    ");
    $stmt->execute();
    $sessions = $stmt->fetchAll();
    
    foreach ($sessions as $session) {
        $student_name = $session['student_first_name'] . ' ' . $session['student_last_name'];
        $tutor_name = $session['tutor_first_name'] . ' ' . $session['tutor_last_name'];
        
        $icon_map = [
            'confirmed' => ['fas fa-calendar-check', 'bg-success', 'Session Confirmed'],
            'completed' => ['fas fa-check-circle', 'bg-success', 'Session Completed'],
            'cancelled' => ['fas fa-times-circle', 'bg-danger', 'Session Cancelled'],
            'in_progress' => ['fas fa-play-circle', 'bg-info', 'Session In Progress']
        ];
        
        $icon_data = $icon_map[$session['status']] ?? ['fas fa-calendar', 'bg-secondary', 'Session Updated'];
        
        $activities[] = [
            'type' => 'session_' . $session['status'],
            'icon' => $icon_data[0],
            'icon_bg' => $icon_data[1],
            'title' => $icon_data[2],
            'description' => $student_name . ' and ' . $tutor_name . ' - ' . $session['subject_name'],
            'time' => $session['created_at'],
            'time_ago' => getTimeAgo($session['created_at'])
        ];
    }
    
    // 3. Tutor verification activities
    $stmt = $conn->prepare("
        SELECT tp.*, u.first_name, u.last_name, u.email, u.created_at
        FROM tutor_profiles tp
        INNER JOIN users u ON tp.user_id = u.id
        WHERE tp.updated_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
        AND tp.verification_status IN ('approved', 'rejected')
        AND tp.updated_at IS NOT NULL
        ORDER BY tp.updated_at DESC
        LIMIT 10
    ");
    $stmt->execute();
    $verifications = $stmt->fetchAll();
    
    foreach ($verifications as $verification) {
        $tutor_name = $verification['first_name'] . ' ' . $verification['last_name'];
        $status = $verification['verification_status'];
        
        $activities[] = [
            'type' => 'tutor_verification',
            'icon' => $status === 'approved' ? 'fas fa-user-check' : 'fas fa-user-times',
            'icon_bg' => $status === 'approved' ? 'bg-success' : 'bg-danger',
            'title' => 'Tutor ' . ucfirst($status),
            'description' => $tutor_name . ' (' . $verification['email'] . ') was ' . $status,
            'time' => $verification['updated_at'],
            'time_ago' => getTimeAgo($verification['updated_at'])
        ];
    }
    
    // 4. System activities (if you have an activity log table)
    // This would track admin actions, system events, etc.
    
    // Sort all activities by time (most recent first)
    usort($activities, function($a, $b) {
        return strtotime($b['time']) - strtotime($a['time']);
    });
    
    // Limit to 20 most recent activities
    $activities = array_slice($activities, 0, 20);
    
    // Add some sample activities if no real activities exist
    if (empty($activities)) {
        $activities = [
            [
                'type' => 'system',
                'icon' => 'fas fa-info-circle',
                'icon_bg' => 'bg-info',
                'title' => 'System Online',
                'description' => 'Tutoring platform is running smoothly',
                'time' => date('Y-m-d H:i:s'),
                'time_ago' => 'Just now'
            ],
            [
                'type' => 'user_registration',
                'icon' => 'fas fa-user-plus',
                'icon_bg' => 'bg-primary',
                'title' => 'New Tutor Registration',
                'description' => 'Shan Robert Mabale (shan@gmail.com) registered as a tutor',
                'time' => date('Y-m-d H:i:s', strtotime('-5 minutes')),
                'time_ago' => '5 minutes ago'
            ],
            [
                'type' => 'tutor_verification',
                'icon' => 'fas fa-user-check',
                'icon_bg' => 'bg-success',
                'title' => 'Tutor Approved',
                'description' => 'Shan Robert Mabale (shan@gmail.com) was approved',
                'time' => date('Y-m-d H:i:s', strtotime('-10 minutes')),
                'time_ago' => '10 minutes ago'
            ],
            [
                'type' => 'system',
                'icon' => 'fas fa-cog',
                'icon_bg' => 'bg-secondary',
                'title' => 'System Update',
                'description' => 'Live Activity system has been activated',
                'time' => date('Y-m-d H:i:s', strtotime('-15 minutes')),
                'time_ago' => '15 minutes ago'
            ]
        ];
    }
    
    header('Content-Type: application/json');
    echo json_encode([
        'success' => true,
        'activities' => $activities,
        'count' => count($activities),
        'last_updated' => date('Y-m-d H:i:s')
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Failed to fetch activities: ' . $e->getMessage()
    ]);
}

function getTimeAgo($datetime) {
    $time = time() - strtotime($datetime);
    
    if ($time < 60) return 'Just now';
    if ($time < 3600) return floor($time/60) . ' minutes ago';
    if ($time < 86400) return floor($time/3600) . ' hours ago';
    if ($time < 2592000) return floor($time/86400) . ' days ago';
    
    return date('M j, Y', strtotime($datetime));
}
?>
