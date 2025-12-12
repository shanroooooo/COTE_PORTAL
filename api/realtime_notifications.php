<?php
/**
 * Real-time Notifications API
 * Handles real-time notification requests
 */

session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';
require_once '../realtime/notification_service.php';

header('Content-Type: application/json');

// Check if user is logged in
if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$user_id = $_SESSION['user_id'];
$notificationService = new RealtimeNotificationService();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $action = $_GET['action'] ?? '';
    
    switch ($action) {
        case 'get_unread_count':
            $count = $notificationService->getUnreadCount($user_id);
            echo json_encode(['success' => true, 'count' => $count]);
            break;
            
        case 'get_notifications':
            $limit = (int)($_GET['limit'] ?? 10);
            $offset = (int)($_GET['offset'] ?? 0);
            
            try {
                $db = new Database();
                $conn = $db->getConnection();
                
                $stmt = $conn->prepare("
                    SELECT * FROM notifications 
                    WHERE user_id = ? 
                    ORDER BY created_at DESC 
                    LIMIT ? OFFSET ?
                ");
                $stmt->execute([$user_id, $limit, $offset]);
                $notifications = $stmt->fetchAll();
                
                echo json_encode(['success' => true, 'notifications' => $notifications]);
            } catch (Exception $e) {
                echo json_encode(['success' => false, 'message' => 'Failed to load notifications']);
            }
            break;
            
        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
    
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    $action = $input['action'] ?? '';
    
    switch ($action) {
        case 'mark_as_read':
            $notification_id = (int)($input['notification_id'] ?? 0);
            
            if ($notification_id > 0) {
                $success = $notificationService->markAsRead($notification_id, $user_id);
                echo json_encode(['success' => $success]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Invalid notification ID']);
            }
            break;
            
        case 'mark_all_as_read':
            try {
                $db = new Database();
                $conn = $db->getConnection();
                
                $stmt = $conn->prepare("
                    UPDATE notifications 
                    SET is_read = 1 
                    WHERE user_id = ? AND (is_read = 0 OR is_read IS NULL)
                ");
                $stmt->execute([$user_id]);
                
                echo json_encode(['success' => true]);
            } catch (Exception $e) {
                echo json_encode(['success' => false, 'message' => 'Failed to mark notifications as read']);
            }
            break;
            
        case 'send_test_notification':
            $title = $input['title'] ?? 'Test Notification';
            $message = $input['message'] ?? 'This is a test notification';
            $type = $input['type'] ?? 'info';
            
            $notification_id = $notificationService->sendNotification(
                $user_id, 
                $title, 
                $message, 
                $type
            );
            
            if ($notification_id) {
                echo json_encode(['success' => true, 'notification_id' => $notification_id]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to send notification']);
            }
            break;
            
        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
    
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}
?>























