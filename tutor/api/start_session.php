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
            WHERE id = ? AND tutor_id = ? AND status = 'confirmed'
        ");
        $stmt->execute([$session_id, $user_id]);
        $session = $stmt->fetch();
        
        
        if (!$session) {
            echo json_encode(['success' => false, 'message' => 'Session not found or not confirmed']);
            exit;
        }
        
        // Time validation is now handled in the UI - button is disabled when not in time window
        
        // Update session status
        $stmt = $conn->prepare("UPDATE sessions SET status = 'in_progress' WHERE id = ?");
        $update_result = $stmt->execute([$session_id]);
        $affected_rows = $stmt->rowCount();
        
        if (!$update_result || $affected_rows === 0) {
            echo json_encode(['success' => false, 'message' => 'Failed to update session status']);
            exit;
        }
        
        // Send notification to student
        sendNotification(
            $session['student_id'],
            'Session Started',
            "Your tutoring session has started. You can join using the meeting link.",
            'info',
            $session_id,
            'session_started'
        );
        
        // Log activity
        logActivity($user_id, 'session_started', "Started session ID: $session_id");
        
        echo json_encode([
            'success' => true,
            'message' => 'Session started successfully'
        ]);
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'An error occurred. Please try again.']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}
?>

