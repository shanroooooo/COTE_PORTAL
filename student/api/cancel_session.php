<?php
session_start();
require_once '../../config/database.php';
require_once '../../includes/functions.php';

header('Content-Type: application/json');

// Check if user is logged in and is a student
if (!isLoggedIn() || !hasRole('student')) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$user_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    $session_id = (int)($input['session_id'] ?? 0);
    $reason = trim($input['reason'] ?? '');
    
    if (empty($session_id)) {
        echo json_encode(['success' => false, 'message' => 'Invalid session ID']);
        exit;
    }
    
    if (empty($reason)) {
        echo json_encode(['success' => false, 'message' => 'Please provide a reason for cancellation']);
        exit;
    }
    
    try {
        $db = new Database();
        $conn = $db->getConnection();
        
        // Check if session exists and belongs to student
        $stmt = $conn->prepare("
            SELECT id, status, tutor_id, student_id, scheduled_date, start_time, title 
            FROM sessions 
            WHERE id = ? AND student_id = ? AND status IN ('pending', 'confirmed')
        ");
        $stmt->execute([$session_id, $user_id]);
        $session = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$session) {
            echo json_encode(['success' => false, 'message' => 'Session not found or cannot be cancelled']);
            exit;
        }
        
        // Allow cancellation at any time, even after session has started
        
        // Start transaction
        $conn->beginTransaction();
        
        try {
            // Update session status and add cancellation reason
            $stmt = $conn->prepare("
                UPDATE sessions 
                SET status = 'cancelled', 
                    cancelled_at = NOW(),
                    cancellation_reason = ?,
                    cancelled_by = ?
                WHERE id = ?
            ");
            $stmt->execute([$reason, $user_id, $session_id]);
            
            // Insert cancellation record
            $stmt = $conn->prepare("
                INSERT INTO session_cancellations 
                (session_id, cancelled_by, reason, created_at)
                VALUES (?, ?, ?, NOW())
            ");
            $stmt->execute([$session_id, $user_id, $reason]);
            
            // Get student name for notification
            $stmt = $conn->prepare("
                SELECT CONCAT(first_name, ' ', last_name) as name 
                FROM users 
                WHERE id = ?
            ");
            $stmt->execute([$user_id]);
            $student = $stmt->fetch(PDO::FETCH_ASSOC);
            $student_name = $student ? $student['name'] : 'A student';
            
            // Send notification to tutor with cancellation reason
            $notification_message = "Your session '{$session['title']}' has been cancelled by $student_name. Reason: $reason";
            
            sendNotification(
                $session['tutor_id'],
                'Session Cancelled',
                $notification_message,
                'warning',
                $session_id,
                'session_cancelled'
            );
            
            // Log activity with reason
            logActivity($user_id, 'session_cancelled', "Cancelled session ID: $session_id. Reason: $reason");
            
            $conn->commit();
            
            echo json_encode([
                'success' => true,
                'message' => 'Session cancelled successfully'
            ]);
            
        } catch (Exception $e) {
            $conn->rollBack();
            throw $e;
        }
        
    } catch (Exception $e) {
        error_log("Error cancelling session: " . $e->getMessage());
        echo json_encode([
            'success' => false, 
            'message' => 'An error occurred while processing your request. Please try again.'
        ]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}
?>

