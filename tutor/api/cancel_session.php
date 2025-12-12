<?php
session_start();
require_once '../../config/database.php';
require_once '../../includes/functions.php';

header('Content-Type: application/json');

// Check if user is logged in and is a tutor
if (!isLoggedIn() || !hasRole('tutor')) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$user_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    $session_id = (int)($input['session_id'] ?? 0);
    
    if (empty($session_id)) {
        echo json_encode(['success' => false, 'message' => 'Invalid session ID']);
        exit;
    }
    
    try {
        $db = new Database();
        $conn = $db->getConnection();
        
        // Check if session exists and belongs to tutor
        $stmt = $conn->prepare("
            SELECT id, status, student_id, scheduled_date, start_time 
            FROM sessions 
            WHERE id = ? AND tutor_id = ? AND status IN ('pending', 'confirmed')
        ");
        $stmt->execute([$session_id, $user_id]);
        $session = $stmt->fetch();
        
        if (!$session) {
            echo json_encode(['success' => false, 'message' => 'Session not found or cannot be cancelled']);
            exit;
        }
        
        // Allow cancellation at any time, even after session has started
        
        // Update session status
        $stmt = $conn->prepare("UPDATE sessions SET status = 'cancelled' WHERE id = ?");
        $stmt->execute([$session_id]);
        
        // Send notification to student
        sendNotification(
            $session['student_id'],
            'Session Cancelled',
            "Your tutoring session has been cancelled by the tutor. Please book another session.",
            'warning',
            $session_id,
            'session_cancelled'
        );
        
        // Log activity
        logActivity($user_id, 'session_cancelled', "Cancelled session ID: $session_id");
        
        echo json_encode([
            'success' => true,
            'message' => 'Session cancelled successfully'
        ]);
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'An error occurred. Please try again.']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}
?>

