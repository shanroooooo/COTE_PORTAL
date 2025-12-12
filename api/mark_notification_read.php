<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

// Check if user is logged in
if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$user_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    // Support both 'notification_id' and 'notificationId' for compatibility
    $notification_id = (int)($input['notification_id'] ?? $input['notificationId'] ?? 0);
    
    if ($notification_id <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid notification ID']);
        exit;
    }
    
    try {
        $result = markNotificationAsRead($notification_id, $user_id);
        
        if ($result) {
            // Get updated unread count
            $unread_count = getUnreadNotificationCount($user_id);
            echo json_encode([
                'success' => true, 
                'message' => 'Notification marked as read',
                'unread_count' => $unread_count
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to mark notification as read']);
        }
        
    } catch (Exception $e) {
        error_log("Mark notification error: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'An error occurred: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}
?>
